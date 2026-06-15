/**
 * Central state manager with localStorage persistence.
 *
 * @package RT_Chat
 */
(function (global) {
  'use strict';

  const KEYS = {
    token: 'rt_chat_access_token',
    refresh: 'rt_chat_refresh_token',
    theme: 'rt_chat_theme',
    activeRoom: 'rt_chat_active_room',
    prefs: 'rt_chat_prefs',
    cache: 'rt_chat_msg_cache',
    lastEvent: 'rt_chat_last_event_id',
  };

  const state = {
    user: null,
    rooms: [],
    activeRoomId: null,
    activeRoom: null,
    messages: {},
    lastEventId: parseInt(global.localStorage.getItem(KEYS.lastEvent) || '0', 10),
    unreadTotal: 0,
    onlineUsers: [],
    notifications: [],
    typing: {},
    mood: { tag: 'neutral', color: '#64748b', emojis: [] },
    ui: { loading: false, authView: 'login', sidebarOpen: false },
  };

  const listeners = new Set();

  function emit() {
    listeners.forEach((fn) => fn(state));
  }

  function loadPrefs() {
    try {
      return JSON.parse(global.localStorage.getItem(KEYS.prefs) || '{}');
    } catch {
      return {};
    }
  }

  function savePrefs(prefs) {
    global.localStorage.setItem(KEYS.prefs, JSON.stringify(prefs));
  }

  function getTheme() {
    return global.localStorage.getItem(KEYS.theme) || 'dark';
  }

  function setTheme(theme) {
    global.localStorage.setItem(KEYS.theme, theme);
    document.documentElement.setAttribute('data-theme', theme);
    const app = document.getElementById('rt-chat-app');
    if (app) app.dataset.theme = theme;
  }

  function cacheMessages(roomId, list) {
    try {
      const all = JSON.parse(global.localStorage.getItem(KEYS.cache) || '{}');
      all[roomId] = list.slice(-100);
      global.localStorage.setItem(KEYS.cache, JSON.stringify(all));
    } catch {
      /* ignore quota */
    }
  }

  function getCachedMessages(roomId) {
    try {
      const all = JSON.parse(global.localStorage.getItem(KEYS.cache) || '{}');
      return all[roomId] || null;
    } catch {
      return null;
    }
  }

  global.RTChatState = {
    KEYS,
    get: () => state,
    subscribe(fn) {
      listeners.add(fn);
      return () => listeners.delete(fn);
    },
    setLoading(v) {
      state.ui.loading = v;
      emit();
    },
    setAuthView(view) {
      state.ui.authView = view;
      emit();
    },
    setSidebarOpen(open) {
      state.ui.sidebarOpen = open;
      emit();
    },
    setUser(user) {
      state.user = user;
      emit();
    },
    setRooms(rooms) {
      state.rooms = rooms;
      state.unreadTotal = rooms.reduce((s, r) => s + (r.unread_count || 0), 0);
      emit();
    },
    setActiveRoom(room) {
      state.activeRoom = room;
      state.activeRoomId = room ? room.id : null;
      if (room) global.localStorage.setItem(KEYS.activeRoom, String(room.id));
      emit();
    },
    appendMessage(roomId, message) {
      if (!state.messages[roomId]) state.messages[roomId] = [];
      if (!state.messages[roomId].some((m) => m.id === message.id)) {
        state.messages[roomId].push(message);
        cacheMessages(roomId, state.messages[roomId]);
      }
      emit();
    },
    setMessages(roomId, list) {
      state.messages[roomId] = list;
      cacheMessages(roomId, list);
      emit();
    },
    setNotifications(list) {
      state.notifications = list;
      emit();
    },
    setLastEventId(id) {
      state.lastEventId = id;
      global.localStorage.setItem(KEYS.lastEvent, String(id));
      emit();
    },
    setTyping(roomId, users) {
      state.typing[roomId] = users;
      emit();
    },
    setOnlineUsers(users) {
      state.onlineUsers = users;
      emit();
    },
    setMood(mood) {
      state.mood = mood;
      emit();
    },
    getTheme,
    setTheme,
    loadPrefs,
    savePrefs,
    getCachedMessages,
    initTheme() {
      setTheme(getTheme());
    },
  };

  global.RTChatState.initTheme();
})(window);
