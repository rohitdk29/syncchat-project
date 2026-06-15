/**
 * Room list, DM/group creation, join/leave.
 *
 * @package RT_Chat
 */
(function (global) {
  'use strict';

  const esc = (s) => global.RTChatSanitize?.escapeHtml(s) ?? s;

  async function loadRooms() {
    const listEl = document.getElementById('rt-chat-room-list');
    if (listEl) listEl.innerHTML = global.RTChatSkeleton?.roomList() || '';

    const data = await global.RTChatApi.get('/rooms?page=1&per_page=50');
    const rooms = data.items || [];
    global.RTChatState.setRooms(rooms);
    renderRoomList(rooms);
    renderOnlineUsers();
    return rooms;
  }

  function renderRoomList(rooms) {
    const list = document.getElementById('rt-chat-room-list');
    if (!list) return;
    const activeId = global.RTChatState.get().activeRoomId;

    list.innerHTML = rooms
      .map((room) => {
        const label =
          room.name ||
          (room.type === 'dm' ? 'Direct Message' : 'Group #' + room.id);
        const mood = room.mood_theme || 'neutral';
        return (
          '<li class="rt-room-item' +
          (activeId === room.id ? ' is-active' : '') +
          '" data-room-id="' +
          room.id +
          '" data-mood="' +
          esc(mood) +
          '">' +
          '<div class="rt-room-item__avatar rt-mood-glow--' +
          mood +
          '">' +
          (room.type === 'group' ? '👥' : '💬') +
          '</div>' +
          '<div class="rt-room-item__body">' +
          '<span class="rt-room-item__name">' +
          esc(label) +
          '</span>' +
          '<span class="rt-room-item__preview">' +
          esc(room.last_message_at || '') +
          '</span>' +
          '</div>' +
          (room.unread_count
            ? '<span class="rt-badge">' + room.unread_count + '</span>'
            : '') +
          '</li>'
        );
      })
      .join('');

    list.querySelectorAll('.rt-room-item').forEach((el) => {
      el.addEventListener('click', () => {
        const id = +el.dataset.roomId;
        const room = rooms.find((r) => r.id === id);
        if (room) openRoom(room);
      });
    });
  }

  async function openRoom(room) {
    global.RTChatState.setActiveRoom(room);
    global.RTChatState.setSidebarOpen(false);

    document.getElementById('rt-chat-room-title').textContent =
      room.name || (room.type === 'dm' ? 'Direct Message' : 'Group');
    document.getElementById('rt-chat-room-status').textContent =
      room.type === 'group' ? 'Group chat' : 'Private chat';

    const groupPanel = document.getElementById('rt-chat-group-panel');
    if (groupPanel) groupPanel.hidden = room.type !== 'group';

    renderRoomList(global.RTChatState.get().rooms);

    const cached = global.RTChatState.getCachedMessages(room.id);
    if (cached) {
      global.RTChatState.setMessages(room.id, cached);
      global.RTChatMessageHandler?.render(room.id);
    }

    global.RTChatState.setLoading(true);
    try {
      const hist = await global.RTChatApi.get(
        '/messages/history?room_id=' + room.id + '&page=1&per_page=50'
      );
      global.RTChatState.setMessages(room.id, hist.items || []);
      global.RTChatMessageHandler?.render(room.id);

      const detail = await global.RTChatApi.get('/rooms/' + room.id);
      if (detail.members) renderGroupMembers(detail.members);
      if (detail.mood_theme) {
        global.RTChatMoodUI?.apply({ mood_tag: detail.mood_theme, room_mood: detail.mood_theme });
      }
    } finally {
      global.RTChatState.setLoading(false);
    }
  }

  function renderGroupMembers(members) {
    const el = document.getElementById('rt-chat-group-members');
    if (!el) return;
    el.innerHTML = members
      .map(
        (m) =>
          '<li class="rt-member-chip">' +
          esc(m.display_name) +
          ' <span class="rt-member-role">' +
          esc(m.role) +
          '</span></li>'
      )
      .join('');
  }

 function renderOnlineUsers() {

  const el = document.getElementById('rt-chat-online-list');

  if (!el) return;

  const users = global.RTChatState.get().onlineUsers;

  el.innerHTML = users
    .map(
      (u) =>
        '<li class="rt-online-user" data-user-id="' + u.id + '">' +
        '<span class="rt-presence-dot"></span>' +
        esc(u.display_name) +
        '</li>'
    )
    .join('');

  el.querySelectorAll('.rt-online-user').forEach((userEl) => {

    userEl.style.cursor = 'pointer';

    userEl.addEventListener('click', async () => {
      alert('clicked');

      const userId = parseInt(userEl.dataset.userId);

      try {

        await createDm(userId);

      } catch (e) {

        console.error('DM creation failed', e);

      }

    });

  });

}

  async function createDm(targetUserId) {

  console.log('TARGET USER ID:', targetUserId);

  try {

    const payload = {
      type: 'dm',
      target_user_id: targetUserId,
    };

    console.log('SENDING PAYLOAD:', payload);

    const data = await global.RTChatApi.post('/rooms/create', payload);

    console.log('SERVER RESPONSE:', data);

    await loadRooms();

    if (data.room) {

      console.log('OPENING ROOM');

      openRoom(data.room);

    } else {

      console.log('NO ROOM RETURNED');

    }

  } catch (e) {

    console.error('FULL DM ERROR:', e);

  }
}

  async function searchUsers(q) {
    if (q.length < 2) return [];
    const data = await global.RTChatApi.get('/users/search?q=' + encodeURIComponent(q));
    return data.items || [];
  }

  global.RTChatState.subscribe(renderOnlineUsers);

  global.RTChatRooms = {
    loadRooms,
    openRoom,
    createDm,
    searchUsers,
    renderRoomList,
  };
})(window);
