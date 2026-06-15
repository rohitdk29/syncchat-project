/**
 * Toast notification component.
 *
 * @package RT_Chat
 */
(function (global) {
  'use strict';

  let container;

  function ensureContainer() {
    if (!container) {
      container = document.createElement('div');
      container.id = 'rt-chat-toast-root';
      container.className = 'rt-toast-root';
      container.setAttribute('aria-live', 'polite');
      document.getElementById('rt-chat-app')?.appendChild(container);
    }
    return container;
  }

  function show(message, type = 'info', duration = 4000) {
    const root = ensureContainer();
    const el = document.createElement('div');
    el.className = 'rt-toast rt-toast--' + type + ' rt-animate-in';
    el.textContent = message;
    root.appendChild(el);
    setTimeout(() => {
      el.classList.add('rt-animate-out');
      setTimeout(() => el.remove(), 300);
    }, duration);
  }

  global.RTChatToast = { show };
})(window);
