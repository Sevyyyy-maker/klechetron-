(function () {
  'use strict';

  const list = document.getElementById('post-list');
  let currentSort = 'newest';

  function escapeText(s) {
    const d = document.createElement('div');
    d.textContent = s ?? '';
    return d.textContent;
  }

  async function loadIndustries() {
    try {
      const res = await fetch('api/map-data.php');
      const data = await res.json();
      const sel = document.getElementById('industry');
      (data.industries || []).forEach((i) => {
        const o = document.createElement('option');
        o.value = i.id || '';
        o.textContent = i.name;
        sel.appendChild(o);
      });
    } catch (_) {}
  }

  async function loadPosts() {
    list.textContent = 'Ładowanie…';
    const res = await fetch('api/forum.php?sort=' + encodeURIComponent(currentSort));
    const data = await res.json();
    list.textContent = '';
    if (!data.posts || !data.posts.length) {
      list.textContent = 'Brak postów.';
      return;
    }
    data.posts.forEach((p) => {
      const article = document.createElement('article');
      article.className = 'post-item';

      const meta = document.createElement('div');
      meta.className = 'post-meta';
      meta.textContent = (p.nickname || 'Anonim') + ' · ' + (p.created_at || '') + (p.industry_name ? ' · ' + p.industry_name : '');
      article.appendChild(meta);

      const h = document.createElement('h3');
      h.textContent = p.title;
      article.appendChild(h);

      const body = document.createElement('div');
      body.className = 'body';
      body.textContent = p.body;
      article.appendChild(body);

      const votes = document.createElement('div');
      votes.className = 'vote-btns';
      const up = document.createElement('button');
      up.type = 'button';
      up.textContent = '▲ ' + (p.upvotes || 0);
      up.addEventListener('click', () => vote(p.id, 1));
      const down = document.createElement('button');
      down.type = 'button';
      down.textContent = '▼ ' + (p.downvotes || 0);
      down.addEventListener('click', () => vote(p.id, -1));
      const report = document.createElement('button');
      report.type = 'button';
      report.textContent = 'Zgłoś';
      report.addEventListener('click', () => reportPost(p.id));
      const card = document.createElement('a');
      card.href = 'wyniki.html?post_id=' + p.id;
      card.className = 'btn btn-sm btn-ghost';
      card.textContent = 'Karta pomysłu';
      votes.appendChild(up);
      votes.appendChild(down);
      votes.appendChild(report);
      votes.appendChild(card);
      article.appendChild(votes);

      if (p.ai_score != null) {
        const ai = document.createElement('div');
        ai.className = 'ai-badge';
        const strong = document.createElement('strong');
        strong.textContent = 'Ocena AI: ' + p.ai_score + '/100';
        ai.appendChild(strong);
        ai.appendChild(document.createTextNode(' · wiarygodność: ' + (p.ai_cred || 'orientacyjnie')));
        if (p.ai_justification) {
          ai.appendChild(document.createElement('br'));
          ai.appendChild(document.createTextNode(p.ai_justification));
        }
        article.appendChild(ai);
      }

      list.appendChild(article);
    });
  }

  async function vote(postId, v) {
    await fetch('api/forum.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'vote', post_id: postId, vote: v }),
    });
    loadPosts();
  }

  async function reportPost(postId) {
    const reason = prompt('Powód zgłoszenia (opcjonalnie):') || 'Zgłoszenie użytkownika';
    await fetch('api/forum.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'report', post_id: postId, reason }),
    });
    alert('Zgłoszono do moderacji.');
  }

  document.querySelectorAll('.sort-bar button').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.sort-bar button').forEach((b) => b.classList.remove('active'));
      btn.classList.add('active');
      currentSort = btn.dataset.sort;
      loadPosts();
    });
  });

  document.getElementById('new-post-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const msg = document.getElementById('post-msg');
    msg.textContent = '';
    const payload = {
      action: 'create',
      title: document.getElementById('title').value.trim(),
      body: document.getElementById('body').value.trim(),
      nickname: document.getElementById('nick').value.trim(),
      industry_id: document.getElementById('industry').value || null,
    };
    const res = await fetch('api/forum.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload),
    });
    const data = await res.json();
    if (data.ok) {
      msg.className = 'alert alert-success mt-1';
      msg.textContent = 'Opublikowano. Ocena AI: ' + (data.ai_score ?? '—');
      e.target.reset();
      loadPosts();
    } else {
      msg.className = 'alert alert-error mt-1';
      msg.textContent = data.error || 'Błąd';
    }
  });

  loadIndustries();
  loadPosts();
})();
