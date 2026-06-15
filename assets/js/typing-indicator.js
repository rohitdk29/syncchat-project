/**
 * Typing indicator — debounced start/stop API calls.
 *
 * @package RT_Chat
 */
(function (global) {
  'use strict';

  const config = global.rtChatConfig || {};
  let typingTimer = null;
  let isTyping = false;

  async function start(roomId) {
    if (!roomId) return;
    try {
      await global.RTChatApi.post('/typing/start', { room_id: roomId });
      isTyping = true;
    } catch (e) {
      /* ignore */
    }
  }

  async function stop(roomId) {
    if (!roomId || !isTyping) return;
    try {
      await global.RTChatApi.post('/typing/stop', { room_id: roomId });
      isTyping = false;
    } catch (e) {
      /* ignore */
    }
  }

  /**
   * Call on input — auto-stops after TTL.
   *
   * @param {number} roomId
   */
  function onInput(roomId) {
    if (!roomId) return;
    if (!isTyping) start(roomId);
    clearTimeout(typingTimer);
    typingTimer = setTimeout(() => stop(roomId), (config.typingTtl || 5) * 1000);
  }

  function render(container, roomId) {
    if (!container) return;
    const st = global.RTChatState.get();
    const users = (st.typing[roomId] || []).filter(
      (u) => u.chat_user_id !== (st.user && st.user.id)
    );
    if (!users.length) {
      container.hidden = true;
      container.textContent = '';
      return;
    }
    const names = users.map((u) => u.display_name).join(', ');
    container.hidden = false;
    container.textContent = names + (users.length === 1 ? ' is typing...' : ' are typing...');
  }

  function bind() {
    global.RTChatState.subscribe(() => {
      const st = global.RTChatState.get();
      const el = document.getElementById('rt-chat-typing');
      if (el && st.activeRoomId) render(el, st.activeRoomId);
    });
  }

  global.RTChatTyping = { onInput, stop, render, bind };
})(window);
