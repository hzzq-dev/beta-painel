(() => {
  const ROUTES = window.OPEC_GAM_ROUTES || {};
  const CSRF = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
  const $ = (id) => document.getElementById(id);

  const state = {
    gamReady: false,
    vehicles: [],
    pis: [],
    gamOrders: [],
    reports: [],
    current: makeEmptyReport(),
  };

  function makeEmptyReport() {
    const today = new Date();
    const start = new Date(today.getFullYear(), today.getMonth(), 1);
    const iso = (d) => d.toISOString().slice(0, 10);
    return {
      id: null,
      title: '',
      insertion_order_id: null,
      vehicle_id: null,
      pi_number: '',
      client_name: '',
      agency_name: '',
      campaign_name: '',
      gam_order_id: '',
      gam_order_name: '',
      gam_advertiser_name: '',
      start_date: iso(start),
      end_date: iso(today),
      contracted_impressions: 0,
      delivered_impressions: 0,
      total_clicks: 0,
      ctr: 0,
      viewable_impressions: 0,
      measurable_impressions: 0,
      viewability_rate: 0,
      delivery_percent: 0,
      status: 'draft',
      daily_breakdown: [],
      creative_breakdown: [],
      ad_unit_breakdown: [],
      device_breakdown: [],
      screenshots: [],
      notes: '',
      sent_to_emails: '',
      sent_at: '',
    };
  }

  function esc(v) {
    return String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  }

  function fmtInt(n) {
    return (Number(n) || 0).toLocaleString('pt-BR');
  }

  function fmtDec(n, digits = 2) {
    return (Number(n) || 0).toLocaleString('pt-BR', { minimumFractionDigits: digits, maximumFractionDigits: digits });
  }

  function fmtDateBr(iso) {
    if (!iso || !/^\d{4}-\d{2}-\d{2}/.test(iso)) return iso || '—';
    const [y, m, d] = iso.slice(0, 10).split('-');
    return `${d}/${m}/${y}`;
  }

  function toast(msg, type = 'info') {
    const el = document.createElement('div');
    el.className = `toast ${type}`;
    el.textContent = msg;
    $('toastBox').appendChild(el);
    setTimeout(() => el.remove(), 4200);
  }

  async function apiJson(url, method = 'GET', body = null) {
    const opts = {
      method,
      headers: {
        'Accept': 'application/json',
        'X-CSRF-TOKEN': CSRF,
      },
    };
    if (body !== null) {
      opts.headers['Content-Type'] = 'application/json';
      opts.body = JSON.stringify(body);
    }
    const resp = await fetch(url, opts);
    const data = await resp.json().catch(() => ({}));
    if (!resp.ok) {
      throw new Error(data.message || `Erro HTTP ${resp.status}`);
    }
    return data;
  }

  function switchMainView(view) {
    document.querySelectorAll('.gam-vtab').forEach((b) => b.classList.toggle('active', b.dataset.view === view));
    $('viewEditor').classList.toggle('hidden', view !== 'editor');
    $('viewHistorico').classList.toggle('hidden', view !== 'historico');
    if (view === 'historico') renderHistory();
  }

  function switchBreakdownTab(tab) {
    document.querySelectorAll('.subtab-btn').forEach((b) => b.classList.toggle('active', b.dataset.brk === tab));
    $('brkDaily').classList.toggle('hidden', tab !== 'daily');
    $('brkCreative').classList.toggle('hidden', tab !== 'creative');
    $('brkAdunit').classList.toggle('hidden', tab !== 'adunit');
    $('brkDevice').classList.toggle('hidden', tab !== 'device');
  }

  function syncFormFromCurrent() {
    const r = state.current;
    $('gamOrderIdManual').value = r.gam_order_id || '';
    $('gamOrderSelect').value = r.gam_order_id || '';
    $('gamPiSelect').value = r.insertion_order_id ? String(r.insertion_order_id) : '';
    $('gamStartDate').value = r.start_date || '';
    $('gamEndDate').value = r.end_date || '';
    $('gamContracted').value = r.contracted_impressions || '';
    $('gamTitle').value = r.title || '';
    $('gamClient').value = r.client_name || '';
    $('gamAgency').value = r.agency_name || '';
    $('gamCampaign').value = r.campaign_name || '';
    $('gamVehicle').value = r.vehicle_id ? String(r.vehicle_id) : '';
    $('gamPiNumber').value = r.pi_number || '';
    $('gamNotes').value = r.notes || '';

    const hasId = Boolean(r.id);
    $('btnBaixarPdf').classList.toggle('hidden', !hasId);
    $('btnAbrirEmail').classList.toggle('hidden', !hasId);
    if (typeof window.__opecSyncShareBtn === 'function') window.__opecSyncShareBtn(r);
    if (hasId) {
      $('btnBaixarPdf').href = `${ROUTES.pdfBase}/${r.id}/pdf`;
    }

    renderKpis();
    renderBreakdowns();
    renderScreenshots();
  }

  function collectFormIntoCurrent() {
    const r = state.current;
    r.gam_order_id = ($('gamOrderIdManual').value || '').trim();
    r.insertion_order_id = $('gamPiSelect').value ? Number($('gamPiSelect').value) : null;
    r.start_date = $('gamStartDate').value || '';
    r.end_date = $('gamEndDate').value || '';
    r.contracted_impressions = Math.max(0, parseInt($('gamContracted').value, 10) || 0);
    r.title = ($('gamTitle').value || '').trim() || r.campaign_name || (r.gam_order_name ? `Checking — ${r.gam_order_name}` : 'Relatório Ad Manager');
    r.client_name = ($('gamClient').value || '').trim();
    r.agency_name = ($('gamAgency').value || '').trim();
    r.campaign_name = ($('gamCampaign').value || '').trim();
    r.vehicle_id = $('gamVehicle').value ? Number($('gamVehicle').value) : null;
    r.pi_number = ($('gamPiNumber').value || '').trim();
    r.notes = $('gamNotes').value || '';

    const del = Number(r.delivered_impressions) || 0;
    const ctrc = Number(r.contracted_impressions) || 0;
    const clk = Number(r.total_clicks) || 0;
    r.ctr = del > 0 ? Number(((clk / del) * 100).toFixed(4)) : 0;
    r.delivery_percent = ctrc > 0 ? Number(((del / ctrc) * 100).toFixed(2)) : 0;
  }

  function renderKpis() {
    const r = state.current;
    const imp = Number(r.delivered_impressions) || 0;
    const ctrc = Number(r.contracted_impressions) || 0;
    const clk = Number(r.total_clicks) || 0;
    const ctr = imp > 0 ? (clk / imp) * 100 : 0;
    const deliv = ctrc > 0 ? (imp / ctrc) * 100 : 0;
    const vRate = Number(r.viewability_rate) || 0;

    $('kpiImp').textContent = fmtInt(imp);
    $('kpiImpSub').textContent = r.gam_order_id ? `Order GAM #${r.gam_order_id}` : 'Aguardando sincronização';

    $('kpiDelivery').textContent = ctrc > 0 ? `${fmtDec(deliv, 1)}%` : '—';
    $('kpiDeliverySub').textContent = ctrc > 0 ? `Meta: ${fmtInt(ctrc)} impressões` : 'Informe a meta contratada';
    $('kpiDeliveryBar').style.width = `${Math.min(100, Math.max(0, deliv))}%`;
    $('kpiDeliveryBar').style.background = deliv >= 100 ? '#10b981' : (deliv >= 70 ? '#2563eb' : '#f59e0b');

    $('kpiClicks').textContent = fmtInt(clk);
    $('kpiCtr').textContent = `${fmtDec(ctr, 2)}%`;
    $('kpiView').textContent = vRate > 0 ? `${fmtDec(vRate, 1)}%` : '—';
    $('kpiViewSub').textContent = (r.viewable_impressions > 0)
      ? `${fmtInt(r.viewable_impressions)} visíveis`
      : 'Active View (quando disponível)';
  }

  function renderDailyChart(daily) {
    const box = $('dailyChartBox');
    if (!daily || daily.length === 0) {
      box.innerHTML = '';
      return;
    }

    const w = Math.max(680, daily.length * 36);
    const h = 185;
    const padL = 52, padR = 16, padT = 18, padB = 34;
    const plotW = w - padL - padR;
    const plotH = h - padT - padB;
    const maxImp = Math.max(1, ...daily.map((d) => Number(d.impressions) || 0));
    const step = plotW / daily.length;
    const barW = Math.max(8, Math.min(34, step * 0.64));

    const shortNum = (v) => v >= 1e6 ? `${fmtDec(v / 1e6, 1)}M` : (v >= 1e3 ? `${fmtDec(v / 1e3, 1)}k` : String(v));

    let grid = '';
    for (let i = 0; i <= 3; i++) {
      const ratio = i / 3;
      const y = (padT + plotH - plotH * ratio).toFixed(1);
      grid += `<line x1="${padL}" y1="${y}" x2="${w - padR}" y2="${y}" stroke="#e2e8f0" stroke-width="1" />`;
      grid += `<text x="${padL - 8}" y="${Number(y) + 3}" text-anchor="end" font-size="10" fill="#64748b">${shortNum(Math.round(maxImp * ratio))}</text>`;
    }

    let bars = '';
    daily.forEach((row, idx) => {
      const imp = Number(row.impressions) || 0;
      const bh = Math.max(2, (imp / maxImp) * plotH);
      const x = (padL + idx * step + (step - barW) / 2).toFixed(1);
      const y = (padT + plotH - bh).toFixed(1);
      const lbl = /^\d{4}-\d{2}-\d{2}$/.test(row.date || '') ? `${row.date.slice(8, 10)}/${row.date.slice(5, 7)}` : (row.date || '');
      bars += `<g>
        <title>${fmtDateBr(row.date)}: ${fmtInt(imp)} impressões | ${fmtInt(row.clicks)} cliques (CTR ${fmtDec(row.ctr, 2)}%)</title>
        <rect x="${x}" y="${y}" width="${barW.toFixed(1)}" height="${bh.toFixed(1)}" rx="3" fill="#2563eb" />
        <text x="${(Number(x) + barW / 2).toFixed(1)}" y="${h - 12}" text-anchor="middle" font-size="9.5" fill="#475569">${esc(lbl)}</text>
      </g>`;
    });

    box.innerHTML = `<svg viewBox="0 0 ${w} ${h}" style="width:100%; min-width:560px; height:185px; display:block;">${grid}${bars}</svg>`;
  }

  function renderBreakdowns() {
    const r = state.current;
    const totImp = Math.max(1, Number(r.delivered_impressions) || 0);

    // Diário
    renderDailyChart(r.daily_breakdown || []);
    $('tbodyDaily').innerHTML = (r.daily_breakdown || []).map((d) => `
      <tr>
        <td><strong>${esc(fmtDateBr(d.date))}</strong></td>
        <td class="tr">${fmtInt(d.impressions)}</td>
        <td class="tr">${fmtInt(d.clicks)}</td>
        <td class="tr">${fmtDec(d.ctr, 2)}%</td>
        <td class="tr">${Number(d.viewability) > 0 ? `${fmtDec(d.viewability, 1)}%` : '—'}</td>
      </tr>
    `).join('') || '<tr><td colspan="5" class="tc" style="color:#64748b; padding:18px;">Nenhum dado diário carregado ainda.</td></tr>';

    // Criativos
    const creativeList = Array.isArray(r.creative_breakdown) ? r.creative_breakdown : [];
    window.__opecCreativeItems = creativeList;
    $('tbodyCreative').innerHTML = creativeList.map((c, idx) => {
      const share = ((Number(c.impressions) || 0) / totImp) * 100;
      const hasPreview = Boolean(c.image_url || c.preview_url || c.gam_url);
      const thumbHtml = c.image_url
        ? `<img src="${esc(c.image_url)}" alt="" loading="lazy" data-creative-preview="${idx}" style="width:68px; height:32px; object-fit:contain; border-radius:4px; border:1px solid #cbd5e1; background:#f8fafc; cursor:pointer; flex-shrink:0;" title="Clique para ampliar o criativo" />`
        : '';
      const nameHtml = hasPreview
        ? `<button type="button" data-creative-preview="${idx}" style="background:none; border:0; padding:0; margin:0; text-align:left; font:inherit; color:#0f172a; cursor:pointer; text-decoration:underline; text-decoration-color:#cbd5e1; text-underline-offset:3px;">${esc(c.name || '—')}</button>`
        : `<span>${esc(c.name || '—')}</span>`;
      const btnHtml = hasPreview
        ? `<button type="button" data-creative-preview="${idx}" style="margin-left:auto; flex-shrink:0; padding:3px 9px; font-size:11.5px; font-weight:600; color:#1d4ed8; background:#eff6ff; border:1px solid #bfdbfe; border-radius:6px; cursor:pointer;">Ver</button>`
        : '';
      return `
        <tr>
          <td><span class="badge badge-blue">${esc(c.size || '—')}</span></td>
          <td>
            <div style="display:flex; align-items:center; gap:10px;">
              ${thumbHtml}
              ${nameHtml}
              ${btnHtml}
            </div>
          </td>
          <td class="tr"><strong>${fmtInt(c.impressions)}</strong></td>
          <td class="tr">${fmtDec(share, 1)}%</td>
          <td class="tr">${fmtInt(c.clicks)}</td>
          <td class="tr">${fmtDec(c.ctr, 2)}%</td>
          <td class="tr">${Number(c.viewability) > 0 ? `${fmtDec(c.viewability, 1)}%` : '—'}</td>
        </tr>
      `;
    }).join('') || '<tr><td colspan="7" class="tc" style="color:#64748b; padding:18px;">Sem detalhamento de criativos.</td></tr>';

    // Blocos / Sites
    $('tbodyAdunit').innerHTML = (r.ad_unit_breakdown || []).map((u) => {
      const share = ((Number(u.impressions) || 0) / totImp) * 100;
      return `
        <tr>
          <td><strong>${esc(u.name || '—')}</strong></td>
          <td class="tr">${fmtInt(u.impressions)}</td>
          <td class="tr">${fmtDec(share, 1)}%</td>
          <td class="tr">${fmtInt(u.clicks)}</td>
          <td class="tr">${fmtDec(u.ctr, 2)}%</td>
          <td class="tr">${Number(u.viewability) > 0 ? `${fmtDec(u.viewability, 1)}%` : '—'}</td>
        </tr>
      `;
    }).join('') || '<tr><td colspan="6" class="tc" style="color:#64748b; padding:18px;">Sem detalhamento de blocos de anúncio.</td></tr>';

    // Dispositivos
    $('tbodyDevice').innerHTML = (r.device_breakdown || []).map((dev) => {
      const share = Math.min(100, ((Number(dev.impressions) || 0) / totImp) * 100);
      return `
        <tr>
          <td><strong>${esc(dev.name || '—')}</strong></td>
          <td>
            <span class="share-bar"><span class="share-fill" style="width:${share.toFixed(1)}%;"></span></span>
            <span style="font-size:11.5px; color:#475569; font-weight:700;">${fmtDec(share, 1)}%</span>
          </td>
          <td class="tr">${fmtInt(dev.impressions)}</td>
          <td class="tr">${fmtInt(dev.clicks)}</td>
          <td class="tr">${fmtDec(dev.ctr, 2)}%</td>
          <td class="tr">${Number(dev.viewability) > 0 ? `${fmtDec(dev.viewability, 1)}%` : '—'}</td>
        </tr>
      `;
    }).join('') || '<tr><td colspan="6" class="tc" style="color:#64748b; padding:18px;">Sem detalhamento por dispositivo.</td></tr>';
  }

  function renderScreenshots() {
    const shots = state.current.screenshots || [];
    const grid = $('gamShotsGrid');
    if (shots.length === 0) {
      grid.innerHTML = '<div style="grid-column:1/-1; font-size:12px; color:#64748b; padding:6px 2px;">Nenhum print anexado ainda.</div>';
      return;
    }

    grid.innerHTML = shots.map((s) => `
      <div class="shot-card" data-shot-id="${esc(s.id)}">
        <a href="${esc(s.url)}" target="_blank"><img src="${esc(s.url)}" alt="${esc(s.caption)}" /></a>
        <div class="shot-body">
          <input type="text" value="${esc(s.caption || '')}" placeholder="Legenda no PDF (ex.: Capa Desktop 970x250)" data-shot-cap="${esc(s.id)}" />
          <div style="display:flex; justify-content:space-between; align-items:center;">
            <a href="${esc(s.url)}" target="_blank" style="font-size:11px; color:#2563eb; text-decoration:none; font-weight:700;">Ver original</a>
            <button type="button" class="btn btn-danger btn-sm" data-shot-del="${esc(s.id)}">Remover</button>
          </div>
        </div>
      </div>
    `).join('');
  }

  function renderHistory() {
    const q = ($('histSearch').value || '').trim().toLowerCase();
    const list = state.reports.filter((r) => {
      if (!q) return true;
      return `${r.title} ${r.campaign_name} ${r.client_name} ${r.pi_number} ${r.gam_order_id}`.toLowerCase().includes(q);
    });

    $('gamCountBadge').textContent = String(state.reports.length);

    $('tbodyHist').innerHTML = list.map((r) => {
      const statusBadge = r.status === 'sent'
        ? `<span class="badge badge-green">Enviado${r.sent_at ? ' (' + esc(r.sent_at) + ')' : ''}</span>`
        : (r.status === 'ready' ? '<span class="badge badge-blue">Pronto</span>' : '<span class="badge badge-slate">Rascunho</span>');

      const delivBadge = r.contracted_impressions > 0
        ? `<span class="badge ${r.delivery_percent >= 100 ? 'badge-green' : 'badge-amber'}">${fmtDec(r.delivery_percent, 1)}%</span>`
        : '—';

      return `
        <tr>
          <td>
            <strong>${esc(r.title)}</strong>
            <div style="font-size:11px; color:#64748b;">${esc(r.campaign_name || '')}${r.gam_order_id ? ` &bull; GAM #${esc(r.gam_order_id)}` : ''}</div>
          </td>
          <td>
            <div>${esc(r.client_name || '—')}</div>
            ${r.pi_number ? `<div style="font-size:11px; color:#2563eb; font-weight:700;">PI ${esc(r.pi_number)}</div>` : ''}
          </td>
          <td style="white-space:nowrap;">${fmtDateBr(r.start_date)} a ${fmtDateBr(r.end_date)}</td>
          <td class="tr"><strong>${fmtInt(r.delivered_impressions)}</strong></td>
          <td class="tr">${delivBadge}</td>
          <td class="tr">${fmtDec(r.ctr, 2)}%</td>
          <td>${statusBadge}</td>
          <td class="tr" style="white-space:nowrap;">
            <button type="button" class="btn btn-dark btn-sm" data-open-rep="${r.id}">Abrir</button>
            <a href="${ROUTES.pdfBase}/${r.id}/pdf" target="_blank" class="btn btn-success btn-sm">PDF</a>
            <button type="button" class="btn btn-danger btn-sm" data-del-rep="${r.id}">Excluir</button>
          </td>
        </tr>
      `;
    }).join('') || '<tr><td colspan="8" class="tc" style="color:#64748b; padding:22px;">Nenhum relatório salvo encontrado.</td></tr>';
  }

  async function loadGamOrders() {
    const sel = $('gamOrderSelect');
    if (!state.gamReady) {
      sel.innerHTML = '<option value="">API do GAM não configurada no Admin</option>';
      return;
    }
    sel.innerHTML = '<option value="">Buscando pedidos no Google Ad Manager...</option>';
    try {
      const data = await apiJson(ROUTES.orders);
      state.gamOrders = data.orders || [];
      sel.innerHTML = '<option value="">— Selecione um Pedido (Order) do Ad Manager —</option>' +
        state.gamOrders.map((o) => {
          const st = o.status ? ` [${o.status}]` : '';
          return `<option value="${esc(o.id)}">#${esc(o.id)} — ${esc(o.name)}${esc(st)}</option>`;
        }).join('');
      if (state.current.gam_order_id) {
        sel.value = state.current.gam_order_id;
      }
    } catch (err) {
      sel.innerHTML = '<option value="">Erro ao carregar pedidos do GAM</option>';
      toast(err.message, 'err');
    }
  }

  async function saveCurrentReport(silent = false) {
    collectFormIntoCurrent();
    const btn = $('btnSalvarRelatorio');
    btn.disabled = true;
    btn.textContent = 'Salvando...';
    try {
      const data = await apiJson(ROUTES.save, 'POST', state.current);
      state.current = data.report;
      const idx = state.reports.findIndex((x) => Number(x.id) === Number(state.current.id));
      if (idx >= 0) state.reports[idx] = state.current;
      else state.reports.unshift(state.current);
      $('gamCountBadge').textContent = String(state.reports.length);
      syncFormFromCurrent();
      if (!silent) toast('Relatório salvo com sucesso!', 'ok');
      return state.current;
    } catch (err) {
      toast(err.message, 'err');
      throw err;
    } finally {
      btn.disabled = false;
      btn.textContent = 'Salvar Relatório';
    }
  }

  async function init() {
    try {
      const data = await apiJson(ROUTES.bootstrap);
      state.gamReady = Boolean(data.gam_ready);
      state.vehicles = data.vehicles || [];
      state.pis = data.pis || [];
      state.reports = data.reports || [];

      const badge = $('gamConnBadge');
      if (state.gamReady) {
        badge.className = 'gam-status-pill ok';
        badge.innerHTML = `<span class="gam-dot"></span> API Conectada: ${esc(data.gam_network?.name || 'Rede GAM')} (${esc(data.gam_network?.code || '')})`;
      } else {
        badge.className = 'gam-status-pill err';
        badge.innerHTML = '<span class="gam-dot"></span> API GAM inativa — configure em Admin → Google Ad Manager';
      }

      $('gamVehicle').innerHTML = '<option value="">— Rede Pampa (Padrão) —</option>' +
        state.vehicles.map((v) => `<option value="${v.id}">${esc(v.name)}</option>`).join('');

      $('gamPiSelect').innerHTML = '<option value="">— Sem vínculo com PI —</option>' +
        state.pis.map((p) => {
          const meta = p.contracted_impressions > 0 ? ` • ${fmtInt(p.contracted_impressions)} imp.` : '';
          return `<option value="${p.id}">PI ${esc(p.pi_number)} — ${esc(p.client_name || 'Sem cliente')}${p.campaign_name ? ' (' + esc(p.campaign_name) + ')' : ''}${meta}</option>`;
        }).join('');

      $('gamCountBadge').textContent = String(state.reports.length);
      syncFormFromCurrent();
      loadGamOrders();
    } catch (err) {
      toast(`Erro ao inicializar módulo: ${err.message}`, 'err');
    }
  }

  // Listeners
  document.querySelectorAll('.gam-vtab').forEach((btn) => {
    btn.addEventListener('click', () => switchMainView(btn.dataset.view));
  });

  document.querySelectorAll('.subtab-btn').forEach((btn) => {
    btn.addEventListener('click', () => switchBreakdownTab(btn.dataset.brk));
  });

  $('btnReloadOrders').addEventListener('click', loadGamOrders);

  $('gamOrderSelect').addEventListener('change', () => {
    const id = $('gamOrderSelect').value;
    $('gamOrderIdManual').value = id;
    const found = state.gamOrders.find((o) => String(o.id) === String(id));
    if (found) {
      state.current.gam_order_id = found.id;
      state.current.gam_order_name = found.name;
      if (!$('gamCampaign').value.trim()) $('gamCampaign').value = found.name;
      if (!$('gamTitle').value.trim()) $('gamTitle').value = `Checking Digital — ${found.name}`;
      if (found.start_date) $('gamStartDate').value = found.start_date;
      if (found.end_date) $('gamEndDate').value = found.end_date;
    }
  });

  $('gamPiSelect').addEventListener('change', () => {
    const piId = $('gamPiSelect').value;
    const found = state.pis.find((p) => String(p.id) === String(piId));
    if (!found) return;
    $('gamPiNumber').value = found.pi_number || '';
    if (found.client_name) $('gamClient').value = found.client_name;
    if (found.agency_name) $('gamAgency').value = found.agency_name;
    if (found.campaign_name) $('gamCampaign').value = found.campaign_name;
    if (found.vehicle_id) $('gamVehicle').value = String(found.vehicle_id);
    if (found.start_date) $('gamStartDate').value = found.start_date;
    if (found.end_date) $('gamEndDate').value = found.end_date;
    if (found.contracted_impressions > 0) $('gamContracted').value = found.contracted_impressions;
    if (!$('gamTitle').value.trim()) {
      $('gamTitle').value = `Checking Digital — ${found.campaign_name || found.client_name || 'PI ' + found.pi_number}`;
    }
    collectFormIntoCurrent();
    renderKpis();
    toast(`Dados da PI ${found.pi_number} aplicados.`, 'info');
  });

  $('gamContracted').addEventListener('input', () => {
    state.current.contracted_impressions = Math.max(0, parseInt($('gamContracted').value, 10) || 0);
    renderKpis();
  });

  $('btnPuxarGam').addEventListener('click', async () => {
    const orderId = ($('gamOrderIdManual').value || '').trim();
    const startDate = $('gamStartDate').value;
    const endDate = $('gamEndDate').value;

    if (!orderId) {
      toast('Selecione um Pedido do Google Ad Manager ou informe o Order ID.', 'err');
      return;
    }
    if (!startDate || !endDate) {
      toast('Informe a Data Início e a Data Fim.', 'err');
      return;
    }

    const btn = $('btnPuxarGam');
    btn.disabled = true;
    btn.textContent = 'Consultando API GAM...';

    try {
      const resp = await apiJson(ROUTES.fetch, 'POST', {
        gam_order_id: orderId,
        start_date: startDate,
        end_date: endDate,
      });

      const d = resp.data || {};
      const tot = d.totals || {};

      state.current.gam_order_id = orderId;
      state.current.start_date = startDate;
      state.current.end_date = endDate;
      state.current.delivered_impressions = Number(tot.impressions) || 0;
      state.current.total_clicks = Number(tot.clicks) || 0;
      state.current.ctr = Number(tot.ctr) || 0;
      state.current.viewable_impressions = Number(tot.viewable_impressions) || 0;
      state.current.measurable_impressions = Number(tot.measurable_impressions) || 0;
      state.current.viewability_rate = Number(tot.viewability_rate) || 0;
      state.current.daily_breakdown = d.daily_breakdown || [];
      state.current.creative_breakdown = d.creative_breakdown || [];
      state.current.ad_unit_breakdown = d.ad_unit_breakdown || [];
      state.current.device_breakdown = d.device_breakdown || [];

      collectFormIntoCurrent();
      renderKpis();
      renderBreakdowns();
      toast(`Entregas carregadas: ${fmtInt(state.current.delivered_impressions)} impressões e ${fmtInt(state.current.total_clicks)} cliques.`, 'ok');
    } catch (err) {
      toast(err.message, 'err');
    } finally {
      btn.disabled = false;
      btn.textContent = 'Puxar Entregas da API GAM';
    }
  });

  $('btnSalvarRelatorio').addEventListener('click', () => saveCurrentReport(false));

  $('btnNovoRelatorio').addEventListener('click', () => {
    state.current = makeEmptyReport();
    syncFormFromCurrent();
    toast('Novo relatório iniciado.', 'info');
  });

  // Upload de prints
  $('gamShotsInput').addEventListener('change', async (e) => {
    const files = Array.from(e.target.files || []);
    if (files.length === 0) return;

    try {
      if (!state.current.id) {
        await saveCurrentReport(true);
      }

      const fd = new FormData();
      files.forEach((f) => fd.append('files[]', f));

      const resp = await fetch(`${ROUTES.baseReport}/${state.current.id}/screenshots`, {
        method: 'POST',
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
        body: fd,
      });
      const data = await resp.json().catch(() => ({}));
      if (!resp.ok) throw new Error(data.message || `Erro HTTP ${resp.status}`);

      state.current = data.report;
      const idx = state.reports.findIndex((x) => Number(x.id) === Number(state.current.id));
      if (idx >= 0) state.reports[idx] = state.current;
      renderScreenshots();
      toast(`${files.length} print(s) anexado(s) ao checking.`, 'ok');
    } catch (err) {
      toast(err.message, 'err');
    } finally {
      e.target.value = '';
    }
  });

  $('gamShotsGrid').addEventListener('change', async (e) => {
    const input = e.target.closest('[data-shot-cap]');
    if (!input || !state.current.id) return;
    const shotId = input.dataset.shotCap;
    try {
      await apiJson(`${ROUTES.baseReport}/${state.current.id}/screenshots/${encodeURIComponent(shotId)}`, 'PATCH', {
        caption: input.value,
      });
      const shot = (state.current.screenshots || []).find((s) => s.id === shotId);
      if (shot) shot.caption = input.value;
      toast('Legenda atualizada.', 'info');
    } catch (err) {
      toast(err.message, 'err');
    }
  });

  $('gamShotsGrid').addEventListener('click', async (e) => {
    const btn = e.target.closest('[data-shot-del]');
    if (!btn || !state.current.id) return;
    if (!confirm('Remover este print do relatório?')) return;
    const shotId = btn.dataset.shotDel;
    try {
      const data = await apiJson(`${ROUTES.baseReport}/${state.current.id}/screenshots/${encodeURIComponent(shotId)}`, 'DELETE');
      state.current = data.report;
      renderScreenshots();
      toast('Print removido.', 'info');
    } catch (err) {
      toast(err.message, 'err');
    }
  });

  // Histórico
  $('histSearch').addEventListener('input', renderHistory);

  $('tbodyHist').addEventListener('click', async (e) => {
    const openBtn = e.target.closest('[data-open-rep]');
    const delBtn = e.target.closest('[data-del-rep]');
    if (openBtn) {
      const found = state.reports.find((r) => String(r.id) === String(openBtn.dataset.openRep));
      if (found) {
        state.current = JSON.parse(JSON.stringify(found));
        syncFormFromCurrent();
        switchMainView('editor');
      }
    }
    if (delBtn) {
      const id = delBtn.dataset.delRep;
      if (!confirm('Excluir este relatório salvo?')) return;
      try {
        await apiJson(`${ROUTES.baseReport}/${id}`, 'DELETE');
        state.reports = state.reports.filter((r) => String(r.id) !== String(id));
        if (String(state.current.id) === String(id)) {
          state.current = makeEmptyReport();
          syncFormFromCurrent();
        }
        renderHistory();
        toast('Relatório excluído.', 'info');
      } catch (err) {
        toast(err.message, 'err');
      }
    }
  });

  // Modal de E-mail
  function openEmailModal() {
    if (!state.current.id) {
      toast('Salve o relatório antes de enviar por e-mail.', 'err');
      return;
    }
    const piObj = state.pis.find((p) => Number(p.id) === Number(state.current.insertion_order_id));
    $('emailTo').value = state.current.sent_to_emails || (piObj?.suggested_email || '');
    $('emailSubject').value = `Relatório de Entrega Digital — ${state.current.campaign_name || state.current.title}`;
    $('emailMsg').value = '';
    $('modalEmail').classList.remove('hidden');
  }

  $('btnAbrirEmail').addEventListener('click', openEmailModal);
  $('btnFecharEmail').addEventListener('click', () => $('modalEmail').classList.add('hidden'));
  $('btnCancelarEmail').addEventListener('click', () => $('modalEmail').classList.add('hidden'));

  $('btnConfirmarEmail').addEventListener('click', async () => {
    const recipients = ($('emailTo').value || '').trim();
    if (!recipients) {
      toast('Informe pelo menos um destinatário.', 'err');
      return;
    }
    const btn = $('btnConfirmarEmail');
    btn.disabled = true;
    btn.textContent = 'Enviando PDF...';
    try {
      const data = await apiJson(`${ROUTES.baseReport}/${state.current.id}/email`, 'POST', {
        recipients,
        subject: $('emailSubject').value,
        message: $('emailMsg').value,
      });
      state.current = data.report;
      const idx = state.reports.findIndex((x) => Number(x.id) === Number(state.current.id));
      if (idx >= 0) state.reports[idx] = state.current;
      $('modalEmail').classList.add('hidden');
      toast(`Relatório enviado para: ${(data.recipients || []).join(', ')}`, 'ok');
    } catch (err) {
      toast(err.message, 'err');
    } finally {
      btn.disabled = false;
      btn.textContent = 'Enviar E-mail com PDF';
    }
  });

  init();
})();

