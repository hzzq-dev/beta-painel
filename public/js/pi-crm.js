(function () {
  const $ = (id) => document.getElementById(id);
  const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

  const state = {
    options: { contact_types: [], segments: [], situations: [], justifications: [], vehicles: [], clients: [] },
    activities: [],
    overdue: [],
    today: [],
    lastReport: null,
  };

  function esc(str) {
    return String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function fmtBRL(val) {
    return Number(val || 0).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
  }

  function fmtDateBR(iso) {
    if (!iso) return '-';
    const p = String(iso).slice(0, 10).split('-');
    return p.length === 3 ? `${p[2]}/${p[1]}/${p[0]}` : iso;
  }

  function weekdayName(iso) {
    if (!iso) return '';
    const d = new Date(iso + 'T12:00:00');
    const names = ['Domingo', 'Segunda-Feira', 'Terça-Feira', 'Quarta-Feira', 'Quinta-Feira', 'Sexta-Feira', 'Sábado'];
    return names[d.getDay()] || '';
  }

  function nowTimeHM() {
    const d = new Date();
    return String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0');
  }

  function showToast(msg, type = 'success') {
    const el = $('crmToast');
    if (!el) return;
    el.textContent = msg;
    el.className = `crm-toast show ${type}`;
    clearTimeout(el._timer);
    el._timer = setTimeout(() => { el.className = 'crm-toast'; }, 3200);
  }

  function currentUserIdParam() {
    const sel = $('crmExecSelect');
    return sel ? sel.value : '';
  }

  function switchTab(tab) {
    document.querySelectorAll('.crm-panel').forEach((p) => p.classList.remove('active'));
    document.querySelectorAll('[data-crm-tab]').forEach((b) => b.classList.remove('active'));
    const panel = $(`panel-${tab}`);
    if (panel) panel.classList.add('active');
    const btn = document.querySelector(`[data-crm-tab="${tab}"]`);
    if (btn) btn.classList.add('active');
  }

  async function apiFetch(url, opts = {}) {
    const headers = Object.assign({
      'Accept': 'application/json',
      'X-CSRF-TOKEN': csrf,
    }, opts.headers || {});
    if (opts.body && typeof opts.body === 'object' && !(opts.body instanceof FormData)) {
      headers['Content-Type'] = 'application/json';
      opts.body = JSON.stringify(opts.body);
    }
    const res = await fetch(url, Object.assign({}, opts, { headers }));
    const data = await res.json().catch(() => ({}));
    if (!res.ok) {
      const firstErr = data.errors ? Object.values(data.errors)[0]?.[0] : null;
      throw new Error(firstErr || data.message || `Erro HTTP ${res.status}`);
    }
    return data;
  }

  function populateSelects() {
    const opts = state.options;

    const jSel = $('wlJustification');
    const prevJ = jSel.value;
    jSel.innerHTML = '<option value="">— Sem justificativa —</option>' +
      opts.justifications.map((j) => `<option value="${j.id}">${esc(j.name)}</option>`).join('');
    jSel.value = prevJ;

    const ctSel = $('actContactType');
    const prevCt = ctSel.value;
    ctSel.innerHTML = opts.contact_types.map((c) => `<option value="${c.id}">${esc(c.name)}</option>`).join('');
    if (prevCt) ctSel.value = prevCt;

    const segSel = $('actSegment');
    const prevSeg = segSel.value;
    segSel.innerHTML = '<option value="">Selecione o segmento...</option>' +
      opts.segments.map((s) => `<option value="${s.id}">${esc(s.name)}</option>`).join('');
    if (prevSeg) segSel.value = prevSeg;

    const clSel = $('actClientSelect');
    const prevCl = clSel.value;
    clSel.innerHTML = '<option value="">— Prospect novo / digitar manualmente —</option>' +
      opts.clients.map((c) => `<option value="${c.id}">${esc(c.name)}${c.on_air ? ' (NO AR)' : ''}</option>`).join('');
    if (prevCl) clSel.value = prevCl;

    const sitBox = $('actSituationsContainer');
    const checkedSit = document.querySelector('input[name="actSituation"]:checked')?.value || '';
    sitBox.innerHTML = opts.situations.map((s) => `
      <label class="crm-sit-option ${String(s.id) === String(checkedSit) ? 'selected' : ''}" data-sit-id="${s.id}">
        <input type="radio" name="actSituation" value="${s.id}" ${String(s.id) === String(checkedSit) ? 'checked' : ''} required />
        <span>${esc(s.name)}</span>
      </label>
    `).join('');

    const vehBox = $('actVehiclesContainer');
    const checkedVehs = new Set(Array.from(document.querySelectorAll('input[name="actDealVehicle"]:checked')).map((el) => String(el.value)));
    vehBox.innerHTML = opts.vehicles.map((v) => `
      <label class="crm-veh-check">
        <input type="checkbox" name="actDealVehicle" value="${v.id}" ${checkedVehs.has(String(v.id)) ? 'checked' : ''} />
        <span>${esc(v.name)}</span>
      </label>
    `).join('');

    updateDynamicSituationBoxes();
  }

  function getSelectedSituation() {
    const val = document.querySelector('input[name="actSituation"]:checked')?.value;
    if (!val) return null;
    return state.options.situations.find((s) => String(s.id) === String(val)) || null;
  }

  function updateDynamicSituationBoxes() {
    const sit = getSelectedSituation();
    document.querySelectorAll('.crm-sit-option').forEach((el) => {
      el.classList.toggle('selected', sit && String(el.dataset.sitId) === String(sit.id));
    });
    $('boxFollowup').style.display = sit && sit.requires_followup ? 'block' : 'none';
    $('boxClosedDeal').style.display = sit && sit.is_closed_deal ? 'block' : 'none';
    updateDealEndDateBox();
  }

  function updateDealEndDateBox() {
    const endType = document.querySelector('input[name="actDealEndType"]:checked')?.value;
    $('boxDealEndDate').style.display = endType === 'por_dia' ? 'block' : 'none';
  }

  function renderWorklog(wl, dateIso) {
    $('wlDateLabel').textContent = fmtDateBR(dateIso);
    $('wlStartedAt').value = wl?.started_at || '';
    $('wlLunchStart').value = wl?.lunch_start_at || '';
    $('wlLunchEnd').value = wl?.lunch_end_at || '';
    $('wlEndedAt').value = wl?.ended_at || '';
    $('wlJustification').value = wl?.crm_justification_id || '';
    $('wlNotes').value = wl?.notes || '';
  }

  function renderDayActivities(dateIso) {
    $('dayListDateLabel').textContent = fmtDateBR(dateIso);
    $('dayListCount').textContent = String(state.activities.length);
    const tbody = $('dayActivitiesTbody');
    if (!state.activities.length) {
      tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;color:#64748b;padding:18px;">Nenhuma visita ou contato cadastrado nesta data.</td></tr>';
      return;
    }

    tbody.innerHTML = state.activities.map((a) => {
      let extra = '';
      if (a.followup_date) {
        extra += `<div style="font-size:11px;color:#b45309;margin-top:3px;">Retorno: <strong>${fmtDateBR(a.followup_date)}</strong></div>`;
      }
      if (a.is_closed_deal && a.deal_value) {
        extra += `<div style="font-size:11px;color:#047857;margin-top:3px;">Fechado: <strong>${fmtBRL(a.deal_value)}</strong></div>`;
      }
      return `
        <tr>
          <td style="white-space:nowrap;font-weight:700;">${esc(a.activity_time || '-')}</td>
          <td><span class="crm-badge crm-badge-gray">${esc(a.contact_type_name)}</span></td>
          <td>
            <strong>${esc(a.advertiser_name)}</strong>
            ${a.client_on_air ? '<span class="crm-badge crm-badge-success" style="margin-left:4px;">No ar</span>' : ''}
            <div style="font-size:11.5px;color:#64748b;">${esc(a.contact_name)} ${a.phone ? '• ' + esc(a.phone) : ''}</div>
          </td>
          <td>
            <span class="crm-badge crm-badge-${esc(a.situation_color || 'gray')}">${esc(a.situation_name)}</span>
            ${extra}
          </td>
          <td style="max-width:280px;white-space:pre-line;">${esc(a.development)}</td>
          <td class="no-print" style="white-space:nowrap;">
            <button type="button" class="crm-btn crm-btn-outline crm-btn-xs" data-edit-act="${a.id}">Editar</button>
            <button type="button" class="crm-btn crm-btn-danger crm-btn-xs" data-del-act="${a.id}">Excluir</button>
          </td>
        </tr>
      `;
    }).join('');
  }

  function renderFollowupCard(item, isOverdue) {
    return `
      <div class="crm-followup-item ${isOverdue ? 'overdue' : ''}">
        <div style="display:flex;justify-content:space-between;gap:8px;align-items:center;">
          <strong>${esc(item.advertiser_name)}</strong>
          <span class="crm-badge ${isOverdue ? 'crm-badge-danger' : 'crm-badge-warning'}">${fmtDateBR(item.followup_date)}</span>
        </div>
        <div class="crm-followup-meta">${esc(item.contact_name)} ${item.phone ? '• ' + esc(item.phone) : ''} • ${esc(item.situation_name)}</div>
        <div style="font-size:12px;margin-top:4px;color:#334155;">${esc(item.development)}</div>
        <div class="crm-followup-actions">
          <button type="button" class="crm-btn crm-btn-primary crm-btn-xs" data-register-return="${item.id}">Registrar Retorno</button>
          <button type="button" class="crm-btn crm-btn-success crm-btn-xs" data-complete-return="${item.id}">Concluir</button>
          <button type="button" class="crm-btn crm-btn-outline crm-btn-xs" data-reschedule-return="${item.id}">Reagendar</button>
        </div>
      </div>
    `;
  }

  function renderFollowups() {
    const overdueCount = state.overdue.length;
    const todayCount = state.today.length;

    const pill = $('tabOverdueCount');
    pill.textContent = String(overdueCount);
    pill.style.display = overdueCount > 0 ? 'inline-block' : 'none';

    const card = $('sidebarAlertCard');
    card.classList.toggle('ok', overdueCount === 0);

    const badge = $('sidebarOverdueBadge');
    badge.className = `crm-badge ${overdueCount > 0 ? 'crm-badge-danger' : 'crm-badge-success'}`;
    badge.textContent = overdueCount > 0 ? `${overdueCount} vencido(s)` : 'Em dia';

    let sideHtml = '';
    if (overdueCount > 0) {
      sideHtml += `<div style="color:#b91c1c;font-weight:700;margin-bottom:6px;">Retornos agendados vencidos: ${overdueCount}</div>`;
      sideHtml += state.overdue.slice(0, 3).map((i) => `
        <div style="padding:5px 0;border-top:1px solid #f1f5f9;font-size:12px;">
          <strong>${esc(i.advertiser_name)}</strong> (${fmtDateBR(i.followup_date)})
        </div>
      `).join('');
    } else if (todayCount > 0) {
      sideHtml += `<div style="color:#b45309;font-weight:700;">${todayCount} retorno(s) agendado(s) para hoje.</div>`;
    } else {
      sideHtml += '<div style="color:#047857;font-weight:600;">Nenhum retorno vencido no momento.</div>';
    }
    $('sidebarAlertBody').innerHTML = sideHtml;

    $('overdueBadgeFull').textContent = String(overdueCount);
    $('todayBadgeFull').textContent = String(todayCount);

    $('overdueListFull').innerHTML = overdueCount
      ? state.overdue.map((i) => renderFollowupCard(i, true)).join('')
      : '<div style="color:#64748b;padding:8px 0;">Nenhum retorno vencido.</div>';

    $('todayListFull').innerHTML = todayCount
      ? state.today.map((i) => renderFollowupCard(i, false)).join('')
      : '<div style="color:#64748b;padding:8px 0;">Nenhum retorno agendado para hoje.</div>';
  }

  function renderThermometer(t) {
    if (!t) return;
    $('gaugeMonthLabel').textContent = t.label || '--/----';
    const pct = Number(t.percent || 0);
    const clamped = Math.max(0, Math.min(200, pct));
    const deg = (clamped / 200) * 180 - 90;
    const needle = $('crmGaugeNeedle');
    if (needle) {
      needle.setAttribute('transform', `rotate(${deg.toFixed(1)} 110 110)`);
    }
    $('gaugePctText').textContent = `${pct.toLocaleString('pt-BR', { maximumFractionDigits: 1 })}%`;

    const metaHtml = t.target > 0
      ? `Realizado: <strong>${fmtBRL(t.realized)}</strong><br>Meta: <strong>${fmtBRL(t.target)}</strong>`
      : `PIs no mês: <strong>${fmtBRL(t.pi_total)}</strong><br>CRM fechado: <strong>${fmtBRL(t.crm_closed_total)}</strong><br><span style="color:#d97706;">Sem meta cadastrada para ${esc(t.label)}</span>`;
    if (t.team_lock && t.team_lock.enabled) {
      const tl = t.team_lock;
      if (tl.members_with_target > 0 && tl.all_met) {
        metaHtml += '<div style="margin-top:6px;padding:4px 8px;border-radius:6px;background:#dcfce7;color:#166534;font-weight:700;font-size:11.5px;">Equipe 100% (' + tl.members_met + '/' + tl.members_with_target + ') — Meta Batida</div>';
      } else if (tl.members_with_target > 0) {
        metaHtml += '<div style="margin-top:6px;padding:5px 8px;border-radius:6px;background:#fee2e2;color:#b91c1c;font-weight:700;font-size:11.5px;">Trava Equipe: ' + tl.members_met + '/' + tl.members_with_target + ' bateram<br><span style="font-weight:600;">Pendente: ' + esc((tl.missing || []).join(', ')) + '</span></div>';
      }
    }
    $('gaugeMetaText').innerHTML = metaHtml;
  }

  function resetActivityForm(keepDate = true) {
    $('actId').value = '';
    $('actCompleteFollowupId').value = '';
    $('actFormTitle').textContent = 'Registrar Contato / Visita';
    $('actFollowupOriginHint').style.display = 'none';
    if (!keepDate || !$('actDate').value) {
      $('actDate').value = $('crmWorkDate').value;
    }
    $('actWeekdayLabel').textContent = weekdayName($('actDate').value);
    $('actTime').value = nowTimeHM();
    $('actClientSelect').value = '';
    $('actAdvertiser').value = '';
    $('actAddress').value = '';
    $('actNumber').value = '';
    $('actComplement').value = '';
    $('actPhone').value = '';
    $('actMobile').value = '';
    $('actContactName').value = '';
    $('actEmail').value = '';
    $('actSegment').value = '';
    document.querySelector('input[name="actOnAir"][value="0"]').checked = true;
    $('actDevelopment').value = '';
    document.querySelectorAll('input[name="actSituation"]').forEach((r) => { r.checked = false; });
    $('actFollowupDays').value = '';
    $('actFollowupDate').value = '';
    document.querySelectorAll('input[name="actDealVehicle"]').forEach((c) => { c.checked = false; });
    $('actDealValue').value = '';
    $('actDealStart').value = '';
    document.querySelectorAll('input[name="actDealEndType"]').forEach((r) => { r.checked = false; });
    $('actDealEndDate').value = '';
    updateDynamicSituationBoxes();
  }

  function loadActivityIntoForm(a, asNewReturn = false) {
    resetActivityForm(true);
    if (asNewReturn) {
      $('actCompleteFollowupId').value = String(a.id);
      $('actFormTitle').textContent = `Registrar Retorno — ${a.advertiser_name}`;
      $('actFollowupOriginHint').textContent = `Ao salvar, o retorno de ${fmtDateBR(a.followup_date)} será marcado como concluído.`;
      $('actFollowupOriginHint').style.display = 'inline';
    } else {
      $('actId').value = String(a.id);
      $('actFormTitle').textContent = `Editando Registro — ${a.advertiser_name}`;
      $('actDate').value = a.activity_date || $('crmWorkDate').value;
      $('actTime').value = a.activity_time || nowTimeHM();
      $('actDevelopment').value = a.development || '';
    }
    $('actWeekdayLabel').textContent = weekdayName($('actDate').value);
    if (a.crm_contact_type_id) $('actContactType').value = String(a.crm_contact_type_id);
    $('actClientSelect').value = a.client_id ? String(a.client_id) : '';
    $('actAdvertiser').value = a.advertiser_name || '';
    $('actAddress').value = a.address || '';
    $('actNumber').value = a.address_number || '';
    $('actComplement').value = a.address_complement || '';
    $('actPhone').value = a.phone || '';
    $('actMobile').value = a.mobile || '';
    $('actContactName').value = a.contact_name || '';
    $('actEmail').value = a.email || '';
    if (a.crm_segment_id) $('actSegment').value = String(a.crm_segment_id);
    const onAirRadio = document.querySelector(`input[name="actOnAir"][value="${a.client_on_air ? '1' : '0'}"]`);
    if (onAirRadio) onAirRadio.checked = true;

    if (!asNewReturn) {
      if (a.crm_situation_id) {
        const sitRadio = document.querySelector(`input[name="actSituation"][value="${a.crm_situation_id}"]`);
        if (sitRadio) sitRadio.checked = true;
      }
      $('actFollowupDays').value = a.followup_days ?? '';
      $('actFollowupDate').value = a.followup_date || '';
      const vehSet = new Set((a.deal_vehicle_ids || []).map(String));
      document.querySelectorAll('input[name="actDealVehicle"]').forEach((c) => {
        c.checked = vehSet.has(String(c.value));
      });
      $('actDealValue').value = a.deal_value ?? '';
      $('actDealStart').value = a.deal_start_date || '';
      if (a.deal_end_type) {
        const endRadio = document.querySelector(`input[name="actDealEndType"][value="${a.deal_end_type}"]`);
        if (endRadio) endRadio.checked = true;
      }
      $('actDealEndDate').value = a.deal_end_date || '';
    }
    updateDynamicSituationBoxes();
    switchTab('diario');
    $('crmActivityForm').scrollIntoView({ behavior: 'smooth', block: 'start' });
  }

  async function loadBootstrap() {
    const dateIso = $('crmWorkDate').value;
    const params = new URLSearchParams({ date: dateIso });
    const uid = currentUserIdParam();
    if (uid) params.set('user_id', uid);

    try {
      const data = await apiFetch(`${window.CRM_ROUTES.bootstrap}?${params.toString()}`);
      state.options = data.options;
      state.activities = data.activities || [];
      state.overdue = data.overdue_followups || [];
      state.today = data.today_followups || [];

      populateSelects();
      renderWorklog(data.worklog, data.date);
      renderDayActivities(data.date);
      renderFollowups();
      renderThermometer(data.thermometer);

      if (!$('actId').value) {
        $('actDate').value = data.date;
        $('actWeekdayLabel').textContent = weekdayName(data.date);
        if (!$('actTime').value) $('actTime').value = nowTimeHM();
      }
    } catch (err) {
      showToast(err.message || 'Erro ao carregar CRM.', 'error');
    }
  }

  async function saveWorklog() {
    const btn = $('btnSaveWorklog');
    btn.disabled = true;
    try {
      await apiFetch(window.CRM_ROUTES.worklog, {
        method: 'POST',
        body: {
          work_date: $('crmWorkDate').value,
          started_at: $('wlStartedAt').value,
          lunch_start_at: $('wlLunchStart').value,
          lunch_end_at: $('wlLunchEnd').value,
          ended_at: $('wlEndedAt').value,
          crm_justification_id: $('wlJustification').value || null,
          notes: $('wlNotes').value,
          user_id: currentUserIdParam() || null,
        },
      });
      showToast('Expediente salvo com sucesso.');
    } catch (err) {
      showToast(err.message, 'error');
    } finally {
      btn.disabled = false;
    }
  }

  async function saveActivity(e) {
    e.preventDefault();
    const sit = getSelectedSituation();
    if (!sit) {
      showToast('Selecione uma Situação.', 'error');
      return;
    }

    const btn = $('btnSaveActivity');
    btn.disabled = true;
    try {
      const dealVehicles = Array.from(document.querySelectorAll('input[name="actDealVehicle"]:checked')).map((c) => Number(c.value));
      const res = await apiFetch(window.CRM_ROUTES.activities, {
        method: 'POST',
        body: {
          id: $('actId').value ? Number($('actId').value) : null,
          user_id: currentUserIdParam() || null,
          complete_followup_id: $('actCompleteFollowupId').value ? Number($('actCompleteFollowupId').value) : null,
          activity_date: $('actDate').value,
          activity_time: $('actTime').value,
          crm_contact_type_id: Number($('actContactType').value),
          client_id: $('actClientSelect').value ? Number($('actClientSelect').value) : null,
          advertiser_name: $('actAdvertiser').value,
          address: $('actAddress').value,
          address_number: $('actNumber').value,
          address_complement: $('actComplement').value,
          phone: $('actPhone').value,
          mobile: $('actMobile').value,
          contact_name: $('actContactName').value,
          email: $('actEmail').value || null,
          crm_segment_id: Number($('actSegment').value),
          client_on_air: document.querySelector('input[name="actOnAir"]:checked')?.value === '1',
          development: $('actDevelopment').value,
          crm_situation_id: sit.id,
          followup_days: $('actFollowupDays').value !== '' ? Number($('actFollowupDays').value) : null,
          followup_date: $('actFollowupDate').value || null,
          deal_vehicle_ids: dealVehicles,
          deal_value: $('actDealValue').value !== '' ? Number($('actDealValue').value) : null,
          deal_start_date: $('actDealStart').value || null,
          deal_end_type: document.querySelector('input[name="actDealEndType"]:checked')?.value || null,
          deal_end_date: $('actDealEndDate').value || null,
        },
      });
      showToast(res.message || 'Informação salva com sucesso.');
      $('dealSuccessBanner').style.display = res.is_closed_deal ? 'flex' : 'none';
      resetActivityForm(true);
      await loadBootstrap();
    } catch (err) {
      showToast(err.message, 'error');
    } finally {
      btn.disabled = false;
    }
  }

  async function runReport(typeOverride) {
    if (typeOverride) {
      $('repType').value = typeOverride;
    }
    const type = $('repType').value;
    document.querySelectorAll('[data-open-report]').forEach((b) => {
      b.classList.toggle('active', b.dataset.openReport === type);
    });

    const startIso = $('repStart').value;
    const dParts = startIso ? startIso.split('-') : [];
    const params = new URLSearchParams({
      type,
      start_date: startIso,
      end_date: $('repEnd').value,
      search: $('repSearch').value,
      month: dParts[1] || '',
      year: dParts[0] || '',
    });
    const uid = currentUserIdParam();
    if (uid) params.set('user_id', uid);

    $('repTbody').innerHTML = '<tr><td style="text-align:center;padding:18px;color:#64748b;">Gerando relatório...</td></tr>';
    try {
      const data = await apiFetch(`${window.CRM_ROUTES.reports}?${params.toString()}`);
      state.lastReport = data;
      $('repTitle').textContent = data.title || 'Relatório';
      $('repSubtitle').textContent = data.subtitle || '';
      $('repSummary').textContent = data.summary || '';

      $('repThead').innerHTML = '<tr>' + (data.columns || []).map((c) => `<th>${esc(c)}</th>`).join('') + '</tr>';
      if (!data.rows || !data.rows.length) {
        $('repTbody').innerHTML = `<tr><td colspan="${(data.columns || []).length || 1}" style="text-align:center;padding:18px;color:#64748b;">Nenhum registro encontrado para os filtros selecionados.</td></tr>`;
        return;
      }
      $('repTbody').innerHTML = data.rows.map((r) => {
        return '<tr>' + (data.keys || []).map((k) => `<td style="white-space:pre-line;">${esc(r[k] ?? '-')}</td>`).join('') + '</tr>';
      }).join('');
    } catch (err) {
      showToast(err.message, 'error');
    }
  }

  function exportReportCsv() {
    const rep = state.lastReport;
    if (!rep || !rep.rows || !rep.rows.length) {
      showToast('Gere um relatório com dados antes de exportar.', 'error');
      return;
    }
    const q = (v) => '"' + String(v ?? '').replace(/"/g, '""').replace(/\r?\n/g, ' ') + '"';
    const lines = [rep.columns.map(q).join(';')];
    rep.rows.forEach((r) => {
      lines.push(rep.keys.map((k) => q(r[k] ?? '')).join(';'));
    });
    const blob = new Blob(['\uFEFF' + lines.join('\n')], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `crm_${$('repType').value}_${new Date().toISOString().slice(0, 10)}.csv`;
    a.click();
    URL.revokeObjectURL(url);
  }

  // Event listeners
  document.querySelectorAll('[data-crm-tab]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const tab = btn.dataset.crmTab;
      switchTab(tab);
      if (tab === 'relatorios' && !state.lastReport) runReport();
    });
  });

  document.querySelectorAll('[data-open-report]').forEach((btn) => {
    btn.addEventListener('click', () => {
      switchTab('relatorios');
      runReport(btn.dataset.openReport);
    });
  });

  document.querySelectorAll('[data-now-target]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const target = $(btn.dataset.nowTarget);
      if (target) target.value = nowTimeHM();
    });
  });

  $('btnGoRetornos')?.addEventListener('click', () => switchTab('retornos'));
  $('btnSaveWorklog')?.addEventListener('click', saveWorklog);
  $('btnResetActForm')?.addEventListener('click', () => {
    $('dealSuccessBanner').style.display = 'none';
    resetActivityForm(true);
  });
  $('crmActivityForm')?.addEventListener('submit', saveActivity);
  $('btnRunReport')?.addEventListener('click', () => runReport());
  $('btnExportCsv')?.addEventListener('click', exportReportCsv);
  $('crmWorkDate')?.addEventListener('change', loadBootstrap);
  $('crmExecSelect')?.addEventListener('change', loadBootstrap);

  $('actDate')?.addEventListener('change', () => {
    $('actWeekdayLabel').textContent = weekdayName($('actDate').value);
  });

  $('actClientSelect')?.addEventListener('change', () => {
    const id = $('actClientSelect').value;
    if (!id) return;
    const c = state.options.clients.find((x) => String(x.id) === String(id));
    if (!c) return;
    $('actAdvertiser').value = c.name || '';
    if (c.address) $('actAddress').value = c.address;
    if (c.phone) $('actPhone').value = c.phone;
    if (c.mobile) $('actMobile').value = c.mobile;
    if (c.email) $('actEmail').value = c.email;
    if (c.contact_name) $('actContactName').value = c.contact_name;
    const r = document.querySelector(`input[name="actOnAir"][value="${c.on_air ? '1' : '0'}"]`);
    if (r) r.checked = true;
  });

  $('actSituationsContainer')?.addEventListener('change', updateDynamicSituationBoxes);
  document.querySelectorAll('input[name="actDealEndType"]').forEach((r) => {
    r.addEventListener('change', updateDealEndDateBox);
  });

  // Calculo automatico Dias <-> Data de Retorno
  $('actFollowupDays')?.addEventListener('input', () => {
    const days = parseInt($('actFollowupDays').value, 10);
    if (isNaN(days) || days < 0) return;
    const base = new Date(($('actDate').value || $('crmWorkDate').value) + 'T12:00:00');
    base.setDate(base.getDate() + days);
    $('actFollowupDate').value = base.toISOString().slice(0, 10);
  });

  $('actFollowupDate')?.addEventListener('change', () => {
    if (!$('actFollowupDate').value) return;
    const base = new Date(($('actDate').value || $('crmWorkDate').value) + 'T12:00:00');
    const target = new Date($('actFollowupDate').value + 'T12:00:00');
    const diff = Math.round((target - base) / 86400000);
    if (!isNaN(diff) && diff >= 0) $('actFollowupDays').value = String(diff);
  });

  // Acoes delegadas (Editar, Excluir, Concluir, Reagendar, Registrar Retorno)
  document.addEventListener('click', async (e) => {
    const editBtn = e.target.closest('[data-edit-act]');
    if (editBtn) {
      const act = state.activities.find((a) => String(a.id) === String(editBtn.dataset.editAct));
      if (act) loadActivityIntoForm(act, false);
      return;
    }

    const delBtn = e.target.closest('[data-del-act]');
    if (delBtn) {
      if (!confirm('Excluir este registro do CRM?')) return;
      try {
        await apiFetch(`${window.CRM_ROUTES.activityBase}/${delBtn.dataset.delAct}`, { method: 'DELETE' });
        showToast('Registro excluído.');
        await loadBootstrap();
      } catch (err) {
        showToast(err.message, 'error');
      }
      return;
    }

    const regBtn = e.target.closest('[data-register-return]');
    if (regBtn) {
      const all = state.overdue.concat(state.today);
      const item = all.find((a) => String(a.id) === String(regBtn.dataset.registerReturn));
      if (item) loadActivityIntoForm(item, true);
      return;
    }

    const compBtn = e.target.closest('[data-complete-return]');
    if (compBtn) {
      try {
        await apiFetch(`${window.CRM_ROUTES.activityBase}/${compBtn.dataset.completeReturn}/followup`, {
          method: 'POST',
          body: { action: 'complete' },
        });
        showToast('Retorno marcado como concluído.');
        await loadBootstrap();
      } catch (err) {
        showToast(err.message, 'error');
      }
      return;
    }

    const reschBtn = e.target.closest('[data-reschedule-return]');
    if (reschBtn) {
      const nova = prompt('Nova data do retorno (AAAA-MM-DD):', new Date(Date.now() + 86400000 * 3).toISOString().slice(0, 10));
      if (!nova) return;
      try {
        await apiFetch(`${window.CRM_ROUTES.activityBase}/${reschBtn.dataset.rescheduleReturn}/followup`, {
          method: 'POST',
          body: { action: 'reschedule', followup_date: nova },
        });
        showToast('Retorno reagendado.');
        await loadBootstrap();
      } catch (err) {
        showToast(err.message, 'error');
      }
    }
  });

  loadBootstrap();
})();