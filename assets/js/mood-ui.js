/**
 * AI Mood UI — dynamic colors, badges, emoji suggestions.
 *
 * @package RT_Chat
 */
(function (global) {
  'use strict';

  const MOODS = {
    happy: { color: '#22c55e', glow: 'rgba(34,197,94,.35)', emojis: ['😊', '🎉', '👍'] },
    sad: { color: '#6366f1', glow: 'rgba(99,102,241,.35)', emojis: ['💙', '🫂', '😔'] },
    angry: { color: '#ef4444', glow: 'rgba(239,68,68,.4)', emojis: ['😤', '😡', '👊'] },
    excited: { color: '#f59e0b', glow: 'rgba(245,158,11,.4)', emojis: ['🔥', '🚀', '✨'] },
    neutral: { color: '#64748b', glow: 'rgba(100,116,139,.2)', emojis: ['👋', '🙂', '👍'] },
  };

  function apply(mood) {
    const tag = mood.room_mood || mood.mood_tag || 'neutral';
    const cfg = MOODS[tag] || MOODS.neutral;
    const merged = {
      mood_tag: tag,
      color: mood.color || cfg.color,
      emojis: mood.emojis || cfg.emojis,
      glow: cfg.glow,
    };

    global.RTChatState.setMood(merged);

    const app = document.getElementById('rt-chat-app');
    if (app) {
      app.style.setProperty('--rt-mood-primary', merged.color);
      app.style.setProperty('--rt-mood-glow', merged.glow);
      app.dataset.mood = tag;
      app.classList.remove(...Object.keys(MOODS).map((k) => 'rt-mood--' + k));
      app.classList.add('rt-mood--' + tag, 'rt-mood-transition');
    }

    const bar = document.getElementById('rt-chat-mood-bar');
    if (bar) {
      bar.style.background = `linear-gradient(135deg, ${merged.color}, transparent)`;
      bar.title = 'Room mood: ' + tag;
    }

    const badge = document.getElementById('rt-chat-mood-badge');
    if (badge) {
      badge.textContent = tag;
      badge.className = 'rt-mood-badge rt-mood-badge--' + tag;
      badge.hidden = false;
    }

    renderEmojiBar(merged.emojis);
  }

  function renderEmojiBar(emojis) {
    const el = document.getElementById('rt-chat-emoji-suggestions');
    if (!el) return;
    el.innerHTML = '';
    emojis.forEach((emoji) => {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'rt-emoji-btn';
      btn.textContent = emoji;
      btn.setAttribute('aria-label', 'Insert ' + emoji);
      btn.addEventListener('click', () => {
        const input = document.getElementById('rt-chat-input');
        if (input) {
          input.value += emoji;
          input.focus();
        }
      });
      el.appendChild(btn);
    });
  }

  global.RTChatMoodUI = { apply, renderEmojiBar, MOODS };
})(window);
