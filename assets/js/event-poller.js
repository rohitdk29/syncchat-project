/**
 * Long-polling client — dispatches real-time events.
 *
 * @package RT_Chat
 */
(function (global) {
  'use strict';

  const config = global.rtChatConfig || {};
  let running = false;

  function dispatch(evt) {
    global.dispatchEvent(new CustomEvent('rt-chat:event', { detail: evt }));
  }

  function handleEvents(events) {
    events.forEach((evt) => {
      dispatch(evt);
      const p = evt.payload || {};

      switch (evt.event_type) {
        case 'message_sent':
          if (p.message) global.RTChatState.appendMessage(evt.room_id, p.message);
          break;
        case 'mood_update':
          global.RTChatMoodUI?.apply(p);
          break;
        case 'notification':
          global.RTChatNotify?.handle(p);
          break;
        case 'typing_start':
        case 'typing_stop':
          if (evt.room_id) global.RTChatState.setTyping(evt.room_id, p.typing || []);
          break;
        case 'messages_read':
          global.dispatchEvent(new CustomEvent('rt-chat:read', { detail: p }));
          break;
        case 'presence_update':
          global.RTChatPresence?.fetchOnline?.();
          break;
        default:
          break;
      }
    });
  }

  async function pollOnce() {
    const st = global.RTChatState.get();
    if (!st.user || !global.RTChatApi.getToken()) return 2000;

    const params = { since: st.lastEventId || 0, timeout: config.pollTimeout || 25 };
    if (st.activeRoomId) params.room_id = st.activeRoomId;

    try {
      const data = await global.RTChatApi.pollEvents(params);
      if (data.last_event_id) global.RTChatState.setLastEventId(data.last_event_id);
      if (data.events?.length) handleEvents(data.events);
      if (st.activeRoomId && data.typing) {
        global.RTChatState.setTyping(st.activeRoomId, data.typing);
      }
      return data.poll_after_ms ?? (data.timed_out ? 100 : 0);
    } catch {
      return 2000;
    }
  }

  async function start() {
    if (running) return;
    running = true;
    while (running) {
      const delay = await pollOnce();
      if (!running) break;
      await new Promise((r) => setTimeout(r, delay));
    }
  }

  function stop() {
    running = false;
  }

  global.RTChatPoller = { start, stop };
})(window);
