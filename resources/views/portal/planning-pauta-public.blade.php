<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="robots" content="noindex, nofollow" />
  <title>{{ $share->title ?: 'Pauta Planejamento' }} — Acompanhamento</title>
  <style>
    :root { --bg:#f1f5f9; --card:#fff; --border:#e2e8f0; --ink:#0f172a; --muted:#64748b; }
    * { box-sizing: border-box; }
    body { margin:0; font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Inter,Arial,sans-serif; background:var(--bg); color:var(--ink); }
    .wrap { max-width: 1360px; margin: 0 auto; padding: 20px 16px 48px; }
    .hero {
      background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); color:#fff;
      border-radius:16px; padding:20px 24px; display:flex; flex-wrap:wrap;
      align-items:center; justify-content:space-between; gap:14px;
      box-shadow: 0 10px 28px rgba(15,23,42,.15);
    }
    .hero-tag {
      display:inline-block; padding:3px 10px; border-radius:999px; font-size:11px; font-weight:700;
      text-transform:uppercase; letter-spacing:.4px; background:rgba(59,130,246,.22); color:#bfdbfe;
      border:1px solid rgba(147,197,253,.35);
    }
    .hero h1 { margin:8px 0 3px; font-size:21px; font-weight:800; }
    .hero-sub { font-size:12.5px; color:#cbd5e1; }
    .hero-right { display:flex; flex-wrap:wrap; align-items:center; gap:8px; }
    .sw { display:inline-flex; background:rgba(255,255,255,.12); padding:3px; border-radius:9px; gap:3px; }
    .sw button { border:0; background:transparent; color:#cbd5e1; padding:7px 13px; border-radius:7px; font-size:12.5px; font-weight:700; cursor:pointer; }
    .sw button.active { background:#fff; color:#0f172a; }
    .btn-ref {
      padding:8px 13px; border-radius:9px; background:rgba(255,255,255,.14); border:1px solid rgba(255,255,255,.25);
      color:#fff; font-size:12.5px; font-weight:700; cursor:pointer;
    }
    .btn-ref:hover { background:rgba(255,255,255,.22); }

    .kpi-strip { display:flex; flex-wrap:wrap; gap:10px; margin-top:16px; }
    .kpi-pill {
      background:#fff; border:1px solid var(--border); border-radius:11px; padding:10px 14px;
      flex:1 1 140px; max-width:210px; display:flex; align-items:center; justify-content:space-between;
      cursor:pointer;
    }
    .kpi-pill.is-filtered { border-color:#2563eb; box-shadow:0 0 0 2px rgba(37,99,235,.15); }
    .kpi-dot { width:10px; height:10px; border-radius:50%; }
    .kpi-name { font-size:11.5px; font-weight:700; color:#475569; }
    .kpi-num { font-size:20px; font-weight:800; }

    .filters {
      margin-top:14px; background:#fff; border:1px solid var(--border); border-radius:12px; padding:12px 14px;
      display:grid; grid-template-columns:repeat(auto-fit, minmax(150px, 1fr)); gap:10px; align-items:end;
    }
    .fld label { display:block; font-size:11px; font-weight:700; text-transform:uppercase; color:var(--muted); margin-bottom:4px; }
    .fld input, .fld select { width:100%; border:1px solid #cbd5e1; border-radius:8px; padding:7px 9px; font-size:12.5px; }

    .card { margin-top:14px; background:#fff; border:1px solid var(--border); border-radius:14px; overflow:hidden; }
    .tbl-wrap { overflow-x:auto; }
    table { width:100%; border-collapse:collapse; font-size:12.5px; }
    th { text-align:left; padding:10px; font-size:10.5px; font-weight:800; text-transform:uppercase; color:var(--muted); background:#f8fafc; border-bottom:1px solid var(--border); white-space:nowrap; }
    td { padding:9px 10px; border-bottom:1px solid #f1f5f9; vertical-align:top; }
    tr.row-click { cursor:pointer; }
    tr.row-click:hover td { background:#f8fafc; }
    .pill { display:inline-block; padding:3px 8px; border-radius:999px; font-size:11px; font-weight:700; white-space:nowrap; }

    .cal-bar { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px; padding:14px 16px; background:#f8fafc; border-bottom:1px solid var(--border); }
    .cal-title { font-size:16px; font-weight:800; text-transform:capitalize; }
    .cal-btn { padding:6px 10px; border-radius:7px; border:1px solid #cbd5e1; background:#fff; font-size:12px; font-weight:700; cursor:pointer; }
    .cal-grid { display:grid; grid-template-columns:repeat(7, minmax(0, 1fr)); }
    .cal-dow { padding:8px 6px; text-align:center; font-size:11px; font-weight:800; text-transform:uppercase; color:var(--muted); background:#f8fafc; border-bottom:1px solid var(--border); }
    .cal-cell { min-height:110px; padding:6px; border-bottom:1px solid #e2e8f0; border-right:1px solid #f1f5f9; display:flex; flex-direction:column; gap:4px; }
    .cal-cell.is-other { background:#f8fafc; opacity:.55; }
    .cal-cell.is-today { background:#eff6ff; }
    .cal-day { font-size:12px; font-weight:800; color:#334155; }
    .cal-item { border-radius:6px; padding:4px 6px; font-size:11px; background:#f8fafc; border:1px solid #e2e8f0; border-left:4px solid #64748b; cursor:pointer; }
    .cal-item-title { font-weight:700; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .cal-item-meta { display:flex; align-items:center; gap:4px; font-size:10px; color:#475569; margin-top:2px; }
    .cal-dot { width:7px; height:7px; border-radius:50%; }
    .hidden { display:none !important; }
    .foot { text-align:center; font-size:12px; color:var(--muted); margin-top:20px; }
  </style>
</head>
<body>
  <div class="wrap">
    <header class="hero">
      <div>
        <span class="hero-tag">Acompanhamento de Pauta &bull; Somente Leitura</span>
        <h1 id="pubTitle">{{ $share->title ?: 'Pauta Planejamento' }}</h1>
        <div class="hero-sub">Atualizado em <strong id="pubUpdated">{{ $payload['updated_at'] }}</strong></div>
      </div>
      <div class="hero-right">
        <div class="sw">
          <button type="button" class="active" data-pv="list">&#9776; Lista</button>
          <button type="button" data-pv="calendar">&#128197; Calendário</button>
        </div>
        <button type="button" id="btnPubRefresh" class="btn-ref">&#8635; Atualizar</button>
      </div>
    </header>

    <div id="pubKpis" class="kpi-strip"></div>

    <section class="filters">
      <div class="fld"><label>Buscar</label><input id="pfSearch" type="text" placeholder="Cliente, detalhamento..." /></div>
      <div class="fld"><label>Status</label><select id="pfStatus"><option value="">Todos</option></select></div>
      <div class="fld"><label>Categoria</label><select id="pfCategory"><option value="">Todas</option></select></div>
      <div class="fld"><label>Responsável</label><select id="pfAssignee"><option value="">Todos</option></select></div>
      <div class="fld"><label>Mês de Entrega</label><input id="pfMonth" type="month" /></div>
    </section>

    <section id="pubListCard" class="card">
      <div class="tbl-wrap">
        <table>
          <thead>
            <tr>
              <th>Status</th>
              <th>Cliente</th>
              <th>Categoria / Atividade</th>
              <th>Solicitação</th>
              <th>Entrega</th>
              <th>Veículo</th>
              <th>Solicitante(s)</th>
              <th>Detalhamento</th>
              <th>Responsável(is)</th>
            </tr>
          </thead>
          <tbody id="pubTbody"></tbody>
        </table>
      </div>
    </section>

    <section id="pubCalCard" class="card hidden">
      <div class="cal-bar">
        <div style="display:flex; gap:6px;">
          <button type="button" id="pCalPrev" class="cal-btn">&lsaquo; Anterior</button>
          <button type="button" id="pCalToday" class="cal-btn">Hoje</button>
          <button type="button" id="pCalNext" class="cal-btn">Próximo &rsaquo;</button>
        </div>
        <div id="pCalTitle" class="cal-title"></div>
        <div style="font-size:12px; color:#64748b;">Clique em um item para ver detalhes</div>
      </div>
      <div class="cal-grid">
        <div class="cal-dow">Dom</div><div class="cal-dow">Seg</div><div class="cal-dow">Ter</div>
        <div class="cal-dow">Qua</div><div class="cal-dow">Qui</div><div class="cal-dow">Sex</div><div class="cal-dow">Sáb</div>
      </div>
      <div id="pCalBody" class="cal-grid"></div>
    </section>

    <footer class="foot">Visualização exclusiva de Pauta &bull; Acesso protegido por link único</footer>
  </div>

  <script>
    (function () {
      let DATA = @json($payload);
      const DATA_URL = @json($dataUrl);
      let view = 'list';
      let calY = new Date().getFullYear();
      let calM = new Date().getMonth();

      const $ = (id) => document.getElementById(id);
      const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (m) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
      const norm = (s) => String(s || '').trim().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
      const fmtBr = (iso) => { const m = String(iso || '').match(/^(\d{4})-(\d{2})-(\d{2})$/); return m ? `${m[3]}/${m[2]}/${m[1]}` : '—'; };
      const fgFor = (hex) => {
        const c = String(hex || '').replace('#', '');
        if (c.length !== 6) return '#fff';
        return (0.299 * parseInt(c.slice(0,2),16) + 0.587 * parseInt(c.slice(2,4),16) + 0.114 * parseInt(c.slice(4,6),16)) > 165 ? '#0f172a' : '#fff';
      };

      function populateFilters() {
        const setOpts = (el, rows, lbl) => {
          const cur = el.value;
          el.innerHTML = `<option value="">${lbl}</option>` + rows.map((r) => `<option value="${esc(r.id)}">${esc(r.name)}</option>`).join('');
          if (cur) el.value = cur;
        };
        setOpts($('pfStatus'), DATA.statuses || [], 'Todos');
        setOpts($('pfCategory'), DATA.categories || [], 'Todas');

        const nameSet = new Set(); (DATA.items || []).forEach((i) => { const arr = Array.isArray(i.assignee_names) && i.assignee_names.length ? i.assignee_names : (i.assignee_name ? [i.assignee_name] : []); arr.forEach((n) => { if (n) nameSet.add(n); }); }); const names = Array.from(nameSet).sort((a, b) => a.localeCompare(b, 'pt-BR'));
        const curA = $('pfAssignee').value;
        $('pfAssignee').innerHTML = '<option value="">Todos</option>' + names.map((n) => `<option value="${esc(n)}">${esc(n)}</option>`).join('');
        if (curA) $('pfAssignee').value = curA;
      }

      function filtered() {
        const q = norm($('pfSearch').value);
        const st = $('pfStatus').value;
        const cat = $('pfCategory').value;
        const ass = $('pfAssignee').value;
        const mon = $('pfMonth').value;
        return (DATA.items || []).filter((it) => {
          if (st && String(it.status_id || '') !== st) return false;
          if (cat && String(it.category_id || '') !== cat) return false;
          if (ass) { const aList = Array.isArray(it.assignee_names) && it.assignee_names.length ? it.assignee_names : (it.assignee_name ? [it.assignee_name] : []); if (!aList.includes(ass)) return false; }
          if (mon && !(it.due_date && it.due_date.startsWith(mon))) return false;
          if (q && !norm([it.client_name, it.category_name, it.vehicle_display, it.requester_name, it.assignee_name, it.details].join(' ')).includes(q)) return false;
          return true;
        });
      }

      function render() {
        const items = DATA.items || [];
        const counts = new Map();
        items.forEach((i) => counts.set(String(i.status_id || '0'), (counts.get(String(i.status_id || '0')) || 0) + 1));
        const curSt = $('pfStatus').value;

        $('pubKpis').innerHTML =
          `<div class="kpi-pill ${curSt === '' ? 'is-filtered' : ''}" data-kst=""><div><div class="kpi-name">Total</div><div class="kpi-num">${items.length}</div></div><span class="kpi-dot" style="background:#0f172a;"></span></div>` +
          (DATA.statuses || []).map((s) => `<div class="kpi-pill ${curSt === String(s.id) ? 'is-filtered' : ''}" data-kst="${s.id}"><div><div class="kpi-name">${esc(s.name)}</div><div class="kpi-num">${counts.get(String(s.id)) || 0}</div></div><span class="kpi-dot" style="background:${esc(s.color)};"></span></div>`).join('');

        const rows = filtered();
        $('pubTbody').innerHTML = rows.map((it) => `
          <tr class="row-click" data-view-item="${it.id}">
            <td><span class="pill" style="background:${esc(it.status_color)}; color:${fgFor(it.status_color)};">${esc(it.status_name)}</span></td>
            <td><strong>${esc(it.client_name)}</strong></td>
            <td>${it.category_name ? `<span class="pill" style="background:${esc(it.category_color)}; color:${fgFor(it.category_color)};">${esc(it.category_name)}</span>` : '—'}</td>
            <td style="white-space:nowrap;">${fmtBr(it.requested_date)}</td>
            <td style="white-space:nowrap;"><strong>${fmtBr(it.due_date)}${it.due_time ? ' ' + esc(it.due_time) : ''}</strong></td>
            <td>${esc(it.vehicle_display || '—')}</td>
            <td>${esc(it.requester_name || '—')}</td>
            <td style="max-width:260px; color:#475569;">${esc(it.details || '—')}</td>
            <td><strong>${esc(it.assignee_name || '—')}</strong></td>
          </tr>
        `).join('') || '<tr><td colspan="9" style="text-align:center; padding:24px; color:#64748b;">Nenhuma pauta encontrada.</td></tr>';

        // Calendário
        const first = new Date(calY, calM, 1);
        const startDow = first.getDay();
        const dim = new Date(calY, calM + 1, 0).getDate();
        const prevD = new Date(calY, calM, 0).getDate();
        $('pCalTitle').textContent = first.toLocaleDateString('pt-BR', { month: 'long', year: 'numeric' });
        const byD = new Map();
        rows.forEach((it) => { if (it.due_date) { if (!byD.has(it.due_date)) byD.set(it.due_date, []); byD.get(it.due_date).push(it); } });
        const today = new Date().toISOString().slice(0, 10);
        const cells = Math.ceil((startDow + dim) / 7) * 7;
        let ch = '';
        for (let i = 0; i < cells; i++) {
          let d, y = calY, m = calM, oth = false;
          if (i < startDow) { d = prevD - startDow + 1 + i; m--; if (m < 0) { m = 11; y--; } oth = true; }
          else if (i >= startDow + dim) { d = i - (startDow + dim) + 1; m++; if (m > 11) { m = 0; y++; } oth = true; }
          else { d = i - startDow + 1; }
          const iso = `${y}-${String(m + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
          const list = byD.get(iso) || [];
          ch += `<div class="cal-cell ${oth ? 'is-other' : ''} ${iso === today ? 'is-today' : ''}"><div class="cal-day">${d}</div>` +
            list.map((it) => `<div class="cal-item" data-view-item="${it.id}" style="border-left-color:${esc(it.status_color)};"><div class="cal-item-title">${it.due_time ? esc(it.due_time) + ' · ' : ''}${esc(it.client_name)}</div><div class="cal-item-meta">${it.category_name ? `<span class="cal-dot" style="background:${esc(it.category_color)};"></span><span>${esc(it.category_name)}</span>` : ''}${it.assignee_name ? `<span>&bull; ${esc(it.assignee_name)}</span>` : ''}</div></div>`).join('') +
            `</div>`;
        }
        $('pCalBody').innerHTML = ch;
      }

      function openDetail(id) {
        const it = (DATA.items || []).find((x) => Number(x.id) === Number(id));
        if (!it) return;
        const old = document.getElementById('pubPautaDetail');
        if (old) old.remove();
        const ov = document.createElement('div');
        ov.id = 'pubPautaDetail';
        ov.style.cssText = 'position:fixed; inset:0; z-index:99999; background:rgba(15,23,42,.68); display:flex; align-items:center; justify-content:center; padding:16px;';
        ov.innerHTML = `
          <div style="width:100%; max-width:600px; background:#fff; border-radius:14px; overflow:hidden; box-shadow:0 24px 60px rgba(0,0,0,.3);">
            <div style="padding:16px 20px; border-bottom:1px solid #e2e8f0; display:flex; justify-content:space-between; align-items:flex-start; gap:10px;">
              <div>
                <div style="display:flex; gap:6px; flex-wrap:wrap; margin-bottom:6px;">
                  <span class="pill" style="background:${esc(it.status_color)}; color:${fgFor(it.status_color)};">${esc(it.status_name)}</span>
                  ${it.category_name ? `<span class="pill" style="background:${esc(it.category_color)}; color:${fgFor(it.category_color)};">${esc(it.category_name)}</span>` : ''}
                </div>
                <strong style="font-size:17px;">${esc(it.client_name)}</strong>
              </div>
              <button type="button" data-close-det="1" class="cal-btn">Fechar</button>
            </div>
            <div style="padding:16px 20px; display:grid; grid-template-columns:1fr 1fr; gap:10px; font-size:13px;">
              <div><div style="font-size:11px; color:#64748b; font-weight:700;">SOLICITAÇÃO</div><strong>${fmtBr(it.requested_date)}</strong></div>
              <div><div style="font-size:11px; color:#64748b; font-weight:700;">ENTREGA</div><strong>${fmtBr(it.due_date)}${it.due_time ? ' às ' + esc(it.due_time) : ''}</strong></div>
              <div><div style="font-size:11px; color:#64748b; font-weight:700;">VEÍCULO</div>${esc(it.vehicle_display || '—')}</div>
              <div><div style="font-size:11px; color:#64748b; font-weight:700;">SOLICITANTE</div>${esc(it.requester_name || '—')}</div>
              <div style="grid-column:span 2;"><div style="font-size:11px; color:#64748b; font-weight:700;">RESPONSÁVEL</div><strong>${esc(it.assignee_name || '—')}</strong></div>
              <div style="grid-column:span 2;"><div style="font-size:11px; color:#64748b; font-weight:700; margin-bottom:4px;">DETALHAMENTO DA ATIVIDADE</div><div style="white-space:pre-line; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:10px 12px; color:#334155;">${esc(it.details || 'Sem detalhamento informado.')}</div></div>
            </div>
          </div>
        `;
        ov.addEventListener('click', (e) => { if (e.target === ov || e.target.closest('[data-close-det]')) ov.remove(); });
        document.body.appendChild(ov);
      }

      document.querySelectorAll('[data-pv]').forEach((b) => {
        b.addEventListener('click', () => {
          view = b.getAttribute('data-pv');
          document.querySelectorAll('[data-pv]').forEach((x) => x.classList.toggle('active', x === b));
          $('pubListCard').classList.toggle('hidden', view !== 'list');
          $('pubCalCard').classList.toggle('hidden', view !== 'calendar');
        });
      });
      ['pfSearch', 'pfStatus', 'pfCategory', 'pfAssignee', 'pfMonth'].forEach((id) => $(id).addEventListener(id === 'pfSearch' ? 'input' : 'change', render));
      $('pCalPrev').addEventListener('click', () => { calM--; if (calM < 0) { calM = 11; calY--; } render(); });
      $('pCalNext').addEventListener('click', () => { calM++; if (calM > 11) { calM = 0; calY++; } render(); });
      $('pCalToday').addEventListener('click', () => { const n = new Date(); calY = n.getFullYear(); calM = n.getMonth(); render(); });
      $('btnPubRefresh').addEventListener('click', async () => {
        const btn = $('btnPubRefresh');
        btn.disabled = true; btn.textContent = 'Atualizando...';
        try {
          const r = await fetch(DATA_URL, { headers: { 'Accept': 'application/json' } });
          if (r.ok) { DATA = await r.json(); $('pubUpdated').textContent = DATA.updated_at || ''; populateFilters(); render(); }
        } finally { btn.disabled = false; btn.innerHTML = '&#8635; Atualizar'; }
      });

      document.addEventListener('click', (ev) => {
        const k = ev.target.closest('[data-kst]');
        if (k) { $('pfStatus').value = k.getAttribute('data-kst'); render(); return; }
        const v = ev.target.closest('[data-view-item]');
        if (v) openDetail(v.getAttribute('data-view-item'));
      });

      populateFilters();
      render();
    })();
  </script>
</body>
</html>

