(() => {
  const $ = (id) => document.getElementById(id);
  const CFG = window.PLAN_CFG || {};
  const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';

  const state = {
    vehicles: [],
    categories: {},
    products: [],
    clients: [],
    agencies: [],
    executives: [],
    proposals: [],
    current: null,
  };

  function esc(str) {
    return String(str ?? '').replace(/[&<>"']/g, (m) => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[m]));
  }

  function fmtBRL(v) {
    return (Number(v) || 0).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
  }

  function toast(msg, isErr = false) {
    const el = $('planToast');
    if (!el) return;
    el.textContent = msg;
    el.style.background = isErr ? '#b91c1c' : '#0f172a';
    el.style.display = 'block';
    clearTimeout(el._t);
    el._t = setTimeout(() => { el.style.display = 'none'; }, 3600);
  }

  async function api(url, method = 'GET', body = null) {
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
    const res = await fetch(url, opts);
    const json = await res.json().catch(() => ({}));
    if (!res.ok) {
      throw new Error(json.message || 'Erro ao processar requisição.');
    }
    return json;
  }

  function blankProposal() {
    return {
      id: null,
      proposal_number: null,
      title: '',
      campaign_name: '',
      client_id: '',
      client_name: '',
      agency_id: '',
      agency_name: '',
      executive_id: CFG.userId || '',
      period_label: '',
      start_date: '',
      end_date: '',
      valid_until: '',
      billing_type: 'direct',
      discount_percent: 0,
      payment_terms: '10 DFQ',
      objective_briefing: '',
      general_observations: '',
      status: 'draft',
      products: [],
      insertion_orders: [],
    };
  }

  function renderCatalog() {
    const vFilter = $('catFilterVehicle').value;
    const cFilter = $('catFilterCategory').value;
    const q = ($('catSearch').value || '').trim().toLowerCase();

    const filtered = state.products.filter((p) => {
      if (vFilter && String(p.vehicle_id) !== String(vFilter)) return false;
      if (cFilter && p.category !== cFilter) return false;
      if (q) {
        const hay = `${p.name} ${p.vehicle?.name || ''} ${p.determination || ''} ${(p.items || []).map((i) => i.title).join(' ')}`.toLowerCase();
        if (!hay.includes(q)) return false;
      }
      return true;
    });

    if (!filtered.length) {
      $('catalogList').innerHTML = '<div style="font-size:13px;color:#64748b;padding:12px 0;">Nenhum produto encontrado com os filtros atuais.</div>';
      return;
    }

    $('catalogList').innerHTML = filtered.map((p) => {
      const catLabel = state.categories[p.category] || p.category;
      const itemsCount = (p.items || []).length;
      return `
        <div class="cat-item">
          <div class="cat-item-head">
            <div>
              <span class="badge-v">${esc(p.vehicle?.name || 'Veículo')}</span>
              <span style="font-size:11px;color:#64748b;margin-left:4px;">${esc(catLabel)}</span>
              <div style="font-weight:800;font-size:13.5px;margin-top:4px;">${esc(p.name)}</div>
              <div style="font-size:11.5px;color:#475569;">${esc(p.frequency_schedule || p.determination || '')}</div>
            </div>
            <div style="text-align:right;white-space:nowrap;">
              <div style="font-weight:800;font-size:13px;color:#0f172a;">${fmtBRL(p.base_table_price)}</div>
              <div style="font-size:11px;color:#64748b;">${itemsCount} entrega(s)</div>
            </div>
          </div>
          <div style="margin-top:8px;display:flex;gap:6px;">
            <button type="button" class="btn-p btn-amber" style="padding:5px 10px;font-size:12px;" data-add-prod="${p.id}">+ Incluir na Proposta</button>
          </div>
        </div>
      `;
    }).join('');
  }

  function addCatalogProduct(prodId) {
    const src = state.products.find((x) => String(x.id) === String(prodId));
    if (!src) return;

    const clone = {
      plan_product_id: src.id,
      vehicle_id: src.vehicle_id,
      vehicle_name: src.vehicle?.name || 'Veículo',
      name: src.name,
      category: src.category,
      determination: src.determination || '',
      frequency_schedule: src.frequency_schedule || '',
      hosts_cast: src.hosts_cast || '',
      editorial_synopsis: src.editorial_synopsis || '',
      selected_quota: '',
      pricing_mode: src.pricing_mode || 'monthly',
      quantity_multiplier: 1,
      base_price: Number(src.base_table_price) || 0,
      negotiated_price: Number(src.base_table_price) || 0,
      net_talent_fee: src.net_talent_fee !== null ? Number(src.net_talent_fee) : '',
      include_vehicle_institutional: true,
      observations: src.default_observations || '',
      items: (src.items || []).map((it) => ({
        plan_product_item_id: it.id,
        vehicle_id: it.vehicle_id || src.vehicle_id,
        vehicle_name: it.vehicle?.name || src.vehicle?.name || '',
        commercial_format_id: it.commercial_format_id || null,
        channel: it.channel || 'radio',
        title: it.title,
        specifications: it.specifications || '',
        quantity: Number(it.quantity) || 0,
        unit_label: it.unit_label || 'inserções',
        unit_value: Number(it.unit_value) || 0,
        is_selected: !it.is_optional,
      })),
      modifiers: (src.modifiers || []).map((m) => ({
        plan_product_modifier_id: m.id,
        label: m.label,
        modifier_type: m.modifier_type,
        value: Number(m.value) || 0,
        is_applied: false,
      })),
    };

    state.current.products.push(clone);
    renderSelectedProducts();
    recalcTotalsUI();
    toast(`"${src.name}" adicionado à proposta.`);
  }

  function calcProductSubtotal(p) {
    const mult = Math.max(0.01, Number(p.quantity_multiplier) || 1);
    let base = (Number(p.negotiated_price) || 0) * mult;
    if (base <= 0) {
      let s = 0;
      (p.items || []).forEach((it) => {
        if (it.is_selected && Number(it.unit_value) > 0) {
          const q = Number(it.quantity) > 0 ? Number(it.quantity) : 1;
          s += Number(it.unit_value) * q;
        }
      });
      base = s * mult;
    }

    let modDelta = 0;
    (p.modifiers || []).forEach((m) => {
      if (!m.is_applied) return;
      const val = Number(m.value) || 0;
      if (m.modifier_type === 'percent_add') modDelta += base * (val / 100);
      else if (m.modifier_type === 'percent_discount') modDelta -= base * (val / 100);
      else if (m.modifier_type === 'fixed_add') modDelta += val;
      else if (m.modifier_type === 'fixed_discount') modDelta -= val;
    });

    return Math.max(0, base + modDelta);
  }

  function recalcTotalsUI() {
    const cur = state.current;
    let subtotal = 0;
    (cur.products || []).forEach((p) => {
      subtotal += calcProductSubtotal(p);
    });
    const disc = Math.max(0, Math.min(100, Number($('propDiscount').value) || 0));
    const net = subtotal * (1 - disc / 100);

    $('totGrossLabel').textContent = fmtBRL(subtotal);
    $('totNetLabel').textContent = fmtBRL(net);
    $('selectedCountLabel').textContent = `${(cur.products || []).length} produto(s)`;
  }

  function renderSelectedProducts() {
    const list = state.current.products || [];
    const box = $('selectedProductsContainer');
    if (!list.length) {
      box.innerHTML = `<div style="padding:24px;text-align:center;color:#64748b;border:1px dashed #cbd5e1;border-radius:10px;font-size:13px;">
        Selecione produtos no catálogo ao lado para montar a proposta (você pode incluir o pacote completo ou marcar apenas entregas específicas).
      </div>`;
      recalcTotalsUI();
      return;
    }

    box.innerHTML = list.map((p, pIdx) => {
      const vName = p.vehicle_name || p.vehicle?.name || 'Veículo';
      const itemsHtml = (p.items || []).map((it, iIdx) => `
        <div class="deliv-row">
          <input type="checkbox" data-pidx="${pIdx}" data-iidx="${iIdx}" class="chk-deliv" ${it.is_selected ? 'checked' : ''} />
          <input type="number" step="1" min="0" data-pidx="${pIdx}" data-iidx="${iIdx}" class="p-input inp-deliv-qty" style="padding:4px 6px;font-size:12px;" value="${it.quantity}" />
          <div>
            <strong>${esc(it.title)}</strong>
            ${it.specifications ? `<span style="color:#64748b;"> (${esc(it.specifications)})</span>` : ''}
          </div>
          <div style="text-align:right;font-size:11.5px;color:#475569;">${esc(it.vehicle_name || vName)}</div>
        </div>
      `).join('');

      const modsHtml = (p.modifiers || []).length
        ? `<div style="margin-top:8px;">
            <span class="p-label">Modificadores / Adicionais (Clique para ativar)</span>
            ${p.modifiers.map((m, mIdx) => {
              const sign = String(m.modifier_type).includes('discount') ? '-' : '+';
              const valFmt = String(m.modifier_type).includes('percent') ? `${m.value}%` : fmtBRL(m.value);
              return `<button type="button" class="mod-pill ${m.is_applied ? 'active' : ''}" data-pidx="${pIdx}" data-midx="${mIdx}">
                ${m.is_applied ? '✓' : '+'} ${esc(m.label)} (${sign}${valFmt})
              </button>`;
            }).join('')}
          </div>`
        : '';

      return `
        <div class="sel-prod-card">
          <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px;margin-bottom:10px;">
            <div>
              <span class="badge-v">${esc(vName)}</span>
              <strong style="font-size:14.5px;margin-left:6px;">${esc(p.name)}</strong>
            </div>
            <div style="display:flex;align-items:center;gap:8px;">
              <strong style="color:#059669;font-size:14px;">${fmtBRL(calcProductSubtotal(p))}</strong>
              <button type="button" class="btn-p btn-danger" style="padding:4px 9px;font-size:11.5px;" data-remove-pidx="${pIdx}">Remover</button>
            </div>
          </div>

          <div class="f-row-3">
            <div>
              <label class="p-label">Qtd. / Meses / Ações</label>
              <input type="number" step="0.5" min="0.5" class="p-input inp-prod-mult" data-pidx="${pIdx}" value="${p.quantity_multiplier}" />
            </div>
            <div>
              <label class="p-label">Valor Unit. Negociado (R$)</label>
              <input type="number" step="0.01" min="0" class="p-input inp-prod-price" data-pidx="${pIdx}" value="${p.negotiated_price}" />
            </div>
            <div>
              <label class="p-label">Cota / Programa Escolhido</label>
              <input type="text" class="p-input inp-prod-quota" data-pidx="${pIdx}" placeholder="Ex: Cota A, Futebol Alegria..." value="${esc(p.selected_quota || '')}" />
            </div>
          </div>

          <div style="margin-bottom:8px;">
            <label style="font-size:12px;font-weight:600;color:#334155;cursor:pointer;">
              <input type="checkbox" class="chk-prod-inst" data-pidx="${pIdx}" ${p.include_vehicle_institutional ? 'checked' : ''} />
              Incluir slide institucional e audiência de <strong>${esc(vName)}</strong> no PPTX
            </label>
          </div>

          <div>
            <span class="p-label">Entregas do Aproveitamento Comercial (Desmarque o que não entrar)</span>
            ${itemsHtml || '<div style="font-size:12px;color:#64748b;">Sem sub-itens cadastrados.</div>'}
          </div>

          ${modsHtml}
        </div>
      `;
    }).join('');

    recalcTotalsUI();
  }

  function populateFormFromCurrent() {
    const c = state.current;
    $('propTitle').value = c.title || '';
    $('propCampaign').value = c.campaign_name || '';
    $('propClientId').value = c.client_id ? String(c.client_id) : '';
    $('propClientName').value = c.client_name || '';
    $('propExecutiveId').value = c.executive_id ? String(c.executive_id) : String(CFG.userId || '');
    $('propBillingType').value = c.billing_type || 'direct';
    $('wrapPropAgency').style.display = c.billing_type === 'agency' ? 'block' : 'none';
    $('propAgencyId').value = c.agency_id ? String(c.agency_id) : '';
    $('propPeriodLabel').value = c.period_label || '';
    $('propStartDate').value = c.start_date ? String(c.start_date).slice(0, 10) : '';
    $('propEndDate').value = c.end_date ? String(c.end_date).slice(0, 10) : '';
    $('propValidUntil').value = c.valid_until ? String(c.valid_until).slice(0, 10) : '';
    $('propPaymentTerms').value = c.payment_terms || '10 DFQ';
    $('propDiscount').value = c.discount_percent || 0;
    $('propBriefing').value = c.objective_briefing || '';
    $('propGeneralObs').value = c.general_observations || '';

    const statusLabels = {
      draft: 'Rascunho',
      sent: 'Enviada',
      approved: 'Aprovada',
      converted: 'Convertida em PI(s)',
      rejected: 'Declinada',
    };
    $('proposalBadgeStatus').textContent = c.proposal_number
      ? `${c.proposal_number} • ${statusLabels[c.status] || c.status}`
      : 'Nova Proposta';

    const hasId = Boolean(c.id);
    $('btnExportPptxPrices').style.display = hasId ? 'inline-flex' : 'none';
    if ($('btnDeleteProposal')) {
      $('btnDeleteProposal').style.display = hasId ? 'inline-flex' : 'none';
    }
    $('btnExportPptxNoPrices').style.display = hasId ? 'inline-flex' : 'none';
    if ($('btnConvertToPis')) {
      $('btnConvertToPis').style.display = hasId ? 'inline-flex' : 'none';
    }
    if (hasId) {
      $('btnExportPptxPrices').href = `${CFG.routes.pptxBase}/${c.id}/pptx?prices=1`;
      $('btnExportPptxNoPrices').href = `${CFG.routes.pptxBase}/${c.id}/pptx?prices=0`;
    }

    const pis = Array.isArray(c.insertion_orders) ? c.insertion_orders : [];
    if (pis.length > 0) {
      $('convertedPisBanner').style.display = 'block';
      $('convertedPisBanner').innerHTML = `<strong>PIs geradas desta proposta:</strong> ` +
        pis.map((o) => `<a href="/pi/${o.id}/editar" target="_blank" style="margin-left:8px;color:#047857;font-weight:800;">${esc(o.pi_number)} ↗</a>`).join('');
    } else {
      $('convertedPisBanner').style.display = 'none';
    }

    renderSelectedProducts();
  }

  function renderSavedProposalsSelect() {
    $('selSavedProposal').innerHTML = '<option value="">+ Nova Proposta Comercial</option>' +
      state.proposals.map((p) => {
        const cli = p.client?.trade_name || p.client?.name || p.client_name || 'Sem cliente';
        return `<option value="${p.id}">${esc(p.proposal_number)} — ${esc(p.title)} (${esc(cli)})</option>`;
      }).join('');
    if (state.current?.id) {
      $('selSavedProposal').value = String(state.current.id);
    }
  }

  async function init() {
    state.current = blankProposal();
    try {
      const data = await api(CFG.routes.bootstrap);
      state.vehicles = data.vehicles || [];
      state.categories = data.categories || {};
      state.products = data.products || [];
      state.clients = data.clients || [];
      state.agencies = data.agencies || [];
      state.executives = data.executives || [];
      state.proposals = data.proposals || [];

      $('catFilterVehicle').innerHTML = '<option value="">Todos os veículos</option>' +
        state.vehicles.map((v) => `<option value="${v.id}">${esc(v.name)}</option>`).join('');

      $('catFilterCategory').innerHTML = '<option value="">Todas as categorias</option>' +
        Object.entries(state.categories).map(([k, v]) => `<option value="${k}">${esc(v)}</option>`).join('');

      $('propClientId').innerHTML = '<option value="">Selecionar cliente cadastrado...</option>' +
        state.clients.map((c) => `<option value="${c.id}">${esc(c.trade_name || c.name)}</option>`).join('');

      $('propAgencyId').innerHTML = '<option value="">Selecione a agência...</option>' +
        state.agencies.map((a) => `<option value="${a.id}">${esc(a.name)}</option>`).join('');

      $('propExecutiveId').innerHTML = state.executives
        .map((u) => `<option value="${u.id}">${esc(u.name)}</option>`).join('');

      renderCatalog();
      renderSavedProposalsSelect();
      populateFormFromCurrent();
    } catch (e) {
      toast(e.message, true);
    }
  }

  // Event listeners
  ['catFilterVehicle', 'catFilterCategory'].forEach((id) => $(id).addEventListener('change', renderCatalog));
  $('catSearch').addEventListener('input', renderCatalog);

  $('catalogList').addEventListener('click', (e) => {
    const btn = e.target.closest('[data-add-prod]');
    if (btn) addCatalogProduct(btn.dataset.addProd);
  });

  $('propBillingType').addEventListener('change', (e) => {
    $('wrapPropAgency').style.display = e.target.value === 'agency' ? 'block' : 'none';
  });

  $('propClientId').addEventListener('change', (e) => {
    const c = state.clients.find((x) => String(x.id) === String(e.target.value));
    if (c) $('propClientName').value = c.trade_name || c.name;
  });

  $('propDiscount').addEventListener('input', recalcTotalsUI);

  $('selectedProductsContainer').addEventListener('click', (e) => {
    const rem = e.target.closest('[data-remove-pidx]');
    if (rem) {
      state.current.products.splice(Number(rem.dataset.removePidx), 1);
      renderSelectedProducts();
      return;
    }
    const modBtn = e.target.closest('.mod-pill');
    if (modBtn) {
      const p = state.current.products[Number(modBtn.dataset.pidx)];
      const m = p?.modifiers?.[Number(modBtn.dataset.midx)];
      if (m) {
        m.is_applied = !m.is_applied;
        renderSelectedProducts();
      }
    }
  });

  $('selectedProductsContainer').addEventListener('change', (e) => {
    const pIdx = Number(e.target.dataset.pidx);
    const p = state.current.products[pIdx];
    if (!p) return;

    if (e.target.classList.contains('chk-deliv')) {
      const it = p.items[Number(e.target.dataset.iidx)];
      if (it) it.is_selected = e.target.checked;
      recalcTotalsUI();
    } else if (e.target.classList.contains('inp-deliv-qty')) {
      const it = p.items[Number(e.target.dataset.iidx)];
      if (it) it.quantity = Number(e.target.value) || 0;
      recalcTotalsUI();
    } else if (e.target.classList.contains('inp-prod-mult')) {
      p.quantity_multiplier = Math.max(0.01, Number(e.target.value) || 1);
      renderSelectedProducts();
    } else if (e.target.classList.contains('inp-prod-price')) {
      p.negotiated_price = Number(e.target.value) || 0;
      renderSelectedProducts();
    } else if (e.target.classList.contains('inp-prod-quota')) {
      p.selected_quota = e.target.value;
    } else if (e.target.classList.contains('chk-prod-inst')) {
      p.include_vehicle_institutional = e.target.checked;
    }
  });

  $('selSavedProposal').addEventListener('change', (e) => {
    const id = e.target.value;
    if (!id) {
      state.current = blankProposal();
      populateFormFromCurrent();
      return;
    }
    const found = state.proposals.find((x) => String(x.id) === String(id));
    if (found) {
      state.current = JSON.parse(JSON.stringify(found));
      populateFormFromCurrent();
    }
  });

  $('btnNewProposal').addEventListener('click', () => {
    state.current = blankProposal();
    $('selSavedProposal').value = '';
    populateFormFromCurrent();
  });

    if ($('btnDeleteProposal')) {
    $('btnDeleteProposal').addEventListener('click', async () => {
      if (!state.current.id) return;
      const num = state.current.proposal_number || `#${state.current.id}`;
      if (!confirm(`Excluir a proposta ${num}? Essa ação removerá a proposta da lista.`)) return;

      const btn = $('btnDeleteProposal');
      btn.disabled = true;
      btn.textContent = 'Excluindo...';
      try {
        await api(`${CFG.routes.deleteBase}/${state.current.id}`, 'DELETE');
        state.proposals = state.proposals.filter((x) => String(x.id) !== String(state.current.id));
        state.current = blankProposal();
        $('selSavedProposal').value = '';
        renderSavedProposalsSelect();
        populateFormFromCurrent();
        toast(`Proposta ${num} excluída.`);
      } catch (e) {
        toast(e.message, true);
      } finally {
        btn.disabled = false;
        btn.textContent = 'Excluir Proposta';
      }
    });
  }

  $('btnSaveProposal').addEventListener('click', async () => {
    const title = ($('propTitle').value || '').trim();
    if (!title) {
      toast('Informe o título da proposta.', true);
      $('propTitle').focus();
      return;
    }

    const btn = $('btnSaveProposal');
    btn.disabled = true;
    btn.textContent = 'Salvando...';
    try {
      const payload = {
        id: state.current.id,
        title,
        campaign_name: $('propCampaign').value,
        client_id: $('propClientId').value || null,
        client_name: $('propClientName').value,
        agency_id: $('propAgencyId').value || null,
        executive_id: $('propExecutiveId').value || null,
        period_label: $('propPeriodLabel').value,
        start_date: $('propStartDate').value || null,
        end_date: $('propEndDate').value || null,
        valid_until: $('propValidUntil').value || null,
        billing_type: $('propBillingType').value,
        discount_percent: Number($('propDiscount').value) || 0,
        payment_terms: $('propPaymentTerms').value,
        objective_briefing: $('propBriefing').value,
        general_observations: $('propGeneralObs').value,
        status: state.current.status || 'draft',
        products: state.current.products,
      };

      const res = await api(CFG.routes.save, 'POST', payload);
      state.current = res.proposal;

      const idx = state.proposals.findIndex((x) => String(x.id) === String(state.current.id));
      if (idx >= 0) state.proposals[idx] = state.current;
      else state.proposals.unshift(state.current);

      renderSavedProposalsSelect();
      populateFormFromCurrent();
      toast(`Proposta ${state.current.proposal_number} salva!`);
    } catch (e) {
      toast(e.message, true);
    } finally {
      btn.disabled = false;
      btn.textContent = 'Salvar Proposta';
    }
  });

  if ($('btnConvertToPis')) {
    $('btnConvertToPis').addEventListener('click', async () => {
      if (!state.current.id) return;
      if (!confirm('Aprovar esta proposta e gerar automaticamente as PIs (em rascunho) no Gestão Comercial?')) return;

      const btn = $('btnConvertToPis');
      btn.disabled = true;
      btn.textContent = 'Gerando PIs...';
      try {
        const res = await api(`${CFG.routes.convertBase}/${state.current.id}/converter-pis`, 'POST');
        state.current.status = 'converted';
        state.current.insertion_orders = res.orders || [];
        populateFormFromCurrent();
        toast(`${(res.orders || []).length} PI(s) gerada(s) com sucesso!`);
      } catch (e) {
        toast(e.message, true);
      } finally {
        btn.disabled = false;
        btn.textContent = 'Aprovar & Gerar PI(s)';
      }
    });
  }

  init();
})();