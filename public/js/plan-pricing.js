(() => {
  const $ = (id) => document.getElementById(id);
  const CFG = window.PRC_CFG || {};
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

  const state = {
    vehicles: [], priceTables: [], entryTypes: {}, defaultConversions: [],
    clients: [], agencies: [], executives: [], plans: [],
    currentUserId: null, plan: null, dirty: false,
  };

  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const brl = (v) => (Number(v) || 0).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
  const roundTo = (v, d) => { const f = Math.pow(10, d); return Math.round((Number(v) + Number.EPSILON) * f) / f; };

  function toast(msg, kind = 'ok') {
    const el = $('prcToast');
    el.textContent = msg;
    el.className = 'prc-toast ' + (kind === 'err' ? 'is-err' : 'is-ok');
    el.style.display = 'block';
    clearTimeout(toast._t);
    toast._t = setTimeout(() => { el.style.display = 'none'; }, 3400);
  }

  function emptyPlan() {
    return {
      id: null, title: '', client_id: '', client_name: '', agency_id: '', agency_name: '',
      executive_id: state.currentUserId || '', billing_mode: 'direct', period_label: '',
      valid_until: '', payment_terms: '', global_discount_percent: 0,
      agency_commission_percent: 0, round_totals: false, notes: '', items: [],
    };
  }

  function setDirty(flag) {
    state.dirty = flag;
    const b = $('planDirtyBadge');
    if (!b) return;
    b.textContent = flag ? 'Alterações não salvas' : (state.plan?.id ? `Salvo #${state.plan.id}` : 'Rascunho');
    b.className = 'prc-badge ' + (flag ? 'prc-b-amber' : 'prc-b-blue');
  }

  function getConversions(it) {
    const pt = state.priceTables.find((t) => Number(t.id) === Number(it.price_table_id))
      || state.priceTables.find((t) => Number(t.vehicle_id) === Number(it.vehicle_id));
    return (pt && Array.isArray(pt.conversions) && pt.conversions.length) ? pt.conversions : (state.defaultConversions || []);
  }

  function calcItem(it, roundTotals) {
    const dec = roundTotals ? 0 : 2;
    const base = Math.max(0, Number(it.base_price) || 0);
    const mult = Math.max(0.01, Number(it.multiplier) || 1);
    const qty = Math.max(0, Number(it.quantity) || 0);
    const disc = Math.min(100, Math.max(0, Number(it.item_discount_percent) || 0));
    const unit = roundTo(base * mult, 2);
    const gross = it.billing_type === 'cpm' ? roundTo((unit * qty) / 1000, 2) : roundTo(unit * qty, 2);
    const after = roundTo(gross * (1 - disc / 100), dec);
    return { unit, gross, after };
  }

  function refreshSummary() {
    const p = state.plan;
    const round = Boolean(p.round_totals);
    const dec = round ? 0 : 2;
    const gDisc = Math.min(100, Math.max(0, Number(p.global_discount_percent) || 0));
    const comm = Math.min(100, Math.max(0, Number(p.agency_commission_percent) || 0));

    let subTab = 0; let subAfter = 0;
    const orig = { table: { c: 0, g: 0, a: 0 }, custom: { c: 0, g: 0, a: 0 } };
    const byVeh = {};

    p.items.forEach((it, idx) => {
      const r = calcItem(it, round);
      subTab += r.gross; subAfter += r.after;
      const o = it.source === 'custom' ? orig.custom : orig.table;
      o.c++; o.g += r.gross; o.a += r.after;

      const vn = (it.vehicle_name || '').trim() || 'Não informado';
      if (!byVeh[vn]) byVeh[vn] = { c: 0, a: 0 };
      byVeh[vn].c++; byVeh[vn].a += r.after;

      const uEl = document.querySelector(`[data-out-unit="${idx}"]`);
      const gEl = document.querySelector(`[data-out-gross="${idx}"]`);
      const aEl = document.querySelector(`[data-out-after="${idx}"]`);
      if (uEl) uEl.textContent = brl(r.unit);
      if (gEl) gEl.textContent = brl(r.gross);
      if (aEl) aEl.textContent = brl(r.after);
      const hEl = document.querySelector(`[data-head-sum="${idx}"]`);
      if (hEl) {
        const vn = (it.vehicle_name || '').trim();
        const nm = (it.name || '').trim() || 'Item sem nome';
        const qLbl = it.billing_type === 'cpm' ? `${Number(it.quantity) || 0} imp.` : `${Number(it.quantity) || 0}x`;
        hEl.innerHTML = `${vn ? `<strong>${esc(vn)}</strong> · ` : ''}${esc(nm)} <span style="color:#64748b;">(${esc(qLbl)})</span> · <strong style="color:#15803d;">${brl(r.after)}</strong>`;
      }
    });

    subTab = roundTo(subTab, 2);
    subAfter = roundTo(subAfter, dec);
    const dItem = roundTo(subTab - subAfter, 2);
    const dGlobal = roundTo(subAfter * (gDisc / 100), dec);
    const grossFinal = roundTo(subAfter - dGlobal, dec);
    const commVal = roundTo(grossFinal * (comm / 100), dec);
    const netVal = roundTo(grossFinal - commVal, dec);

    $('itemsCount').textContent = String(p.items.length);
    $('kpiTable').textContent = brl(subTab);
    $('kpiDiscItem').textContent = brl(dItem);
    $('kpiDiscGlobal').textContent = brl(dGlobal);
    $('kpiGross').textContent = brl(grossFinal);
    $('kpiComm').textContent = brl(commVal);
    $('kpiNet').textContent = brl(netVal);

    $('tblOrigin').innerHTML = `
      <tr><td><span class="prc-badge prc-b-blue">Tabela</span></td><td>${orig.table.c}</td><td>${brl(orig.table.g)}</td><td>${brl(orig.table.a)}</td></tr>
      <tr><td><span class="prc-badge prc-b-amber">Fora da Tabela</span></td><td>${orig.custom.c}</td><td>${brl(orig.custom.g)}</td><td>${brl(orig.custom.a)}</td></tr>`;

    const vehKeys = Object.keys(byVeh).sort();
    $('tblVehicle').innerHTML = vehKeys.length === 0
      ? '<tr><td colspan="4" style="color:#64748b;">Sem itens no plano.</td></tr>'
      : vehKeys.map((k) => {
          const share = subAfter > 0 ? ((byVeh[k].a / subAfter) * 100).toFixed(1).replace('.', ',') + '%' : '0,0%';
          return `<tr><td>${esc(k)}</td><td>${byVeh[k].c}</td><td>${brl(byVeh[k].a)}</td><td>${share}</td></tr>`;
        }).join('');
  }

  function populateSelectors() {
    $('filterVehicle').innerHTML = '<option value="">Todos</option>' + state.vehicles.map((v) => `<option value="${v.id}">${esc(v.name)}</option>`).join('');
    $('filterPriceTable').innerHTML = '<option value="">Todas</option>' + state.priceTables.map((t) => `<option value="${t.id}">${esc(t.title)}</option>`).join('');
    $('dlVehicles').innerHTML = state.vehicles.map((v) => `<option value="${esc(v.name)}"></option>`).join('');
    $('pClientId').innerHTML = '<option value="">— Prospect / digitar ao lado —</option>' + state.clients.map((c) => `<option value="${c.id}">${esc(c.trade_name || c.name)}</option>`).join('');
    $('pAgencyId').innerHTML = '<option value="">— Selecione —</option>' + state.agencies.map((a) => `<option value="${a.id}">${esc(a.name)}</option>`).join('');
    $('pExecutive').innerHTML = state.executives.map((u) => `<option value="${u.id}">${esc(u.name)}</option>`).join('');
    renderSavedPlans();
  }

  function renderSavedPlans() {
    $('savedCount').textContent = String(state.plans.length);
    $('selSavedPlan').innerHTML = '<option value="">+ Novo Plano de Precificação</option>' + state.plans.map((pl) =>
      `<option value="${pl.id}" ${Number(state.plan?.id) === Number(pl.id) ? 'selected' : ''}>#${pl.id} — ${esc(pl.title)} (${brl(pl.total_gross)})</option>`
    ).join('');

    $('savedList').innerHTML = state.plans.length === 0
      ? '<div style="font-size:12.5px;color:#64748b;">Nenhum plano salvo ainda.</div>'
      : state.plans.map((pl) => `
        <div class="prc-entry">
          <div style="font-size:13px;font-weight:800;">${esc(pl.title)}</div>
          <div style="font-size:11.5px;color:#475569;">${esc(pl.client?.trade_name || pl.client?.name || pl.client_name || 'Sem cliente')} • Bruto: <strong>${brl(pl.total_gross)}</strong></div>
          <div style="display:flex;gap:6px;">
            <button type="button" class="prc-btn prc-btn-sm prc-btn-blue" data-open-plan="${pl.id}">Abrir</button>
            <a class="prc-btn prc-btn-sm prc-btn-green" href="${CFG.excelBaseUrl}/${pl.id}/excel">Excel</a>
            <button type="button" class="prc-btn prc-btn-sm prc-btn-red" data-del-plan="${pl.id}">Excluir</button>
          </div>
        </div>`).join('');
  }

  function renderCatalog() {
    const vFilter = $('filterVehicle').value;
    const ptFilter = $('filterPriceTable').value;
    const q = ($('filterSearch').value || '').toLowerCase().trim();
    const out = [];

    state.priceTables.forEach((pt) => {
      if (ptFilter && String(pt.id) !== ptFilter) return;
      (pt.entries || []).forEach((e) => {
        const effV = e.vehicle_id || pt.vehicle_id;
        if (vFilter && String(effV) !== vFilter) return;
        const vName = e.vehicle?.name || pt.vehicle?.name || '';
        const hay = `${vName} ${pt.title} ${e.name} ${e.format_label || ''} ${e.time_slot || ''} ${e.observations || ''}`.toLowerCase();
        if (q && !hay.includes(q)) return;
        out.push({ pt, e, vName });
      });
    });

    const el = $('catalogList');
    if (!out.length) {
      el.innerHTML = '<div style="font-size:12.5px;color:#64748b;">Nenhum item encontrado para o filtro.</div>';
      return;
    }

    el.innerHTML = out.slice(0, 120).map(({ pt, e, vName }) => {
      const n = state.plan.items.filter((x) => Number(x.price_table_entry_id) === Number(e.id)).length;
      return `
        <div class="prc-entry">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;">
            <span class="prc-badge prc-b-gray">${esc(vName || 'Veículo')}</span>
            <span style="font-size:11px;color:#64748b;">${esc(state.entryTypes[e.entry_type] || e.entry_type)}</span>
          </div>
          <div style="font-size:12.5px;font-weight:800;line-height:1.3;">${esc(e.name)}</div>
          <div style="font-size:11px;color:#475569;">${esc([e.format_label, e.time_slot].filter(Boolean).join(' • '))}</div>
          <div style="display:flex;justify-content:space-between;align-items:center;margin-top:2px;">
            <strong style="font-size:13px;color:#0f172a;">${brl(e.base_price)}</strong>
            <button type="button" class="prc-btn prc-btn-sm prc-btn-blue" data-add-pt="${pt.id}" data-add-entry="${e.id}">+ Incluir${n ? ` (${n})` : ''}</button>
          </div>
        </div>`;
    }).join('');
  }

  function renderPlanHeader() {
    const p = state.plan;
    $('pTitle').value = p.title || '';
    $('pClientId').value = p.client_id || '';
    $('pClientName').value = p.client_name || '';
    $('pAgencyId').value = p.agency_id || '';
    $('pExecutive').value = p.executive_id || state.currentUserId || '';
    $('pBillingMode').value = p.billing_mode || 'direct';
    $('pPeriod').value = p.period_label || '';
    $('pValidUntil').value = p.valid_until ? String(p.valid_until).slice(0, 10) : '';
    $('pPaymentTerms').value = p.payment_terms || '';
    $('pGlobalDisc').value = p.global_discount_percent ?? 0;
    $('pCommPct').value = p.agency_commission_percent ?? 0;
    $('pRoundTotals').checked = Boolean(p.round_totals);
    $('pNotes').value = p.notes || '';
    $('btnDupPlan').style.display = p.id ? 'inline-flex' : 'none';
    $('btnDelPlan').style.display = p.id ? 'inline-flex' : 'none';
  }

  function updateToggleAllBtn() {
    const btn = $('btnToggleAllItems');
    if (!btn) return;
    const items = state.plan?.items || [];
    btn.style.display = items.length ? 'inline-flex' : 'none';
    const allCollapsed = items.length > 0 && items.every((x) => Boolean(x._collapsed));
    btn.textContent = allCollapsed ? 'Expandir todos' : 'Recolher todos';
  }

  function toggleItemCollapse(idx) {
    const it = state.plan.items[idx];
    if (!it) return;
    it._collapsed = !it._collapsed;
    const card = document.querySelector(`[data-item-card="${idx}"]`);
    if (card) {
      card.classList.toggle('is-collapsed', it._collapsed);
      const btn = card.querySelector(`[data-toggle-item="${idx}"]`);
      if (btn) {
        btn.textContent = it._collapsed ? '▶' : '▼';
        btn.title = it._collapsed ? 'Expandir item' : 'Recolher item';
        btn.setAttribute('aria-expanded', it._collapsed ? 'false' : 'true');
      }
    }
    updateToggleAllBtn();
  }

  function renderItems() {
    const box = $('itemsContainer');
    const items = state.plan.items;
    if (!items.length) {
      box.innerHTML = '<div style="padding:26px;text-align:center;border:1px dashed #cbd5e1;border-radius:10px;color:#64748b;font-size:13px;">Selecione itens da <strong>Tabela de Preços</strong> ao lado ou clique em <strong>+ Item Fora da Tabela</strong>.</div>';
      refreshSummary();
      updateToggleAllBtn();
      return;
    }

    box.innerHTML = items.map((it, idx) => {
      const isCustom = it.source === 'custom';
      const collapsed = Boolean(it._collapsed);
      const convs = getConversions(it);
      const mult = Number(it.multiplier) || 1;
      const dur = String(it.duration_label || '');
      const hasPreset = !dur ? Math.abs(mult - 1) < 0.001 : convs.some((c) => c.duration_label === dur && Math.abs(Number(c.multiplier) - mult) < 0.001);
      const isCustomConv = dur === 'custom' || !hasPreset;

      const convOpts = `<option value="1|" ${!dur && !isCustomConv ? 'selected' : ''}>Padrão (1,00x)</option>`
        + convs.map((c) => `<option value="${c.multiplier}|${esc(c.duration_label)}" ${!isCustomConv && dur === c.duration_label ? 'selected' : ''}>${esc(c.duration_label)} (${Number(c.multiplier).toFixed(2).replace('.', ',')}x)</option>`).join('')
        + `<option value="custom" ${isCustomConv ? 'selected' : ''}>Outro fator...</option>`;

      return `
        <div class="prc-item ${isCustom ? 'is-custom' : 'is-table'} ${collapsed ? 'is-collapsed' : ''}" data-item-card="${idx}">
          <div class="prc-item-head">
            <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;min-width:0;flex:1;">
              <button type="button" class="prc-collapse-btn" data-toggle-item="${idx}" title="${collapsed ? 'Expandir item' : 'Recolher item'}" aria-expanded="${collapsed ? 'false' : 'true'}">${collapsed ? '▶' : '▼'}</button>
              <strong>#${idx + 1}</strong>
              <span class="prc-badge ${isCustom ? 'prc-b-amber' : 'prc-b-blue'}">${isCustom ? 'Fora da Tabela (Manual)' : 'Tabela de Preços'}</span>
              ${it.price_table_title ? `<span class="prc-head-pt" style="font-size:11px;color:#64748b;">${esc(it.price_table_title)}</span>` : ''}
              <span class="prc-head-sum" data-head-sum="${idx}"></span>
            </div>
            <div style="display:flex;gap:5px;flex-shrink:0;">
              <button type="button" class="prc-btn prc-btn-sm prc-btn-outline" data-move="${idx}:-1" ${idx === 0 ? 'disabled' : ''}>↑</button>
              <button type="button" class="prc-btn prc-btn-sm prc-btn-outline" data-move="${idx}:1" ${idx === items.length - 1 ? 'disabled' : ''}>↓</button>
              <button type="button" class="prc-btn prc-btn-sm prc-btn-outline" data-dup-item="${idx}">Duplicar</button>
              <button type="button" class="prc-btn prc-btn-sm prc-btn-red" data-rm-item="${idx}">Remover</button>
            </div>
          </div>
          <div class="prc-item-body">
            <div class="prc-fgrid-4" style="margin-bottom:8px;">
              <div>
                <label class="prc-lbl">Veículo / Emissora</label>
                <input list="dlVehicles" class="prc-inp" data-if="${idx}:vehicle_name" value="${esc(it.vehicle_name)}" placeholder="Ex: Rádio 104, TV Pampa..." />
              </div>
              <div style="grid-column:span 2;">
                <label class="prc-lbl">Item / Formato / Descrição</label>
                <input class="prc-inp" data-if="${idx}:name" value="${esc(it.name)}" placeholder="Ex: Comercial 30&quot;, Ação Especial, Produção..." />
              </div>
              <div>
                <label class="prc-lbl">Cobrança</label>
                <select class="prc-sel" data-if="${idx}:billing_type">
                  <option value="insercao" ${it.billing_type === 'insercao' ? 'selected' : ''}>Inserção (por unid.)</option>
                  <option value="cpm" ${it.billing_type === 'cpm' ? 'selected' : ''}>CPM (por 1.000 imp.)</option>
                  <option value="pacote" ${it.billing_type === 'pacote' ? 'selected' : ''}>Valor Fechado / Cota</option>
                </select>
              </div>
            </div>
            <div class="prc-fgrid-4" style="margin-bottom:8px;">
              <div>
                <label class="prc-lbl">Tempo / Secundagem</label>
                <select class="prc-sel" data-conv="${idx}">${convOpts}</select>
                ${isCustomConv ? `<input type="number" step="0.01" min="0.01" class="prc-inp" style="margin-top:4px;" data-if="${idx}:multiplier" value="${mult}" />` : ''}
              </div>
              <div>
                <label class="prc-lbl">Valor Base (R$)</label>
                <input type="number" step="0.01" min="0" class="prc-inp" data-if="${idx}:base_price" value="${it.base_price}" />
              </div>
              <div>
                <label class="prc-lbl">${it.billing_type === 'cpm' ? 'Impressões' : 'Quantidade'}</label>
                <input type="number" step="1" min="0" class="prc-inp" data-if="${idx}:quantity" value="${it.quantity}" />
              </div>
              <div>
                <label class="prc-lbl">Desc. Item (%)</label>
                <input type="number" step="0.01" min="0" max="100" class="prc-inp" data-if="${idx}:item_discount_percent" value="${it.item_discount_percent}" />
              </div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 2fr auto;gap:10px;align-items:end;">
              <div>
                <label class="prc-lbl">Período</label>
                <input class="prc-inp" data-if="${idx}:period_label" value="${esc(it.period_label)}" placeholder="Ex: Jan/2027" />
              </div>
              <div>
                <label class="prc-lbl">Observações do Item</label>
                <input class="prc-inp" data-if="${idx}:observations" value="${esc(it.observations)}" placeholder="Faixa horária, dias, detalhes..." />
              </div>
              <div style="display:flex;gap:10px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:6px 10px;font-size:11.5px;white-space:nowrap;">
                <div><span style="color:#64748b;">Unit.:</span> <strong data-out-unit="${idx}">R$ 0,00</strong></div>
                <div><span style="color:#64748b;">Bruto:</span> <strong data-out-gross="${idx}">R$ 0,00</strong></div>
                <div><span style="color:#15803d;">Neg.:</span> <strong style="color:#15803d;" data-out-after="${idx}">R$ 0,00</strong></div>
              </div>
            </div>
          </div>
        </div>`;
    }).join('');

    refreshSummary();
    updateToggleAllBtn();
  }

  function addFromTable(ptId, entryId) {
    const pt = state.priceTables.find((t) => Number(t.id) === Number(ptId));
    const e = pt?.entries?.find((x) => Number(x.id) === Number(entryId));
    if (!pt || !e) return;

    const hay = `${e.name} ${e.format_label || ''}`.toLowerCase();
    const billing = hay.includes('cpm') ? 'cpm' : ((e.entry_type === 'patrocinio_programa' || e.entry_type === 'patrocinio_quadro') ? 'pacote' : 'insercao');
    state.plan.items.push({
      source: 'table',
      price_table_id: pt.id,
      price_table_entry_id: e.id,
      price_table_title: pt.title,
      vehicle_id: e.vehicle_id || pt.vehicle_id,
      vehicle_name: e.vehicle?.name || pt.vehicle?.name || '',
      entry_type: e.entry_type,
      name: e.name,
      format_label: e.format_label || '',
      billing_type: billing,
      duration_label: '',
      multiplier: 1,
      base_price: Number(e.base_price) || 0,
      quantity: billing === 'cpm' ? 100000 : 1,
      item_discount_percent: 0,
      period_label: state.plan.period_label || '',
      observations: [e.frequency_schedule, e.time_slot].filter(Boolean).join(' • '),
    });
    setDirty(true);
    renderCatalog();
    renderItems();
  }

  function addCustomItem() {
    state.plan.items.push({
      source: 'custom', price_table_id: null, price_table_entry_id: null, price_table_title: '',
      vehicle_id: null, vehicle_name: '', entry_type: 'manual', name: '', format_label: '',
      billing_type: 'insercao', duration_label: '', multiplier: 1, base_price: 0,
      quantity: 1, item_discount_percent: 0, period_label: state.plan.period_label || '', observations: '',
    });
    setDirty(true);
    renderItems();
    const lastIdx = state.plan.items.length - 1;
    document.querySelector(`[data-if="${lastIdx}:name"]`)?.focus();
  }

  function loadPlanById(id) {
    const found = state.plans.find((pl) => Number(pl.id) === Number(id));
    state.plan = found ? JSON.parse(JSON.stringify(found)) : emptyPlan();
    if (!Array.isArray(state.plan.items)) state.plan.items = [];
    setDirty(false);
    renderPlanHeader();
    renderSavedPlans();
    renderCatalog();
    renderItems();
  }

  async function savePlan(silent = false) {
    const p = state.plan;
    if (!p.title || !p.title.trim()) {
      toast('Informe o Título do Plano antes de salvar.', 'err');
      $('pTitle').focus();
      return null;
    }

    const payload = {
      ...p,
      client_id: p.client_id || null,
      agency_id: p.agency_id || null,
      executive_id: p.executive_id || null,
      valid_until: p.valid_until || null,
    };

    const res = await fetch(CFG.saveUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
      body: JSON.stringify(payload),
    });

    if (!res.ok) {
      let msg = 'Erro ao salvar o plano. Verifique os campos.';
      try { const j = await res.json(); if (j.message) msg = j.message; } catch (_) {}
      toast(msg, 'err');
      return null;
    }

    const json = await res.json();
    const prevCollapsed = (state.plan?.items || []).map((x) => Boolean(x._collapsed));
    const saved = json.plan;
    if (!Array.isArray(saved.items)) saved.items = [];
    saved.items.forEach((it, i) => { it._collapsed = Boolean(prevCollapsed[i]); });
    state.plan = saved;
    const idx = state.plans.findIndex((x) => Number(x.id) === Number(saved.id));
    if (idx >= 0) state.plans[idx] = saved; else state.plans.unshift(saved);

    setDirty(false);
    renderPlanHeader();
    renderSavedPlans();
    renderItems();
    if (!silent) toast('Plano salvo com sucesso!');
    return saved;
  }

  async function deletePlan(id) {
    if (!id || !confirm('Excluir este plano de precificação permanentemente?')) return;
    const res = await fetch(`${CFG.deleteBaseUrl}/${id}`, {
      method: 'DELETE',
      headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
    });
    if (!res.ok) { toast('Erro ao excluir plano.', 'err'); return; }
    state.plans = state.plans.filter((x) => Number(x.id) !== Number(id));
      state.allocations = state.allocations || [];
    if (Number(state.plan?.id) === Number(id)) loadPlanById(null);
    else renderSavedPlans();
    toast('Plano excluído.');
  }

  function bindEvents() {
    document.querySelectorAll('[data-side-tab]').forEach((btn) => {
      btn.addEventListener('click', () => {
        document.querySelectorAll('[data-side-tab]').forEach((b) => b.classList.remove('is-active'));
        btn.classList.add('is-active');
        const tab = btn.dataset.sideTab;
        $('sideCatalog').style.display = tab === 'catalog' ? 'block' : 'none';
        $('sideSaved').style.display = tab === 'saved' ? 'block' : 'none';
      });
    });

    ['filterVehicle', 'filterPriceTable'].forEach((id) => $(id).addEventListener('change', renderCatalog));
    $('filterSearch').addEventListener('input', renderCatalog);

    $('catalogList').addEventListener('click', (e) => {
      const btn = e.target.closest('[data-add-pt]');
      if (btn) addFromTable(btn.dataset.addPt, btn.dataset.addEntry);
    });

    $('savedList').addEventListener('click', (e) => {
      const op = e.target.closest('[data-open-plan]');
      if (op) { loadPlanById(op.dataset.openPlan); return; }
      const dl = e.target.closest('[data-del-plan]');
      if (dl) deletePlan(dl.dataset.delPlan);
    });

    $('btnAddCustomSide').addEventListener('click', addCustomItem);
    $('btnAddCustomMain').addEventListener('click', addCustomItem);
    $('btnToggleAllItems')?.addEventListener('click', () => {
      const items = state.plan?.items || [];
      if (!items.length) return;
      const allCollapsed = items.every((x) => Boolean(x._collapsed));
      items.forEach((it) => { it._collapsed = !allCollapsed; });
      renderItems();
    });
    $('btnNewPlan').addEventListener('click', () => loadPlanById(null));
    $('selSavedPlan').addEventListener('change', (e) => loadPlanById(e.target.value || null));
    $('btnDupPlan').addEventListener('click', () => {
      state.plan.id = null;
      state.plan.title = `${state.plan.title || 'Plano'} (Cópia)`;
      setDirty(true);
      renderPlanHeader();
      toast('Cópia criada — clique em Salvar Plano.');
    });
    $('btnDelPlan').addEventListener('click', () => deletePlan(state.plan.id));
    $('btnSavePlan').addEventListener('click', () => savePlan(false));
    $('btnExportXlsx').addEventListener('click', async () => {
      const target = (!state.plan.id || state.dirty) ? await savePlan(true) : state.plan;
      if (!target?.id) return;
      toast('Gerando Excel (.xlsx) com fórmulas...');
      window.location.href = `${CFG.excelBaseUrl}/${target.id}/excel`;
    });

    const bindHdr = (id, key, isNum = false, isBool = false) => {
      const el = $(id);
      const evt = (isBool || el.tagName === 'SELECT' || el.type === 'date') ? 'change' : 'input';
      el.addEventListener(evt, (e) => {
        state.plan[key] = isBool ? Boolean(e.target.checked) : (isNum ? (Number(e.target.value) || 0) : e.target.value);
        setDirty(true);
        refreshSummary();
      });
    };
    bindHdr('pTitle', 'title');
    bindHdr('pClientId', 'client_id');
    bindHdr('pClientName', 'client_name');
    bindHdr('pExecutive', 'executive_id');
    bindHdr('pPeriod', 'period_label');
    bindHdr('pValidUntil', 'valid_until');
    bindHdr('pPaymentTerms', 'payment_terms');
    bindHdr('pGlobalDisc', 'global_discount_percent', true);
    bindHdr('pCommPct', 'agency_commission_percent', true);
    bindHdr('pRoundTotals', 'round_totals', false, true);
    bindHdr('pNotes', 'notes');

    $('pBillingMode').addEventListener('change', (e) => {
      state.plan.billing_mode = e.target.value;
      if (e.target.value === 'direct') {
        state.plan.agency_commission_percent = 0;
        $('pCommPct').value = 0;
      } else {
        const ag = state.agencies.find((a) => Number(a.id) === Number(state.plan.agency_id));
        const pct = ag && ag.default_commission_percent !== null ? Number(ag.default_commission_percent) : 20;
        state.plan.agency_commission_percent = pct;
        $('pCommPct').value = pct;
      }
      setDirty(true);
      refreshSummary();
    });

    $('pAgencyId').addEventListener('change', (e) => {
      state.plan.agency_id = e.target.value;
      const ag = state.agencies.find((a) => Number(a.id) === Number(e.target.value));
      if (ag) {
        state.plan.billing_mode = 'agency';
        $('pBillingMode').value = 'agency';
        state.plan.agency_name = ag.name;
        const pct = ag.default_commission_percent !== null ? Number(ag.default_commission_percent) : 20;
        state.plan.agency_commission_percent = pct;
        $('pCommPct').value = pct;
      }
      setDirty(true);
      refreshSummary();
    });

    $('itemsContainer').addEventListener('input', (e) => {
      const inp = e.target.closest('[data-if]');
      if (!inp || inp.tagName === 'SELECT') return;
      const [iStr, field] = inp.dataset.if.split(':');
      const it = state.plan.items[Number(iStr)];
      if (!it) return;
      const numeric = ['base_price', 'quantity', 'item_discount_percent', 'multiplier'].includes(field);
      it[field] = numeric ? (Number(inp.value) || 0) : inp.value;
      setDirty(true);
      refreshSummary();
    });

    $('itemsContainer').addEventListener('change', (e) => {
      const conv = e.target.closest('[data-conv]');
      if (conv) {
        const it = state.plan.items[Number(conv.dataset.conv)];
        if (!it) return;
        if (conv.value === 'custom') {
          it.duration_label = 'custom';
        } else {
          const [m, lbl] = conv.value.split('|');
          it.multiplier = Number(m) || 1;
          it.duration_label = lbl || '';
        }
        setDirty(true);
        renderItems();
        return;
      }

      const sel = e.target.closest('select[data-if]');
      if (sel) {
        const [iStr, field] = sel.dataset.if.split(':');
        const it = state.plan.items[Number(iStr)];
        if (!it) return;
        it[field] = sel.value;
        setDirty(true);
        renderItems();
      }
    });

    $('itemsContainer').addEventListener('click', (e) => {
      const tg = e.target.closest('[data-toggle-item]');
      if (tg) { toggleItemCollapse(Number(tg.dataset.toggleItem)); return; }
      const rm = e.target.closest('[data-rm-item]');
      if (rm) {
        state.plan.items.splice(Number(rm.dataset.rmItem), 1);
        setDirty(true); renderCatalog(); renderItems();
        return;
      }
      const dup = e.target.closest('[data-dup-item]');
      if (dup) {
        const idx = Number(dup.dataset.dupItem);
        state.plan.items.splice(idx + 1, 0, JSON.parse(JSON.stringify(state.plan.items[idx])));
        setDirty(true); renderCatalog(); renderItems();
        return;
      }
      const mv = e.target.closest('[data-move]');
      if (mv) {
        const [iStr, dirStr] = mv.dataset.move.split(':');
        const i = Number(iStr); const j = i + Number(dirStr);
        if (j < 0 || j >= state.plan.items.length) return;
        const arr = state.plan.items;
        [arr[i], arr[j]] = [arr[j], arr[i]];
        setDirty(true); renderItems();
      }
    });
  }

  async function init() {
    bindEvents();
    const res = await fetch(CFG.bootstrapUrl, { headers: { 'Accept': 'application/json' } });
    if (!res.ok) { toast('Falha ao carregar tabelas de preços.', 'err'); return; }
    Object.assign(state, await res.json());
    state.plan = emptyPlan();
    populateSelectors();
    loadPlanById(CFG.initialPlanId || null);
  }

  
  // === Vínculo 1-clique: Precificação -> Gestão de Rateio ===
  function __openPlanFromQuery() {
    const openId = parseInt(new URLSearchParams(window.location.search).get('open') || '0', 10);
    if (openId > 0 && Array.isArray(state.plans) && state.plans.some((p) => Number(p.id) === openId)) {
      loadPlanById(openId);
      return true;
    }
    return false;
  }

  (function __bindSendToAlloc() {
    const btn = $('btnSendToAlloc');
    if (!btn) return;
    btn.addEventListener('click', async () => {
      if (!state.plan?.id || state.dirty) {
        await savePlan(true);
      }
      const planId = Number(state.plan?.id || 0);
      if (!planId) {
        toast('Salve o plano de precificação (com título e itens) antes de enviar para o Rateio.', 'err');
        return;
      }

      const origText = btn.textContent;
      btn.disabled = true;
      btn.textContent = 'Verificando vínculo...';

      try {
        const url = `/api/portal/planning/precificacao/${planId}/enviar-rateio`;
        const chkRes = await fetch(url, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
          body: JSON.stringify({ mode: 'check' }),
        });
        const chk = await chkRes.json();

        let mode = 'auto';
        if (chk.ok && chk.linked) {
          const upd = confirm(
            `Este plano já está vinculado ao Rateio ${chk.allocation_code}.\n\n` +
            `Clique em OK para ATUALIZAR o Rateio ${chk.allocation_code} com os dados atuais (preservando código, datas e memorando).\n` +
            `Clique em Cancelar para abortar.`
          );
          if (!upd) return;
          mode = 'auto';
        }

        btn.textContent = 'Enviando p/ Rateio...';
        const res = await fetch(url, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
          body: JSON.stringify({ mode }),
        });
        const data = await res.json();
        if (!res.ok || !data.ok) {
          toast(data.message || 'Não foi possível enviar para o Rateio.', 'err');
          return;
        }

        const verb = data.action === 'updated' ? 'atualizado' : 'criado';
        toast(`Rateio ${data.allocation_code} ${verb} com sucesso!`);
        if (data.url && confirm(`Rateio ${data.allocation_code} ${verb} com sucesso!\n\nDeseja abrir a Gestão de Rateio agora?`)) {
          window.location.href = data.url;
        }
      } catch (err) {
        console.error(err);
        toast('Erro de comunicação ao enviar para o Rateio.', 'err');
      } finally {
        btn.disabled = false;
        btn.textContent = origText;
      }
    });
  })();

  Promise.resolve(init()).then(() => __openPlanFromQuery());


  // === Duplicar plano & Importar Itens (Precificação / Rateio) ===
  function __convertAllocItemToPricing(it) {
    const qty = Math.max(0.01, Number(it.quantity) || 1);
    const mult = Math.max(0.01, Number(it.conversion_multiplier) || 1);
    const tableUnit = Math.max(0, Number(it.table_unit_price) || 0);
    const unitPrice = Math.max(0, Number(it.unit_price) || 0);
    let basePrice = 0;
    let itemDisc = 0;

    if (tableUnit > 0) {
      const expected = roundTo(tableUnit * mult, 2);
      if (expected > 0 && unitPrice > 0 && unitPrice < expected) {
        basePrice = tableUnit;
        itemDisc = Math.min(100, Math.max(0, roundTo((1 - unitPrice / expected) * 100, 2)));
      } else {
        basePrice = unitPrice > 0 ? roundTo(unitPrice / mult, 2) : tableUnit;
      }
    } else {
      basePrice = unitPrice > 0 ? roundTo(unitPrice / mult, 2) : 0;
    }

    const obs = [it.delivery_summary, it.frequency_schedule, it.description]
      .filter((x) => x && String(x).trim())
      .join(' · ')
      .slice(0, 500);

    return {
      source: it.price_table_entry_id ? 'table' : 'custom',
      price_table_id: it.price_table_id ? Number(it.price_table_id) : null,
      price_table_entry_id: it.price_table_entry_id ? Number(it.price_table_entry_id) : null,
      price_table_title: '',
      vehicle_id: it.vehicle_id ? Number(it.vehicle_id) : null,
      vehicle_name: it.vehicle?.name || it.vehicle_name || '',
      entry_type: it.entry_type || '',
      name: it.item_name || it.format_label || 'Item',
      format_label: it.format_label || it.item_name || '',
      billing_type: 'insercao',
      duration_label: it.duration_label || '',
      multiplier: mult,
      base_price: basePrice,
      quantity: qty,
      item_discount_percent: itemDisc,
      period_label: it.period_label || '',
      observations: obs,
    };
  }

  function __openPricingImportModal() {
    const old = document.getElementById('prcImportModal');
    if (old) old.remove();

    const sources = [];
    (state.plans || []).forEach((p) => {
      const items = Array.isArray(p.items) ? p.items : [];
      if (!items.length) return;
      sources.push({
        key: 'prc:' + p.id,
        kind: 'pricing',
        badge: 'Precificação',
        badgeBg: '#fef3c7',
        badgeFg: '#92400e',
        title: p.title || ('Plano #' + p.id),
        client: p.client?.name || p.client_name || 'Sem cliente',
        items: items.map((it) => ({
          label: it.name || it.format_label || 'Item',
          sub: [it.vehicle_name, it.duration_label, `${it.quantity || 0}x`, it.period_label].filter(Boolean).join(' · '),
          raw: it,
        })),
      });
    });

    (state.allocations || []).forEach((a) => {
      const items = Array.isArray(a.items) ? a.items : [];
      if (!items.length) return;
      sources.push({
        key: 'alloc:' + a.id,
        kind: 'allocation',
        badge: 'Rateio',
        badgeBg: '#e0e7ff',
        badgeFg: '#3730a3',
        title: `${a.code ? a.code + ' — ' : ''}${a.title || 'Rateio #' + a.id}`,
        client: a.client?.name || a.client_name || 'Sem cliente',
        items: items.map((it) => ({
          label: it.item_name || it.format_label || 'Item',
          sub: [it.vehicle?.name || it.vehicle_name, it.duration_label, `${it.quantity || 0}x`, it.period_label].filter(Boolean).join(' · '),
          raw: it,
        })),
      });
    });

    const overlay = document.createElement('div');
    overlay.id = 'prcImportModal';
    overlay.style.cssText = 'position:fixed;inset:0;z-index:9999;background:rgba(15,23,42,.55);display:flex;align-items:center;justify-content:center;padding:16px;';

    overlay.innerHTML = `
      <div style="background:#fff;border-radius:14px;max-width:920px;width:100%;max-height:86vh;display:flex;flex-direction:column;overflow:hidden;box-shadow:0 20px 50px rgba(15,23,42,.3);font-family:inherit;">
        <div style="padding:14px 18px;border-bottom:1px solid #e2e8f0;display:flex;align-items:center;justify-content:space-between;gap:10px;background:#f8fafc;">
          <div>
            <div style="font-size:15px;font-weight:800;color:#0f172a;">Importar Itens de Outro Plano</div>
            <div style="font-size:12px;color:#64748b;">Copie todos os itens ou apenas os selecionados de qualquer Precificação ou Rateio salvo</div>
          </div>
          <button type="button" data-close style="border:1px solid #cbd5e1;background:#fff;border-radius:8px;padding:5px 10px;font-weight:700;cursor:pointer;">✕</button>
        </div>
        <div style="padding:10px 18px;border-bottom:1px solid #e2e8f0;display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
          <input type="text" id="prcImpSearch" placeholder="Buscar por título, código ou cliente..." style="flex:1;min-width:210px;padding:7px 10px;border:1px solid #cbd5e1;border-radius:8px;font-size:12.5px;" />
          <select id="prcImpKind" style="padding:7px 10px;border:1px solid #cbd5e1;border-radius:8px;font-size:12.5px;font-weight:600;">
            <option value="all">Todos (Precificação + Rateio)</option>
            <option value="pricing">Somente Precificações</option>
            <option value="allocation">Somente Gestão de Rateio</option>
          </select>
        </div>
        <div style="display:grid;grid-template-columns:minmax(240px,1fr) minmax(300px,1.35fr);flex:1;min-height:300px;overflow:hidden;">
          <div id="prcImpList" style="border-right:1px solid #e2e8f0;overflow-y:auto;padding:10px;display:flex;flex-direction:column;gap:6px;background:#f8fafc;"></div>
          <div style="display:flex;flex-direction:column;overflow:hidden;">
            <div style="padding:8px 14px;border-bottom:1px solid #e2e8f0;display:flex;align-items:center;justify-content:space-between;font-size:12px;background:#fff;">
              <strong id="prcImpSelTitle" style="color:#0f172a;">Selecione um plano à esquerda</strong>
              <div style="display:flex;gap:8px;">
                <button type="button" id="prcImpAll" style="font-size:11.5px;color:#2563eb;font-weight:700;background:none;border:none;cursor:pointer;">Marcar todos</button>
                <button type="button" id="prcImpNone" style="font-size:11.5px;color:#64748b;font-weight:700;background:none;border:none;cursor:pointer;">Limpar</button>
              </div>
            </div>
            <div id="prcImpItems" style="flex:1;overflow-y:auto;padding:10px 14px;display:flex;flex-direction:column;gap:6px;"></div>
          </div>
        </div>
        <div style="padding:12px 18px;border-top:1px solid #e2e8f0;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;background:#f8fafc;">
          <div style="display:flex;gap:14px;font-size:12.5px;font-weight:600;color:#334155;">
            <label style="display:inline-flex;align-items:center;gap:5px;cursor:pointer;"><input type="radio" name="prcImpMode" value="append" checked /> Adicionar aos itens atuais</label>
            <label style="display:inline-flex;align-items:center;gap:5px;cursor:pointer;"><input type="radio" name="prcImpMode" value="replace" /> Substituir itens atuais</label>
          </div>
          <div style="display:flex;gap:8px;">
            <button type="button" data-close style="padding:8px 14px;border-radius:8px;border:1px solid #cbd5e1;background:#fff;font-weight:700;font-size:12.5px;cursor:pointer;">Cancelar</button>
            <button type="button" id="prcImpConfirm" style="padding:8px 16px;border-radius:8px;border:none;background:#4f46e5;color:#fff;font-weight:700;font-size:12.5px;cursor:pointer;">Copiar Itens Selecionados</button>
          </div>
        </div>
      </div>`;

    document.body.appendChild(overlay);

    let selectedSource = null;
    const listEl = overlay.querySelector('#prcImpList');
    const itemsEl = overlay.querySelector('#prcImpItems');
    const titleEl = overlay.querySelector('#prcImpSelTitle');
    const searchEl = overlay.querySelector('#prcImpSearch');
    const kindEl = overlay.querySelector('#prcImpKind');

    function renderItemsList() {
      if (!selectedSource) {
        titleEl.textContent = 'Selecione um plano à esquerda';
        itemsEl.innerHTML = '<div style="font-size:12px;color:#94a3b8;padding:18px 4px;">Escolha uma Precificação ou Rateio na lista ao lado para visualizar e escolher os itens.</div>';
        return;
      }
      titleEl.textContent = `${selectedSource.title} (${selectedSource.items.length} itens)`;
      itemsEl.innerHTML = selectedSource.items.map((it, idx) => `
        <label style="display:flex;align-items:flex-start;gap:8px;padding:8px 10px;border:1px solid #e2e8f0;border-radius:8px;background:#fff;cursor:pointer;">
          <input type="checkbox" class="prc-imp-chk" value="${idx}" checked style="margin-top:2px;" />
          <div style="min-width:0;">
            <div style="font-size:12.5px;font-weight:700;color:#0f172a;">${esc(it.label)}</div>
            <div style="font-size:11.5px;color:#64748b;">${esc(it.sub || 'Sem detalhes')}</div>
          </div>
        </label>`).join('');
    }

    function renderSources() {
      const q = (searchEl.value || '').toLowerCase().trim();
      const k = kindEl.value;
      const filtered = sources.filter((s) => {
        if (k !== 'all' && s.kind !== k) return false;
        if (q && !`${s.title} ${s.client}`.toLowerCase().includes(q)) return false;
        return true;
      });
      if (!filtered.length) {
        listEl.innerHTML = '<div style="font-size:12px;color:#94a3b8;padding:14px;">Nenhum plano com itens encontrado.</div>';
        return;
      }
      listEl.innerHTML = filtered.map((s) => {
        const active = selectedSource && selectedSource.key === s.key;
        return `<button type="button" data-src-key="${esc(s.key)}" style="text-align:left;padding:9px 10px;border-radius:8px;border:1px solid ${active ? '#4f46e5' : '#e2e8f0'};background:${active ? '#eef2ff' : '#fff'};cursor:pointer;width:100%;">
          <div style="display:flex;align-items:center;justify-content:space-between;gap:6px;margin-bottom:3px;">
            <span style="font-size:10px;font-weight:800;padding:1px 6px;border-radius:999px;background:${s.badgeBg};color:${s.badgeFg};">${s.badge}</span>
            <span style="font-size:10.5px;color:#64748b;font-weight:700;">${s.items.length} item(ns)</span>
          </div>
          <div style="font-size:12.5px;font-weight:700;color:#0f172a;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${esc(s.title)}</div>
          <div style="font-size:11px;color:#64748b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${esc(s.client)}</div>
        </button>`;
      }).join('');
    }

    overlay.addEventListener('click', (e) => {
      if (e.target === overlay || e.target.closest('[data-close]')) {
        overlay.remove();
        return;
      }
      const srcBtn = e.target.closest('[data-src-key]');
      if (srcBtn) {
        selectedSource = sources.find((s) => s.key === srcBtn.dataset.srcKey) || null;
        renderSources();
        renderItemsList();
      }
    });

    searchEl.addEventListener('input', renderSources);
    kindEl.addEventListener('change', renderSources);
    overlay.querySelector('#prcImpAll').addEventListener('click', () => {
      overlay.querySelectorAll('.prc-imp-chk').forEach((c) => { c.checked = true; });
    });
    overlay.querySelector('#prcImpNone').addEventListener('click', () => {
      overlay.querySelectorAll('.prc-imp-chk').forEach((c) => { c.checked = false; });
    });

    overlay.querySelector('#prcImpConfirm').addEventListener('click', () => {
      if (!selectedSource) {
        toast('Selecione um plano de origem primeiro.', 'err');
        return;
      }
      const chosenIdxs = Array.from(overlay.querySelectorAll('.prc-imp-chk:checked')).map((c) => Number(c.value));
      if (!chosenIdxs.length) {
        toast('Marque pelo menos 1 item para copiar.', 'err');
        return;
      }

      const mode = overlay.querySelector('input[name="prcImpMode"]:checked')?.value || 'append';
      const copied = chosenIdxs.map((i) => {
        const raw = selectedSource.items[i].raw;
        return selectedSource.kind === 'pricing'
          ? JSON.parse(JSON.stringify(raw))
          : __convertAllocItemToPricing(raw);
      });

      if (!state.plan) state.plan = emptyPlan();
      if (!Array.isArray(state.plan.items)) state.plan.items = [];
      state.plan.items = mode === 'replace' ? copied : state.plan.items.concat(copied);

      setDirty(true);
      renderItems();
      overlay.remove();
      toast(`${copied.length} item(ns) copiado(s) com sucesso!`);
    });

    if (sources.length) selectedSource = sources[0];
    renderSources();
    renderItemsList();
  }

  (function __bindCopyAndDuplicatePricing() {
    const btnDup = $('btnDupPlan');
    if (btnDup) {
      btnDup.addEventListener('click', () => {
        if (!state.plan || !Array.isArray(state.plan.items) || !state.plan.items.length) {
          toast('Abra ou monte um plano com itens antes de duplicar.', 'err');
          return;
        }
        const clone = JSON.parse(JSON.stringify(state.plan));
        clone.id = null;
        clone.client_id = '';
        clone.client_name = '';
        clone.agency_id = '';
        clone.agency_name = '';
        const cleanTitle = String(clone.title || '').replace(/\s*\(Cópia\)\s*$/i, '').trim();
        clone.title = (cleanTitle || 'Novo Plano') + ' (Cópia)';
        state.plan = clone;
        setDirty(true);
        renderPlanHeader();
        renderSavedPlans();
        renderItems();
        toast('Plano duplicado! Selecione o novo cliente, ajuste os itens e clique em Salvar Plano.');
        if ($('pClient')) $('pClient').focus();
      });
    }

    const btnCopy = $('btnCopyItemsPrc');
    if (btnCopy) {
      btnCopy.addEventListener('click', async () => {
        if (!Array.isArray(state.allocations)) {
          try {
            const res = await fetch(CFG.bootstrapUrl || '/api/portal/planning/precificacao/bootstrap', { headers: { Accept: 'application/json' } });
            const d = await res.json();
            state.allocations = d.allocations || [];
          } catch (_) {
            state.allocations = [];
          }
        }
        __openPricingImportModal();
      });
    }
  })();
})();
