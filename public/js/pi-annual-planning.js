(() => {
  const CFG = window.ANNUAL_PLAN_CFG || {};
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const $ = (id) => document.getElementById(id);

  const PRESET_TAGS = [
    'Expansão',
    'Meta Batida',
    'Sazonal',
    'Risco',
    'Recuperação',
    'Novo Negócio',
    'Projeto Especial',
    'Renegociação',
  ];

  const TAG_STYLES = {
    'expansão': 'background:#dcfce7;color:#166534;border-color:#86efac;',
    'meta batida': 'background:#dbeafe;color:#1e40af;border-color:#93c5fd;',
    'sazonal': 'background:#fef3c7;color:#92400e;border-color:#fcd34d;',
    'risco': 'background:#fee2e2;color:#991b1b;border-color:#fca5a5;',
    'recuperação': 'background:#ffedd5;color:#9a3412;border-color:#fdba74;',
    'novo negócio': 'background:#ede9fe;color:#5b21b6;border-color:#c4b5fd;',
    'projeto especial': 'background:#cffafe;color:#155e75;border-color:#67e8f9;',
    'renegociação': 'background:#fce7f3;color:#9d174d;border-color:#f9a8d4;',
  };

  const FALLBACK_PALETTE = [
    'background:#f1f5f9;color:#334155;border-color:#cbd5e1;',
    'background:#e0e7ff;color:#3730a3;border-color:#a5b4fc;',
    'background:#ecfdf5;color:#065f46;border-color:#6ee7b7;',
    'background:#fef9c3;color:#854d0e;border-color:#fde047;',
    'background:#fae8ff;color:#86198f;border-color:#f0abfc;',
  ];

  const state = {
    scope: null,
    plan: {
      id: null,
      title: '',
      tags: [],
      executive_summary: '',
      highlights: '',
      risks_attention: '',
      action_plan: '',
      updated_at: null,
    },
    months: [],
    clients: [],
    manualMode: false,
    dirty: false,
    loading: false,
    charts: { monthly: null, cumulative: null },
  };

  const el = {
    fExec: $('fExec'),
    fBaseYear: $('fBaseYear'),
    fCompYear: $('fCompYear'),
    fGroup: $('fGroup'),
    fValueField: $('fValueField'),
    fIncludeDrafts: $('fIncludeDrafts'),
    btnToggleManual: $('btnToggleManual'),
    btnCloseManual: $('btnCloseManual'),
    manualModeBanner: $('manualModeBanner'),
    btnSaveAnnual: $('btnSaveAnnual'),
    btnPrintAnnual: $('btnPrintAnnual'),
    planTitle: $('planTitle'),
    planSubtitle: $('planSubtitle'),
    dirtyBadge: $('dirtyBadge'),
    lastSavedInfo: $('lastSavedInfo'),
    kpiCompTarget: $('kpiCompTarget'),
    kpiTargetYoY: $('kpiTargetYoY'),
    kpiBaseTarget: $('kpiBaseTarget'),
    kpiCompBilled: $('kpiCompBilled'),
    kpiBilledYoY: $('kpiBilledYoY'),
    kpiBaseBilled: $('kpiBaseBilled'),
    kpiBilledDiff: $('kpiBilledDiff'),
    kpiCompAttain: $('kpiCompAttain'),
    kpiAttainDiff: $('kpiAttainDiff'),
    kpiBaseAttain: $('kpiBaseAttain'),
    kpiCompAvg: $('kpiCompAvg'),
    kpiBestMonth: $('kpiBestMonth'),
    kpiBaseAvg: $('kpiBaseAvg'),
    chartMonthly: $('chartMonthly'),
    chartCumulative: $('chartCumulative'),
    planCustomTagInput: $('planCustomTagInput'),
    btnAddPlanTag: $('btnAddPlanTag'),
    planTagsContainer: $('planTagsContainer'),
    planSuggestedTags: $('planSuggestedTags'),
    txtExecSummary: $('txtExecSummary'),
    txtHighlights: $('txtHighlights'),
    txtRisks: $('txtRisks'),
    txtActionPlan: $('txtActionPlan'),
    monthlyTableBody: $('monthlyTableBody'),
    monthlyTableFoot: $('monthlyTableFoot'),
    clientSearch: $('clientSearch'),
    clientTagFilter: $('clientTagFilter'),
    addClientSelect: $('addClientSelect'),
    btnAddClientRow: $('btnAddClientRow'),
    btnAddCustomClient: $('btnAddCustomClient'),
    clientsTableBody: $('clientsTableBody'),
    toast: $('annualToast'),
    toastMsg: $('annualToastMsg'),
  };

  // =========================================================================
  // UTILITÁRIOS
  // =========================================================================
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
  }[c]));

  const fmtBRL = (val) => Number(val || 0).toLocaleString('pt-BR', {
    style: 'currency',
    currency: 'BRL',
  });

  const fmtCompact = (val) => {
    const n = Number(val || 0);
    if (Math.abs(n) >= 1_000_000) return 'R$ ' + (n / 1_000_000).toFixed(1).replace('.', ',') + 'M';
    if (Math.abs(n) >= 1_000) return 'R$ ' + (n / 1_000).toFixed(0) + 'k';
    return 'R$ ' + n.toFixed(0);
  };

  const fmtPct = (num, den) => {
    if (!den || den <= 0) return num > 0 ? '—' : '0%';
    return ((num / den) * 100).toFixed(1).replace('.', ',') + '%';
  };

  function calcYoY(baseVal, compVal) {
    const b = Number(baseVal || 0);
    const c = Number(compVal || 0);
    if (b === 0 && c === 0) return { text: '0%', cls: 'bg-slate-100 text-slate-600' };
    if (b === 0 && c > 0) return { text: 'Novo ▲', cls: 'bg-indigo-100 text-indigo-800' };
    const pct = ((c - b) / b) * 100;
    const sign = pct > 0 ? '+' : '';
    const arrow = pct > 0 ? ' ▲' : (pct < 0 ? ' ▼' : '');
    const cls = pct > 0
      ? 'bg-emerald-100 text-emerald-800'
      : (pct < 0 ? 'bg-rose-100 text-rose-800' : 'bg-slate-100 text-slate-600');
    return { text: `${sign}${pct.toFixed(1).replace('.', ',')}%${arrow}`, cls };
  }

  function parseOptionalNumber(raw) {
    if (raw === null || raw === undefined) return null;
    const s = String(raw).trim();
    if (!s) return null;
    // Aceita tanto 12500.50 quanto 12.500,50
    const normalized = (s.includes(',') && s.includes('.'))
      ? s.replace(/\./g, '').replace(',', '.')
      : s.replace(',', '.');
    const n = parseFloat(normalized);
    return Number.isFinite(n) && n >= 0 ? Math.round(n * 100) / 100 : null;
  }

  function tagStyle(tag) {
    const key = String(tag || '').trim().toLowerCase();
    if (TAG_STYLES[key]) return TAG_STYLES[key];
    let hash = 0;
    for (let i = 0; i < key.length; i++) hash = ((hash << 5) - hash) + key.charCodeAt(i);
    return FALLBACK_PALETTE[Math.abs(hash) % FALLBACK_PALETTE.length];
  }

  let toastTimer = null;
  function showToast(msg, isErr = false) {
    if (!el.toast || !el.toastMsg) return;
    el.toastMsg.textContent = msg;
    el.toast.style.background = isErr ? '#991b1b' : '#0f172a';
    el.toast.classList.remove('hidden');
    el.toast.classList.add('flex');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
      el.toast.classList.add('hidden');
      el.toast.classList.remove('flex');
    }, 3400);
  }

  function setDirty(val) {
    state.dirty = Boolean(val);
    el.dirtyBadge?.classList.toggle('hidden', !state.dirty);
  }

  function syncMonthEffectiveValues(m) {
    m.base_target = m.base_target_override !== null && m.base_target_override !== undefined
      ? Number(m.base_target_override)
      : Number(m.db_base_target || 0);
    m.base_billed = m.base_billed_override !== null && m.base_billed_override !== undefined
      ? Number(m.base_billed_override)
      : Number(m.db_base_billed || 0);
    m.compare_target = m.compare_target_override !== null && m.compare_target_override !== undefined
      ? Number(m.compare_target_override)
      : Number(m.db_compare_target || 0);
    m.compare_billed = m.compare_billed_override !== null && m.compare_billed_override !== undefined
      ? Number(m.compare_billed_override)
      : Number(m.db_compare_billed || 0);
  }

  function syncClientEffectiveValues(c) {
    c.base_billed = c.base_billed_override !== null && c.base_billed_override !== undefined
      ? Number(c.base_billed_override)
      : Number(c.db_base_billed || 0);
    c.compare_billed = c.compare_billed_override !== null && c.compare_billed_override !== undefined
      ? Number(c.compare_billed_override)
      : Number(c.db_compare_billed || 0);
  }

  function updateYearLabels() {
    const b = el.fBaseYear.value;
    const c = el.fCompYear.value;
    document.querySelectorAll('.lblBaseYear').forEach((n) => { n.textContent = b; });
    document.querySelectorAll('.lblCompYear').forEach((n) => { n.textContent = c; });

    const execName = el.fExec.options[el.fExec.selectedIndex]?.text || '';
    const grpName = el.fGroup.value === 'ALL' ? 'Todos os Grupos' : el.fGroup.value;
    const valName = el.fValueField.value === 'gross_total' ? 'Valor Bruto' : 'Valor Líquido';
    el.planSubtitle.textContent = `${execName} · ${b} × ${c} · ${grpName} · ${valName}`;
  }

  // =========================================================================
  // KPIs E GRÁFICOS (CHART.JS)
  // =========================================================================
  function renderKpisAndCharts() {
    const months = state.months;
    let sumBaseT = 0, sumBaseB = 0, sumCompT = 0, sumCompB = 0;
    let bestMonth = { label: '—', val: -1 };
    let baseActiveMonths = 0, compActiveMonths = 0;

    months.forEach((m) => {
      syncMonthEffectiveValues(m);
      sumBaseT += m.base_target;
      sumBaseB += m.base_billed;
      sumCompT += m.compare_target;
      sumCompB += m.compare_billed;
      if (m.base_billed > 0) baseActiveMonths++;
      if (m.compare_billed > 0) compActiveMonths++;
      if (m.compare_billed > bestMonth.val) bestMonth = { label: m.label, val: m.compare_billed };
    });

    // KPIs
    el.kpiCompTarget.textContent = fmtBRL(sumCompT);
    el.kpiBaseTarget.textContent = fmtBRL(sumBaseT);
    const tYoY = calcYoY(sumBaseT, sumCompT);
    el.kpiTargetYoY.textContent = tYoY.text;
    el.kpiTargetYoY.className = `text-xs font-bold px-2 py-0.5 rounded-full ${tYoY.cls}`;

    el.kpiCompBilled.textContent = fmtBRL(sumCompB);
    el.kpiBaseBilled.textContent = fmtBRL(sumBaseB);
    const diffB = sumCompB - sumBaseB;
    el.kpiBilledDiff.textContent = (diffB >= 0 ? '+' : '') + fmtBRL(diffB);
    el.kpiBilledDiff.className = diffB >= 0 ? 'text-emerald-700 font-bold' : 'text-rose-700 font-bold';
    const bYoY = calcYoY(sumBaseB, sumCompB);
    el.kpiBilledYoY.textContent = bYoY.text;
    el.kpiBilledYoY.className = `text-xs font-bold px-2 py-0.5 rounded-full ${bYoY.cls}`;

    const baseAtt = sumBaseT > 0 ? (sumBaseB / sumBaseT) * 100 : 0;
    const compAtt = sumCompT > 0 ? (sumCompB / sumCompT) * 100 : 0;
    el.kpiCompAttain.textContent = sumCompT > 0 ? `${compAtt.toFixed(1).replace('.', ',')}%` : '—';
    el.kpiBaseAttain.textContent = sumBaseT > 0 ? `${baseAtt.toFixed(1).replace('.', ',')}%` : '—';
    if (sumBaseT > 0 && sumCompT > 0) {
      const pp = compAtt - baseAtt;
      el.kpiAttainDiff.textContent = `${pp >= 0 ? '+' : ''}${pp.toFixed(1).replace('.', ',')} p.p.`;
      el.kpiAttainDiff.className = `text-xs font-bold px-2 py-0.5 rounded-full ${pp >= 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'}`;
    } else {
      el.kpiAttainDiff.textContent = '—';
      el.kpiAttainDiff.className = 'text-xs font-bold px-2 py-0.5 rounded-full bg-slate-100 text-slate-600';
    }

    el.kpiCompAvg.textContent = fmtBRL(compActiveMonths > 0 ? sumCompB / compActiveMonths : 0);
    el.kpiBaseAvg.textContent = fmtBRL(baseActiveMonths > 0 ? sumBaseB / baseActiveMonths : 0);
    el.kpiBestMonth.textContent = bestMonth.val > 0 ? `Pico: ${bestMonth.label}` : 'Pico: —';

    // Gráficos
    if (typeof Chart === 'undefined') return;
    const labels = months.map((m) => m.label);
    const bY = el.fBaseYear.value;
    const cY = el.fCompYear.value;

    const baseTargetArr = months.map((m) => m.base_target);
    const baseBilledArr = months.map((m) => m.base_billed);
    const compTargetArr = months.map((m) => m.compare_target);
    const compBilledArr = months.map((m) => m.compare_billed);

    // 1. Gráfico Mensal (Barras Faturado + Linhas Meta)
    if (state.charts.monthly) state.charts.monthly.destroy();
    state.charts.monthly = new Chart(el.chartMonthly, {
      data: {
        labels,
        datasets: [
          {
            type: 'bar',
            label: `Faturado ${bY}`,
            data: baseBilledArr,
            backgroundColor: 'rgba(148, 163, 184, 0.72)',
            borderColor: '#64748b',
            borderWidth: 1,
            borderRadius: 4,
            order: 3,
          },
          {
            type: 'bar',
            label: `Faturado ${cY}`,
            data: compBilledArr,
            backgroundColor: 'rgba(79, 70, 229, 0.85)',
            borderColor: '#4338ca',
            borderWidth: 1,
            borderRadius: 4,
            order: 2,
          },
          {
            type: 'line',
            label: `Meta ${bY}`,
            data: baseTargetArr,
            borderColor: '#f59e0b',
            backgroundColor: '#f59e0b',
            borderDash: [5, 4],
            borderWidth: 2,
            pointRadius: 3,
            tension: 0.25,
            order: 1,
          },
          {
            type: 'line',
            label: `Meta ${cY}`,
            data: compTargetArr,
            borderColor: '#10b981',
            backgroundColor: '#10b981',
            borderWidth: 2.5,
            pointRadius: 3.5,
            tension: 0.25,
            order: 0,
          },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: {
          legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11, weight: '600' } } },
          tooltip: {
            callbacks: {
              label: (ctx) => `${ctx.dataset.label}: ${fmtBRL(ctx.parsed.y)}`,
            },
          },
        },
        scales: {
          y: {
            beginAtZero: true,
            ticks: { callback: (v) => fmtCompact(v), font: { size: 11 } },
            grid: { color: '#f1f5f9' },
          },
          x: { grid: { display: false }, ticks: { font: { size: 11, weight: '600' } } },
        },
      },
    });

    // 2. Gráfico Acumulado (YTD)
    let accBT = 0, accBB = 0, accCT = 0, accCB = 0;
    const ytdBT = [], ytdBB = [], ytdCT = [], ytdCB = [];
    for (let i = 0; i < months.length; i++) {
      accBT += baseTargetArr[i];
      accBB += baseBilledArr[i];
      accCT += compTargetArr[i];
      accCB += compBilledArr[i];
      ytdBT.push(accBT);
      ytdBB.push(accBB);
      ytdCT.push(accCT);
      ytdCB.push(accCB);
    }

    if (state.charts.cumulative) state.charts.cumulative.destroy();
    state.charts.cumulative = new Chart(el.chartCumulative, {
      type: 'line',
      data: {
        labels,
        datasets: [
          {
            label: `Acum. Fat. ${cY}`,
            data: ytdCB,
            borderColor: '#4f46e5',
            backgroundColor: 'rgba(79, 70, 229, 0.12)',
            fill: true,
            borderWidth: 2.8,
            pointRadius: 3,
            tension: 0.25,
          },
          {
            label: `Acum. Meta ${cY}`,
            data: ytdCT,
            borderColor: '#10b981',
            borderDash: [4, 4],
            borderWidth: 2,
            pointRadius: 2.5,
            tension: 0.25,
          },
          {
            label: `Acum. Fat. ${bY}`,
            data: ytdBB,
            borderColor: '#64748b',
            borderWidth: 2,
            pointRadius: 2.5,
            tension: 0.25,
          },
          {
            label: `Acum. Meta ${bY}`,
            data: ytdBT,
            borderColor: '#f59e0b',
            borderDash: [5, 5],
            borderWidth: 1.8,
            pointRadius: 2,
            tension: 0.25,
          },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: {
          legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11, weight: '600' } } },
          tooltip: {
            callbacks: {
              label: (ctx) => `${ctx.dataset.label}: ${fmtBRL(ctx.parsed.y)}`,
            },
          },
        },
        scales: {
          y: {
            beginAtZero: true,
            ticks: { callback: (v) => fmtCompact(v), font: { size: 11 } },
            grid: { color: '#f1f5f9' },
          },
          x: { grid: { display: false }, ticks: { font: { size: 11, weight: '600' } } },
        },
      },
    });
  }

  // =========================================================================
  // TAGS DO PLANEJAMENTO
  // =========================================================================
  function renderPlanTags() {
    const tags = state.plan.tags || [];
    if (!tags.length) {
      el.planTagsContainer.innerHTML = '<span class="text-xs text-slate-400 italic">Nenhuma tag adicionada ainda.</span>';
    } else {
      el.planTagsContainer.innerHTML = tags.map((t) => `
        <span class="tag-chip" style="${tagStyle(t)}">
          ${esc(t)}
          <button type="button" class="no-print" data-rm-plan-tag="${esc(t)}" title="Remover">×</button>
        </span>`).join('');
    }

    el.planSuggestedTags.innerHTML = PRESET_TAGS.map((t) => {
      const active = tags.includes(t);
      return `<button type="button" data-toggle-plan-tag="${esc(t)}"
        class="px-2 py-0.5 rounded-full text-[11px] font-bold border transition cursor-pointer ${active ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-600 border-slate-300 hover:border-slate-500'}">
        ${active ? '✓ ' : '+ '}${esc(t)}
      </button>`;
    }).join('');
  }

  function addPlanTag(raw) {
    const t = String(raw || '').trim().slice(0, 40);
    if (!t) return;
    if (!state.plan.tags.includes(t)) {
      state.plan.tags.push(t);
      setDirty(true);
      renderPlanTags();
    }
  }

  // =========================================================================
  // TABELA MENSAL
  // =========================================================================
  function renderMonthlyTable() {
    let sumBT = 0, sumBB = 0, sumCT = 0, sumCB = 0;

    el.monthlyTableBody.innerHTML = state.months.map((m, idx) => {
      syncMonthEffectiveValues(m);
      sumBT += m.base_target;
      sumBB += m.base_billed;
      sumCT += m.compare_target;
      sumCB += m.compare_billed;

      const yoy = calcYoY(m.base_billed, m.compare_billed);

      const cellNum = (fieldOverride, effectiveVal, dbVal, accent = false) => {
        const isManual = m[fieldOverride] !== null && m[fieldOverride] !== undefined;
        if (state.manualMode) {
          const valAttr = isManual ? String(m[fieldOverride]) : '';
          return `<input type="text" inputmode="decimal"
            data-m-idx="${idx}" data-m-ov="${fieldOverride}"
            value="${esc(valAttr)}"
            placeholder="${esc(Number(dbVal || 0).toFixed(2).replace('.', ','))}"
            title="Valor real do sistema: ${esc(fmtBRL(dbVal))}. Deixe vazio para usar o real."
            class="w-24 text-right rounded border ${isManual ? 'border-amber-400 bg-amber-50' : 'border-slate-300 bg-white'} px-1.5 py-1 text-xs font-semibold" />`;
        }
        return `<span class="${accent ? 'font-bold text-indigo-700' : 'font-medium text-slate-800'}">${fmtBRL(effectiveVal)}</span>${isManual ? '<span class="manual-badge" title="Valor ajustado manualmente">M</span>' : ''}`;
      };

      const tagsHtml = (m.tags || []).map((t) => `
        <span class="tag-chip" style="${tagStyle(t)}">
          ${esc(t)}
          <button type="button" class="no-print" data-m-rm-tag="${idx}:${esc(t)}">×</button>
        </span>`).join('');

      const tagSelectOpts = PRESET_TAGS
        .filter((t) => !(m.tags || []).includes(t))
        .map((t) => `<option value="${esc(t)}">${esc(t)}</option>`)
        .join('');

      return `
        <tr class="hover:bg-slate-50/80">
          <td class="font-bold text-slate-900 whitespace-nowrap">${esc(m.label)}</td>
          <td class="text-right whitespace-nowrap">${cellNum('base_target_override', m.base_target, m.db_base_target)}</td>
          <td class="text-right whitespace-nowrap">${cellNum('base_billed_override', m.base_billed, m.db_base_billed)}</td>
          <td class="text-right whitespace-nowrap font-semibold text-slate-600">${fmtPct(m.base_billed, m.base_target)}</td>
          <td class="text-right whitespace-nowrap bg-indigo-50/30">${cellNum('compare_target_override', m.compare_target, m.db_compare_target)}</td>
          <td class="text-right whitespace-nowrap bg-indigo-50/30">${cellNum('compare_billed_override', m.compare_billed, m.db_compare_billed, true)}</td>
          <td class="text-right whitespace-nowrap bg-indigo-50/30 font-bold text-emerald-700">${fmtPct(m.compare_billed, m.compare_target)}</td>
          <td class="text-right whitespace-nowrap">
            <span class="inline-block text-[11px] font-bold px-2 py-0.5 rounded-full ${yoy.cls}">${yoy.text}</span>
          </td>
          <td>
            <div class="flex flex-wrap gap-1 mb-1">${tagsHtml}</div>
            <div class="no-print flex items-center gap-1">
              <select data-m-add-tag-sel="${idx}" class="rounded border border-slate-300 bg-white px-1.5 py-0.5 text-[11px] text-slate-700 max-w-[125px]">
                <option value="">+ Tag...</option>
                ${tagSelectOpts}
                <option value="__custom__">+ Personalizada...</option>
              </select>
            </div>
          </td>
          <td>
            <textarea rows="1" data-m-notes="${idx}" placeholder="Observação do mês..."
              class="w-full rounded border border-slate-200 bg-slate-50/60 focus:bg-white focus:border-indigo-400 px-2 py-1 text-xs leading-snug focus:outline-none">${esc(m.notes || '')}</textarea>
          </td>
        </tr>`;
    }).join('');

    const totYoY = calcYoY(sumBB, sumCB);
    el.monthlyTableFoot.innerHTML = `
      <tr>
        <td class="text-slate-900">TOTAL</td>
        <td class="text-right whitespace-nowrap">${fmtBRL(sumBT)}</td>
        <td class="text-right whitespace-nowrap">${fmtBRL(sumBB)}</td>
        <td class="text-right whitespace-nowrap">${fmtPct(sumBB, sumBT)}</td>
        <td class="text-right whitespace-nowrap bg-indigo-100/50">${fmtBRL(sumCT)}</td>
        <td class="text-right whitespace-nowrap bg-indigo-100/50 text-indigo-800">${fmtBRL(sumCB)}</td>
        <td class="text-right whitespace-nowrap bg-indigo-100/50 text-emerald-800">${fmtPct(sumCB, sumCT)}</td>
        <td class="text-right whitespace-nowrap"><span class="inline-block text-[11px] font-bold px-2 py-0.5 rounded-full ${totYoY.cls}">${totYoY.text}</span></td>
        <td colspan="2" class="text-right text-[11px] font-semibold text-slate-500">Diferença anual: ${(sumCB - sumBB >= 0 ? '+' : '') + fmtBRL(sumCB - sumBB)}</td>
      </tr>`;
  }

  // =========================================================================
  // TABELA DE CLIENTES (CARTEIRA YOY)
  // =========================================================================
  function refreshClientTagFilter() {
    if (!el.clientTagFilter) return;
    const cur = el.clientTagFilter.value;
    const set = new Set();
    state.clients.forEach((c) => (c.tags || []).forEach((t) => set.add(t)));
    const opts = ['<option value="">Todas as tags</option>'];
    Array.from(set).sort().forEach((t) => {
      opts.push(`<option value="${esc(t)}" ${t === cur ? 'selected' : ''}>${esc(t)}</option>`);
    });
    el.clientTagFilter.innerHTML = opts.join('');
  }

  function renderClientsTable() {
    refreshClientTagFilter();
    const q = (el.clientSearch?.value || '').toLowerCase().trim();
    const tagF = el.clientTagFilter?.value || '';

    const rows = state.clients
      .map((c, idx) => ({ c, idx }))
      .filter(({ c }) => {
        if (q && !`${c.client_name} ${c.notes || ''}`.toLowerCase().includes(q)) return false;
        if (tagF && !(c.tags || []).includes(tagF)) return false;
        return true;
      });

    if (!rows.length) {
      el.clientsTableBody.innerHTML = `<tr><td colspan="8" class="text-center py-8 text-xs text-slate-400">
        Nenhum cliente listado para este filtro. Os clientes com PIs no período aparecem automaticamente ou você pode incluí-los acima.
      </td></tr>`;
      return;
    }

    el.clientsTableBody.innerHTML = rows.map(({ c, idx }) => {
      syncClientEffectiveValues(c);
      const yoy = calcYoY(c.base_billed, c.compare_billed);

      const cellMoney = (ovField, effectiveVal, dbVal, accent = false) => {
        const isManual = c[ovField] !== null && c[ovField] !== undefined;
        if (state.manualMode) {
          return `<input type="text" inputmode="decimal"
            data-c-idx="${idx}" data-c-ov="${ovField}"
            value="${esc(isManual ? String(c[ovField]) : '')}"
            placeholder="${esc(Number(dbVal || 0).toFixed(2).replace('.', ','))}"
            class="w-24 text-right rounded border ${isManual ? 'border-amber-400 bg-amber-50' : 'border-slate-300 bg-white'} px-1.5 py-1 text-xs font-semibold" />`;
        }
        return `<span class="${accent ? 'font-bold text-indigo-700' : 'font-medium text-slate-800'}">${fmtBRL(effectiveVal)}</span>${isManual ? '<span class="manual-badge">M</span>' : ''}`;
      };

      const tagsHtml = (c.tags || []).map((t) => `
        <span class="tag-chip" style="${tagStyle(t)}">
          ${esc(t)}
          <button type="button" class="no-print" data-c-rm-tag="${idx}:${esc(t)}">×</button>
        </span>`).join('');

      const tagSelectOpts = PRESET_TAGS
        .filter((t) => !(c.tags || []).includes(t))
        .map((t) => `<option value="${esc(t)}">${esc(t)}</option>`)
        .join('');

      const hasDb = (c.db_base_billed > 0 || c.db_compare_billed > 0);
      const goalStr = c.next_year_goal !== null && c.next_year_goal !== undefined
        ? String(c.next_year_goal).replace('.', ',')
        : '';

      return `
        <tr class="hover:bg-slate-50/80">
          <td>
            <div class="font-bold text-slate-900">${esc(c.client_name)}</div>
            <div class="text-[10.5px] text-slate-500">
              ${c.base_pis || 0} PI(s) base · ${c.compare_pis || 0} PI(s) comp.
            </div>
          </td>
          <td class="text-right whitespace-nowrap">${cellMoney('base_billed_override', c.base_billed, c.db_base_billed)}</td>
          <td class="text-right whitespace-nowrap">${cellMoney('compare_billed_override', c.compare_billed, c.db_compare_billed, true)}</td>
          <td class="text-right whitespace-nowrap">
            <span class="inline-block text-[11px] font-bold px-2 py-0.5 rounded-full ${yoy.cls}">${yoy.text}</span>
          </td>
          <td class="text-right whitespace-nowrap">
            <input type="text" inputmode="decimal" data-c-goal="${idx}" value="${esc(goalStr)}" placeholder="0,00"
              class="w-24 text-right rounded border border-slate-300 bg-white px-2 py-1 text-xs font-bold text-emerald-800 focus:outline-none focus:ring-1 focus:ring-emerald-500" />
          </td>
          <td>
            <div class="flex flex-wrap gap-1 mb-1">${tagsHtml}</div>
            <div class="no-print">
              <select data-c-add-tag-sel="${idx}" class="rounded border border-slate-300 bg-white px-1.5 py-0.5 text-[11px] text-slate-700 max-w-[125px]">
                <option value="">+ Tag...</option>
                ${tagSelectOpts}
                <option value="__custom__">+ Personalizada...</option>
              </select>
            </div>
          </td>
          <td>
            <textarea rows="1" data-c-notes="${idx}" placeholder="Estratégia / observação do cliente..."
              class="w-full rounded border border-slate-200 bg-slate-50/60 focus:bg-white focus:border-indigo-400 px-2 py-1 text-xs leading-snug focus:outline-none">${esc(c.notes || '')}</textarea>
          </td>
          <td class="no-print text-center">
            ${!hasDb ? `<button type="button" data-c-del="${idx}" class="text-rose-600 hover:bg-rose-50 font-bold text-xs px-1.5 py-1 rounded cursor-pointer" title="Remover linha">✕</button>` : ''}
          </td>
        </tr>`;
    }).join('');
  }

  // =========================================================================
  // CARREGAMENTO E SALVAMENTO (API)
  // =========================================================================
  async function loadAnnualData() {
    if (state.loading) return;
    state.loading = true;
    updateYearLabels();
    el.lastSavedInfo.textContent = 'Carregando...';

    try {
      const qs = new URLSearchParams({
        executive_id: el.fExec.value,
        base_year: el.fBaseYear.value,
        compare_year: el.fCompYear.value,
        group_name: el.fGroup.value,
        value_field: el.fValueField.value,
        include_drafts: el.fIncludeDrafts.checked ? '1' : '0',
      });

      const res = await fetch(`${CFG.dataUrl}?${qs.toString()}`, {
        headers: { 'Accept': 'application/json' },
      });
      if (!res.ok) throw new Error('HTTP ' + res.status);

      const data = await res.json();
      state.scope = data.scope;
      state.plan = data.plan || state.plan;
      state.plan.tags = Array.isArray(state.plan.tags) ? state.plan.tags : [];
      state.months = Array.isArray(data.months) ? data.months : [];
      state.clients = Array.isArray(data.clients) ? data.clients : [];

      el.planTitle.value = state.plan.title || `Planejamento Anual ${el.fBaseYear.value} × ${el.fCompYear.value}`;
      el.txtExecSummary.value = state.plan.executive_summary || '';
      el.txtHighlights.value = state.plan.highlights || '';
      el.txtRisks.value = state.plan.risks_attention || '';
      el.txtActionPlan.value = state.plan.action_plan || '';
      el.lastSavedInfo.textContent = state.plan.updated_at
        ? `Último salvamento: ${state.plan.updated_at}`
        : 'Ainda não salvo neste recorte';

      setDirty(false);
      renderPlanTags();
      renderMonthlyTable();
      renderClientsTable();
      renderKpisAndCharts();
    } catch (err) {
      console.error(err);
      showToast('Erro ao carregar dados do Planejamento Anual.', true);
      el.lastSavedInfo.textContent = 'Erro ao carregar';
    } finally {
      state.loading = false;
    }
  }

  async function saveAnnualPlan() {
    const orig = el.btnSaveAnnual.textContent;
    el.btnSaveAnnual.disabled = true;
    el.btnSaveAnnual.textContent = 'Salvando...';

    try {
      const payload = {
        executive_id: parseInt(el.fExec.value, 10) || 0,
        base_year: parseInt(el.fBaseYear.value, 10),
        compare_year: parseInt(el.fCompYear.value, 10),
        group_name: el.fGroup.value || 'ALL',
        title: (el.planTitle.value || '').trim(),
        tags: state.plan.tags || [],
        executive_summary: el.txtExecSummary.value,
        highlights: el.txtHighlights.value,
        risks_attention: el.txtRisks.value,
        action_plan: el.txtActionPlan.value,
        months: state.months.map((m) => ({
          month: m.month,
          base_target_override: m.base_target_override ?? null,
          base_billed_override: m.base_billed_override ?? null,
          compare_target_override: m.compare_target_override ?? null,
          compare_billed_override: m.compare_billed_override ?? null,
          tags: m.tags || [],
          notes: m.notes || '',
        })),
        clients: state.clients.map((c) => ({
          client_id: c.client_id ?? null,
          client_name: c.client_name,
          base_billed_override: c.base_billed_override ?? null,
          compare_billed_override: c.compare_billed_override ?? null,
          next_year_goal: c.next_year_goal ?? null,
          tags: c.tags || [],
          notes: c.notes || '',
        })),
      };

      const res = await fetch(CFG.saveUrl, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': csrf,
          'Accept': 'application/json',
        },
        body: JSON.stringify(payload),
      });

      if (!res.ok) {
        let msg = 'Erro ao salvar planejamento.';
        try { const j = await res.json(); if (j.message) msg = j.message; } catch (_) {}
        showToast(msg, true);
        return;
      }

      const json = await res.json();
      setDirty(false);
      el.lastSavedInfo.textContent = json.updated_at
        ? `Último salvamento: ${json.updated_at}`
        : 'Salvo agora';
      showToast('Planejamento Anual salvo com sucesso!');
    } catch (err) {
      console.error(err);
      showToast('Falha de comunicação ao salvar.', true);
    } finally {
      el.btnSaveAnnual.disabled = false;
      el.btnSaveAnnual.textContent = orig;
    }
  }

  // =========================================================================
  // EVENTOS
  // =========================================================================
  function handleFilterChange(prevSetter) {
    if (state.dirty && !confirm('Você tem alterações não salvas. Deseja trocar o filtro e descartar as alterações?')) {
      if (typeof prevSetter === 'function') prevSetter();
      return;
    }
    loadAnnualData();
  }

  [el.fExec, el.fBaseYear, el.fCompYear, el.fGroup, el.fValueField, el.fIncludeDrafts].forEach((ctrl) => {
    if (!ctrl) return;
    ctrl.addEventListener('change', () => handleFilterChange());
  });

  function setManualMode(on) {
    state.manualMode = Boolean(on);
    el.manualModeBanner.classList.toggle('hidden', !state.manualMode);
    el.btnToggleManual.className = state.manualMode
      ? 'bg-amber-500 hover:bg-amber-600 border border-amber-600 text-white font-bold text-xs px-3 py-2 rounded-lg transition cursor-pointer'
      : 'bg-amber-50 hover:bg-amber-100 border border-amber-300 text-amber-900 font-bold text-xs px-3 py-2 rounded-lg transition cursor-pointer';
    renderMonthlyTable();
    renderClientsTable();
  }

  el.btnToggleManual.addEventListener('click', () => setManualMode(!state.manualMode));
  el.btnCloseManual.addEventListener('click', () => setManualMode(false));
  el.btnSaveAnnual.addEventListener('click', saveAnnualPlan);
  el.btnPrintAnnual.addEventListener('click', () => window.print());

  // Campos de texto do plano
  [el.planTitle, el.txtExecSummary, el.txtHighlights, el.txtRisks, el.txtActionPlan].forEach((inp) => {
    inp?.addEventListener('input', () => setDirty(true));
  });

  // Tags do plano
  el.btnAddPlanTag.addEventListener('click', () => {
    addPlanTag(el.planCustomTagInput.value);
    el.planCustomTagInput.value = '';
  });
  el.planCustomTagInput.addEventListener('keydown', (e) => {
    if (e.key === 'Enter') {
      e.preventDefault();
      addPlanTag(el.planCustomTagInput.value);
      el.planCustomTagInput.value = '';
    }
  });
  el.planTagsContainer.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-rm-plan-tag]');
    if (!btn) return;
    const tag = btn.dataset.rmPlanTag;
    state.plan.tags = (state.plan.tags || []).filter((t) => t !== tag);
    setDirty(true);
    renderPlanTags();
  });
  el.planSuggestedTags.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-toggle-plan-tag]');
    if (!btn) return;
    const tag = btn.dataset.togglePlanTag;
    if (state.plan.tags.includes(tag)) {
      state.plan.tags = state.plan.tags.filter((t) => t !== tag);
    } else {
      state.plan.tags.push(tag);
    }
    setDirty(true);
    renderPlanTags();
  });

  // Eventos na tabela mensal
  el.monthlyTableBody.addEventListener('input', (e) => {
    const ov = e.target.closest('[data-m-ov]');
    if (ov) {
      const idx = Number(ov.dataset.mIdx);
      const field = ov.dataset.mOv;
      const m = state.months[idx];
      if (!m) return;
      m[field] = parseOptionalNumber(ov.value);
      syncMonthEffectiveValues(m);
      setDirty(true);
      renderKpisAndCharts();
      return;
    }
    const note = e.target.closest('[data-m-notes]');
    if (note) {
      const m = state.months[Number(note.dataset.mNotes)];
      if (m) { m.notes = note.value; setDirty(true); }
    }
  });

  el.monthlyTableBody.addEventListener('change', (e) => {
    const sel = e.target.closest('[data-m-add-tag-sel]');
    if (!sel) return;
    const idx = Number(sel.dataset.mAddTagSel);
    let tag = sel.value;
    sel.value = '';
    if (!tag) return;
    if (tag === '__custom__') {
      tag = (prompt('Nome da tag personalizada (ex.: Feira, Eleições, Black Friday):') || '').trim().slice(0, 40);
      if (!tag) return;
    }
    const m = state.months[idx];
    if (!m) return;
    m.tags = Array.isArray(m.tags) ? m.tags : [];
    if (!m.tags.includes(tag)) {
      m.tags.push(tag);
      setDirty(true);
      renderMonthlyTable();
    }
  });

  el.monthlyTableBody.addEventListener('click', (e) => {
    const rm = e.target.closest('[data-m-rm-tag]');
    if (!rm) return;
    const sep = rm.dataset.mRmTag.indexOf(':');
    const idx = Number(rm.dataset.mRmTag.slice(0, sep));
    const tag = rm.dataset.mRmTag.slice(sep + 1);
    const m = state.months[idx];
    if (!m) return;
    m.tags = (m.tags || []).filter((t) => t !== tag);
    setDirty(true);
    renderMonthlyTable();
  });

  // Eventos na tabela de clientes
  el.clientSearch?.addEventListener('input', renderClientsTable);
  el.clientTagFilter?.addEventListener('change', renderClientsTable);

  el.btnAddClientRow?.addEventListener('click', () => {
    const id = parseInt(el.addClientSelect.value, 10);
    if (!id) return;
    const name = el.addClientSelect.options[el.addClientSelect.selectedIndex]?.text || 'Cliente';
    if (state.clients.some((c) => Number(c.client_id) === id)) {
      showToast('Este cliente já está na lista.');
      return;
    }
    state.clients.unshift({
      key: `id:${id}`,
      client_id: id,
      client_name: name,
      db_base_billed: 0,
      db_compare_billed: 0,
      base_pis: 0,
      compare_pis: 0,
      base_billed_override: null,
      compare_billed_override: null,
      base_billed: 0,
      compare_billed: 0,
      next_year_goal: null,
      tags: [],
      notes: '',
    });
    el.addClientSelect.value = '';
    setDirty(true);
    renderClientsTable();
  });

  el.btnAddCustomClient?.addEventListener('click', () => {
    const name = (prompt('Nome do cliente ou prospect:') || '').trim();
    if (!name) return;
    state.clients.unshift({
      key: `name:${name.toLowerCase()}`,
      client_id: null,
      client_name: name,
      db_base_billed: 0,
      db_compare_billed: 0,
      base_pis: 0,
      compare_pis: 0,
      base_billed_override: null,
      compare_billed_override: null,
      base_billed: 0,
      compare_billed: 0,
      next_year_goal: null,
      tags: ['Novo Negócio'],
      notes: '',
    });
    setDirty(true);
    renderClientsTable();
  });

  el.clientsTableBody.addEventListener('input', (e) => {
    const ov = e.target.closest('[data-c-ov]');
    if (ov) {
      const c = state.clients[Number(ov.dataset.cIdx)];
      if (!c) return;
      c[ov.dataset.cOv] = parseOptionalNumber(ov.value);
      syncClientEffectiveValues(c);
      setDirty(true);
      return;
    }
    const goal = e.target.closest('[data-c-goal]');
    if (goal) {
      const c = state.clients[Number(goal.dataset.cGoal)];
      if (c) { c.next_year_goal = parseOptionalNumber(goal.value); setDirty(true); }
      return;
    }
    const note = e.target.closest('[data-c-notes]');
    if (note) {
      const c = state.clients[Number(note.dataset.cNotes)];
      if (c) { c.notes = note.value; setDirty(true); }
    }
  });

  el.clientsTableBody.addEventListener('change', (e) => {
    const sel = e.target.closest('[data-c-add-tag-sel]');
    if (!sel) return;
    const idx = Number(sel.dataset.cAddTagSel);
    let tag = sel.value;
    sel.value = '';
    if (!tag) return;
    if (tag === '__custom__') {
      tag = (prompt('Nome da tag personalizada para este cliente:') || '').trim().slice(0, 40);
      if (!tag) return;
    }
    const c = state.clients[idx];
    if (!c) return;
    c.tags = Array.isArray(c.tags) ? c.tags : [];
    if (!c.tags.includes(tag)) {
      c.tags.push(tag);
      setDirty(true);
      renderClientsTable();
    }
  });

  el.clientsTableBody.addEventListener('click', (e) => {
    const rmTag = e.target.closest('[data-c-rm-tag]');
    if (rmTag) {
      const sep = rmTag.dataset.cRmTag.indexOf(':');
      const idx = Number(rmTag.dataset.cRmTag.slice(0, sep));
      const tag = rmTag.dataset.cRmTag.slice(sep + 1);
      const c = state.clients[idx];
      if (!c) return;
      c.tags = (c.tags || []).filter((t) => t !== tag);
      setDirty(true);
      renderClientsTable();
      return;
    }
    const del = e.target.closest('[data-c-del]');
    if (del) {
      state.clients.splice(Number(del.dataset.cDel), 1);
      setDirty(true);
      renderClientsTable();
    }
  });

  window.addEventListener('beforeunload', (e) => {
    if (state.dirty) {
      e.preventDefault();
      e.returnValue = '';
    }
  });

  loadAnnualData();
})();
