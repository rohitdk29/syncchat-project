/**
 * Notification dropdown, badge, sound, toasts.
 *
 * @package RT_Chat
 */
(function (global) {
  'use strict';

  const esc = (s) => global.RTChatSanitize?.escapeHtml(s) ?? s;
  let audio;

  function playSound() {
    const url = global.rtChatConfig?.soundUrl;
    if (!url) return;
    if (!audio) {
      audio = new Audio(url);
      audio.volume = 0.35;
    }
    audio.play().catch(() => {});
  }

  function updateBadge() {
    const badge = document.getElementById('rt-chat-global-unread');
    const total = global.RTChatState.get().unreadTotal;
    if (!badge) return;
    badge.hidden = total <= 0;
    badge.textContent = total > 99 ? '99+' : String(total);
  }

  async function loadNotifications() {
    try {
      const data = await global.RTChatApi.get('/notifications?unread_only=1&per_page=20');
      global.RTChatState.setNotifications(data.items || []);
      renderDropdown();
    } catch {
      /* silent */
    }
  }

  function renderDropdown() {
    const list = document.getElementById('rt-chat-notify-list');
    if (!list) return;
    const items = global.RTChatState.get().notifications;

    if (!items.length) {
      list.innerHTML = '<li class="rt-notify-empty">No new notifications</li>';
      return;
    }

    list.innerHTML = items
      .map(
        (n) =>
          '<li class="rt-notify-item" data-id="' +
          n.id +
          '">' +
          '<strong>' +
          esc(n.title) +
          '</strong>' +
          '<p>' +
          esc(n.payload?.preview || '') +
          '</p>' +
          '</li>'
      )
      .join('');
  }

  function handlePollEvent(payload) {
    const n = payload.notification;
    if (!n) return;
    playSound();
    global.RTChatToast?.show(n.title, 'info');
    loadNotifications();
    updateBadge();
  }

  function bind() {
    const toggle = document.getElementById('rt-chat-notify-toggle');
    const panel = document.getElementById('rt-chat-notify-panel');

    toggle?.addEventListener('click', () => {
      const open = !panel.hidden;
      panel.hidden = open;
      if (!open) loadNotifications();
    });

    document.getElementById('rt-chat-notify-mark-read')?.addEventListener('click', async () => {
      await global.RTChatApi.put('/notifications/read', {});
      loadNotifications();
      updateBadge();
    });

    global.RTChatState.subscribe(updateBadge);
  }

  global.RTChatNotify = {
    loadNotifications,
    handle: handlePollEvent,
    updateBadge,
    bind,
  };
})(window);
