/**
 * WordPress REST API client — JWT, nonce, token refresh.
 *
 * @package RT_Chat
 */
(function (global) {
  'use strict';

  const config = global.rtChatConfig || {};
  const baseUrl = (config.apiBase || '').replace(/\/$/, '');
  const KEYS = global.RTChatState?.KEYS || {
    token: 'rt_chat_access_token',
    refresh: 'rt_chat_refresh_token',
  };

  function getToken() {
    return global.localStorage.getItem(KEYS.token);
  }

  function setTokens(access, refresh) {
    if (access) global.localStorage.setItem(KEYS.token, access);
    if (refresh) global.localStorage.setItem(KEYS.refresh, refresh);
  }

  function clearTokens() {
    global.localStorage.removeItem(KEYS.token);
    global.localStorage.removeItem(KEYS.refresh);
  }

  async function request(path, options = {}) {
    const headers = {
      'Content-Type': 'application/json',
      Accept: 'application/json',
      ...(options.headers || {}),
    };

    const token = getToken();
    if (token) headers.Authorization = 'Bearer ' + token;
    if (config.nonce) headers['X-WP-Nonce'] = config.nonce;

    const res = await fetch(baseUrl + path, {
      method: options.method || 'GET',
      headers,
      body: options.body ? JSON.stringify(options.body) : undefined,
      credentials: 'same-origin',
    });

    const json = await res.json().catch(() => ({}));

    if (res.status === 401 && !options._retry) {
      const refreshed = await tryRefresh();
      if (refreshed) return request(path, { ...options, _retry: true });
    }

    if (!res.ok || json.success === false) {
      const err = new Error(
        (json.error && json.error.message) || res.statusText || 'Request failed'
      );
      err.code = json.error?.code;
      err.fields = json.error?.fields;
      err.status = res.status;
      throw err;
    }

    return json.data !== undefined ? json.data : json;
  }

  async function tryRefresh() {
    const refresh = global.localStorage.getItem(KEYS.refresh);
    if (!refresh) return false;
    try {
      const data = await request('/auth/refresh', {
        method: 'POST',
        body: { refresh_token: refresh },
        _retry: true,
      });
      setTokens(data.access_token, data.refresh_token);
      return true;
    } catch {
      clearTokens();
      return false;
    }
  }

  global.RTChatApi = {
    request,
    get: (p) => request(p),
    post: (p, b) => request(p, { method: 'POST', body: b }),
    put: (p, b) => request(p, { method: 'PUT', body: b }),
    del: (p) => request(p, { method: 'DELETE' }),
    getToken,
    setTokens,
    clearTokens,
    login: (login, password) =>
      request('/auth/login', { method: 'POST', body: { login, password } }),
    register: (body) => request('/auth/register', { method: 'POST', body }),
    logout: () => request('/auth/logout', { method: 'POST' }),
    me: () => request('/auth/me'),
    pollEvents: (params) =>
      request('/events?' + new URLSearchParams(params).toString()),
    ackEvents: (id) =>
      request('/events/ack', { method: 'POST', body: { last_event_id: id } }),
  };
})(window);
