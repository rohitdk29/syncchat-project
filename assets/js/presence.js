/**
 * Presence heartbeat — ping every 30s, refresh online users.
 *
 * @package RT_Chat
 */
(function (global) {
  'use strict';

  const config = global.rtChatConfig || {};
  let timer = null;

  async function ping() {
    if (!global.RTChatApi.getToken()) return;
    try {
      await global.RTChatApi.post('/presence/ping', {});
    } catch (e) {
      console.warn('[RTChat] presence ping failed', e);
    }
  }

  async function fetchOnline() {
    if (!global.RTChatApi.getToken()) return;
    try {
      const data = await global.RTChatApi.get('/presence/online-users');
      global.RTChatState.setOnlineUsers(data.users || []);
    } catch (e) {
      console.warn('[RTChat] online users failed', e);
    }
  }

  function start() {
    stop();
    const interval = (config.heartbeatInterval || 30) * 1000;
    ping();
    fetchOnline();
    timer = setInterval(() => {
      ping();
      fetchOnline();
    }, interval);
  }

  function stop() {
    if (timer) clearInterval(timer);
    timer = null;
  }

  global.addEventListener('rt-chat:presence', () => fetchOnline());

  global.RTChatPresence = { start, stop, ping, fetchOnline };
  global.RTChatState?.subscribe?.(() => global.RTChatRooms?.renderOnlineUsers?.());
})(window);
