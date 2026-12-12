(function () {
  'use strict';

  function setText(id, value) {
    const el = document.getElementById(id);
    if (el) el.textContent = String(value);
  }

  async function loadStats() {
    try {
      const res = await fetch('api/stats.php');
      if (!res.ok) throw new Error('HTTP ' + res.status);
      const data = await res.json();
      setText('stat-firmy', data.companies ?? 0);
      setText('stat-luki', data.gaps ?? 0);
      setText('stat-hotspoty', data.hotspots ?? 0);
      setText('stat-ankiety', data.survey_responses ?? 0);
      setText('stat-posty', data.posts ?? 0);
    } catch (e) {
      console.warn('Nie udało się pobrać statystyk', e);
    }
  }

  if (document.getElementById('stats-cards')) {
    loadStats();
  }
})();
