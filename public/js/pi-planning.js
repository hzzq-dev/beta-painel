(() => {
  const $ = (id) => document.getElementById(id);
  const CFG = window.PLAN_CFG || {};
  const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';

  const state = {
    vehicles: [],
    categories: {},
    pricingModes: {},
    reviewStatuses: {},
    products: [],
    clients: [],
    agencies: [],
    executives: [],
    proposals: [],
    storageBaseUrl: '/storage',
    current: null,
    editingSlidePhotos: [],
  };

  function esc(str) {
    return String(str ?? '').replace(/[&<>"']/g, (m) => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[m]));
  }

  function fmtBRL(v) {
    return (Number(v) || 0).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
  }

  function storageUrl(relPath) {
    if (!relPath) return '';
    if (/^https?:\/\//i.test(relPath) || relPath.startsWith('/')) return relPath;
    return `${state.storageBaseUrl.replace(/\/$/, '')}/${relPath.replace(/^\//, '')}`;
  }

  function getVehicleById(id) {
    return state.vehicles.find((v) => String(v.id) === String(id)) || null;
  }

  function getCatalogProductById(id) {
    return state.products.find((p) => String(p.id) === String(id)) || null;
  }

  function toast(msg, isErr = false) {
    const el = $('planToast');
    if (!el) return;
    el.textContent = msg;
    el.style.background = isErr ? '#b91c1c' : '#0f172a';
    el.style.display = 'block';
    clearTimeout(el._t);
    el._t = setTimeout(() => { el.style.display = 'none'; }, 3800);
  }

  async function api(url, method = 'GET', body = null) {
    const opts = {
      method,
      headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
    };
    if (body instanceof FormData) {
      opts.body = body;
    } else if (body !== null) {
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
      cover_title: '',
      cover_subtitle: '',
      campaign_name: '',
      client_id: '',
      client_name: '',
      client_logo_path: '',
      agency_id: '',
      agency_name: '',
      executive_id: CFG.userId || '',
      period_label: '',
      start_date: '',
      end_date: '',
      valid_until: '',
      billing_type: 'direct',
      discount_percent: 0,
      show_prices_on_product_slides: false,
      payment_terms: '10 DFQ',
      objective_briefing: '',
      general_observations: '',
      status: 'draft',
      planning_review_status: 'direct',
      executive_request_notes: '',
      planning_feedback_notes: '',
      revised_pptx_path: '',
      revised_pptx_original_name: '',
      reviewer: null,
      custom_slides: [],
      products: [],
      insertion_orders: [],
    };
  }

  function syncFormInputsToState() {
    const cur = state.current;
    if (!cur) return;
    cur.title = $('propTitle').value.trim();
    cur.cover_title = $('propCoverTitle').value.trim();
    cur.cover_subtitle = $('propCoverSubtitle').value.trim();
    cur.campaign_name = $('propCampaign').value.trim();
    cur.client_id = $('propClientId').value || null;
    cur.client_name = $('propClientName').value.trim();
    cur.executive_id = $('propExecutiveId').value || null;
    cur.billing_type = $('propBillingType').value || 'direct';
    cur.agency_id = cur.billing_type === 'agency' ? ($('propAgencyId').value || null) : null;
    cur.period_label = $('propPeriodLabel').value.trim();
    cur.start_date = $('propStartDate').value || null;
    cur.end_date = $('propEndDate').value || null;
    cur.valid_until = $('propValidUntil').value || null;
    cur.payment_terms = $('propPaymentTerms').value.trim() || '10 DFQ';
    cur.discount_percent = Number($('propDiscount').value) || 0;
    cur.show_prices_on_product_slides = $('propShowPricesOnProductSlides').checked;
    cur.objective_briefing = $('propBriefing').value.trim();
    cur.general_observations = $('propGeneralObs').value.trim();
  }

  // =========================================================================
  // CATALOGO
  // =========================================================================
  function renderCatalog() {
    const vFilter = $('catFilterVehicle').value;
    const cFilter = $('catFilterCategory').value;
    const q = ($('catSearch').value || '').trim().toLowerCase();

    const filtered = state.products.filter((p) => {
      if (vFilter && String(p.vehicle_id) !== String(vFilter)) return false;
      if (cFilter && String(p.category) !== String(cFilter)) return false;
      if (q) {
        const hay = [
          p.name, p.determination, p.frequency_schedule, p.editorial_synopsis,
          p.vehicle?.name, ...(p.items || []).map((i) => i.title),
        ].join(' ').toLowerCase();
        if (!hay.includes(q)) return false;
      }
      return true;
    });

    const box = $('catalogList');
    if (!filtered.length) {
      box.innerHTML = '<div style="color:var(--muted);font-size:13px;padding:12px;">Nenhum produto encontrado com esses filtros.</div>';
      return;
    }

    box.innerHTML = filtered.map((p) => {
      const catLabel = state.categories[p.category] || p.category || '';
      const price = Number(p.base_table_price ?? p.base_price ?? 0);
      const itemsCount = (p.items || []).length;
      return `
        <div class="cat-item">
          <div class="cat-item-head">
            <div>
              <div style="display:flex;gap:5px;flex-wrap:wrap;margin-bottom:4px;">
                <span class="badge-v">${esc(p.vehicle?.name || 'Multi-veículo')}</span>
                <span class="badge-v badge-info">${esc(catLabel)}</span>
              </div>
              <div style="font-size:13.5px;font-weight:800;">${esc(p.name)}</div>
              ${p.frequency_schedule ? `<div style="font-size:11.5px;color:var(--muted);margin-top:2px;">${esc(p.frequency_schedule)}</div>` : ''}
            </div>
            <button type="button" class="btn-p btn-sm btn-amber" data-add-prod="${p.id}">+ Incluir</button>
          </div>
          <div style="display:flex;justify-content:space-between;align-items:center;margin-top:7px;font-size:11.5px;color:var(--muted);">
            <span>${itemsCount} entrega(s)</span>
            <strong style="color:var(--text);">${price > 0 ? fmtBRL(price) : 'Sob consulta / Tabela'}</strong>
          </div>
        </div>
      `;
    }).join('');
  }

  function addCatalogProduct(prodId) {
    const src = getCatalogProductById(prodId);
    if (!src) return;
    syncFormInputsToState();

    const basePrice = Number(src.base_table_price ?? src.base_price ?? 0);
    const items = (src.items || []).map((it) => ({
      plan_product_item_id: it.id,
      vehicle_id: it.vehicle_id || src.vehicle_id,
      commercial_format_id: it.commercial_format_id || null,
      channel: it.channel || 'radio',
      title: it.title || 'Entrega',
      specifications: it.specifications || '',
      quantity: Number(it.quantity ?? it.default_quantity ?? 1),
      unit_label: it.unit_label || 'inserções',
      unit_value: Number(it.unit_value ?? 0),
      is_selected: true,
    }));

    const modifiers = (src.modifiers || []).map((m) => ({
      plan_product_modifier_id: m.id,
      label: m.label || 'Ajuste',
      modifier_type: m.modifier_type || 'percent_add',
      value: Number(m.value ?? 0),
      is_applied: Boolean(m.is_default),
    }));

    state.current.products.push({
      plan_product_id: src.id,
      vehicle_id: src.vehicle_id,
      vehicle: src.vehicle || getVehicleById(src.vehicle_id),
      name: src.name,
      category: src.category || 'patrocinio',
      determination: src.determination || '',
      frequency_schedule: src.frequency_schedule || '',
      hosts_cast: src.hosts_cast || '',
      editorial_synopsis: src.editorial_synopsis || '',
      selected_quota: src.default_quota || '',
      pricing_mode: src.pricing_mode || 'monthly',
      quantity_multiplier: 1,
      base_price: basePrice,
      negotiated_price: basePrice,
      net_talent_fee: src.net_talent_fee ?? '',
      include_vehicle_institutional: true,
      observations: src.observations || src.default_observations || '',
      reference_images: Array.isArray(src.reference_images) ? src.reference_images : [],
      items,
      modifiers,
    });

    if (!state.current.title) {
      state.current.title = `Proposta ${src.vehicle?.name ? src.vehicle.name + ' — ' : ''}${src.name}`;
      $('propTitle').value = state.current.title;
    }

    renderSelectedProducts();
    recalcTotalsUI();
    syncStoryboard(false);
    toast(`"${src.name}" adicionado à proposta.`);
  }

  // =========================================================================
  // CÁLCULO DE TOTAIS
  // =========================================================================
  function calcProductSubtotal(p) {
    const mult = Math.max(0.01, Number(p.quantity_multiplier) || 1);
    let base = (Number(p.negotiated_price) || 0) * mult;
    if (base <= 0) {
      let sumItems = 0;
      (p.items || []).forEach((it) => {
        if (it.is_selected && Number(it.unit_value) > 0) {
          const q = Number(it.quantity) > 0 ? Number(it.quantity) : 1;
          sumItems += Number(it.unit_value) * q;
        }
      });
      base = sumItems * mult;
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
    return { base, modDelta, total: Math.max(0, base + modDelta) };
  }

  function recalcTotalsUI() {
    let gross = 0;
    let mods = 0;
    (state.current?.products || []).forEach((p) => {
      const r = calcProductSubtotal(p);
      gross += r.base;
      mods += r.modDelta;
    });
    const subtotal = Math.max(0, gross + mods);
    const disc = Math.max(0, Math.min(100, Number($('propDiscount').value) || 0));
    const net = subtotal * (1 - disc / 100);

    $('totGrossLabel').textContent = fmtBRL(subtotal);
    $('totNetLabel').textContent = fmtBRL(net);
    $('selectedCountLabel').textContent = `${(state.current?.products || []).length} produto(s)`;
  }

  const openDelivProducts = new WeakSet();
  if (!document.getElementById('deliv-accordion-style')) {
    const st = document.createElement('style');
    st.id = 'deliv-accordion-style';
    st.textContent = 'summary[data-deliv-summary]::-webkit-details-marker { display: none; }';
    document.head.appendChild(st);
  }

  function renderSelectedProducts() {
    const box = $('selectedProductsContainer');
    const list = state.current?.products || [];
    if (!list.length) {
      box.innerHTML = '<div style="padding:22px;text-align:center;color:var(--muted);border:1px dashed #cbd5e1;border-radius:10px;font-size:13px;">Selecione um ou mais planos no catálogo à esquerda (ex.: Patrocínio Manhã 104 + 12 Blitz + Mídia Avulsa).</div>';
      recalcTotalsUI();
      return;
    }

    box.innerHTML = list.map((p, idx) => {
      const calc = calcProductSubtotal(p);
      const vehName = p.vehicle?.name || getVehicleById(p.vehicle_id)?.name || 'Multi-veículo';
      const itemsArr = Array.isArray(p.items) ? p.items : [];
      const selectedItemsCount = itemsArr.filter((it) => Boolean(it.is_selected)).length;
      const isDelivOpen = openDelivProducts.has(p);
      const itemsHtml = itemsArr.map((it, iIdx) => `
        <div class="deliv-row">
          <input type="checkbox" data-pidx="${idx}" data-iidx="${iIdx}" data-ifield="is_selected" ${it.is_selected ? 'checked' : ''} />
          <input type="number" step="1" min="0" class="p-input" style="padding:4px 6px;font-size:12px;" data-pidx="${idx}" data-iidx="${iIdx}" data-ifield="quantity" value="${esc(it.quantity)}" />
          <div>
            <strong>${esc(it.title)}</strong>
            ${it.specifications ? `<span style="color:var(--muted);font-size:11.5px;"> (${esc(it.specifications)})</span>` : ''}
          </div>
          <input type="number" step="0.01" min="0" class="p-input" style="padding:4px 6px;font-size:12px;" data-pidx="${idx}" data-iidx="${iIdx}" data-ifield="unit_value" value="${esc(it.unit_value || 0)}" placeholder="Valor unit." />
        </div>
      `).join('');

      const modsHtml = (p.modifiers || []).map((m, mIdx) => {
        const sign = String(m.modifier_type).includes('discount') ? '-' : '+';
        const valFmt = String(m.modifier_type).includes('percent') ? `${m.value}%` : fmtBRL(m.value);
        return `
          <label class="mod-pill ${m.is_applied ? 'active' : ''}">
            <input type="checkbox" data-pidx="${idx}" data-midx="${mIdx}" data-mfield="is_applied" ${m.is_applied ? 'checked' : ''} style="margin:0;" />
            <span>${esc(m.label)} (${sign}${valFmt})</span>
          </label>
        `;
      }).join('');

      return `
        <div class="sel-prod-card">
          <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px;margin-bottom:10px;">
            <div>
              <span class="badge-v">${esc(vehName)}</span>
              <div style="font-size:14.5px;font-weight:800;margin-top:4px;">${esc(p.name)}</div>
              ${p.frequency_schedule ? `<div style="font-size:11.5px;color:var(--muted);">${esc(p.frequency_schedule)}</div>` : ''}
            </div>
            <div style="text-align:right;">
              <div style="font-size:15px;font-weight:800;color:var(--accent-dark);">${fmtBRL(calc.total)}</div>
              <button type="button" class="btn-p btn-sm btn-danger" data-rem-prod="${idx}" style="margin-top:4px;">Remover</button>
            </div>
          </div>

          <div class="f-row-3">
            <div>
              <label class="p-label">Qtd. / Meses / Ações</label>
              <input type="number" step="0.5" min="0.5" class="p-input" data-pidx="${idx}" data-pfield="quantity_multiplier" value="${esc(p.quantity_multiplier)}" />
            </div>
            <div>
              <label class="p-label">Valor Unitário Negociado (R$)</label>
              <input type="number" step="0.01" min="0" class="p-input" data-pidx="${idx}" data-pfield="negotiated_price" value="${esc(p.negotiated_price)}" />
            </div>
            <div>
              <label class="p-label">Cota / Detalhe</label>
              <input type="text" class="p-input" data-pidx="${idx}" data-pfield="selected_quota" value="${esc(p.selected_quota || '')}" placeholder="Ex: Cota Ouro / 1 mês" />
            </div>
          </div>

          ${itemsHtml ? `
            <details class="deliv-accordion" data-pidx="${idx}" ${isDelivOpen ? 'open' : ''} style="margin:8px 0;border:1px solid #e2e8f0;border-radius:8px;background:#f8fafc;padding:7px 10px;">
              <summary data-deliv-summary="${idx}" style="list-style:none;cursor:pointer;display:flex;align-items:center;justify-content:space-between;gap:8px;user-select:none;">
                <span style="display:inline-flex;align-items:center;gap:6px;">
                  <span class="deliv-acc-arrow" style="font-size:10px;color:#475569;transition:transform .15s;display:inline-block;${isDelivOpen ? 'transform:rotate(90deg);' : ''}">&#9654;</span>
                  <span class="p-label" style="margin:0;">Entregas / Aproveitamento</span>
                </span>
                <span style="font-size:11px;font-weight:700;color:#1e293b;background:#e2e8f0;padding:2px 8px;border-radius:999px;">${selectedItemsCount} de ${itemsArr.length} selecionados</span>
              </summary>
              <div style="margin-top:8px;">${itemsHtml}</div>
            </details>
          ` : ''}
          ${modsHtml ? `<div style="margin:8px 0;"><div class="p-label">Modificadores (Adicionais / Descontos)</div><div>${modsHtml}</div></div>` : ''}

          <div style="margin-top:6px;">
            <label class="p-label">Observações deste item (opcional)</label>
            <input type="text" class="p-input" data-pidx="${idx}" data-pfield="observations" value="${esc(p.observations || '')}" placeholder="Ex: Agendamento sujeito à disponibilidade..." />
          </div>
        </div>
      `;
    }).join('');

    recalcTotalsUI();
  }

  // =========================================================================
  // MONTADOR DE LÂMINAS (STORYBOARD SEM DUPLICATAS)
  // =========================================================================
  function buildAutoSlides() {
    syncFormInputsToState();
    const cur = state.current;
    const slides = [];

    if (!cur || !Array.isArray(cur.products) || !cur.products.length) {
      return slides;
    }

    const firstProd = cur.products[0] || null;
    const primaryVehId = firstProd?.vehicle_id || state.vehicles[0]?.id || null;

    const getReadySlidesFor = (p) => {
      const cat = getCatalogProductById(p.plan_product_id);
      if (Array.isArray(p.ready_slides) && p.ready_slides.length) return p.ready_slides;
      if (Array.isArray(cat?.ready_slides) && cat.ready_slides.length) return cat.ready_slides;
      return [];
    };

    // Carrega exclusivamente as lâminas prontas do Estúdio (ou imagens de referência) de cada produto
    cur.products.forEach((p, idx) => {
      const cat = getCatalogProductById(p.plan_product_id);
      const refImgs = Array.isArray(p.reference_images) && p.reference_images.length
        ? p.reference_images
        : (Array.isArray(cat?.reference_images) ? cat.reference_images : []);
      const previewSlides = Array.isArray(p.preview_slides) && p.preview_slides.length
        ? p.preview_slides
        : (Array.isArray(cat?.preview_slides) && cat.preview_slides.length ? cat.preview_slides : []);
      const readySlides = getReadySlidesFor(p);
      const effectiveSlides = readySlides.length ? readySlides : previewSlides;

      if (effectiveSlides.length) {
        const prodKey = p.plan_product_id || `idx${idx}`;
        effectiveSlides.forEach((rs, sIdx) => {
          const previewImg = rs.preview_image
            || (Array.isArray(rs.photos) && rs.photos[0] ? rs.photos[0] : null)
            || rs.background_image
            || null;
          const bgImg = rs.background_image || (rs.canvas_json ? null : previewImg) || null;
          const imgList = previewImg ? [previewImg] : (bgImg ? [bgImg] : []);

          slides.push({
            uid: `studio_${prodKey}_${idx}_${sIdx}`,
            type: 'studio_slide',
            enabled: rs.enabled !== false,
            vehicle_id: p.vehicle_id || primaryVehId,
            product_index: idx,
            layout: rs.layout || 'canvas_16_9',
            title: rs.title || `${p.name} — Lâmina ${sIdx + 1}`,
            subtitle: rs.subtitle || (getVehicleById(p.vehicle_id)?.name || ''),
            body: rs.body || '',
            photos: imgList,
            preview_image: previewImg,
            background_image: bgImg,
            canvas_json: rs.canvas_json || null,
            text_boxes: Array.isArray(rs.text_boxes) ? JSON.parse(JSON.stringify(rs.text_boxes)) : [],
            custom_edited: false,
          });
        });
      } else if (refImgs.length) {
        refImgs.forEach((imgPath, sIdx) => {
          slides.push({
            uid: `prod_${idx}_img_${sIdx}`,
            type: 'studio_slide',
            enabled: true,
            vehicle_id: p.vehicle_id || primaryVehId,
            product_index: idx,
            layout: 'full_image',
            title: `${p.name} — Lâmina ${sIdx + 1}`,
            subtitle: getVehicleById(p.vehicle_id)?.name || '',
            body: '',
            photos: [imgPath],
            preview_image: imgPath,
            background_image: imgPath,
            text_boxes: [],
            custom_edited: false,
          });
        });
      } else {
        const selectedItems = (p.items || []).filter((it) => it.is_selected);
        const delivLines = selectedItems.map((it) => {
          const q = Number(it.quantity) > 0 ? `${String(Math.round(it.quantity)).padStart(2, '0')} ` : '';
          const spec = it.specifications ? ` (${it.specifications})` : '';
          return `• ${q}${it.title}${spec}`;
        });
        const bodyBlocks = [];
        if (p.editorial_synopsis) bodyBlocks.push(p.editorial_synopsis);
        if (p.frequency_schedule) bodyBlocks.push(`Horário / Frequência: ${p.frequency_schedule}`);
        if (delivLines.length) bodyBlocks.push(`Aproveitamento de mídia:\n${delivLines.join('\n')}`);
        if (p.hosts_cast) bodyBlocks.push(`Apresentação: ${p.hosts_cast}`);

        slides.push({
          uid: `prod_${idx}_main`,
          type: 'product_deliverables',
          enabled: true,
          vehicle_id: p.vehicle_id || primaryVehId,
          product_index: idx,
          layout: 'default',
          title: p.name,
          subtitle: [getVehicleById(p.vehicle_id)?.name, p.selected_quota, Number(p.quantity_multiplier) > 1 ? `${p.quantity_multiplier}x` : ''].filter(Boolean).join(' • '),
          body: bodyBlocks.join('\n\n') || 'Conforme escopo comercial acordado.',
          photos: [],
          custom_edited: false,
        });
      }
    });

    return slides;
  }

  function syncStoryboard(forceResetText = false) {
    const cur = state.current;
    if (!cur) return;
    const autoSlides = buildAutoSlides();
    const existing = Array.isArray(cur.custom_slides) ? cur.custom_slides : [];

    if (!existing.length) {
      cur.custom_slides = autoSlides;
      renderStoryboard();
      return;
    }

    const hasStudioSlides = autoSlides.some((s) => s.type === 'studio_slide');
    const isLegacyDuplicatedStudio = (s) =>
      s && s.type === 'custom' && typeof s.uid === 'string' && /^prod_\d+_ready_\d+_/.test(s.uid);

    const autoMap = new Map(autoSlides.map((s) => [s.uid, s]));
    const merged = [];
    const seen = new Set();

    // Preserva a ordem atual, lâminas extras manuais e edições do executivo
    existing.forEach((oldSlide) => {
      if (hasStudioSlides && isLegacyDuplicatedStudio(oldSlide)) {
        return; // limpa cópias antigas duplicadas geradas com uid aleatório
      }
      if (oldSlide.type === 'custom' || String(oldSlide.uid || '').startsWith('studio_prop_')) {
        merged.push(oldSlide);
        seen.add(oldSlide.uid);
        return;
      }
      const fresh = autoMap.get(oldSlide.uid);
      if (!fresh) return; // slide genérico ou produto removido
      seen.add(oldSlide.uid);

      if (oldSlide.custom_edited && !forceResetText) {
        merged.push({
          ...fresh,
          ...oldSlide,
          enabled: oldSlide.enabled !== false,
        });
      } else {
        merged.push({
          ...fresh,
          enabled: oldSlide.enabled !== false,
          photos: fresh.type === 'studio_slide'
            ? fresh.photos
            : ((oldSlide.custom_edited && !forceResetText) ? oldSlide.photos : (oldSlide.photos?.length ? oldSlide.photos : fresh.photos)),
          custom_edited: forceResetText ? false : Boolean(oldSlide.custom_edited),
        });
      }
    });

    // Insere novas lâminas geradas (ex.: telas do Estúdio ou novo produto) antes do resumo/contracapa
    autoSlides.forEach((fresh) => {
      if (seen.has(fresh.uid)) return;
      const insertBeforeIdx = merged.findIndex((s) => s.uid === 'summary' || s.uid === 'observations' || s.uid === 'closing');
      if (insertBeforeIdx >= 0 && fresh.uid !== 'closing' && fresh.uid !== 'summary' && fresh.uid !== 'observations') {
        merged.splice(insertBeforeIdx, 0, fresh);
      } else {
        merged.push(fresh);
      }
    });

    cur.custom_slides = merged;
    renderStoryboard();
  }

  const SLIDE_TYPE_LABELS = {
    cover: 'Capa',
    briefing: 'Briefing',
    institutional: 'Audiência / Emissora',
    product_deliverables: 'Produto / Plano',
    product_photos: 'Fotos do Produto',
    studio_slide: 'Estúdio',
    summary: 'Investimento',
    observations: 'Observações',
    closing: 'Contracapa',
    custom: 'Lâmina Extra',
  };

  function renderSlideInnerPreview(s, v, pal, photos) {
    const cardBg = pal.dark ? 'rgba(39,39,42,.92)' : 'rgba(255,255,255,.94)';
    const clientLogo = state.current?.client_logo_path || photos[0] || '';
    const clientName = state.current?.client_name || '';

    if (s.type === 'cover') {
      return `
        <div>
          ${clientName ? `<div style="font-family:var(--plan-font-condensed);font-size:8.5px;font-weight:700;color:#fde047;margin-bottom:3px;">PROPOSTA EXCLUSIVA PARA ${esc(clientName.toUpperCase())}</div>` : ''}
          <div class="sb-hero-band" style="background:${esc(pal.accent)};color:#fff;">${esc(s.title || 'PROPOSTA COMERCIAL')}</div>
          ${s.subtitle ? `<div class="sb-sub-prev" style="margin-top:5px;color:#fff;">${esc(s.subtitle)}</div>` : ''}
        </div>
        <div style="display:flex;justify-content:space-between;align-items:flex-end;font-family:var(--plan-font-condensed);font-size:8px;opacity:.85;">
          <span>REDE PAMPA • ${esc(state.current?.proposal_number || 'RASCUNHO')}</span>
          ${clientLogo ? `<img src="${esc(storageUrl(clientLogo))}" class="sb-client-badge" alt="Logo cliente" />` : ''}
        </div>
      `;
    }

    if (s.type === 'institutional') {
      return `
        <div class="sb-cols-2">
          <div class="sb-mini-card" style="background:${cardBg};color:${pal.text};">
            <strong style="color:${pal.accent};display:block;margin-bottom:2px;">APRESENTAÇÃO</strong>
            <div>${esc((s.body || '').slice(0, 160))}</div>
          </div>
          <div class="sb-mini-card" style="background:${cardBg};color:${pal.text};">
            <strong style="color:${pal.accent};display:block;margin-bottom:2px;">${esc(s.subtitle || 'AUDIÊNCIA')}</strong>
            ${photos[0] ? `<img src="${esc(storageUrl(photos[0]))}" style="width:100%;height:56px;object-fit:cover;border-radius:3px;" alt="" />` : '<div style="opacity:.75;">Perfil do público &amp; alcance</div>'}
          </div>
        </div>
      `;
    }

    if (s.type === 'summary') {
      const prods = state.current?.products || [];
      const disc = Math.max(0, Math.min(100, Number($('propDiscount')?.value) || 0));
      let sum = 0;
      const rows = prods.slice(0, 3).map((p) => {
        const tot = calcProductSubtotal(p).total;
        sum += tot;
        return `<tr><td>${esc(p.name)}</td><td style="text-align:right;">${fmtBRL(tot)}</td></tr>`;
      }).join('');
      const net = sum * (1 - disc / 100);
      return `
        <div class="sb-mini-card" style="background:${cardBg};color:${pal.text};flex:1;">
          <div style="font-family:var(--plan-font-heading);font-weight:800;font-size:10px;color:${pal.accent};margin-bottom:3px;">${esc(s.title)}</div>
          <table class="sb-mini-table">
            <thead><tr><th style="background:${esc(pal.accent)};">Item</th><th style="background:${esc(pal.accent)};text-align:right;">Valor</th></tr></thead>
            <tbody>${rows || '<tr><td colspan="2">Sem itens</td></tr>'}</tbody>
          </table>
          <div style="margin-top:4px;font-family:var(--plan-font-heading);font-weight:800;font-size:9.5px;text-align:right;">Total: ${fmtBRL(net)}</div>
        </div>
      `;
    }

    if (photos.length && s.type !== 'closing') {
      return `
        <div class="sb-cols-2">
          <div class="sb-mini-card" style="background:${cardBg};color:${pal.text};">
            <div style="font-family:var(--plan-font-heading);font-weight:800;font-size:9.5px;color:${pal.accent};margin-bottom:2px;">${esc(s.title)}</div>
            <div>${esc((s.body || '').slice(0, 150))}</div>
          </div>
          <div class="sb-mini-card" style="background:${cardBg};display:flex;align-items:center;justify-content:center;">
            <img src="${esc(storageUrl(photos[0]))}" style="max-width:100%;max-height:100%;object-fit:contain;border-radius:3px;" alt="" />
          </div>
        </div>
      `;
    }

    return `
      <div class="sb-mini-card" style="background:${cardBg};color:${pal.text};flex:1;">
        <div style="font-family:var(--plan-font-heading);font-weight:800;font-size:10px;color:${pal.accent};margin-bottom:2px;">${esc(s.title)}</div>
        ${s.subtitle ? `<div style="font-family:var(--plan-font-condensed);font-weight:700;margin-bottom:2px;">${esc(s.subtitle)}</div>` : ''}
        <div>${esc((s.body || '').slice(0, 220))}</div>
      </div>
    `;
  }

  function isClosingSlide(slide) {
    const t = String(slide?.type || '').toLowerCase();
    return t === 'summary' || t === 'closing' || t === 'backcover' || t === 'investment' || t === 'deliverables';
  }

  function orderSlidesPlanByPlanWithClosingAtEnd(slides) {
    if (!Array.isArray(slides)) return [];
    const opening = [];
    const planAndCustom = [];
    const closing = [];
    for (const s of slides) {
      if (!s || typeof s !== 'object') continue;
      if (s.type === 'cover') {
        opening.push(s);
      } else if (isClosingSlide(s)) {
        closing.push(s);
      } else {
        planAndCustom.push(s);
      }
    }
    return [...opening, ...planAndCustom, ...closing];
  }

  function ensureSlideCanvasData(slide) {
    if (!slide || typeof slide !== 'object') return slide;
    if (!slide.background_image && Array.isArray(slide.photos) && slide.photos[0]) {
      slide.background_image = slide.photos[0];
    }
    if (!Array.isArray(slide.text_boxes)) {
      slide.text_boxes = [];
    }
    return slide;
  }

  function addTextBoxToSlide(slide, opts = {}) {
    ensureSlideCanvasData(slide);
    slide.text_boxes.push({
      id: 'tb-' + Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 6),
      text: opts.text ?? 'Novo texto na lâmina',
      x: typeof opts.x === 'number' ? opts.x : 12,
      y: typeof opts.y === 'number' ? opts.y : 18,
      fontSize: typeof opts.fontSize === 'number' ? opts.fontSize : 22,
      color: opts.color || '#FFFFFF',
      align: opts.align || 'left',
    });
  }

  function ensureStudioLinkButton() {
    if ($('btnOpenPlanStudio')) return $('btnOpenPlanStudio');
    const saveBtn = $('btnSaveProposal');
    const host = saveBtn?.parentElement || $('storyboardList')?.parentElement;
    if (!host) return null;

    const a = document.createElement('a');
    a.id = 'btnOpenPlanStudio';
    a.href = '/planejamento/estudio';
    a.className = 'btn-p btn-sm btn-outline';
    a.textContent = 'Estúdio Visual 16:9';

    a.addEventListener('click', () => {
      const pid = state.current?.products?.[0]?.plan_product_id || state.current?.products?.[0]?.id;
      a.href = pid ? `/planejamento/estudio/${pid}` : '/planejamento/estudio';
    });

    host.insertBefore(a, saveBtn || null);
    return a;
  }

  function ensureSaveReadySlidesButton() {
    if ($('btnSaveReadySlidesToPlan')) return $('btnSaveReadySlidesToPlan');
    const sbList = $('storyboardList');
    const savePropBtn = $('btnSaveProposal');
    const anchor = sbList?.parentElement || savePropBtn?.parentElement;
    if (!anchor) return null;

    const wrap = document.createElement('div');
    wrap.style.cssText = 'display:flex;justify-content:flex-end;margin-top:10px;gap:8px;flex-wrap:wrap;';

    const btn = document.createElement('button');
    btn.type = 'button';
    btn.id = 'btnSaveReadySlidesToPlan';
    btn.className = 'btn-p btn-sm btn-outline';
    btn.textContent = 'Salvar Lâminas atuais como Prontas do Plano';

    btn.addEventListener('click', async () => {
      try {
        syncFormInputsToState();
        const cur = state.current;
        const firstProd = cur?.products?.[0];
        if (!firstProd) {
          toast('Adicione ao menos um plano/produto à proposta antes de salvar lâminas prontas.', true);
          return;
        }

        const slidesToSave = (cur.custom_slides || [])
          .filter((s) => s && s.enabled !== false && !['cover', 'summary', 'observations', 'closing'].includes(s.type))
          .map((s) => ({
            type: s.type || (s.canvas_json ? 'studio_slide' : 'custom'),
            enabled: true,
            layout: s.layout || (s.canvas_json ? 'canvas_16_9' : 'full_image'),
            title: s.title || '',
            subtitle: s.subtitle || '',
            body: s.body || '',
            notes: String(s.notes || ''),
            photos: Array.isArray(s.photos) ? [...s.photos] : [],
            background_image: s.background_image || (Array.isArray(s.photos) ? s.photos[0] : null) || null,
            preview_image: s.preview_image || null,
            canvas_json: s.canvas_json ? JSON.parse(JSON.stringify(s.canvas_json)) : null,
            text_boxes: Array.isArray(s.text_boxes) ? JSON.parse(JSON.stringify(s.text_boxes)) : [],
          }));

        if (!slidesToSave.length) {
          toast('Nenhuma lâmina ativa do plano encontrada no storyboard para salvar.', true);
          return;
        }

        firstProd.ready_slides = JSON.parse(JSON.stringify(slidesToSave));
        const cat = getCatalogProductById(firstProd.plan_product_id);
        if (cat) {
          cat.ready_slides = JSON.parse(JSON.stringify(slidesToSave));
        }

        btn.disabled = true;
        await saveCurrentProposal(false);
        toast(`Salvas ${slidesToSave.length} lâmina(s) pronta(s) no plano "${firstProd.name}".`);
      } catch (err) {
        toast(err.message || 'Erro ao salvar lâminas prontas.', true);
      } finally {
        btn.disabled = false;
      }
    });

    wrap.appendChild(btn);
    if (sbList && sbList.parentElement) {
      sbList.parentElement.appendChild(wrap);
    } else if (savePropBtn && savePropBtn.parentElement) {
      savePropBtn.parentElement.insertBefore(wrap, savePropBtn);
    }
    return btn;
  }

  function renderStoryboard() {
    const box = $('storyboardList');
    const slides = state.current?.custom_slides || [];
    const activeCount = slides.filter((s) => s.enabled !== false).length;
    $('storyboardCount').textContent = `(${activeCount} ativa(s) de ${slides.length})`;

    if (!slides.length) {
      box.innerHTML = '<div style="grid-column:1/-1;padding:22px;text-align:center;color:var(--muted);border:1px dashed #cbd5e1;border-radius:10px;font-size:13px;">Nenhuma lâmina nesta proposta ainda. Selecione um plano no catálogo à esquerda ou clique em <strong>Abrir no Estúdio</strong>.</div>';
      return;
    }

    let activeSeq = 0;
    box.innerHTML = slides.map((s, idx) => {
      const enabled = s.enabled !== false;
      if (enabled) activeSeq++;
      const v = getVehicleById(s.vehicle_id) || state.vehicles[0] || {};
      const dark = s.type === 'cover' || Boolean(v.pptx_dark_theme);
      const bg = s.type === 'cover'
        ? (v.pptx_bg_color || '#5B117A')
        : (v.pptx_dark_theme ? (v.pptx_bg_color || '#18181B') : '#F3F4F6');
      const accent = v.pptx_accent_color || '#EC1E79';
      const txtColor = dark ? '#FFFFFF' : '#1F2937';
      const photos = Array.isArray(s.photos) ? s.photos : [];
      const typeLabel = SLIDE_TYPE_LABELS[s.type] || s.type;
      const vLogo = v.logo_path ? storageUrl(v.logo_path) : '';

      const studioImg = s.preview_image || (photos[0] || '') || s.background_image || '';
      const isStudioFull = (s.type === 'studio_slide' || s.layout === 'canvas_16_9' || s.layout === 'full_image') && Boolean(studioImg);

      return `
        <div class="sb-card ${enabled ? '' : 'is-hidden'}">
          ${isStudioFull ? `
          <div class="sb-preview" style="position:relative;padding:0;overflow:hidden;background:#0f172a;color:#fff;">
            <img src="${esc(storageUrl(studioImg))}" alt="${esc(s.title || '')}" style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover;display:block;" />
            <div class="sb-top-strip" style="position:relative;z-index:2;padding:6px 8px;background:linear-gradient(180deg,rgba(15,23,42,.68),rgba(15,23,42,0));">
              <div style="display:flex;gap:4px;align-items:center;">
                <span class="sb-num-pill">${enabled ? `Slide ${activeSeq}` : 'Oculto'} • ${esc(typeLabel)}</span>
                ${s.custom_edited ? '<span class="sb-num-pill" style="background:#d97706;">Editado</span>' : ''}
              </div>
            </div>
          </div>
          ` : `
          <div class="sb-preview" style="background:${esc(bg)};color:${txtColor};">
            <div class="sb-preview-bar" style="background:${esc(accent)};"></div>
            <div class="sb-top-strip">
              <div style="display:flex;gap:4px;align-items:center;">
                <span class="sb-num-pill">${enabled ? `Slide ${activeSeq}` : 'Oculto'} • ${esc(typeLabel)}</span>
                ${s.custom_edited ? '<span class="sb-num-pill" style="background:#d97706;">Editado</span>' : ''}
              </div>
              ${vLogo ? `<img src="${esc(vLogo)}" class="sb-veh-logo" alt="${esc(v.name || '')}" />` : `<span style="font-family:var(--plan-font-condensed);font-size:9px;font-weight:700;opacity:.85;">${esc(v.sigla || v.name || '')}</span>`}
            </div>
            ${renderSlideInnerPreview(s, v, { dark, bg, accent, text: txtColor }, photos)}
          </div>
          `}
          <div class="sb-controls">
            <label style="display:inline-flex;align-items:center;gap:5px;font-size:11.5px;font-weight:700;cursor:pointer;">
              <input type="checkbox" data-sb-toggle="${idx}" ${enabled ? 'checked' : ''} style="margin:0;" />
              Incluir
            </label>
            <div style="display:flex;gap:4px;">
              <button type="button" class="btn-p btn-sm btn-outline" data-sb-move="${idx}:-1" ${idx === 0 ? 'disabled' : ''} title="Mover">←</button>
              <button type="button" class="btn-p btn-sm btn-outline" data-sb-move="${idx}:1" ${idx === slides.length - 1 ? 'disabled' : ''} title="Mover">→</button>
              <button type="button" class="btn-p btn-sm btn-amber" data-sb-edit="${idx}">Editar</button>
              ${(s.type === 'custom' || String(s.uid || '').startsWith('studio_prop_')) ? `<button type="button" class="btn-p btn-sm btn-danger" data-sb-del="${idx}" title="Excluir lâmina">×</button>` : ''}
            </div>
          </div>
        </div>
      `;
    }).join('');
  }

  // =========================================================================
  // MODAL DE EDIÇÃO DE LÂMINA (TEXTOS + FOTOS)
  // =========================================================================
  function renderEditSlidePhotos() {
    const grid = $('sePhotosGrid');
    const photos = state.editingSlidePhotos || [];
    if (!photos.length) {
      grid.innerHTML = '<div style="font-size:12px;color:var(--muted);grid-column:1/-1;">Nenhuma foto vinculada a esta lâmina.</div>';
      return;
    }
    grid.innerHTML = photos.map((path, i) => `
      <div class="photo-tile">
        <img src="${esc(storageUrl(path))}" alt="Foto ${i + 1}" />
        <button type="button" data-del-slide-photo="${i}" title="Remover foto">×</button>
      </div>
    `).join('');
  }

  let editingSlideTextBoxes = [];
  let selectedTextBoxId = null;

  function ensureSlideCanvasHost() {
    let host = $('slideCanvasEditorHost');
    if (host) return host;
    const saveBtn = $('btnSaveSlideModal');
    if (!saveBtn || !saveBtn.parentElement) return null;
    host = document.createElement('div');
    host.id = 'slideCanvasEditorHost';
    host.style.cssText = 'margin:14px 0;padding:12px;border:1px solid var(--border,#e5e7eb);border-radius:10px;background:#f9fafb;';
    saveBtn.parentElement.insertBefore(host, saveBtn);
    return host;
  }

  function renderSlideCanvasEditor() {
    const host = ensureSlideCanvasHost();
    if (!host) return;

    const bgPath = (state.editingSlidePhotos && state.editingSlidePhotos[0]) || '';
    const bgUrl = bgPath ? storageUrl(bgPath) : '';
    const activeBox = editingSlideTextBoxes.find((b) => b.id === selectedTextBoxId) || editingSlideTextBoxes[0] || null;
    if (activeBox && !selectedTextBoxId) selectedTextBoxId = activeBox.id;

    host.innerHTML = `
      <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:8px;flex-wrap:wrap;">
        <strong style="font-size:13px;">Textos sobre a Imagem da Lâmina (arraste para posicionar)</strong>
        <button type="button" id="btnAddCanvasTextBox" class="btn-p btn-sm btn-blue">+ Adicionar Texto</button>
      </div>
      <div id="slideCanvasStage" style="position:relative;width:100%;aspect-ratio:16/9;background:#111827;border-radius:8px;overflow:hidden;border:1px solid #d1d5db;user-select:none;">
        ${bgUrl ? `<img src="${esc(bgUrl)}" alt="" style="width:100%;height:100%;object-fit:cover;display:block;pointer-events:none;" />` : `<div style="position:inset:0;width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:#9ca3af;font-size:12px;">Adicione uma foto na lâmina acima para usar como fundo visual ou posicione textos aqui.</div>`}
        ${editingSlideTextBoxes.map((b) => {
          const isSel = activeBox && b.id === activeBox.id;
          return `<div data-tb-id="${esc(b.id)}" style="position:absolute;left:${Number(b.x) || 0}%;top:${Number(b.y) || 0}%;font-size:${Math.max(10, Math.min(48, Number(b.fontSize) || 18))}px;color:${esc(b.color || '#ffffff')};text-align:${esc(b.align || 'left')};font-weight:700;line-height:1.2;white-space:pre-line;cursor:move;padding:2px 6px;border-radius:4px;outline:${isSel ? '2px dashed #f59e0b' : '1px dashed rgba(255,255,255,0.35)'};background:rgba(0,0,0,0.22);max-width:80%;">${esc(b.text || '')}</div>`;
        }).join('')}
      </div>
      ${activeBox ? `
        <div style="display:grid;grid-template-columns:2fr 1fr 1fr 1fr auto;gap:8px;margin-top:10px;align-items:end;">
          <div>
            <label style="display:block;font-size:11px;font-weight:600;margin-bottom:3px;">Texto da Caixa</label>
            <input type="text" id="tbEditText" value="${esc(activeBox.text || '')}" style="width:100%;padding:6px 8px;border:1px solid #d1d5db;border-radius:6px;font-size:12px;" />
          </div>
          <div>
            <label style="display:block;font-size:11px;font-weight:600;margin-bottom:3px;">Tamanho (px)</label>
            <input type="number" id="tbEditSize" min="10" max="64" value="${Number(activeBox.fontSize) || 20}" style="width:100%;padding:6px 8px;border:1px solid #d1d5db;border-radius:6px;font-size:12px;" />
          </div>
          <div>
            <label style="display:block;font-size:11px;font-weight:600;margin-bottom:3px;">Cor</label>
            <input type="color" id="tbEditColor" value="${esc(/^#[0-9A-Fa-f]{6}$/.test(activeBox.color || '') ? activeBox.color : '#ffffff')}" style="width:100%;height:30px;padding:1px;border:1px solid #d1d5db;border-radius:6px;cursor:pointer;" />
          </div>
          <div>
            <label style="display:block;font-size:11px;font-weight:600;margin-bottom:3px;">Alinhamento</label>
            <select id="tbEditAlign" style="width:100%;padding:6px 8px;border:1px solid #d1d5db;border-radius:6px;font-size:12px;">
              <option value="left" ${activeBox.align === 'left' ? 'selected' : ''}>Esquerda</option>
              <option value="center" ${activeBox.align === 'center' ? 'selected' : ''}>Centro</option>
              <option value="right" ${activeBox.align === 'right' ? 'selected' : ''}>Direita</option>
            </select>
          </div>
          <button type="button" id="btnDelCanvasTextBox" class="btn-p btn-sm btn-outline" style="color:#dc2626;border-color:#fca5a5;">Remover</button>
        </div>
      ` : ''}
    `;

    $('btnAddCanvasTextBox')?.addEventListener('click', () => {
      const nb = {
        id: 'tb-' + Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 5),
        text: 'Novo texto',
        x: 10,
        y: 15,
        fontSize: 22,
        color: '#ffffff',
        align: 'left',
      };
      editingSlideTextBoxes.push(nb);
      selectedTextBoxId = nb.id;
      renderSlideCanvasEditor();
    });

    $('tbEditText')?.addEventListener('input', (e) => {
      if (!activeBox) return;
      activeBox.text = e.target.value;
      renderSlideCanvasEditor();
    });
    $('tbEditSize')?.addEventListener('input', (e) => {
      if (!activeBox) return;
      activeBox.fontSize = Math.max(10, Math.min(64, Number(e.target.value) || 20));
      renderSlideCanvasEditor();
    });
    $('tbEditColor')?.addEventListener('input', (e) => {
      if (!activeBox) return;
      activeBox.color = e.target.value;
      renderSlideCanvasEditor();
    });
    $('tbEditAlign')?.addEventListener('change', (e) => {
      if (!activeBox) return;
      activeBox.align = e.target.value;
      renderSlideCanvasEditor();
    });
    $('btnDelCanvasTextBox')?.addEventListener('click', () => {
      if (!activeBox) return;
      editingSlideTextBoxes = editingSlideTextBoxes.filter((b) => b.id !== activeBox.id);
      selectedTextBoxId = editingSlideTextBoxes[0]?.id || null;
      renderSlideCanvasEditor();
    });

    const stage = $('slideCanvasStage');
    stage?.querySelectorAll('[data-tb-id]').forEach((el) => {
      el.addEventListener('mousedown', (ev) => {
        ev.preventDefault();
        const id = el.getAttribute('data-tb-id');
        selectedTextBoxId = id;
        const box = editingSlideTextBoxes.find((b) => b.id === id);
        if (!box) return;
        const rect = stage.getBoundingClientRect();
        const onMove = (moveEv) => {
          const pctX = ((moveEv.clientX - rect.left) / Math.max(1, rect.width)) * 100;
          const pctY = ((moveEv.clientY - rect.top) / Math.max(1, rect.height)) * 100;
          box.x = Math.max(0, Math.min(90, Math.round(pctX)));
          box.y = Math.max(0, Math.min(90, Math.round(pctY)));
          el.style.left = box.x + '%';
          el.style.top = box.y + '%';
        };
        const onUp = () => {
          document.removeEventListener('mousemove', onMove);
          document.removeEventListener('mouseup', onUp);
          renderSlideCanvasEditor();
        };
        document.addEventListener('mousemove', onMove);
        document.addEventListener('mouseup', onUp);
      });
    });
  }

  function isStudioEditableSlide(s) {
    if (!s || typeof s !== 'object') return false;
    return s.type === 'studio_slide'
      || s.type === 'custom'
      || s.layout === 'canvas_16_9'
      || s.layout === 'full_image'
      || Boolean(s.canvas_json && typeof s.canvas_json === 'object');
  }

  let proposalStudioPendingPayload = null;

  function ensureProposalStudioModal() {
    let modal = document.getElementById('proposalStudioModal');
    if (modal) return modal;

    modal = document.createElement('div');
    modal.id = 'proposalStudioModal';
    modal.style.cssText = 'position:fixed;inset:0;z-index:99999;background:rgba(2,6,23,.82);display:none;align-items:stretch;justify-content:stretch;padding:12px;';
    modal.innerHTML = `
      <div style="width:100%;height:100%;border-radius:14px;overflow:hidden;border:1px solid rgba(148,163,184,.25);box-shadow:0 24px 60px rgba(0,0,0,.55);background:#0f172a;display:flex;flex-direction:column;">
        <iframe id="proposalStudioFrame" src="about:blank" style="width:100%;height:100%;border:0;display:block;flex:1;" title="Estúdio de Lâminas da Proposta"></iframe>
      </div>
    `;
    document.body.appendChild(modal);

    window.addEventListener('message', (event) => {
      if (event.origin !== window.location.origin) return;
      const msg = event.data;
      if (!msg || typeof msg !== 'object') return;

      const iframe = document.getElementById('proposalStudioFrame');

      if (msg.type === 'STUDIO_PROPOSAL_READY' && proposalStudioPendingPayload && iframe?.contentWindow) {
        iframe.contentWindow.postMessage({
          type: 'STUDIO_PROPOSAL_INIT',
          ...proposalStudioPendingPayload,
        }, window.location.origin);
        return;
      }

      if (msg.type === 'STUDIO_PROPOSAL_CLOSE') {
        closeProposalStudioModal();
        return;
      }

      if (msg.type === 'STUDIO_PROPOSAL_SAVE' && Array.isArray(msg.slides)) {
        const curSlides = Array.isArray(state.current?.custom_slides) ? state.current.custom_slides : [];
        let firstStudioPos = curSlides.findIndex((s) => isStudioEditableSlide(s));
        if (firstStudioPos < 0) firstStudioPos = curSlides.length;

        const before = curSlides.slice(0, firstStudioPos).filter((s) => !isStudioEditableSlide(s));
        const after = curSlides.slice(firstStudioPos).filter((s) => !isStudioEditableSlide(s));

        state.current.custom_slides = [...before, ...msg.slides, ...after];
        renderStoryboard();
        closeProposalStudioModal();
        if (typeof toast === 'function') {
          toast('Lâminas atualizadas nesta proposta! Clique em Salvar Proposta para gravar.');
        }
      }
    });

    return modal;
  }

  function closeProposalStudioModal() {
    const modal = document.getElementById('proposalStudioModal');
    const iframe = document.getElementById('proposalStudioFrame');
    proposalStudioPendingPayload = null;
    if (iframe) iframe.src = 'about:blank';
    if (modal) modal.style.display = 'none';
    document.body.style.overflow = '';
  }

  function openProposalStudioModal(clickedIdx) {
    const curSlides = Array.isArray(state.current?.custom_slides) ? state.current.custom_slides : [];
    const studioSlides = [];
    let targetStudioIdx = 0;

    curSlides.forEach((s, i) => {
      if (!isStudioEditableSlide(s)) return;
      if (i === clickedIdx) targetStudioIdx = studioSlides.length;
      studioSlides.push(JSON.parse(JSON.stringify(s)));
    });

    const primaryVehId = state.current?.products?.[0]?.vehicle_id || state.vehicles?.[0]?.id || null;
    proposalStudioPendingPayload = {
      slides: studioSlides,
      activeIndex: targetStudioIdx,
      defaultVehicleId: primaryVehId,
      proposalTitle: state.current?.title || state.current?.client_name || 'Proposta em edição',
    };

    const modal = ensureProposalStudioModal();
    const iframe = document.getElementById('proposalStudioFrame');
    const baseUrl = window.PLAN_STUDIO_URL || '/planejamento/estudio';
    const sep = baseUrl.includes('?') ? '&' : '?';

    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
    iframe.src = `${baseUrl}${sep}mode=proposal&_t=${Date.now()}`;
  }

    async function openProposalInOnlyOffice() {
    const btn = $('btnOpenProposalOnlyOffice');
    const baseUrl = btn?.dataset?.baseUrl || '/planejamento/onlyoffice/propostas';
    let tab = null;
    try {
      if (btn) btn.disabled = true;
      if (!state.current?.id) {
        tab = window.open('about:blank', '_blank');
        await saveCurrentProposal(false);
      }
      const id = state.current?.id;
      if (!id) {
        if (tab) tab.close();
        alert('Salve a proposta primeiro para abrir no ONLYOFFICE.');
        return;
      }
      const targetUrl = `${baseUrl}/${id}`;
      if (tab) {
        tab.location.href = targetUrl;
      } else {
        window.open(targetUrl, '_blank');
      }
    } catch (err) {
      if (tab) tab.close();
      alert(err?.message || 'Não foi possível salvar a proposta antes de abrir o ONLYOFFICE.');
    } finally {
      if (btn) btn.disabled = false;
    }
  }

  function openSlideEditor(idx) {
    const slide = state.current?.custom_slides?.[idx];
    if (!slide) return;
    if (isStudioEditableSlide(slide)) {
      openProposalInOnlyOffice();
      return;
    }
    $('seUid').value = slide.uid;
    $('slideEditModalTitle').textContent = `Editar Lâmina — ${SLIDE_TYPE_LABELS[slide.type] || slide.type}`;
    $('seTitle').value = slide.title || '';
    $('seSubtitle').value = slide.subtitle || '';
    $('seBody').value = slide.body || '';
    $('seLayout').value = slide.layout || 'text_photo';

    $('seVehicleId').innerHTML = state.vehicles.map((v) =>
      `<option value="${v.id}" ${String(v.id) === String(slide.vehicle_id) ? 'selected' : ''}>${esc(v.name)}</option>`
    ).join('');

    $('seCustomOptionsRow').style.display = slide.type === 'custom' ? 'grid' : 'none';
    state.editingSlidePhotos = Array.isArray(slide.photos) ? [...slide.photos] : [];
    renderEditSlidePhotos();
    editingSlideTextBoxes = Array.isArray(slide.text_boxes) ? JSON.parse(JSON.stringify(slide.text_boxes)) : [];
    selectedTextBoxId = editingSlideTextBoxes[0]?.id || null;
    renderSlideCanvasEditor();
    $('slideEditModal').classList.add('open');
  }

  function closeSlideEditor() {
    $('slideEditModal').classList.remove('open');
  }

  // =========================================================================
  // LOGO DO CLIENTE + BANNERS DE REVISÃO
  // =========================================================================
  function renderClientLogoUI() {
    const path = state.current?.client_logo_path || '';
    const box = $('clientLogoPreview');
    if (path) {
      box.innerHTML = `<img src="${esc(storageUrl(path))}" alt="Logo do Cliente" />`;
      $('btnRemoveClientLogo').style.display = 'inline-flex';
    } else {
      box.innerHTML = '<span style="font-size:10px;color:#94a3b8;text-align:center;">Sem logo</span>';
      $('btnRemoveClientLogo').style.display = 'none';
    }
  }

  function renderReviewBanner() {
    const cur = state.current;
    const banner = $('planningReviewBanner');
    const badge = $('proposalReviewBadge');
    const st = cur?.planning_review_status || 'direct';
    const label = state.reviewStatuses[st] || st;

    badge.textContent = label;
    badge.className = 'badge-v ' + (
      st === 'pending_review' ? '' :
      st === 'approved_by_planning' ? 'badge-ok' :
      st === 'returned_to_executive' ? 'badge-err' : 'badge-info'
    );

    const hasRevised = Boolean(cur?.revised_pptx_path);
    if (st === 'direct' && !hasRevised && !cur?.planning_feedback_notes) {
      banner.style.display = 'none';
      return;
    }

    let bg = '#eff6ff', bd = '#93c5fd', title = 'Status no Planejamento';
    if (st === 'pending_review') {
      bg = '#fffbeb'; bd = '#fcd34d'; title = 'Enviada para o Planejamento (Esperando Aprovação)';
    } else if (st === 'approved_by_planning') {
      bg = '#ecfdf5'; bd = '#6ee7b7'; title = 'Aprovada e Liberada pelo Planejamento';
    } else if (st === 'returned_to_executive') {
      bg = '#fef2f2'; bd = '#fca5a5'; title = 'Devolvida pelo Planejamento com Observações';
    }

    const parts = [`<div style="font-weight:800;font-size:13.5px;margin-bottom:4px;">${title}</div>`];
    if (cur.executive_request_notes) {
      parts.push(`<div style="font-size:12.5px;margin-bottom:4px;"><strong>Recado enviado:</strong> ${esc(cur.executive_request_notes)}</div>`);
    }
    if (cur.planning_feedback_notes) {
      const revName = cur.reviewer?.name ? ` (${esc(cur.reviewer.name)})` : '';
      parts.push(`<div style="font-size:12.5px;margin-bottom:4px;"><strong>Retorno do Planejamento${revName}:</strong> ${esc(cur.planning_feedback_notes)}</div>`);
    }
    if (hasRevised && cur.id) {
      const urlFinal = `${CFG.routes.pptxBase}/${cur.id}/pptx`;
      parts.push(`<div style="margin-top:6px;font-size:12.5px;"><strong>PPTX Revisado disponível:</strong> <a href="${urlFinal}" class="btn-p btn-sm btn-green" style="margin-left:6px;">Baixar PPTX Revisado (${esc(cur.revised_pptx_original_name || 'arquivo final')})</a></div>`);
    }

    banner.style.background = bg;
    banner.style.borderColor = bd;
    banner.innerHTML = parts.join('');
    banner.style.display = 'block';
  }

  // =========================================================================
  // POPULAR FORMULÁRIO A PARTIR DA PROPOSTA ATUAL
  // =========================================================================
  function populateFormFromCurrent() {
    const cur = state.current || blankProposal();
    state.current = cur;

    $('propTitle').value = cur.title || '';
    $('propCoverTitle').value = cur.cover_title || '';
    $('propCoverSubtitle').value = cur.cover_subtitle || '';
    $('propCampaign').value = cur.campaign_name || '';
    $('propClientId').value = cur.client_id || '';
    $('propClientName').value = cur.client_name || '';
    $('propExecutiveId').value = cur.executive_id || CFG.userId || '';
    $('propBillingType').value = cur.billing_type || 'direct';
    $('wrapPropAgency').style.display = cur.billing_type === 'agency' ? 'block' : 'none';
    $('propAgencyId').value = cur.agency_id || '';
    $('propPeriodLabel').value = cur.period_label || '';
    $('propStartDate').value = (cur.start_date || '').slice(0, 10);
    $('propEndDate').value = (cur.end_date || '').slice(0, 10);
    $('propValidUntil').value = (cur.valid_until || '').slice(0, 10);
    $('propPaymentTerms').value = cur.payment_terms || '10 DFQ';
    $('propDiscount').value = cur.discount_percent ?? 0;
    $('propShowPricesOnProductSlides').checked = Boolean(cur.show_prices_on_product_slides);
    $('propBriefing').value = cur.objective_briefing || '';
    $('propGeneralObs').value = cur.general_observations || '';

    const statusMap = { draft: 'Rascunho', sent: 'Enviada', approved: 'Aprovada', converted: 'Convertida em PI', rejected: 'Declinada' };
    $('proposalBadgeStatus').textContent = (cur.proposal_number ? cur.proposal_number + ' • ' : '') + (statusMap[cur.status] || cur.status || 'Rascunho');

    const hasId = Boolean(cur.id);
    const hasRevised = Boolean(cur.revised_pptx_path);
    $('btnDeleteProposal').style.display = hasId ? 'inline-flex' : 'none';
    $('btnExportPptxPrices').style.display = hasId ? 'inline-flex' : 'none';
    $('btnExportPptxNoPrices').style.display = hasId ? 'inline-flex' : 'none';
    $('btnExportPptxSystem').style.display = (hasId && hasRevised) ? 'inline-flex' : 'none';
    if ($('btnConvertToPis')) {
      $('btnConvertToPis').style.display = (hasId && (cur.products || []).length > 0) ? 'inline-flex' : 'none';
    }

    if (hasId) {
      $('btnExportPptxPrices').href = `${CFG.routes.pptxBase}/${cur.id}/pptx?prices=1`;
      $('btnExportPptxPrices').textContent = hasRevised ? 'Baixar PPTX Revisado' : 'Baixar PPTX (Com Valores)';
      $('btnExportPptxSystem').href = `${CFG.routes.pptxBase}/${cur.id}/pptx?prices=1&source=system`;
      $('btnExportPptxNoPrices').href = `${CFG.routes.pptxBase}/${cur.id}/pptx?prices=0&source=system`;
    }

    // Banner de PIs convertidas
    const pisBanner = $('convertedPisBanner');
    const orders = cur.insertion_orders || [];
    if (orders.length) {
      pisBanner.innerHTML = '<strong>PIs geradas desta proposta:</strong> ' + orders.map((o) =>
        `<a href="/pi/${o.id}/editar" target="_blank" class="btn-p btn-sm btn-green" style="margin-left:6px;">${esc(o.pi_number)} ↗</a>`
      ).join('');
      pisBanner.style.display = 'block';
    } else {
      pisBanner.style.display = 'none';
    }

    renderClientLogoUI();
    renderReviewBanner();
    renderSelectedProducts();
    syncStoryboard(false);
  }

  function renderSavedProposalsSelect() {
    const sel = $('selSavedProposal');
    const curId = state.current?.id ? String(state.current.id) : '';
    const revTag = (st) => st === 'pending_review' ? ' [Aguard. Planej.]' : st === 'approved_by_planning' ? ' [Aprov. Planej.]' : st === 'returned_to_executive' ? ' [Ajuste Planej.]' : '';

    sel.innerHTML = '<option value="">+ Nova Proposta Comercial</option>' + state.proposals.map((p) =>
      `<option value="${p.id}" ${String(p.id) === curId ? 'selected' : ''}>${esc(p.proposal_number)} — ${esc(p.title)} (${esc(p.client_name || 'Sem cliente')})${revTag(p.planning_review_status)}</option>`
    ).join('');
    if (typeof renderProposalsList === 'function') renderProposalsList();
  }

  async function saveCurrentProposal(silent = false) {
    syncFormInputsToState();
    const cur = state.current;
    if (!cur.title) {
      toast('Informe o Título da Proposta antes de salvar.', true);
      $('propTitle').focus();
      return null;
    }

    const payload = {
      id: cur.id,
      title: cur.title,
      cover_title: cur.cover_title,
      cover_subtitle: cur.cover_subtitle,
      campaign_name: cur.campaign_name,
      client_id: cur.client_id || null,
      client_name: cur.client_name,
      client_logo_path: cur.client_logo_path || null,
      agency_id: cur.agency_id || null,
      executive_id: cur.executive_id || null,
      period_label: cur.period_label,
      start_date: cur.start_date || null,
      end_date: cur.end_date || null,
      valid_until: cur.valid_until || null,
      billing_type: cur.billing_type || 'direct',
      discount_percent: Number(cur.discount_percent) || 0,
      show_prices_on_product_slides: Boolean(cur.show_prices_on_product_slides),
      payment_terms: cur.payment_terms || '10 DFQ',
      objective_briefing: cur.objective_briefing,
      general_observations: cur.general_observations,
      custom_slides: cur.custom_slides || [],
      status: cur.status || 'draft',
      products: cur.products || [],
    };

    const res = await api(CFG.routes.save, 'POST', payload);
    const saved = res.proposal;
    const idx = state.proposals.findIndex((p) => String(p.id) === String(saved.id));
    if (idx >= 0) state.proposals[idx] = saved;
    else state.proposals.unshift(saved);

    state.current = saved;
    renderSavedProposalsSelect();
    populateFormFromCurrent();
    if (!silent) toast(`Proposta ${saved.proposal_number} salva!`);
    return saved;
  }

  // =========================================================================
  // INICIALIZAÇÃO E EVENTOS
  // =========================================================================
  async function init() {
    try {
      const data = await api(CFG.routes.bootstrap);
      state.vehicles = data.vehicles || [];
      state.categories = data.categories || {};
      state.pricingModes = data.pricingModes || {};
      state.reviewStatuses = data.reviewStatuses || {};
      state.products = data.products || [];
      state.clients = data.clients || [];
      state.agencies = data.agencies || [];
      state.executives = data.executives || [];
      state.proposals = data.proposals || [];
      state.storageBaseUrl = data.storageBaseUrl || '/storage';

      $('catFilterVehicle').innerHTML = '<option value="">Todos os veículos</option>' +
        state.vehicles.map((v) => `<option value="${v.id}">${esc(v.name)}</option>`).join('');
      $('catFilterCategory').innerHTML = '<option value="">Todas</option>' +
        Object.entries(state.categories).map(([k, lbl]) => `<option value="${k}">${esc(lbl)}</option>`).join('');
      $('propClientId').innerHTML = '<option value="">Selecionar ou digitar ao lado...</option>' +
        state.clients.map((c) => `<option value="${c.id}">${esc(c.trade_name || c.name)}</option>`).join('');
      $('propAgencyId').innerHTML = '<option value="">Selecione a agência</option>' +
        state.agencies.map((a) => `<option value="${a.id}">${esc(a.name)}</option>`).join('');
      $('propExecutiveId').innerHTML = state.executives.map((u) =>
        `<option value="${u.id}">${esc(u.name)}</option>`
      ).join('');

      const urlProposalId = new URLSearchParams(window.location.search).get('proposal_id');
      let storedProposalId = null;
      try { storedProposalId = sessionStorage.getItem('pi_last_proposal_id'); } catch (e) {}
      const targetProposalId = CFG.initialProposalId || urlProposalId || storedProposalId;

      if (targetProposalId) {
        const found = state.proposals.find((p) => String(p.id) === String(targetProposalId));
        state.current = found ? JSON.parse(JSON.stringify(found)) : blankProposal();
      } else {
        state.current = blankProposal();
      }

      renderCatalog();
      renderSavedProposalsSelect();
      populateFormFromCurrent();
    } catch (err) {
      toast(err.message || 'Erro ao carregar planejamento.', true);
    }
  }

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
    const cli = state.clients.find((c) => String(c.id) === String(e.target.value));
    if (cli) {
      $('propClientName').value = cli.trade_name || cli.name;
      if (cli.logo_path && !state.current.client_logo_path) {
        state.current.client_logo_path = cli.logo_path;
        renderClientLogoUI();
      }
      syncStoryboard(false);
    }
  });

  ['propTitle', 'propCoverTitle', 'propCoverSubtitle', 'propCampaign', 'propPeriodLabel', 'propBriefing', 'propGeneralObs'].forEach((id) => {
    $(id).addEventListener('blur', () => syncStoryboard(false));
  });

  $('propDiscount').addEventListener('input', recalcTotalsUI);

  // Upload do Logo do Cliente
  $('btnUploadClientLogo').addEventListener('click', () => $('inpClientLogo').click());
  $('inpClientLogo').addEventListener('change', async (e) => {
    const file = e.target.files?.[0];
    if (!file) return;
    try {
      const fd = new FormData();
      fd.append('file', file);
      fd.append('kind', 'client_logo');
      const res = await api(CFG.routes.uploadAsset, 'POST', fd);
      state.current.client_logo_path = res.path;
      renderClientLogoUI();
      syncStoryboard(false);
      toast('Logo do cliente carregado na capa!');
    } catch (err) {
      toast(err.message, true);
    } finally {
      e.target.value = '';
    }
  });
  $('btnRemoveClientLogo').addEventListener('click', () => {
    state.current.client_logo_path = '';
    renderClientLogoUI();
    syncStoryboard(false);
  });

  // Produtos selecionados
  $('selectedProductsContainer').addEventListener('click', (e) => {
    const rem = e.target.closest('[data-rem-prod]');
    if (rem) {
      const idx = Number(rem.dataset.remProd);
      state.current.products.splice(idx, 1);
      renderSelectedProducts();
      syncStoryboard(false);
    }
  });

  function syncNegotiatedPriceFromItems(prod) {
    const items = Array.isArray(prod?.items) ? prod.items : [];
    const hasAnyItemPrice = items.some((it) => Number(it.unit_value) > 0);
    if (!hasAnyItemPrice) return;

    let sum = 0;
    items.forEach((it) => {
      if (it.is_selected && Number(it.unit_value) > 0) {
        const q = Number(it.quantity) > 0 ? Number(it.quantity) : 1;
        sum += Number(it.unit_value) * q;
      }
    });
    prod.negotiated_price = Math.round(sum * 100) / 100;
  }

  $('selectedProductsContainer').addEventListener('change', (e) => {
    const el = e.target;
    const pidx = Number(el.dataset.pidx);
    const prod = state.current?.products?.[pidx];
    if (!prod) return;

    if (el.dataset.pfield) {
      prod[el.dataset.pfield] = el.type === 'number' ? Number(el.value) : el.value;
    } else if (el.dataset.ifield) {
      const item = prod.items?.[Number(el.dataset.iidx)];
      if (item) {
        item[el.dataset.ifield] = el.type === 'checkbox' ? el.checked : Number(el.value);
        syncNegotiatedPriceFromItems(prod);
      }
    } else if (el.dataset.mfield) {
      const mod = prod.modifiers?.[Number(el.dataset.midx)];
      if (mod) mod[el.dataset.mfield] = el.checked;
    }
    renderSelectedProducts();
    syncStoryboard(false);
  });

  // Storyboard
  $('btnSyncStoryboard').addEventListener('click', () => {
    syncStoryboard(true);
    toast('Lâminas sincronizadas com os dados da proposta.');
  });

  $('btnAddCustomSlide').addEventListener('click', () => {
    const firstVeh = state.current?.products?.[0]?.vehicle_id || state.vehicles[0]?.id || null;
    const newSlide = {
      uid: 'custom_' + Date.now(),
      type: 'custom',
      enabled: true,
      vehicle_id: firstVeh,
      layout: 'text_photo',
      title: 'NOVA LÂMINA PERSONALIZADA',
      subtitle: 'Informação adicional da proposta',
      body: 'Escreva aqui os detalhes, diferenciais ou cronograma extra para o cliente.',
      photos: [],
      custom_edited: true,
    };
    const slides = state.current.custom_slides || [];
    const pos = slides.findIndex((s) => s.uid === 'summary' || s.uid === 'closing');
    if (pos >= 0) slides.splice(pos, 0, newSlide);
    else slides.push(newSlide);
    state.current.custom_slides = slides;
    renderStoryboard();
    openSlideEditor(pos >= 0 ? pos : slides.length - 1);
  });

  $('storyboardList').addEventListener('change', (e) => {
    if (e.target.dataset.sbToggle !== undefined) {
      const idx = Number(e.target.dataset.sbToggle);
      state.current.custom_slides[idx].enabled = e.target.checked;
      renderStoryboard();
    }
  });

  $('storyboardList').addEventListener('click', (e) => {
    const moveBtn = e.target.closest('[data-sb-move]');
    if (moveBtn) {
      const [idxStr, deltaStr] = moveBtn.dataset.sbMove.split(':');
      const idx = Number(idxStr);
      const target = idx + Number(deltaStr);
      const arr = state.current.custom_slides;
      if (target >= 0 && target < arr.length) {
        [arr[idx], arr[target]] = [arr[target], arr[idx]];
        renderStoryboard();
      }
      return;
    }
    const editBtn = e.target.closest('[data-sb-edit]');
    if (editBtn) {
      openSlideEditor(Number(editBtn.dataset.sbEdit));
      return;
    }
    const prevCard = e.target.closest('.sb-preview');
    if (prevCard) {
      const wrap = prevCard.closest('.sb-card');
      const btn = wrap?.querySelector('[data-sb-edit]');
      if (btn) {
        openSlideEditor(Number(btn.dataset.sbEdit));
        return;
      }
    }
    const delBtn = e.target.closest('[data-sb-del]');
    if (delBtn) {
      state.current.custom_slides.splice(Number(delBtn.dataset.sbDel), 1);
      renderStoryboard();
    }
  });

  // Modal de edição de lâmina
  ['btnCloseSlideModal', 'btnCancelSlideModal'].forEach((id) => $(id).addEventListener('click', closeSlideEditor));

  $('btnAddSlidePhoto').addEventListener('click', () => $('inpSlidePhoto').click());
  $('inpSlidePhoto').addEventListener('change', async (e) => {
    const files = Array.from(e.target.files || []);
    if (!files.length) return;
    try {
      for (const file of files) {
        const fd = new FormData();
        fd.append('file', file);
        fd.append('kind', 'slide_photo');
        const res = await api(CFG.routes.uploadAsset, 'POST', fd);
        state.editingSlidePhotos.push(res.path);
      }
      renderEditSlidePhotos();
      toast('Foto(s) adicionada(s) à lâmina!');
    } catch (err) {
      toast(err.message, true);
    } finally {
      e.target.value = '';
    }
  });

  $('sePhotosGrid').addEventListener('click', (e) => {
    const btn = e.target.closest('[data-del-slide-photo]');
    if (btn) {
      state.editingSlidePhotos.splice(Number(btn.dataset.delSlidePhoto), 1);
      renderEditSlidePhotos();
    }
  });

  $('btnSaveSlideModal').addEventListener('click', () => {
    const uid = $('seUid').value;
    const slide = (state.current.custom_slides || []).find((s) => s.uid === uid);
    if (!slide) return;
    slide.title = $('seTitle').value.trim();
    slide.subtitle = $('seSubtitle').value.trim();
    slide.body = $('seBody').value.trim();
    if (slide.type === 'custom') {
      slide.layout = $('seLayout').value;
      slide.vehicle_id = Number($('seVehicleId').value) || slide.vehicle_id;
    }
    slide.photos = [...state.editingSlidePhotos];
    slide.background_image = state.editingSlidePhotos[0] || slide.background_image || null;
    slide.text_boxes = JSON.parse(JSON.stringify(editingSlideTextBoxes));
    slide.custom_edited = true;
    closeSlideEditor();
    renderStoryboard();
    toast('Alterações aplicadas à lâmina. Salve a proposta para gravar.');
  });

  // Lista de Propostas (visualização em tabela com editar/exportar/excluir direto)
  const PDF_LIST_SUFFIX = 'pdf?prices=1';

  function setProposalsListMode(open) {
    const shell = document.querySelector('.plan-shell');
    const btn = $('btnToggleProposalsList');
    if (!shell) return;
    shell.classList.toggle('is-list-mode', Boolean(open));
    if (btn) {
      const total = (state.proposals || []).length;
      btn.innerHTML = open
        ? '← Voltar ao Editor'
        : `Lista de Propostas <span id="proposalsListCountBadge" style="background:rgba(255,255,255,.22);padding:1px 6px;border-radius:99px;font-size:11px;margin-left:4px;">${total}</span>`;
    }
    if (open) {
      renderProposalsList();
      window.scrollTo({ top: 0, behavior: 'smooth' });
    }
  }

  function getProposalNetTotalForList(prop) {
    const prods = Array.isArray(prop?.products) ? prop.products : [];
    if (prods.length) {
      let sub = 0;
      prods.forEach((p) => { sub += calcProductSubtotal(p).total; });
      const disc = Math.max(0, Math.min(100, Number(prop.discount_percent) || 0));
      return Math.max(0, sub * (1 - disc / 100));
    }
    return Number(prop?.net_total ?? prop?.total_net ?? 0) || 0;
  }

  function fmtProposalDateBR(raw) {
    if (!raw) return '—';
    const d = new Date(raw);
    if (Number.isNaN(d.getTime())) return String(raw).slice(0, 10);
    return d.toLocaleDateString('pt-BR');
  }

  function renderProposalsList() {
    const all = Array.isArray(state.proposals) ? state.proposals : [];
    const badge = $('proposalsListCountBadge');
    if (badge) badge.textContent = String(all.length);

    const tbody = $('proposalsListTbody');
    if (!tbody) return;

    const q = ($('propListSearch')?.value || '').trim().toLowerCase();
    const statusFilter = $('propListStatusFilter')?.value || '';
    const reviewFilter = $('propListReviewFilter')?.value || '';
    const curId = state.current?.id ? String(state.current.id) : '';

    const filtered = all.filter((p) => {
      if (statusFilter && (p.status || 'draft') !== statusFilter) return false;
      const rev = p.planning_review_status || 'none';
      if (reviewFilter && rev !== reviewFilter) return false;
      if (q) {
        const hay = [
          p.proposal_number,
          p.title,
          p.campaign_name,
          p.client_name,
          p.client?.trade_name,
          p.client?.name,
          p.executive?.name,
        ].filter(Boolean).join(' ').toLowerCase();
        if (!hay.includes(q)) return false;
      }
      return true;
    });

    const summary = $('proposalsListSummary');
    if (summary) {
      summary.textContent = filtered.length === all.length
        ? `(${all.length} proposta(s))`
        : `(${filtered.length} de ${all.length} proposta(s))`;
    }

    if (!filtered.length) {
      tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;color:var(--muted);padding:26px;">Nenhuma proposta encontrada para os filtros informados.</td></tr>';
      return;
    }

    const statusInfo = {
      draft: { label: 'Rascunho', cls: 'pl-pill-gray' },
      sent: { label: 'Enviada', cls: 'pl-pill-blue' },
      approved: { label: 'Aprovada', cls: 'pl-pill-green' },
      converted: { label: 'Convertida em PI', cls: 'pl-pill-amber' },
      rejected: { label: 'Declinada', cls: 'pl-pill-red' },
    };
    const revInfo = {
      pending_review: { label: 'Aguard. Planej.', cls: 'pl-pill-purple' },
      approved_by_planning: { label: 'Aprov. Planej.', cls: 'pl-pill-green' },
      returned_to_executive: { label: 'Ajuste Planej.', cls: 'pl-pill-red' },
    };

    tbody.innerHTML = filtered.map((p) => {
      const isCur = curId && String(p.id) === curId;
      const st = statusInfo[p.status || 'draft'] || { label: p.status || 'Rascunho', cls: 'pl-pill-gray' };
      const rv = revInfo[p.planning_review_status] || null;
      const clientLabel = p.client_name || p.client?.trade_name || p.client?.name || 'Sem cliente';
      const execLabel = p.executive?.name || '—';
      const prodCount = Array.isArray(p.products) ? p.products.length : 0;
      const netTotal = getProposalNetTotalForList(p);
      const pis = Array.isArray(p.insertion_orders) ? p.insertion_orders : [];
      const pisHtml = pis.length
        ? `<div style="margin-top:4px;display:flex;gap:4px;flex-wrap:wrap;">${pis.map((o) => `<span class="pl-pill pl-pill-green" style="font-size:10px;">PI ${esc(o.pi_number || o.id)}</span>`).join('')}</div>`
        : '';

      return `
        <tr class="${isCur ? 'is-current' : ''}">
          <td style="white-space:nowrap;">
            <div style="font-weight:800;color:#0f172a;">${esc(p.proposal_number || ('#' + p.id))}</div>
            <div style="font-size:11px;color:var(--muted);">${esc(fmtProposalDateBR(p.updated_at || p.created_at))}</div>
          </td>
          <td>
            <div style="font-weight:700;color:#0f172a;">${esc(p.title || 'Sem título')}</div>
            <div style="font-size:11.5px;color:var(--muted);">
              ${p.campaign_name ? esc(p.campaign_name) + ' • ' : ''}${prodCount} produto(s)
            </div>
          </td>
          <td>
            <div style="font-weight:600;">${esc(clientLabel)}</div>
            <div style="font-size:11.5px;color:var(--muted);">Exec.: ${esc(execLabel)}</div>
          </td>
          <td style="text-align:right;font-weight:800;white-space:nowrap;color:#0f172a;">
            ${fmtBRL(netTotal)}
          </td>
          <td>
            <div style="display:flex;gap:4px;flex-wrap:wrap;align-items:center;">
              <span class="pl-pill ${st.cls}">${esc(st.label)}</span>
              ${rv ? `<span class="pl-pill ${rv.cls}">${esc(rv.label)}</span>` : ''}
            </div>
            ${pisHtml}
          </td>
          <td style="text-align:right;white-space:nowrap;">
            <div style="display:inline-flex;gap:5px;flex-wrap:wrap;justify-content:flex-end;">
              <button type="button" class="btn-p btn-sm btn-amber" data-pl-edit="${p.id}">Editar</button>
              <a href="${CFG.routes.pptxBase}/${p.id}/pptx?prices=1" class="btn-p btn-sm btn-outline" title="Baixar PPTX">PPTX</a>
              <a href="${CFG.routes.pptxBase}/${p.id}/${PDF_LIST_SUFFIX}" target="_blank" class="btn-p btn-sm btn-outline" title="Abrir PDF">PDF</a>
              <button type="button" class="btn-p btn-sm btn-danger" data-pl-del="${p.id}" title="Excluir proposta">Excluir</button>
            </div>
          </td>
        </tr>
      `;
    }).join('');
  }

  async function deleteProposalById(id) {
    const target = state.proposals.find((p) => String(p.id) === String(id));
    if (!target) return;
    const label = target.proposal_number ? `${target.proposal_number} — ${target.title || ''}` : `#${target.id}`;
    if (!confirm(`Excluir a proposta ${label}? Esta ação não pode ser desfeita.`)) return;
    try {
      await api(`${CFG.routes.deleteBase}/${target.id}`, 'DELETE');
      state.proposals = state.proposals.filter((p) => String(p.id) !== String(target.id));
      if (String(state.current?.id) === String(target.id)) {
        state.current = blankProposal();
        populateFormFromCurrent();
      }
      renderSavedProposalsSelect();
      toast('Proposta excluída.');
    } catch (err) {
      toast(err.message, true);
    }
  }

  $('btnToggleProposalsList')?.addEventListener('click', () => {
    const shell = document.querySelector('.plan-shell');
    const isOpen = shell?.classList.contains('is-list-mode');
    setProposalsListMode(!isOpen);
  });

  $('btnListBackToEditor')?.addEventListener('click', () => setProposalsListMode(false));

  $('btnListNewProposal')?.addEventListener('click', () => {
    state.current = blankProposal();
    renderSavedProposalsSelect();
    populateFormFromCurrent();
    setProposalsListMode(false);
  });

  ['propListSearch', 'propListStatusFilter', 'propListReviewFilter'].forEach((id) => {
    const el = $(id);
    if (!el) return;
    el.addEventListener(id === 'propListSearch' ? 'input' : 'change', renderProposalsList);
  });

  $('proposalsListTbody')?.addEventListener('click', (e) => {
    const editBtn = e.target.closest('[data-pl-edit]');
    if (editBtn) {
      const id = editBtn.dataset.plEdit;
      const found = state.proposals.find((p) => String(p.id) === String(id));
      if (!found) return;
      state.current = JSON.parse(JSON.stringify(found));
      renderSavedProposalsSelect();
      populateFormFromCurrent();
      setProposalsListMode(false);
      window.scrollTo({ top: 0, behavior: 'smooth' });
      return;
    }
    const delBtn = e.target.closest('[data-pl-del]');
    if (delBtn) {
      deleteProposalById(delBtn.dataset.plDel);
    }
  });

  // Propostas salvas / Nova / Excluir / Salvar
  $('selSavedProposal').addEventListener('change', (e) => {
    const id = e.target.value;
    if (!id) {
      state.current = blankProposal();
    } else {
      const found = state.proposals.find((p) => String(p.id) === String(id));
      state.current = found ? JSON.parse(JSON.stringify(found)) : blankProposal();
    }
    populateFormFromCurrent();
    setProposalsListMode(false);
  });

  $('btnNewProposal').addEventListener('click', () => {
    state.current = blankProposal();
    renderSavedProposalsSelect();
    populateFormFromCurrent();
    setProposalsListMode(false);
  });

  $('btnDeleteProposal').addEventListener('click', async () => {
    if (!state.current?.id) return;
    await deleteProposalById(state.current.id);
  });

  ensureStudioLinkButton();
  // ensureSaveReadySlidesButton(); // Removido da tela do executivo para proteger o plano cadastrado
  $('btnOpenProposalStudio')?.addEventListener('click', () => {
    openProposalStudioModal(0);
  });

  $('btnOpenProposalOnlyOffice')?.addEventListener('click', () => {
    openProposalInOnlyOffice();
  });

  $('btnSaveProposal').addEventListener('click', async () => {
    try {
      $('btnSaveProposal').disabled = true;
      await saveCurrentProposal(false);
    } catch (err) {
      toast(err.message, true);
    } finally {
      $('btnSaveProposal').disabled = false;
    }
  });

  // Enviar opcionalmente para o Planejamento
  $('btnSendToPlanning').addEventListener('click', () => {
    $('execRequestNotes').value = state.current?.executive_request_notes || '';
    $('sendPlanningModal').classList.add('open');
  });
  ['btnCloseSendModal', 'btnCancelSendModal'].forEach((id) => {
    $(id).addEventListener('click', () => $('sendPlanningModal').classList.remove('open'));
  });
  $('btnConfirmSendPlanning').addEventListener('click', async () => {
    try {
      $('btnConfirmSendPlanning').disabled = true;
      const saved = await saveCurrentProposal(true);
      if (!saved) return;
      const notes = $('execRequestNotes').value.trim();
      const res = await api(`${CFG.routes.sendReviewBase}/${saved.id}/enviar-planejamento`, 'POST', { notes });
      const updated = res.proposal;
      const idx = state.proposals.findIndex((p) => String(p.id) === String(updated.id));
      if (idx >= 0) state.proposals[idx] = updated;
      state.current = updated;
      $('sendPlanningModal').classList.remove('open');
      renderSavedProposalsSelect();
      populateFormFromCurrent();
      toast('Proposta enviada para a fila "Esperando Aprovação" do Planejamento!');
    } catch (err) {
      toast(err.message, true);
    } finally {
      $('btnConfirmSendPlanning').disabled = false;
    }
  });

  // Converter em PIs
  if ($('btnConvertToPis')) {
    $('btnConvertToPis').addEventListener('click', async () => {
      if (!state.current?.id) return;
      if (!confirm('Aprovar esta proposta e gerar as PIs por veículo?')) return;
      try {
        $('btnConvertToPis').disabled = true;
        await saveCurrentProposal(true);
        const res = await api(`${CFG.routes.convertBase}/${state.current.id}/converter-pis`, 'POST');
        state.current.insertion_orders = res.orders || [];
        state.current.status = 'converted';
        populateFormFromCurrent();
        toast(`${(res.orders || []).length} PI(s) gerada(s) com sucesso!`);
      } catch (err) {
        toast(err.message, true);
      } finally {
        $('btnConvertToPis').disabled = false;
      }
    });
  }

  init();
})();