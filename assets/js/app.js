/**
 * Main application bootstrap.
 *
 * @package RT_Chat
 */
(function (global) {
  'use strict';

  async function onAuthenticated() {
    await global.RTChatRooms.loadRooms();
    global.RTChatNotify?.loadNotifications();
    global.RTChatPresence?.start();
    global.RTChatPoller?.start();

    const savedRoom = global.localStorage.getItem(
      global.RTChatState.KEYS.activeRoom
    );
    if (savedRoom) {
      const room = global.RTChatState.get().rooms.find((r) => r.id === +savedRoom);
      if (room) global.RTChatRooms.openRoom(room);
    }
  }

  function bindChrome() {
    document.getElementById('rt-chat-sidebar-toggle')?.addEventListener('click', () => {
      const open = !global.RTChatState.get().ui.sidebarOpen;
      global.RTChatState.setSidebarOpen(open);
      document.getElementById('rt-chat-app')?.classList.toggle('rt-sidebar-open', open);
    });

    document.getElementById('rt-chat-theme-toggle')?.addEventListener('click', () => {
      const next = global.RTChatState.getTheme() === 'dark' ? 'light' : 'dark';
      global.RTChatState.setTheme(next);
    });

    document.getElementById('rt-chat-profile-toggle')?.addEventListener('click', () => {
      const panel = document.getElementById('rt-chat-profile-panel');
      if (panel) panel.hidden = !panel.hidden;
      const u = global.RTChatState.get().user;
      if (u) {
        const nameEl = document.getElementById('rt-profile-name');
        const statusEl = document.getElementById('rt-profile-status');
        const seenEl = document.getElementById('rt-profile-last-seen');
        if (nameEl) nameEl.value = u.display_name || '';
        if (statusEl) statusEl.value = u.status_message || '';
        if (seenEl) seenEl.textContent = 'Last seen: ' + (u.last_seen_at || '—');
      }
    });

    document.getElementById('rt-chat-settings-toggle')?.addEventListener('click', () => {
      const panel = document.getElementById('rt-chat-settings-panel');
      if (panel) panel.hidden = !panel.hidden;
    });

    document.getElementById('rt-chat-logout-btn')?.addEventListener('click', async () => {
      try {
        await global.RTChatApi.logout();
      } catch {
        /* ignore */
      }
      global.RTChatApi.clearTokens();
      global.RTChatPoller?.stop();
      global.RTChatPresence?.stop();
      location.reload();
    });

    document.getElementById('rt-chat-user-search')?.addEventListener('input', async (e) => {
      const q = e.target.value.trim();
      const results = document.getElementById('rt-chat-search-results');
      if (!results) return;
      if (q.length < 2) {
        results.innerHTML = '';
        return;
      }
      const users = await global.RTChatRooms.searchUsers(q);
      results.innerHTML = users
        .map(
          (u) =>
            '<button type="button" class="rt-search-hit" data-id="' +
            u.id +
            '">' +
            (global.RTChatSanitize?.escapeHtml(u.display_name) || '') +
            '</button>'
        )
        .join('');
      results.querySelectorAll('.rt-search-hit').forEach((btn) => {
        btn.addEventListener('click', () => global.RTChatRooms.createDm(+btn.dataset.id));
      });
    });

    document.getElementById('rt-chat-leave-group')?.addEventListener('click', async () => {
      const roomId = global.RTChatState.get().activeRoomId;
      if (!roomId) return;
      await global.RTChatApi.post('/rooms/leave', { room_id: roomId });
      global.RTChatToast?.show('Left group', 'success');
      await global.RTChatRooms.loadRooms();
    });

    document.getElementById('rt-chat-profile-save')?.addEventListener('click', async () => {
      const display_name = document.getElementById('rt-profile-name')?.value;
      const status_message = document.getElementById('rt-profile-status')?.value;
      try {
        await global.RTChatApi.put('/users/me', { display_name, status_message });
        global.RTChatToast?.show('Profile saved', 'success');
      } catch (e) {
        global.RTChatToast?.show(e.message, 'error');
      }
    });
  }

  async function trySession() {
    if (!global.RTChatApi.getToken()) return;
    try {
      const data = await global.RTChatApi.me();
      global.RTChatState.setUser(data.user);
      document.getElementById('rt-chat-auth-overlay').hidden = true;
      await onAuthenticated();
    } catch {
      global.RTChatApi.clearTokens();
    }
  }

  function init() {
    if (!document.getElementById('rt-chat-app')) return;

    global.RTChatAuth?.init();
    global.RTChatMessageHandler?.bind();
    global.RTChatNotify?.bind();
    global.RTChatTyping?.bind?.();
    bindChrome();
    trySession();
  }

  global.RTChatApp = { init, onAuthenticated };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})(window);
