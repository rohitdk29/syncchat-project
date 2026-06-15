/**
 * Loading skeleton placeholders.
 *
 * @package RT_Chat
 */
(function (global) {
  'use strict';

  function roomList(count = 5) {
    return Array.from({ length: count })
      .map(() => '<li class="rt-skeleton rt-skeleton--row"></li>')
      .join('');
  }

  function messages(count = 6) {
    return Array.from({ length: count })
      .map(
        (_, i) =>
          '<div class="rt-skeleton rt-skeleton--bubble ' +
          (i % 2 ? 'ml-auto' : '') +
          '"></div>'
      )
      .join('');
  }

  global.RTChatSkeleton = { roomList, messages };
})(window);
