/**
 * Message rendering, send, read receipts, scroll.
 *
 * @package RT_Chat
 */
(function (global) {
  'use strict';

  const esc = (s) => global.RTChatSanitize?.escapeHtml(s) ?? s;

  function render(roomId) {
    const box = document.getElementById('rt-chat-messages');
    if (!box) return;

    const msgs = global.RTChatState.get().messages[roomId] || [];
    const me = global.RTChatState.get().user?.id;

    box.innerHTML = msgs
      .slice()
      .reverse()
      .map((m) => bubbleHtml(m, me))
      .join('');

    scrollToBottom(box);
  }

  function bubbleHtml(m, me) {
    const sent = m.sender_id === me;
    const mood = m.mood_tag || 'neutral';
    const statusIcon =
      m.status === 'read' ? '✓✓' : m.status === 'delivered' ? '✓✓' : '✓';

    return (
      '<div class="rt-bubble rt-bubble--' +
      (sent ? 'sent' : 'received') +
      ' rt-mood-border--' +
      mood +
      ' rt-animate-in" data-id="' +
      m.id +
      '">' +
      '<div class="rt-bubble__sender">' +
      esc(m.sender?.display_name || '') +
      '</div>' +
      '<div class="rt-bubble__body">' +
      esc(m.body || '') +
      '</div>' +
      '<div class="rt-bubble__meta">' +
      '<time>' +
      esc(formatTime(m.created_at)) +
      '</time>' +
      (sent ? '<span class="rt-receipt">' + statusIcon + '</span>' : '') +
      '<span class="rt-mood-badge rt-mood-badge--' +
      mood +
      '">' +
      mood +
      '</span>' +
      '</div>' +
      '</div>'
    );
  }

  function formatTime(ts) {
    if (!ts) return '';
    const d = new Date(ts.replace(' ', 'T'));
    return d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
  }

  function scrollToBottom(el) {
    requestAnimationFrame(() => {
      el.scrollTop = el.scrollHeight;
    });
  }

  async function send() {
    const st = global.RTChatState.get();
    const roomId = st.activeRoomId;
    const input = document.getElementById('rt-chat-input');
    const body = global.RTChatSanitize?.trim(input?.value, 10000);

    if (!roomId || !body) return;

    const btn = document.getElementById('rt-chat-send');
    btn?.classList.add('rt-is-loading');

    try {
      const res = await global.RTChatApi.post('/messages/send', { room_id: roomId, body });
      input.value = '';
      global.RTChatTyping?.stop(roomId);

      if (res.message) global.RTChatState.appendMessage(roomId, res.message);
      if (res.mood) global.RTChatMoodUI?.apply(res.mood);
      render(roomId);

      if (res.message?.id) {
        await global.RTChatApi.put('/messages/read', {
          room_id: roomId,
          message_id: res.message.id,
        });
      }
    } catch (e) {
      global.RTChatToast?.show(e.message, 'error');
    } finally {
      btn?.classList.remove('rt-is-loading');
    }
  }

  function bind() {
    document.getElementById('rt-chat-send')?.addEventListener('click', send);
    document.getElementById('rt-chat-input')?.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        send();
      }
    });
    document.getElementById('rt-chat-input')?.addEventListener('input', () => {
      global.RTChatTyping?.onInput(global.RTChatState.get().activeRoomId);
    });

    global.RTChatState.subscribe(() => {
      const rid = global.RTChatState.get().activeRoomId;
      if (rid) render(rid);
    });

    global.addEventListener('rt-chat:event', (e) => {
      const d = e.detail;
      const rid = global.RTChatState.get().activeRoomId;
      if (d?.event_type === 'message_sent' && d.room_id === rid) render(rid);
      if (d?.event_type === 'messages_read' && d.room_id === rid) render(rid);
    });
  }

  global.RTChatMessageHandler = { render, send, bind };
})(window);
