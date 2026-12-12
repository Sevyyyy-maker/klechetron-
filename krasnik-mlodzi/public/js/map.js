(function () {
  'use strict';

  const map = L.map('map').setView([50.9233, 22.2270], 14);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap'
  }).addTo(map);

  const layers = {
    companies: L.layerGroup().addTo(map),
    gaps: L.layerGroup().addTo(map),
    hotspots: L.layerGroup().addTo(map),
  };

  let raw = { companies: [], gaps: [], hotspots: [], industries: [] };

  function icon(color) {
    return L.divIcon({
      className: '',
      html: `<span style="display:block;width:14px;height:14px;border-radius:50%;background:${color};border:2px solid #fff;box-shadow:0 1px 4px rgba(0,0,0,.4)"></span>`,
      iconSize: [14, 14],
      iconAnchor: [7, 7],
    });
  }

  function render() {
    layers.companies.clearLayers();
    layers.gaps.clearLayers();
    layers.hotspots.clearLayers();

    const filter = document.getElementById('filter-industry').value;

    if (document.getElementById('layer-companies').checked) {
      raw.companies.forEach((c) => {
        if (filter && c.pkd_code !== filter) return;
        if (c.lat == null || c.lng == null) return;
        const m = L.marker([+c.lat, +c.lng], { icon: icon('#3498db') }).addTo(layers.companies);
        m.bindPopup(
          `<strong>${escapeHtml(c.name)}</strong><br>` +
          `${escapeHtml(c.industry_name || c.pkd_code || '')}<br>` +
          `${escapeHtml(c.address || '')}<br>` +
          `<small>Źródło: ${escapeHtml(c.source_name || '—')}</small>`
        );
      });
    }

    if (document.getElementById('layer-gaps').checked) {
      raw.gaps.forEach((g) => {
        if (g.lat == null) return;
        const m = L.marker([+g.lat, +g.lng], { icon: icon('#e74c3c') }).addTo(layers.gaps);
        m.bindPopup(
          `<strong>Luka: ${escapeHtml(g.area_name || '')}</strong><br>` +
          `${escapeHtml(g.description || '')}<br>` +
          `Branża: ${escapeHtml(g.industry_name || '—')}<br>` +
          `<small>Źródło: ${escapeHtml(g.source_name || '—')} · nasilenie ${g.severity}/5</small>`
        );
      });
    }

    if (document.getElementById('layer-hotspots').checked) {
      raw.hotspots.forEach((h) => {
        const m = L.marker([+h.lat, +h.lng], { icon: icon('#2ecc71') }).addTo(layers.hotspots);
        m.bindPopup(
          `<strong>${escapeHtml(h.name || 'Hotspot')}</strong><br>` +
          `${escapeHtml(h.description || '')}<br>` +
          `Wynik: ${h.score} · ruch ${h.traffic_level}/5 · konkurencja ${h.competition_level}/5<br>` +
          `<small>Źródło: obliczenia własne (serwer)</small>`
        );
      });
    }
  }

  function escapeHtml(s) {
    const d = document.createElement('div');
    d.textContent = s;
    return d.innerHTML;
  }

  async function load() {
    const res = await fetch('api/map-data.php');
    raw = await res.json();
    const sel = document.getElementById('filter-industry');
    (raw.industries || []).forEach((i) => {
      const o = document.createElement('option');
      o.value = i.pkd_code;
      o.textContent = i.name;
      sel.appendChild(o);
    });
    if (raw.center) map.setView([raw.center.lat, raw.center.lng], 14);
    render();
  }

  ['filter-industry', 'layer-companies', 'layer-gaps', 'layer-hotspots'].forEach((id) => {
    document.getElementById(id).addEventListener('change', render);
  });

  load().catch((e) => console.error(e));
})();
