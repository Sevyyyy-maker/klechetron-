(function () {
  'use strict';

  const toggle = document.getElementById('chat-toggle');
  const win = document.getElementById('chat-window');
  const closeBtn = document.getElementById('chat-close');
  const form = document.getElementById('chat-form');
  const input = document.getElementById('chat-input');
  const messages = document.getElementById('chat-messages');

  if (!toggle || !win || !form || !messages) return;

  function addMsg(text, who) {
    const div = document.createElement('div');
    div.className = 'chat-msg ' + who;
    div.textContent = text;
    messages.appendChild(div);
    messages.scrollTop = messages.scrollHeight;
  }

  if (messages.children.length === 0) {
    addMsg('Cześć! Pomogę doprecyzować pomysł, wyjaśnić wyniki albo odpowiedzieć na pytania o platformę. Nie wymyślam danych – gdy czegoś nie ma w bazie, mówię to wprost.', 'bot');
  }

  toggle.addEventListener('click', () => win.classList.toggle('open'));
  closeBtn?.addEventListener('click', () => win.classList.remove('open'));

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const text = (input.value || '').trim();
    if (!text) return;
    addMsg(text, 'user');
    input.value = '';
    input.disabled = true;

    try {
      const res = await fetch('api/chat.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ message: text })
      });
      const data = await res.json();
      if (data.reply) {
        addMsg(data.reply, 'bot');
      } else {
        addMsg(data.error || 'Nie udało się uzyskać odpowiedzi. Spróbuj później.', 'bot');
      }
    } catch (err) {
      addMsg('Błąd połączenia z serwerem. Sprawdź, czy API działa.', 'bot');
    } finally {
      input.disabled = false;
      input.focus();
    }
  });
})();
