/**
 * Real-time notification handler — badges and optional sound.
 *
 * @package RT_Chat
 */
(function (global) {
  'use strict';

  const config = global.rtChatConfig || {};
  let audio = null;

  function getAudio() {
    if (!config.soundUrl) return null;
    if (!audio) {
      audio = new Audio(config.soundUrl);
      audio.volume = 0.4;
    }
    return audio;
  }

  function playSound() {
    const a = getAudio();
    if (a) a.play().catch(() => {});
  }

  function updateBadge() {
    const el = document.getElementById('rt-chat-global-unread');
    if (!el) return;
    const total = global.RTChatState.get().unreadTotal;
    if (total > 0) {
      el.hidden = false;
      el.textContent = total > 99 ? '99+' : String(total);
    } else {
      el.hidden = true;
    }
  }

  /**
   * Handle notification event from poll.
   *
   * @param {object} payload
   */
  function handle(payload) {
    const n = payload.notification;
    if (!n) return;
    playSound();
    updateBadge();
    global.dispatchEvent(
      new CustomEvent('rt-chat:notification', { detail: n })
    );
  }

  global.RTChatState.subscribe(updateBadge);

  global.RTChatNotify = { handle, playSound, updateBadge };
})(window);
