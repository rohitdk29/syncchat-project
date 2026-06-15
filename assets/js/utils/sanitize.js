/**
 * Frontend input sanitization helpers.
 *
 * @package RT_Chat
 */
(function (global) {
  'use strict';

  function escapeHtml(str) {
    const d = document.createElement('div');
    d.textContent = String(str ?? '');
    return d.innerHTML;
  }

  function stripTags(str) {
    return String(str ?? '').replace(/<[^>]*>/g, '');
  }

  function trim(str, max) {
    let s = stripTags(str).trim();
    if (max && s.length > max) s = s.slice(0, max);
    return s;
  }

  global.RTChatSanitize = { escapeHtml, stripTags, trim };
})(window);