/* opec-creative-preview-modal */
(function () {
  if (window.__opecCreativeModalBound) return;
  window.__opecCreativeModalBound = true;

  const escH = (v) => String(v ?? '').replace(/[&<>"']/g, (m) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
  const safeUrl = (u) => /^https?:\/\//i.test(String(u || '').trim()) ? String(u).trim() : '';

  function closeModal() {
    const el = document.getElementById('opecCreativePreviewModal');
    if (el) el.remove();
  }

  function renderStage(mode, c, imgUrl, prevUrl) {
    const stage = document.getElementById('opecCreativeModalStage');
    if (!stage) return;
    if (mode === 'image' && imgUrl) {
      stage.innerHTML = `<img src="${escH(imgUrl)}" alt="${escH(c.name || 'Criativo')}" style="display:block; max-width:100%; max-height:62vh; margin:0 auto; border-radius:8px; border:1px solid #e2e8f0; background:#ffffff; object-fit:contain;" />`;
      return;
    }
    if (prevUrl) {
      const mSize = String(c.size || '').match(/^(\d+)\s*x\s*(\d+)/i);
      const w = Number(c.width) || (mSize ? Number(mSize[1]) : 728);
      const h = Number(c.height) || (mSize ? Number(mSize[2]) : 250);
      stage.innerHTML = `
        <div style="overflow:auto; max-width:100%; text-align:center;">
          <iframe src="${escH(prevUrl)}" width="${w}" height="${h}" style="max-width:100%; border:1px solid #e2e8f0; border-radius:8px; background:#ffffff;" sandbox="allow-scripts allow-same-origin allow-popups"></iframe>
        </div>
      `;
      return;
    }
    stage.innerHTML = `<div style="padding:28px; text-align:center; color:#64748b; font-size:13px;">Prévia visual indisponível para este formato. Use o botão "Abrir no GAM" abaixo.</div>`;
  }

  function openModal(idx) {
    const list = Array.isArray(window.__opecCreativeItems) ? window.__opecCreativeItems : [];
    const c = list[idx];
    if (!c) return;

    closeModal();

    const imgUrl = safeUrl(c.image_url);
    const prevUrl = safeUrl(c.preview_url);
    const destUrl = safeUrl(c.destination_url);
    const gamUrl = safeUrl(c.gam_url);
    const defaultMode = imgUrl ? 'image' : 'iframe';

    const toggleHtml = imgUrl && prevUrl
      ? `
        <div style="display:inline-flex; gap:6px; margin-bottom:12px;">
          <button type="button" data-cp-mode="image" style="padding:5px 10px; font-size:12px; font-weight:600; border-radius:6px; border:1px solid #1d4ed8; background:#1d4ed8; color:#ffffff; cursor:pointer;">Imagem</button>
          <button type="button" data-cp-mode="iframe" style="padding:5px 10px; font-size:12px; font-weight:600; border-radius:6px; border:1px solid #cbd5e1; background:#ffffff; color:#334155; cursor:pointer;">Prévia GAM (Interativa)</button>
        </div>
      `
      : '';

    const links = [];
    if (destUrl) {
      links.push(`<a href="${escH(destUrl)}" target="_blank" rel="noopener noreferrer" style="padding:6px 12px; font-size:12px; font-weight:600; color:#0f172a; background:#ffffff; border:1px solid #cbd5e1; border-radius:7px; text-decoration:none;">URL de destino &#8599;</a>`);
    }
    if (prevUrl) {
      links.push(`<a href="${escH(prevUrl)}" target="_blank" rel="noopener noreferrer" style="padding:6px 12px; font-size:12px; font-weight:600; color:#1d4ed8; background:#eff6ff; border:1px solid #bfdbfe; border-radius:7px; text-decoration:none;">Abrir prévia em nova aba &#8599;</a>`);
    }
    if (gamUrl) {
      links.push(`<a href="${escH(gamUrl)}" target="_blank" rel="noopener noreferrer" style="padding:6px 12px; font-size:12px; font-weight:600; color:#334155; background:#f8fafc; border:1px solid #cbd5e1; border-radius:7px; text-decoration:none;">Abrir no GAM &#8599;</a>`);
    }

    const overlay = document.createElement('div');
    overlay.id = 'opecCreativePreviewModal';
    overlay.style.cssText = 'position:fixed; inset:0; z-index:99999; background:rgba(15,23,42,0.68); display:flex; align-items:center; justify-content:center; padding:20px; box-sizing:border-box;';
    overlay.innerHTML = `
      <div style="width:100%; max-width:1040px; max-height:92vh; overflow:auto; background:#ffffff; border-radius:14px; box-shadow:0 24px 60px rgba(15,23,42,0.32); display:flex; flex-direction:column;">
        <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:12px; padding:16px 20px; border-bottom:1px solid #e2e8f0;">
          <div>
            <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
              <span style="display:inline-block; padding:2px 8px; border-radius:999px; background:#dbeafe; color:#1d4ed8; font-size:11.5px; font-weight:700;">${escH(c.size || '—')}</span>
              <h3 style="margin:0; font-size:15px; font-weight:700; color:#0f172a;">${escH(c.name || 'Criativo')}</h3>
            </div>
            <div style="margin-top:4px; font-size:12px; color:#64748b;">
              Impressões: <strong>${Number(c.impressions || 0).toLocaleString('pt-BR')}</strong> &bull;
              Cliques: <strong>${Number(c.clicks || 0).toLocaleString('pt-BR')}</strong> &bull;
              CTR: <strong>${Number(c.ctr || 0).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}%</strong>
              ${c.creative_id ? ` &bull; ID GAM: <span style="font-family:monospace;">${escH(c.creative_id)}</span>` : ''}
            </div>
          </div>
          <button type="button" data-cp-close="1" style="border:1px solid #cbd5e1; background:#ffffff; color:#334155; border-radius:8px; padding:6px 11px; font-size:12.5px; font-weight:600; cursor:pointer;">Fechar</button>
        </div>
        <div style="padding:18px 20px; background:#f8fafc; text-align:center;">
          ${toggleHtml}
          <div id="opecCreativeModalStage"></div>
        </div>
        <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px; padding:12px 20px; border-top:1px solid #e2e8f0; background:#ffffff;">
          <div style="display:flex; flex-wrap:wrap; gap:8px;">${links.join('')}</div>
          <button type="button" data-cp-close="1" style="border:0; background:#0f172a; color:#ffffff; border-radius:7px; padding:7px 14px; font-size:12.5px; font-weight:600; cursor:pointer;">Fechar</button>
        </div>
      </div>
    `;

    overlay.addEventListener('click', (ev) => {
      if (ev.target === overlay || ev.target.closest('[data-cp-close]')) {
        closeModal();
        return;
      }
      const modeBtn = ev.target.closest('[data-cp-mode]');
      if (modeBtn) {
        const mode = modeBtn.getAttribute('data-cp-mode');
        overlay.querySelectorAll('[data-cp-mode]').forEach((b) => {
          const active = b.getAttribute('data-cp-mode') === mode;
          b.style.background = active ? '#1d4ed8' : '#ffffff';
          b.style.color = active ? '#ffffff' : '#334155';
          b.style.borderColor = active ? '#1d4ed8' : '#cbd5e1';
        });
        renderStage(mode, c, imgUrl, prevUrl);
      }
    });

    document.body.appendChild(overlay);
    renderStage(defaultMode, c, imgUrl, prevUrl);
  }

  document.addEventListener('click', (ev) => {
    const trigger = ev.target.closest('[data-creative-preview]');
    if (!trigger) return;
    ev.preventDefault();
    const idx = Number(trigger.getAttribute('data-creative-preview'));
    if (!Number.isNaN(idx)) openModal(idx);
  });

  document.addEventListener('keydown', (ev) => {
    if (ev.key === 'Escape') closeModal();
  });
})();
/* /opec-creative-preview-modal */

/* opec-public-share-modal */
(function () {
  window.__opecShareReport = null;

  const escH = (v) => String(v ?? '').replace(/[&<>"']/g, (m) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));

  window.__opecSyncShareBtn = function (r) {
    window.__opecShareReport = r || null;
    const btn = document.getElementById('btnLinkCliente');
    if (!btn) return;
    const hasId = Boolean(r && r.id);
    btn.classList.toggle('hidden', !hasId);
    if (!hasId) return;

    if (r.share_enabled && r.share_url) {
      btn.textContent = 'Link do Cliente (Ativo)';
      btn.style.borderColor = '#10b981';
      btn.style.color = '#047857';
      btn.style.background = '#ecfdf5';
    } else {
      btn.textContent = 'Link do Cliente';
      btn.style.borderColor = '';
      btn.style.color = '';
      btn.style.background = '';
    }
  };

  function closeShareModal() {
    const el = document.getElementById('opecShareLinkModal');
    if (el) el.remove();
  }

  async function callShareAction(action) {
    const r = window.__opecShareReport;
    const btn = document.getElementById('btnLinkCliente');
    if (!r || !r.id || !btn) return;

    const tpl = btn.getAttribute('data-share-tpl') || '/api/portal/opec/gam/reports/__ID__/share';
    const url = tpl.replace('__ID__', String(r.id));
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const statusEl = document.getElementById('opecShareStatusMsg');
    if (statusEl) statusEl.textContent = 'Salvando...';

    try {
      const resp = await fetch(url, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': csrf,
        },
        body: JSON.stringify({ action }),
      });
      const data = await resp.json();
      if (!resp.ok || !data.report) {
        throw new Error(data.message || 'Não foi possível atualizar o link.');
      }
      // Atualiza também o objeto original em memória
      Object.assign(r, {
        share_enabled: data.report.share_enabled,
        share_token: data.report.share_token,
        share_url: data.report.share_url,
        share_views: data.report.share_views,
        share_last_viewed_at: data.report.share_last_viewed_at,
      });
      window.__opecSyncShareBtn(r);
      openShareModal();
    } catch (err) {
      if (statusEl) statusEl.textContent = err.message || 'Erro ao atualizar o link.';
    }
  }

  function openShareModal() {
    const r = window.__opecShareReport;
    if (!r || !r.id) return;
    closeShareModal();

    const active = Boolean(r.share_enabled && r.share_url);
    const views = Number(r.share_views || 0);
    const lastView = r.share_last_viewed_at ? ` • Último acesso: ${escH(r.share_last_viewed_at)}` : '';

    const overlay = document.createElement('div');
    overlay.id = 'opecShareLinkModal';
    overlay.style.cssText = 'position:fixed; inset:0; z-index:99999; background:rgba(15,23,42,0.65); display:flex; align-items:center; justify-content:center; padding:18px; box-sizing:border-box;';
    overlay.innerHTML = `
      <div style="width:100%; max-width:580px; background:#ffffff; border-radius:14px; box-shadow:0 24px 60px rgba(15,23,42,0.3); overflow:hidden;">
        <div style="display:flex; align-items:center; justify-content:space-between; padding:16px 20px; border-bottom:1px solid #e2e8f0;">
          <div>
            <h3 style="margin:0; font-size:15.5px; font-weight:800; color:#0f172a;">Link Interativo do Cliente</h3>
            <div style="font-size:12px; color:#64748b; margin-top:2px;">Acesso sem login com KPIs, gráfico diário, criativos e download de PDF.</div>
          </div>
          <button type="button" data-sh-close="1" style="border:1px solid #cbd5e1; background:#fff; color:#334155; border-radius:8px; padding:5px 10px; font-size:12px; font-weight:700; cursor:pointer;">Fechar</button>
        </div>

        <div style="padding:18px 20px; display:flex; flex-direction:column; gap:14px;">
          <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:8px; padding:10px 12px; border-radius:10px; background:${active ? '#ecfdf5' : '#f8fafc'}; border:1px solid ${active ? '#a7f3d0' : '#e2e8f0'};">
            <div>
              <span style="font-size:12.5px; font-weight:800; color:${active ? '#065f46' : '#475569'};">
                ${active ? '● Link público ATIVO' : '○ Link público desativado'}
              </span>
              <div style="font-size:11.5px; color:#64748b; margin-top:2px;">
                Visualizações do cliente: <strong>${views}</strong>${lastView}
              </div>
            </div>
            ${active
              ? `<button type="button" data-sh-act="disable" style="padding:6px 12px; font-size:12px; font-weight:700; color:#b91c1c; background:#fef2f2; border:1px solid #fecaca; border-radius:8px; cursor:pointer;">Desativar Link</button>`
              : `<button type="button" data-sh-act="enable" style="padding:7px 14px; font-size:12.5px; font-weight:700; color:#fff; background:#059669; border:0; border-radius:8px; cursor:pointer;">Ativar e Gerar Link</button>`
            }
          </div>

          ${active ? `
            <div>
              <label style="display:block; font-size:11.5px; font-weight:700; color:#475569; margin-bottom:5px;">URL para enviar ao cliente / agência:</label>
              <div style="display:flex; gap:8px;">
                <input id="opecShareUrlInput" type="text" readonly value="${escH(r.share_url)}" style="flex:1; padding:8px 10px; font-size:12.5px; font-family:monospace; color:#0f172a; background:#f8fafc; border:1px solid #cbd5e1; border-radius:8px;" />
                <button type="button" id="btnCopyShareUrl" style="padding:8px 14px; font-size:12.5px; font-weight:700; color:#fff; background:#2563eb; border:0; border-radius:8px; cursor:pointer; white-space:nowrap;">Copiar</button>
              </div>
            </div>

            <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:8px;">
              <a href="${escH(r.share_url)}" target="_blank" rel="noopener noreferrer" style="padding:7px 12px; font-size:12px; font-weight:700; color:#1d4ed8; background:#eff6ff; border:1px solid #bfdbfe; border-radius:8px; text-decoration:none;">Abrir prévia do cliente &#8599;</a>
              <button type="button" data-sh-act="regenerate" style="padding:7px 12px; font-size:12px; font-weight:600; color:#475569; background:#ffffff; border:1px solid #cbd5e1; border-radius:8px; cursor:pointer;">Regerar token (invalida link anterior)</button>
            </div>
          ` : `
            <div style="font-size:12.5px; color:#64748b;">
              Clique em <strong>Ativar e Gerar Link</strong> para criar uma URL exclusiva deste relatório. Você pode desativar ou trocar o link a qualquer momento.
            </div>
          `}

          <div id="opecShareStatusMsg" style="font-size:12px; color:#2563eb; min-height:16px;"></div>
        </div>
      </div>
    `;

    overlay.addEventListener('click', (ev) => {
      if (ev.target === overlay || ev.target.closest('[data-sh-close]')) {
        closeShareModal();
        return;
      }
      const actBtn = ev.target.closest('[data-sh-act]');
      if (actBtn) {
        const act = actBtn.getAttribute('data-sh-act');
        if (act === 'regenerate' && !confirm('Gerar um novo link? O endereço antigo deixará de funcionar imediatamente.')) {
          return;
        }
        callShareAction(act);
        return;
      }
      if (ev.target.closest('#btnCopyShareUrl')) {
        const inp = document.getElementById('opecShareUrlInput');
        if (inp) {
          inp.select();
          navigator.clipboard?.writeText(inp.value).catch(() => document.execCommand('copy'));
          const b = document.getElementById('btnCopyShareUrl');
          if (b) { b.textContent = 'Copiado!'; setTimeout(() => { b.textContent = 'Copiar'; }, 1800); }
        }
      }
    });

    document.body.appendChild(overlay);
  }

  if (!window.__opecShareModalBound) {
    window.__opecShareModalBound = true;
    document.addEventListener('click', (ev) => {
      if (ev.target.closest('#btnLinkCliente')) {
        ev.preventDefault();
        openShareModal();
      }
    });
    document.addEventListener('keydown', (ev) => {
      if (ev.key === 'Escape') closeShareModal();
    });
  }
})();
/* /opec-public-share-modal */
