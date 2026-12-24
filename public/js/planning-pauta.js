(function () {
  const CSRF = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
  const ROUTES = window.PAUTA_ROUTES || {};

  const state = {
    view: 'list',
    categories: [],
    statuses: [],
    vehicles: [],
    clients: [],
    users: [],
    items: [],
    share: null,
    selectedVehicleIds: new Set(),
    formRequesters: [],
    formAssignees: [],
    calYear: new Date().getFullYear(),
    calMonth: new Date().getMonth(),
  };

  const $ = (id) => document.getElementById(id);
  const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (m) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
  const norm = (s) => String(s || '').trim().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');

  function fmtDateBr(iso) {
    const m = String(iso || '').match(/^(\d{4})-(\d{2})-(\d{2})$/);
    return m ? `${m[3]}/${m[2]}/${m[1]}` : '—';
  }

  function contrastText(hex) {
    const c = String(hex || '').replace('#', '');
    if (c.length !== 6) return '#ffffff';
    const r = parseInt(c.slice(0, 2), 16);
    const g = parseInt(c.slice(2, 4), 16);
    const b = parseInt(c.slice(4, 6), 16);
    return (0.299 * r + 0.587 * g + 0.114 * b) > 165 ? '#0f172a' : '#ffffff';
  }

  function showToast(msg) {
    const el = $('pautaToast');
    if (!el) return;
    el.textContent = msg;
    el.style.display = 'block';
    clearTimeout(el._t);
    el._t = setTimeout(() => { el.style.display = 'none'; }, 2800);
  }

  async function apiJson(url, method = 'GET', body = null) {
    const opts = {
      method,
      headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
    };
    if (body !== null) {
      opts.headers['Content-Type'] = 'application/json';
      opts.body = JSON.stringify(body);
    }
    const resp = await fetch(url, opts);
    const json = await resp.json().catch(() => ({}));
    if (!resp.ok) {
      throw new Error(json.message || 'Erro ao comunicar com o servidor.');
    }
    return json;
  }

  function findClientByName(name) {
    const n = norm(name);
    if (!n) return null;
    return state.clients.find((c) => norm(c.name) === n || norm(c.legal_name) === n) || null;
  }

  function findUserByName(name) {
    const n = norm(name);
    if (!n) return null;
    return state.users.find((u) => norm(u.name) === n) || null;
  }

  function addPersonToList(type, rawInput) {
    const raw = String(rawInput || '').trim();
    if (!raw) return false;
    const list = type === 'req' ? state.formRequesters : state.formAssignees;

    // Permite colar/digitar vários separados por vírgula, ponto-e-vírgula ou barra
    const parts = raw.split(/\s*[,;/]\s*/).map((s) => s.trim()).filter(Boolean);
    let added = false;

    parts.forEach((part) => {
      const match = findUserByName(part);
      const entry = {
        user_id: match ? Number(match.id) : null,
        name: match ? match.name : part,
        is_registered: Boolean(match),
      };
      const dup = list.some((x) =>
        (entry.user_id && x.user_id && Number(x.user_id) === Number(entry.user_id))
        || norm(x.name) === norm(entry.name)
      );
      if (!dup) {
        list.push(entry);
        added = true;
      }
    });

    renderPersonTags(type);
    return added;
  }

  function renderPersonTags(type) {
    const isReq = type === 'req';
    const box = $(isReq ? 'reqTagsList' : 'assTagsList');
    const list = isReq ? state.formRequesters : state.formAssignees;
    if (!box) return;

    if (!list.length) {
      box.innerHTML = `<span class="ptag-empty">Nenhum ${isReq ? 'solicitante' : 'responsável'} adicionado ainda.</span>`;
      return;
    }

    box.innerHTML = list.map((p, idx) => `
      <span class="ptag ${p.is_registered ? 'is-user' : ''}" title="${p.is_registered ? 'Usuário cadastrado no sistema' : 'Nome manual'}">
        <span>${esc(p.name)}</span>
        <button type="button" class="ptag-rm" data-rm-person="${type}:${idx}" aria-label="Remover ${esc(p.name)}">&times;</button>
      </span>
    `).join('');
  }

  function updateHybridHints() {
    const cName = $('inpClientName').value.trim();
    const cMatch = findClientByName(cName);
    const hc = $('hintClient');
    if (!cName) { hc.textContent = ''; hc.className = 'match-hint'; }
    else if (cMatch) { hc.textContent = '✓ Vinculado ao cliente cadastrado na base'; hc.className = 'match-hint is-ok'; }
    else { hc.textContent = '• Cliente não cadastrado (será salvo com o nome digitado)'; hc.className = 'match-hint'; }

    const rName = $('inpRequesterName').value.trim();
    const rMatch = findUserByName(rName);
    const hr = $('hintRequester');
    if (!rName) { hr.textContent = 'Dica: adicione quantos solicitantes precisar (pressione Enter ou clique em + Adicionar).'; hr.className = 'match-hint'; }
    else if (rMatch) { hr.textContent = `✓ Usuário do sistema${rMatch.department ? ' (' + rMatch.department + ')' : ''} — pressione Enter para adicionar`; hr.className = 'match-hint is-ok'; }
    else { hr.textContent = '• Nome manual — pressione Enter ou clique em + Adicionar'; hr.className = 'match-hint'; }

    const aName = $('inpAssigneeName').value.trim();
    const aMatch = findUserByName(aName);
    const ha = $('hintAssignee');
    if (!aName) { ha.textContent = 'Dica: adicione um ou mais responsáveis (usuários do sistema ou nomes/equipes manuais).'; ha.className = 'match-hint'; }
    else if (aMatch) { ha.textContent = `✓ Usuário do sistema${aMatch.department ? ' (' + aMatch.department + ')' : ''} — pressione Enter para adicionar`; ha.className = 'match-hint is-ok'; }
    else { ha.textContent = '• Nome manual / equipe — pressione Enter ou clique em + Adicionar'; ha.className = 'match-hint'; }
  }

  function populateLookups() {
    const fillSel = (sel, rows, placeholder, valKey = 'id', lblKey = 'name') => {
      const cur = sel.value;
      sel.innerHTML = `<option value="">${placeholder}</option>` + rows.map((r) => `<option value="${esc(r[valKey])}">${esc(r[lblKey])}</option>`).join('');
      if (cur) sel.value = cur;
    };

    fillSel($('fStatus'), state.statuses, 'Todos os status');
    fillSel($('fCategory'), state.categories, 'Todas as categorias');
    fillSel($('fVehicle'), state.vehicles, 'Todos os veículos');
    fillSel($('inpCategory'), state.categories, 'Selecione uma categoria...');
    fillSel($('inpStatus'), state.statuses, 'Selecione um status...');

    $('dlPautaClients').innerHTML = state.clients.map((c) => `<option value="${esc(c.name)}"></option>`).join('');
    $('dlPautaUsers').innerHTML = state.users.map((u) => `<option value="${esc(u.name)}"></option>`).join('');

    renderAssigneeFilter();
    renderVehicleChips();
    syncShareButton();
  }

  function renderAssigneeFilter() {
    const names = new Set();
    state.items.forEach((it) => {
      const arr = Array.isArray(it.assignee_names) && it.assignee_names.length
        ? it.assignee_names
        : (it.assignee_name ? [it.assignee_name] : []);
      arr.forEach((n) => { if (n) names.add(n); });
    });
    const sorted = Array.from(names).sort((a, b) => a.localeCompare(b, 'pt-BR'));
    const sel = $('fAssignee');
    const cur = sel.value;
    sel.innerHTML = '<option value="">Todos os responsáveis</option>' + sorted.map((n) => `<option value="${esc(n)}">${esc(n)}</option>`).join('');
    if (cur) sel.value = cur;
  }

  function renderVehicleChips() {
    const grid = $('vehicleChipGrid');
    if (!grid) return;
    grid.innerHTML = state.vehicles.map((v) => {
      const on = state.selectedVehicleIds.has(Number(v.id));
      return `<button type="button" class="vchip ${on ? 'is-on' : ''}" data-vid="${v.id}">${on ? '✓ ' : ''}${esc(v.name)}</button>`;
    }).join('') || '<span style="font-size:12px; color:#64748b;">Nenhum veículo ativo cadastrado.</span>';
  }

  function getFilteredItems() {
    const q = norm($('fSearch').value);
    const st = $('fStatus').value;
    const cat = $('fCategory').value;
    const veh = $('fVehicle').value;
    const ass = $('fAssignee').value;
    const mon = $('fMonth').value;

    return state.items.filter((it) => {
      if (st && String(it.status_id || '') !== st) return false;
      if (cat && String(it.category_id || '') !== cat) return false;
      if (veh && !(Array.isArray(it.vehicle_ids) && it.vehicle_ids.map(String).includes(veh))) return false;
      if (ass) {
        const assArr = Array.isArray(it.assignee_names) && it.assignee_names.length
          ? it.assignee_names
          : (it.assignee_name ? [it.assignee_name] : []);
        if (!assArr.includes(ass)) return false;
      }
      if (mon && !(it.due_date && it.due_date.startsWith(mon))) return false;
      if (q) {
        const hay = norm([it.client_name, it.category_name, it.vehicle_display, it.requester_name, it.assignee_name, it.details].join(' '));
        if (!hay.includes(q)) return false;
      }
      return true;
    });
  }

  function renderKpis() {
    const counts = new Map();
    state.items.forEach((it) => {
      const k = String(it.status_id || '0');
      counts.set(k, (counts.get(k) || 0) + 1);
    });
    const curSt = $('fStatus').value;

    let html = `
      <div class="kpi-pill ${curSt === '' ? 'is-filtered' : ''}" data-kpi-st="">
        <div>
          <div class="kpi-name">Total na Pauta</div>
          <div class="kpi-num">${state.items.length}</div>
        </div>
        <span class="kpi-dot" style="background:#0f172a;"></span>
      </div>
    `;
    state.statuses.forEach((s) => {
      const active = curSt === String(s.id);
      html += `
        <div class="kpi-pill ${active ? 'is-filtered' : ''}" data-kpi-st="${s.id}">
          <div>
            <div class="kpi-name">${esc(s.name)}</div>
            <div class="kpi-num">${counts.get(String(s.id)) || 0}</div>
          </div>
          <span class="kpi-dot" style="background:${esc(s.color)};"></span>
        </div>
      `;
    });
    $('pautaKpiStrip').innerHTML = html;
  }

  function renderCellPeople(arr, fallbackStr) {
    if (Array.isArray(arr) && arr.length) {
      return `<div class="cell-tags">${arr.map((p) => `<span class="cell-tag ${p.is_registered ? 'is-user' : ''}">${esc(p.name)}</span>`).join('')}</div>`;
    }
    return fallbackStr ? esc(fallbackStr) : '<span style="color:#94a3b8;">—</span>';
  }

  function renderList(items) {
    const tbody = $('pautaTbody');
    if (!items.length) {
      tbody.innerHTML = '<tr><td colspan="10" style="text-align:center; padding:26px; color:#64748b;">Nenhuma demanda encontrada com os filtros atuais.</td></tr>';
      return;
    }

    tbody.innerHTML = items.map((it) => {
      const stBg = it.status_color || '#94a3b8';
      const stFg = contrastText(stBg);
      const stOptions = state.statuses.map((s) => `<option value="${s.id}" ${Number(s.id) === Number(it.status_id) ? 'selected' : ''}>${esc(s.name)}</option>`).join('');
      const catHtml = it.category_name
        ? `<span class="cat-badge" style="background:${esc(it.category_color || '#64748b')}; color:${contrastText(it.category_color)};">${esc(it.category_name)}</span>`
        : '<span style="color:#94a3b8;">—</span>';
      const dueStr = it.due_date ? `${fmtDateBr(it.due_date)}${it.due_time ? ' <span style="color:#64748b;font-weight:600;">' + esc(it.due_time) + '</span>' : ''}` : '—';

      return `
        <tr>
          <td>
            <select class="status-sel" data-quick-status="${it.id}" style="background:${esc(stBg)}; color:${stFg};">
              <option value="">Sem status</option>
              ${stOptions}
            </select>
          </td>
          <td>
            <strong style="color:#0f172a;">${esc(it.client_name)}</strong>
            ${it.client_is_registered ? '' : '<div><span class="sub-tag">avulso</span></div>'}
          </td>
          <td>${catHtml}</td>
          <td style="white-space:nowrap; color:#475569;">${fmtDateBr(it.requested_date)}</td>
          <td style="white-space:nowrap;"><strong>${dueStr}</strong></td>
          <td>${esc(it.vehicle_display || '—')}</td>
          <td>${renderCellPeople(it.requesters, it.requester_name)}</td>
          <td><div class="details-snippet" title="${esc(it.details)}">${esc(it.details || '—')}</div></td>
          <td>${renderCellPeople(it.assignees, it.assignee_name)}</td>
          <td style="text-align:right; white-space:nowrap;">
            <button type="button" class="pbtn pbtn-outline pbtn-sm" data-edit-item="${it.id}">Editar</button>
          </td>
        </tr>
      `;
    }).join('');
  }

  function renderCalendar(items) {
    const year = state.calYear;
    const month = state.calMonth;
    const first = new Date(year, month, 1);
    const startDow = first.getDay();
    const daysInMonth = new Date(year, month + 1, 0).getDate();
    const prevDays = new Date(year, month, 0).getDate();

    $('calMonthTitle').textContent = first.toLocaleDateString('pt-BR', { month: 'long', year: 'numeric' });

    const byDate = new Map();
    const undated = [];
    items.forEach((it) => {
      if (!it.due_date) { undated.push(it); return; }
      if (!byDate.has(it.due_date)) byDate.set(it.due_date, []);
      byDate.get(it.due_date).push(it);
    });

    const todayIso = new Date().toISOString().slice(0, 10);
    const totalCells = Math.ceil((startDow + daysInMonth) / 7) * 7;
    let html = '';

    for (let i = 0; i < totalCells; i++) {
      let dNum, dYear = year, dMonth = month, isOther = false;
      if (i < startDow) {
        dNum = prevDays - startDow + 1 + i;
        dMonth = month - 1;
        if (dMonth < 0) { dMonth = 11; dYear--; }
        isOther = true;
      } else if (i >= startDow + daysInMonth) {
        dNum = i - (startDow + daysInMonth) + 1;
        dMonth = month + 1;
        if (dMonth > 11) { dMonth = 0; dYear++; }
        isOther = true;
      } else {
        dNum = i - startDow + 1;
      }

      const iso = `${dYear}-${String(dMonth + 1).padStart(2, '0')}-${String(dNum).padStart(2, '0')}`;
      const dayItems = byDate.get(iso) || [];
      const isToday = iso === todayIso;

      const itemsHtml = dayItems.map((it) => `
        <div class="cal-item" data-edit-item="${it.id}" style="border-left-color:${esc(it.status_color || '#64748b')};" title="${esc(it.client_name + (it.details ? ' — ' + it.details : ''))}">
          <div class="cal-item-title">${it.due_time ? esc(it.due_time) + ' · ' : ''}${esc(it.client_name)}</div>
          <div class="cal-item-meta">
            ${it.category_name ? `<span class="cal-cat-dot" style="background:${esc(it.category_color)};"></span><span>${esc(it.category_name)}</span>` : ''}
            ${it.assignee_name ? `<span>&bull; ${esc(it.assignee_name)}</span>` : ''}
          </div>
        </div>
      `).join('');

      html += `
        <div class="cal-cell ${isOther ? 'is-other' : ''} ${isToday ? 'is-today' : ''}">
          <div class="cal-day-head">
            <span class="cal-day-num">${dNum}</span>
            <button type="button" class="cal-add-btn" data-new-on-date="${iso}" title="Adicionar demanda para ${fmtDateBr(iso)}">+</button>
          </div>
          ${itemsHtml}
        </div>
      `;
    }

    $('calBody').innerHTML = html;

    const uBox = $('calUndatedBox');
    if (undated.length > 0) {
      uBox.classList.remove('hidden');
      uBox.innerHTML = `<div style="font-size:12px; font-weight:800; color:#92400e; margin-bottom:6px;">Demandas sem data de entrega (${undated.length}):</div>` +
        `<div style="display:flex; flex-wrap:wrap; gap:6px;">` +
        undated.map((it) => `<button type="button" class="pbtn pbtn-outline pbtn-sm" data-edit-item="${it.id}" style="border-left:4px solid ${esc(it.status_color)};">${esc(it.client_name)}</button>`).join('') +
        `</div>`;
    } else {
      uBox.classList.add('hidden');
    }
  }

  function renderAll() {
    renderKpis();
    const filtered = getFilteredItems();
    renderList(filtered);
    renderCalendar(filtered);
  }

  function openFormModal(item = null, presetDueDate = '') {
    $('inpId').value = item ? item.id : '';
    $('modalFormTitle').textContent = item ? `Editar Demanda #${item.id}` : 'Nova Demanda na Pauta';
    $('inpClientName').value = item ? (item.client_name || '') : '';
    $('inpCategory').value = item && item.category_id ? String(item.category_id) : '';

    const defaultSt = state.statuses[0]?.id ? String(state.statuses[0].id) : '';
    $('inpStatus').value = item && item.status_id ? String(item.status_id) : defaultSt;

    $('inpRequestedDate').value = item ? (item.requested_date || '') : new Date().toISOString().slice(0, 10);
    $('inpDueDate').value = item ? (item.due_date || '') : (presetDueDate || '');
    $('inpDueTime').value = item ? (item.due_time || '') : '';
    $('inpVehicleText').value = item ? (item.vehicle_text || '') : '';
    $('inpRequesterName').value = '';
    $('inpAssigneeName').value = '';
    $('inpDetails').value = item ? (item.details || '') : '';

    state.selectedVehicleIds = new Set((item && Array.isArray(item.vehicle_ids)) ? item.vehicle_ids.map(Number) : []);
    state.formRequesters = (item && Array.isArray(item.requesters))
      ? item.requesters.map((p) => ({ user_id: p.user_id || null, name: p.name, is_registered: Boolean(p.is_registered) }))
      : [];
    state.formAssignees = (item && Array.isArray(item.assignees))
      ? item.assignees.map((p) => ({ user_id: p.user_id || null, name: p.name, is_registered: Boolean(p.is_registered) }))
      : [];

    renderVehicleChips();
    renderPersonTags('req');
    renderPersonTags('ass');
    updateHybridHints();

    $('btnDeleteItem').classList.toggle('hidden', !item);
    $('modalPautaForm').classList.add('is-open');
  }

  function closeFormModal() {
    $('modalPautaForm').classList.remove('is-open');
  }

  function syncShareButton() {
    const btn = $('btnPautaShare');
    if (!btn || !state.share) return;
    if (state.share.is_enabled && state.share.url) {
      btn.className = 'pbtn pbtn-green';
      btn.innerHTML = '&#128279; Link Público (Ativo)';
    } else {
      btn.className = 'pbtn pbtn-outline';
      btn.innerHTML = '&#128279; Link Público';
    }
  }

  function openShareModal() {
    const sh = state.share || { is_enabled: false, url: '', views: 0, title: 'Pauta Planejamento' };
    const active = Boolean(sh.is_enabled && sh.url);
    const lastV = sh.last_viewed_at ? ` • Último acesso: ${esc(sh.last_viewed_at)}` : '';

    $('shareModalBody').innerHTML = `
      <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; padding:12px 14px; border-radius:10px; background:${active ? '#ecfdf5' : '#f8fafc'}; border:1px solid ${active ? '#a7f3d0' : '#e2e8f0'};">
        <div>
          <div style="font-size:13px; font-weight:800; color:${active ? '#065f46' : '#475569'};">
            ${active ? '● Link público ATIVO' : '○ Link público desativado'}
          </div>
          <div style="font-size:11.5px; color:#64748b; margin-top:2px;">
            Visualizações: <strong>${Number(sh.views || 0)}</strong>${lastV}
          </div>
        </div>
        ${active
          ? `<button type="button" class="pbtn pbtn-danger pbtn-sm" data-share-act="disable">Desativar Link</button>`
          : `<button type="button" class="pbtn pbtn-primary" data-share-act="enable">Ativar e Gerar Link</button>`
        }
      </div>

      ${active ? `
        <div class="fld">
          <label>Link exclusivo de acompanhamento (somente leitura):</label>
          <div style="display:flex; gap:8px;">
            <input id="inpShareUrl" type="text" readonly value="${esc(sh.url)}" style="font-family:monospace; background:#f8fafc;" />
            <button type="button" id="btnCopyPautaUrl" class="pbtn pbtn-primary">Copiar</button>
          </div>
        </div>
        <div style="display:flex; flex-wrap:wrap; justify-content:space-between; gap:8px;">
          <a href="${esc(sh.url)}" target="_blank" rel="noopener noreferrer" class="pbtn pbtn-outline pbtn-sm">Abrir visão pública &#8599;</a>
          <button type="button" class="pbtn pbtn-outline pbtn-sm" data-share-act="regenerate">Regerar link (invalida o anterior)</button>
        </div>
      ` : `
        <div style="font-size:12.5px; color:#64748b;">
          Ao ativar, qualquer pessoa com o endereço único poderá consultar a <strong>Gestão de Pauta</strong> (em Lista ou Calendário) sem login, sem ver nenhuma outra área do Planejamento.
        </div>
      `}
      <div id="shareMsg" style="font-size:12px; color:#2563eb; min-height:16px;"></div>
    `;
    $('modalPautaShare').classList.add('is-open');
  }

  async function runShareAction(action) {
    if (action === 'regenerate' && !confirm('Gerar novo token? O link antigo deixará de funcionar imediatamente.')) return;
    const msg = $('shareMsg');
    if (msg) msg.textContent = 'Salvando...';
    try {
      const res = await apiJson(ROUTES.share, 'POST', { action });
      state.share = res.share;
      syncShareButton();
      openShareModal();
      showToast(action === 'disable' ? 'Link público desativado.' : 'Link público atualizado!');
    } catch (err) {
      if (msg) msg.textContent = err.message;
    }
  }

  async function loadBootstrap() {
    try {
      const data = await apiJson(ROUTES.bootstrap);
      state.categories = data.categories || [];
      state.statuses = data.statuses || [];
      state.vehicles = data.vehicles || [];
      state.clients = data.clients || [];
      state.users = data.users || [];
      state.items = data.items || [];
      state.share = data.share || null;
      populateLookups();
      renderAll();
    } catch (err) {
      $('pautaTbody').innerHTML = `<tr><td colspan="10" style="text-align:center; padding:24px; color:#b91c1c;">${esc(err.message)}</td></tr>`;
    }
  }

  // Eventos de troca de visão e filtros
  document.querySelectorAll('.view-switch button').forEach((btn) => {
    btn.addEventListener('click', () => {
      state.view = btn.getAttribute('data-view');
      document.querySelectorAll('.view-switch button').forEach((b) => b.classList.toggle('active', b === btn));
      $('panelList').classList.toggle('hidden', state.view !== 'list');
      $('panelCalendar').classList.toggle('hidden', state.view !== 'calendar');
      renderAll();
    });
  });

  ['fSearch', 'fStatus', 'fCategory', 'fVehicle', 'fAssignee', 'fMonth'].forEach((id) => {
    $(id).addEventListener(id === 'fSearch' ? 'input' : 'change', renderAll);
  });

  $('btnClearFilters').addEventListener('click', () => {
    ['fSearch', 'fStatus', 'fCategory', 'fVehicle', 'fAssignee', 'fMonth'].forEach((id) => { $(id).value = ''; });
    renderAll();
  });

  $('btnCalPrev').addEventListener('click', () => { state.calMonth--; if (state.calMonth < 0) { state.calMonth = 11; state.calYear--; } renderAll(); });
  $('btnCalNext').addEventListener('click', () => { state.calMonth++; if (state.calMonth > 11) { state.calMonth = 0; state.calYear++; } renderAll(); });
  $('btnCalToday').addEventListener('click', () => { const n = new Date(); state.calYear = n.getFullYear(); state.calMonth = n.getMonth(); renderAll(); });

  $('btnNewPauta').addEventListener('click', () => openFormModal(null));
  $('btnPautaShare').addEventListener('click', openShareModal);

  ['inpClientName', 'inpRequesterName', 'inpAssigneeName'].forEach((id) => {
    $(id).addEventListener('input', updateHybridHints);
    $(id).addEventListener('change', updateHybridHints);
  });

  // Botões + Enter para adicionar múltiplos Solicitantes / Responsáveis
  const commitInput = (type) => {
    const inp = $(type === 'req' ? 'inpRequesterName' : 'inpAssigneeName');
    if (addPersonToList(type, inp.value)) {
      inp.value = '';
      updateHybridHints();
    }
    inp.focus();
  };

  $('btnAddRequester').addEventListener('click', () => commitInput('req'));
  $('btnAddAssignee').addEventListener('click', () => commitInput('ass'));

  $('inpRequesterName').addEventListener('keydown', (ev) => {
    if (ev.key === 'Enter') { ev.preventDefault(); commitInput('req'); }
  });
  $('inpAssigneeName').addEventListener('keydown', (ev) => {
    if (ev.key === 'Enter') { ev.preventDefault(); commitInput('ass'); }
  });

  $('pautaForm').addEventListener('submit', async (ev) => {
    ev.preventDefault();

    // Se o usuário digitou um nome e não clicou em + Adicionar, inclui automaticamente
    if ($('inpRequesterName').value.trim()) {
      addPersonToList('req', $('inpRequesterName').value);
      $('inpRequesterName').value = '';
    }
    if ($('inpAssigneeName').value.trim()) {
      addPersonToList('ass', $('inpAssigneeName').value);
      $('inpAssigneeName').value = '';
    }

    const id = $('inpId').value;
    const cName = $('inpClientName').value.trim();
    const cMatch = findClientByName(cName);

    const payload = {
      client_id: cMatch ? cMatch.id : null,
      client_name: cName,
      category_id: $('inpCategory').value ? Number($('inpCategory').value) : null,
      status_id: $('inpStatus').value ? Number($('inpStatus').value) : null,
      requested_date: $('inpRequestedDate').value || null,
      due_date: $('inpDueDate').value || null,
      due_time: $('inpDueTime').value || null,
      vehicle_ids: Array.from(state.selectedVehicleIds),
      vehicle_text: $('inpVehicleText').value.trim() || null,
      requesters: state.formRequesters.map((p) => ({ user_id: p.user_id, name: p.name })),
      assignees: state.formAssignees.map((p) => ({ user_id: p.user_id, name: p.name })),
      details: $('inpDetails').value.trim() || null,
    };

    const btn = $('btnSaveItem');
    btn.disabled = true;
    btn.textContent = 'Salvando...';
    try {
      const res = id
        ? await apiJson(`${ROUTES.itemBase}/${id}`, 'PUT', payload)
        : await apiJson(ROUTES.store, 'POST', payload);

      if (id) {
        const idx = state.items.findIndex((x) => Number(x.id) === Number(id));
        if (idx >= 0) state.items[idx] = res.item;
      } else {
        state.items.unshift(res.item);
      }
      renderAssigneeFilter();
      renderAll();
      closeFormModal();
      showToast(id ? 'Demanda atualizada!' : 'Demanda adicionada à pauta!');
    } catch (err) {
      alert(err.message);
    } finally {
      btn.disabled = false;
      btn.textContent = 'Salvar Demanda';
    }
  });

  $('btnDeleteItem').addEventListener('click', async () => {
    const id = $('inpId').value;
    if (!id || !confirm('Excluir esta demanda da pauta?')) return;
    try {
      await apiJson(`${ROUTES.itemBase}/${id}`, 'DELETE');
      state.items = state.items.filter((x) => Number(x.id) !== Number(id));
      renderAssigneeFilter();
      renderAll();
      closeFormModal();
      showToast('Demanda excluída.');
    } catch (err) {
      alert(err.message);
    }
  });

  document.addEventListener('click', (ev) => {
    const rm = ev.target.closest('[data-rm-person]');
    if (rm) {
      const [type, idxStr] = rm.getAttribute('data-rm-person').split(':');
      const idx = Number(idxStr);
      const list = type === 'req' ? state.formRequesters : state.formAssignees;
      if (!Number.isNaN(idx) && idx >= 0 && idx < list.length) {
        list.splice(idx, 1);
        renderPersonTags(type);
      }
      return;
    }
    const kpi = ev.target.closest('[data-kpi-st]');
    if (kpi) { $('fStatus').value = kpi.getAttribute('data-kpi-st'); renderAll(); return; }
    const chip = ev.target.closest('[data-vid]');
    if (chip) {
      const vid = Number(chip.getAttribute('data-vid'));
      if (state.selectedVehicleIds.has(vid)) state.selectedVehicleIds.delete(vid);
      else state.selectedVehicleIds.add(vid);
      renderVehicleChips();
      return;
    }
    const editEl = ev.target.closest('[data-edit-item]');
    if (editEl) {
      const item = state.items.find((x) => Number(x.id) === Number(editEl.getAttribute('data-edit-item')));
      if (item) openFormModal(item);
      return;
    }
    const addOnDate = ev.target.closest('[data-new-on-date]');
    if (addOnDate) { openFormModal(null, addOnDate.getAttribute('data-new-on-date')); return; }
    if (ev.target === $('modalPautaForm') || ev.target.closest('[data-close-form]')) { closeFormModal(); return; }
    if (ev.target === $('modalPautaShare') || ev.target.closest('[data-close-share]')) { $('modalPautaShare').classList.remove('is-open'); return; }
    const shareAct = ev.target.closest('[data-share-act]');
    if (shareAct) { runShareAction(shareAct.getAttribute('data-share-act')); return; }
    if (ev.target.closest('#btnCopyPautaUrl')) {
      const inp = $('inpShareUrl');
      if (inp) {
        inp.select();
        navigator.clipboard?.writeText(inp.value).catch(() => document.execCommand('copy'));
        showToast('Link copiado!');
      }
    }
  });

  document.addEventListener('change', async (ev) => {
    const sel = ev.target.closest('[data-quick-status]');
    if (!sel) return;
    const id = Number(sel.getAttribute('data-quick-status'));
    const statusId = sel.value ? Number(sel.value) : null;
    try {
      const res = await apiJson(`${ROUTES.itemBase}/${id}/status`, 'PATCH', { status_id: statusId });
      const idx = state.items.findIndex((x) => Number(x.id) === id);
      if (idx >= 0) state.items[idx] = res.item;
      renderAll();
      showToast('Status atualizado!');
    } catch (err) {
      alert(err.message);
      renderAll();
    }
  });

  document.addEventListener('keydown', (ev) => {
    if (ev.key === 'Escape') {
      closeFormModal();
      $('modalPautaShare').classList.remove('is-open');
    }
  });

  loadBootstrap();
})();
