/**
 * Authentication UI — login, register, forgot password.
 *
 * @package RT_Chat
 */
(function (global) {
  'use strict';

  const $ = (s, r = document) => r.querySelector(s);

  function showView(name) {
    global.RTChatState.setAuthView(name);
    document.querySelectorAll('[data-auth-view]').forEach((el) => {
      el.hidden = el.dataset.authView !== name;
    });
  }

  function setLoading(btn, loading) {
    if (!btn) return;
    btn.disabled = loading;
    btn.classList.toggle('rt-is-loading', loading);
  }

  function showError(el, msg) {
    if (!el) return;
    el.textContent = msg || '';
    el.hidden = !msg;
  }

  function validateLogin(login, pass) {
    const errors = {};
    if (!login.trim()) errors.login = 'Username or email is required.';
    if (!pass) errors.password = 'Password is required.';
    return errors;
  }

  function validateRegister(data) {
    const errors = {};
    if (!data.username || data.username.length < 3) errors.username = 'Username min 3 chars.';
    if (!data.email || !data.email.includes('@')) errors.email = 'Valid email required.';
    if (!data.password || data.password.length < 8) errors.password = 'Password min 8 chars.';
    return errors;
  }

  async function doLogin() {
    const login = $('#auth-login-user')?.value;
    const pass = $('#auth-login-pass')?.value;
    const errEl = $('#auth-login-error');
    const btn = $('#auth-login-btn');

    const errors = validateLogin(login, pass);
    if (Object.keys(errors).length) {
      showError(errEl, Object.values(errors)[0]);
      return;
    }

    setLoading(btn, true);
    showError(errEl, '');
    try {
      const data = await global.RTChatApi.login(login, pass);
      global.RTChatApi.setTokens(data.access_token, data.refresh_token);
      global.RTChatState.setUser(data.user);
      $('#rt-chat-auth-overlay').style.display = 'none';
      document.getElementById('rt-chat-dashboard').style.display = 'flex';
      global.RTChatApp?.onAuthenticated();
      global.RTChatToast?.show('Welcome back!', 'success');
    } catch (e) {
      showError(errEl, e.message);
    } finally {
      setLoading(btn, false);
    }
  }

  async function doRegister() {
    const body = {
      username: $('#auth-reg-user')?.value,
      email: $('#auth-reg-email')?.value,
      password: $('#auth-reg-pass')?.value,
      display_name: $('#auth-reg-name')?.value,
    };
    const errEl = $('#auth-register-error');
    const btn = $('#auth-register-btn');

    const errors = validateRegister(body);
    if (Object.keys(errors).length) {
      showError(errEl, Object.values(errors)[0]);
      return;
    }

    setLoading(btn, true);
    try {
      const data = await global.RTChatApi.register(body);
      global.RTChatApi.setTokens(data.access_token, data.refresh_token);
      global.RTChatState.setUser(data.user);
      $('#rt-chat-auth-overlay').style.display = 'none';
      document.getElementById('rt-chat-dashboard').style.display = 'flex';
      global.RTChatApp?.onAuthenticated();
      global.RTChatToast?.show('Account created!', 'success');
    } catch (e) {
      showError(errEl, e.message);
    } finally {
      setLoading(btn, false);
    }
  }

  function bind() {
    $('#auth-login-btn')?.addEventListener('click', doLogin);
    $('#auth-register-btn')?.addEventListener('click', doRegister);
    document.querySelectorAll('[data-auth-tab]').forEach((tab) => {
      tab.addEventListener('click', () => {
        const view = tab.getAttribute('data-auth-tab');
        if (view) showView(view);
      });
    });
    $('#auth-forgot-link')?.addEventListener('click', (e) => {
      e.preventDefault();
      showView('forgot');
    });
    $('#auth-back-login')?.addEventListener('click', () => showView('login'));
  }

  function init() {
    bind();
    if (global.RTChatApi.getToken()) {
      $('#rt-chat-auth-overlay').style.display = 'none';
      document.getElementById('rt-chat-dashboard').style.display = 'flex';
    } else {
      $('#rt-chat-auth-overlay').style.display = 'flex';
      showView('login');
    }
  }

  global.RTChatAuth = { init, showView, doLogin, doRegister };
})(window);

