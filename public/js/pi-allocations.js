(() => {
  const $ = (id) => document.getElementById(id);
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

  const state = {
    vehicles: [],
    priceTables: [],
    defaultConversions: [],
    clients: [],
    agencies: [],
    executives: [],
    proposals: [],
    allocations: [],
    current: null,
    activePeriod: 0,
  };

  function fmtBRL(v) {
    return (Number(v) || 0).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
  }

  function fmtNum(v, dec = 2) {
    return (Number(v) || 0).toLocaleString('pt-BR', { minimumFractionDigits: dec, maximumFractionDigits: dec });
  }

  function esc(str) {
    return String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function toast(msg) {
    const box = $('toastBox');
    box.textContent = msg;
    box.style.display = 'block';
    clearTimeout(box._t);
    box._t = setTimeout(() => { box.style.display = 'none'; }, 3500);
  }

  const MONTHS_PT = [
    'JANEIRO', 'FEVEREIRO', 'MARÇO', 'ABRIL', 'MAIO', 'JUNHO',
    'JULHO', 'AGOSTO', 'SETEMBRO', 'OUTUBRO', 'NOVEMBRO', 'DEZEMBRO',
  ];

  function suggestNextPeriodLabel(prevLabel, nextIdx) {
    const raw = String(prevLabel || '').trim().toUpperCase();
    const norm = raw.normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    const mIdx = MONTHS_PT.findIndex((m) => norm.includes(m.normalize('NFD').replace(/[\u0300-\u036f]/g, '')));
    if (mIdx >= 0) {
      const yearMatch = raw.match(/(20\d{2})/);
      let year = yearMatch ? Number(yearMatch[1]) : new Date().getFullYear();
      let nextM = mIdx + 1;
      if (nextM >= 12) {
        nextM = 0;
        year += 1;
      }
      return `${MONTHS_PT[nextM]} / ${year}`;
    }
    return `PERÍODO ${nextIdx + 1}`;
  }

  function buildEntryFormatTitle(entry) {
    const name = String(entry?.name || '').trim();
    const fmt = String(entry?.format_label || '').trim();
    if (name && fmt && !name.toLowerCase().includes(fmt.toLowerCase())) {
      return `${name} (${fmt})`;
    }
    return name || fmt || 'Comercial 30"';
  }

  function buildEntryDeliverySummary(entry) {
    if (!entry) return '';
    const parts = [
      entry.frequency_schedule || '',
      entry.time_slot || '',
      entry.daily_delivery ? `Diário: ${entry.daily_delivery}` : '',
      entry.monthly_delivery ? `Mensal: ${entry.monthly_delivery}` : '',
    ].filter(Boolean);
    return parts.join(' • ').slice(0, 250);
  }

  function cloneItemsFromPeriod(srcIdx, nextIdx) {
    const srcItems = state.current.items.filter((it) => Number(it.period_index || 0) === srcIdx);
    srcItems.forEach((it) => {
      const copy = JSON.parse(JSON.stringify(it));
      copy.period_index = nextIdx;
      state.current.items.push(copy);
    });
    return srcItems.length;
  }

  function defaultPeriod(idx = 0) {
    return {
      label: idx === 0 ? 'DEZEMBRO / 2026' : `PERÍODO ${idx + 1}`,
      date_range: '',
      start_date: '',
      end_date: '',
      gross_total: 0,
      discount_percent: 20,
      net_total: 0,
    };
  }

  function emptyAllocation() {
    return {
      id: null,
      code: null,
      status: 'draft',
      title: '',
      campaign_name: '',
      pi_numbers: '',
      client_id: '',
      client_name: '',
      agency_id: '',
      agency_name: '',
      executive_id: state.executives[0]?.id || '',
      plan_proposal_id: null,
      billing_type: 'direct',
      period_label: '',
      start_date: '',
      end_date: '',
      payment_terms: '10 DFQ',
      memo_from: 'Alexandre Gadret',
      memo_from_role: 'Presidente',
      memo_to: '',
      periods: [defaultPeriod(0)],
      allocation_mode: 'proportional',
      items: [],
    };
  }

  function getConversionsForItem(it) {
    const pt = state.priceTables.find((t) => Number(t.id) === Number(it.price_table_id))
      || state.priceTables.find((t) => Number(t.vehicle_id) === Number(it.vehicle_id));
    if (pt && Array.isArray(pt.conversions) && pt.conversions.length) {
      return pt.conversions;
    }
    return state.defaultConversions || [];
  }

  function getVehicleName(vId) {
    const v = state.vehicles.find((x) => Number(x.id) === Number(vId));
    return v ? v.name : 'Geral';
  }

  function hamiltonRoundInt(values, targetInt) {
    if (!Array.isArray(values) || !values.length) return [];
    const floors = values.map((v) => Math.floor(Math.max(0, Number(v) || 0)));
    const rems = values.map((v, idx) => ({
      idx,
      rem: Math.max(0, Number(v) || 0) - floors[idx],
      raw: Math.max(0, Number(v) || 0),
    }));
    let diff = Math.round(targetInt) - floors.reduce((a, b) => a + b, 0);

    if (diff > 0) {
      rems.sort((a, b) => (b.rem - a.rem) || (b.raw - a.raw));
      let k = 0;
      while (diff > 0 && rems.length > 0) {
        floors[rems[k % rems.length].idx] += 1;
        diff--;
        k++;
      }
    } else if (diff < 0) {
      rems.sort((a, b) => (a.rem - b.rem) || (b.raw - a.raw));
      let guard = 0;
      while (diff < 0 && guard < rems.length * 4) {
        const pick = rems[guard % rems.length];
        if (floors[pick.idx] > 0) {
          floors[pick.idx] -= 1;
          diff++;
        }
        guard++;
      }
    }
    return floors;
  }

  function roundAllToWholeReais() {
    const cur = state.current;
    if (!Array.isArray(cur.periods) || !cur.periods.length) return;

    const rawNets = cur.periods.map((p) => Math.max(0, Number(p.net_total) || 0));
    const sumNet = rawNets.reduce((a, b) => a + b, 0);
    const targetNet = Math.round(sumNet);
    const roundedNets = hamiltonRoundInt(rawNets, targetNet);

    cur.periods.forEach((p, idx) => {
      p.net_total = roundedNets[idx];
    });

    const activeIdx = cur.periods
      .map((p, idx) => ({ idx, net: roundedNets[idx], disc: Number(p.discount_percent) || 0 }))
      .filter((x) => x.net > 0);

    const sameDisc = activeIdx.length > 0
      && activeIdx.every((x) => Math.abs(x.disc - activeIdx[0].disc) < 0.001)
      && activeIdx[0].disc >= 0 && activeIdx[0].disc < 100;

    if (sameDisc) {
      const d = activeIdx[0].disc;
      const factor = 1 - (d / 100);
      const targetGross = Math.round(targetNet / factor);
      const exactGross = roundedNets.map((n) => (n > 0 ? n / factor : 0));
      const roundedGross = hamiltonRoundInt(exactGross, targetGross);
      cur.periods.forEach((p, idx) => {
        p.gross_total = roundedGross[idx];
      });
    } else {
      cur.periods.forEach((p, idx) => {
        const d = Number(p.discount_percent) || 0;
        if (roundedNets[idx] > 0 && d >= 0 && d < 100) {
          p.gross_total = Math.round(roundedNets[idx] / (1 - (d / 100)));
        } else {
          p.gross_total = Math.round(Math.max(0, Number(p.gross_total) || 0));
        }
      });
    }

    state.roundWholeReais = true;
    const chk = document.getElementById('chkRoundWholeReais');
    if (chk) chk.checked = true;
    renderAll();
  }

  if (!window.__allocRoundBound) {
    window.__allocRoundBound = true;
    document.addEventListener('click', (ev) => {
      if (ev.target && ev.target.closest('#btnRoundWholeReais')) {
        roundAllToWholeReais();
      }
    });
    document.addEventListener('change', (ev) => {
      const chk = ev.target && ev.target.closest('#chkRoundWholeReais');
      if (chk) {
        state.roundWholeReais = Boolean(chk.checked);
        renderAll();
      }
    });
  }

  function recalculateAll() {
    const cur = state.current;
    if (!Array.isArray(cur.periods) || !cur.periods.length) {
      cur.periods = [defaultPeriod(0)];
    }
    if (state.activePeriod >= cur.periods.length) {
      state.activePeriod = Math.max(0, cur.periods.length - 1);
    }

    let grandTableSum = 0;
    let grandGross = 0;
    let grandNet = 0;

    cur.periods.forEach((per, pIdx) => {
      const pItems = cur.items.filter((it) => Number(it.period_index || 0) === pIdx);
      let pTableSum = 0;
      pItems.forEach((it) => {
        const qty = Math.max(0.01, Number(it.quantity) || 1);
        const mult = Math.max(0, Number(it.conversion_multiplier) || 1) || 1;
        const tUnit = Math.max(0, Number(it.table_unit_price) || 0);
        const convUnit = Math.round(tUnit * mult * 100) / 100;
        const partTab = Math.round(qty * convUnit * 100) / 100;
        it._conv_unit = convUnit;
        it._part_tabela = partTab;
        pTableSum += partTab;
      });
      pTableSum = Math.round(pTableSum * 100) / 100;
      per._table_sum = pTableSum;

      const pGross = Math.round((Number(per.gross_total) || 0) * 100) / 100;
      const pNet = Math.round((Number(per.net_total) || 0) * 100) / 100;
      grandTableSum += pTableSum;
      grandGross += pGross;
      grandNet += pNet;

      if (cur.allocation_mode === 'proportional' && pItems.length > 0) {
        if (state.roundWholeReais) {
          const weights = pTableSum > 0
            ? pItems.map((it) => Math.max(0, Number(it._part_tabela) || 0))
            : pItems.map(() => 1);
          const totalW = weights.reduce((a, b) => a + b, 0);
          const exacts = totalW > 0 ? weights.map((w) => (pNet * w) / totalW) : pItems.map(() => 0);
          const targetInt = Math.round(pNet);
          const centsResidual = Math.round((pNet - targetInt) * 100) / 100;
          const roundedInts = hamiltonRoundInt(exacts, targetInt);

          let maxIdx = 0;
          weights.forEach((w, idx) => {
            if (w > weights[maxIdx]) maxIdx = idx;
          });

          let allocPct = 0;
          let lastPosIdx = pItems.length - 1;
          weights.forEach((w, idx) => {
            if (w > 0) lastPosIdx = idx;
          });

          pItems.forEach((it, idx) => {
            let val = roundedInts[idx];
            if (idx === maxIdx && Math.abs(centsResidual) >= 0.005) {
              val = Math.max(0, Math.round((val + centsResidual) * 100) / 100);
            }
            if (weights[idx] <= 0) {
              it.share_percent = 0;
              it.net_total = 0;
            } else if (idx === lastPosIdx) {
              it.share_percent = Math.max(0, Math.round((100 - allocPct) * 10000) / 10000);
              it.net_total = val;
            } else {
              const ratio = totalW > 0 ? weights[idx] / totalW : 0;
              it.share_percent = Math.round(ratio * 1000000) / 10000;
              it.net_total = val;
            }
            it.unit_price = it.quantity > 0 ? Math.round((it.net_total / it.quantity) * 100) / 100 : 0;
            it.gross_total = it.net_total;
            allocPct += Number(it.share_percent) || 0;
          });
        } else {
          let allocNet = 0;
          let allocPct = 0;
          let lastIdx = pItems.length - 1;
          pItems.forEach((it, idx) => {
            if (it._part_tabela > 0) lastIdx = idx;
          });

          pItems.forEach((it, idx) => {
            if (pTableSum <= 0) {
              const share = Math.round((100 / pItems.length) * 10000) / 10000;
              const n = idx === lastIdx ? Math.max(0, Math.round((pNet - allocNet) * 100) / 100) : Math.round((pNet / pItems.length) * 100) / 100;
              it.share_percent = share;
              it.net_total = n;
            } else if (it._part_tabela <= 0) {
              it.share_percent = 0;
              it.net_total = 0;
            } else if (idx === lastIdx) {
              it.share_percent = Math.max(0, Math.round((100 - allocPct) * 10000) / 10000);
              it.net_total = Math.max(0, Math.round((pNet - allocNet) * 100) / 100);
            } else {
              const ratio = it._part_tabela / pTableSum;
              it.share_percent = Math.round(ratio * 1000000) / 10000;
              it.net_total = Math.round(pNet * ratio * 100) / 100;
            }
            it.unit_price = it.quantity > 0 ? Math.round((it.net_total / it.quantity) * 100) / 100 : 0;
            it.gross_total = it.net_total;
            allocPct += Number(it.share_percent) || 0;
            allocNet += Number(it.net_total) || 0;
          });
        }
      }
    });

    grandTableSum = Math.round(grandTableSum * 100) / 100;
    grandGross = Math.round(grandGross * 100) / 100;
    grandNet = Math.round(grandNet * 100) / 100;

    // Ajuste automático de centavos residuais no Bruto Total (ex: 59.374,99 -> 59.375,00)
    const activeEl = document.activeElement;
    const isEditingHeaderMoney = activeEl && (
      activeEl.id === 'pGrossTotal' || activeEl.id === 'pDiscountPct' || activeEl.id === 'pNetTotal'
    );
    if (!isEditingHeaderMoney && grandNet > 0 && grandGross > 0) {
      const posPeriods = cur.periods.filter((p) => (Number(p.net_total) || 0) > 0);
      if (posPeriods.length > 0) {
        const firstDisc = Number(posPeriods[0].discount_percent) || 0;
        const uniformDisc = firstDisc >= 0 && firstDisc < 100
          && posPeriods.every((p) => Math.abs((Number(p.discount_percent) || 0) - firstDisc) < 0.001);

        if (uniformDisc) {
          const expectedGrandGross = Math.round((grandNet / (1 - (firstDisc / 100))) * 100) / 100;
          const diffGross = Math.round((expectedGrandGross - grandGross) * 100) / 100;
          const maxTol = Math.max(0.05, Math.round(cur.periods.length * 0.02 * 100) / 100);

          if (Math.abs(diffGross) > 0 && Math.abs(diffGross) <= maxTol) {
            let maxPeriod = posPeriods[0];
            posPeriods.forEach((p) => {
              if ((Number(p.gross_total) || 0) > (Number(maxPeriod.gross_total) || 0)) {
                maxPeriod = p;
              }
            });
            maxPeriod.gross_total = Math.round(((Number(maxPeriod.gross_total) || 0) + diffGross) * 100) / 100;
            grandGross = expectedGrandGross;
          }
        }
      }
    }

    return {
      grandTableSum,
      grandGross,
      grandNet,
    };
  }

  function renderAll(opts = {}) {
    const skipItemsBody = Boolean(opts && opts.skipItemsBody);
    const cur = state.current;
    const totals = recalculateAll();
    const pIdx = state.activePeriod;
    const per = cur.periods[pIdx];

    const displayTitle = cur.campaign_name || cur.title || 'Novo Plano de Rateio';
    $('allocHeaderTitle').textContent = cur.pi_numbers ? `PI ${cur.pi_numbers} — ${displayTitle}` : displayTitle;
    const badge = $('allocCodeBadge');
    badge.textContent = cur.code || 'RASCUNHO';
    badge.className = 'badge-st ' + (cur.status || '');

    const hasId = Boolean(cur.id);
    $('btnExcelAlloc').style.display = hasId ? 'inline-flex' : 'none';
    $('btnMemoDocx').style.display = hasId ? 'inline-flex' : 'none';
    $('btnPrintAlloc').style.display = hasId ? 'inline-flex' : 'none';
    $('btnConvertPis').style.display = hasId ? 'inline-flex' : 'none';
    if ($('btnSendToPricing')) $('btnSendToPricing').style.display = hasId ? 'inline-flex' : 'none';
    if (hasId) {
      $('btnExcelAlloc').href = `/rateios/${cur.id}/excel`;
      $('btnMemoDocx').href = `/rateios/${cur.id}/memorando-docx`;
      $('btnPrintAlloc').href = `/rateios/${cur.id}/imprimir`;
    }

    $('fClientId').value = cur.client_id || '';
    if (document.activeElement !== $('fClientName')) $('fClientName').value = cur.client_name || '';
    if (document.activeElement !== $('fCampaign')) $('fCampaign').value = cur.campaign_name || '';
    if (document.activeElement !== $('fPiNumbers')) $('fPiNumbers').value = cur.pi_numbers || '';
    if (document.activeElement !== $('fPeriodLabel')) $('fPeriodLabel').value = cur.period_label || '';
    $('fBillingType').value = cur.billing_type || 'direct';
    $('agencyFieldWrap').style.display = cur.billing_type === 'agency' ? 'block' : 'none';
    $('fAgencyId').value = cur.agency_id || '';
    if (document.activeElement !== $('fPaymentTerms')) $('fPaymentTerms').value = cur.payment_terms || '10 DFQ';
    if (document.activeElement !== $('fMemoFrom')) $('fMemoFrom').value = cur.memo_from || 'Alexandre Gadret';
    if (document.activeElement !== $('fMemoFromRole')) $('fMemoFromRole').value = cur.memo_from_role || 'Presidente';
    if (document.activeElement !== $('fMemoTo')) {
      $('fMemoTo').value = cur.memo_to || '';
    }
    $('fAllocationMode').value = cur.allocation_mode || 'proportional';

    // KPIs
    const totalDisc = Math.max(0, Math.round((totals.grandGross - totals.grandNet) * 100) / 100);
    const effDiscPct = totals.grandGross > 0 ? (totalDisc / totals.grandGross) * 100 : 0;
    $('kpiTableGross').textContent = fmtBRL(totals.grandTableSum);
    $('kpiGross').textContent = fmtBRL(totals.grandGross);
    $('kpiItemsCount').textContent = `${cur.items.length} lançamento(s)`;
    $('kpiDiscount').textContent = fmtBRL(totalDisc);
    $('kpiDiscountPct').textContent = `${fmtNum(effDiscPct)}% sobre bruto`;
    $('kpiNet').textContent = fmtBRL(totals.grandNet);
    $('kpiPeriodsCount').textContent = `${cur.periods.length} período(s)`;

    // Period Tabs
    $('periodTabsBar').innerHTML = cur.periods.map((p, idx) => `
      <button type="button" class="period-tab ${idx === pIdx ? 'active' : ''}" data-sel-period="${idx}">
        ${esc(p.label || ('Período ' + (idx + 1)))} (${fmtBRL(p.net_total)})
      </button>
    `).join('');
    $('btnRemovePeriod').style.display = cur.periods.length > 1 ? 'inline-flex' : 'none';

    // Active period inputs
    if (document.activeElement !== $('pLabel')) $('pLabel').value = per.label || '';
    if (document.activeElement !== $('pDateRange')) $('pDateRange').value = per.date_range || '';
    $('pStartDate').value = per.start_date || '';
    $('pEndDate').value = per.end_date || '';
    if (document.activeElement !== $('pGrossTotal')) $('pGrossTotal').value = Number(per.gross_total || 0);
    if (document.activeElement !== $('pDiscountPct')) $('pDiscountPct').value = Number(per.discount_percent || 0);
    if (document.activeElement !== $('pNetTotal')) $('pNetTotal').value = Number(per.net_total || 0).toFixed(2);

    // Items of active period
    const pItems = cur.items
      .map((it, globalIdx) => ({ it, globalIdx }))
      .filter(({ it }) => Number(it.period_index || 0) === pIdx);

    const isManual = cur.allocation_mode === 'manual';
    const tbody = $('allocationItemsBody');
    const tfoot = $('allocationItemsFoot');

    if (!pItems.length) {
      tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;color:var(--muted);padding:20px;">Adicione emissoras/itens da <strong>Tabela de Preços</strong> à esquerda ou clique em <strong>+ Item / Emissora Avulsa</strong>.</td></tr>';
      tfoot.innerHTML = '';
    } else {
      if (skipItemsBody && tbody.querySelector('[data-part-tab]')) {
        pItems.forEach(({ it, globalIdx }) => {
          const convCell = tbody.querySelector(`[data-conv-unit="${globalIdx}"]`);
          if (convCell) {
            const m = Number(it.conversion_multiplier) || 1;
            const dLbl = it.duration_label && it.duration_label !== 'custom' ? it.duration_label : `${fmtNum(m)}x`;
            convCell.textContent = Math.abs(m - 1) > 0.0001
              ? `${dLbl} (${fmtNum(m)}x): ${fmtBRL(it._conv_unit || 0)}`
              : '';
          }
          const partCell = tbody.querySelector(`[data-part-tab="${globalIdx}"]`);
          if (partCell) partCell.textContent = fmtBRL(it._part_tabela || 0);
          const netEl = tbody.querySelector(`input[data-gidx="${globalIdx}"][data-field="net_total"]`);
          if (netEl && document.activeElement !== netEl) {
            netEl.value = Number(it.net_total || 0).toFixed(2);
          }
        });
      } else {
      tbody.innerHTML = pItems.map(({ it, globalIdx }) => {
        const vehOpts = state.vehicles.map((v) =>
          `<option value="${v.id}" ${Number(v.id) === Number(it.vehicle_id) ? 'selected' : ''}>${esc(v.name)}</option>`
        ).join('');

        const convs = getConversionsForItem(it);
        const curMult = Number(it.conversion_multiplier) || 1;
        const curDur = String(it.duration_label || '').trim();
        const matchesPreset = !curDur
          ? Math.abs(curMult - 1) < 0.001
          : convs.some((c) => String(c.duration_label) === curDur && Math.abs(Number(c.multiplier) - curMult) < 0.001);
        const isCustomConv = curDur === 'custom' || !matchesPreset;
        const convOpts = `<option value="1|" ${!curDur && !isCustomConv ? 'selected' : ''}>Padrão (1,00x)</option>` +
          convs.map((c) => {
            const val = `${c.multiplier}|${c.duration_label}`;
            const sel = !isCustomConv && curDur === String(c.duration_label) ? 'selected' : '';
            return `<option value="${esc(val)}" ${sel}>${esc(c.duration_label)} (${fmtNum(c.multiplier)}x)</option>`;
          }).join('') +
          `<option value="custom" ${isCustomConv ? 'selected' : ''}>Outro fator...</option>`;
        const convBadgeText = Math.abs(curMult - 1) > 0.0001
          ? `${curDur && curDur !== 'custom' ? curDur : (fmtNum(curMult) + 'x')} (${fmtNum(curMult)}x): ${fmtBRL(it._conv_unit || 0)}`
          : '';

        return `
          <tr>
            <td>
              <select class="p-select" data-gidx="${globalIdx}" data-field="vehicle_id" style="padding:4px 6px;font-size:12px;">
                <option value="">Personalizado</option>
                ${vehOpts}
              </select>
              <input type="text" class="p-input" data-gidx="${globalIdx}" data-field="vehicle_name" value="${esc(it.vehicle_name)}" style="margin-top:3px;padding:3px 6px;font-size:11.5px;font-weight:700;" />
            </td>
            <td>
              <input type="text" class="p-input" data-gidx="${globalIdx}" data-field="format_label" value="${esc(it.format_label || it.item_name)}" style="padding:4px 6px;font-size:12px;font-weight:700;" />
              <input type="text" class="p-input" data-gidx="${globalIdx}" data-field="delivery_summary" value="${esc(it.delivery_summary || '')}" placeholder="Aproveitamento / faixa / entregas..." style="margin-top:3px;padding:3px 6px;font-size:11px;color:#475569;" />
            </td>
            <td>
              <select class="p-select" data-gidx="${globalIdx}" data-conv="1" style="padding:4px 5px;font-size:11.5px;">
                ${convOpts}
              </select>
              ${isCustomConv ? `<input type="number" step="0.01" min="0.01" class="p-input" data-gidx="${globalIdx}" data-field="conversion_multiplier" value="${curMult}" placeholder="Ex: 0.40" style="margin-top:3px;padding:3px 6px;font-size:11px;text-align:right;" />` : ''}
            </td>
            <td class="num">
              <input type="number" step="0.01" min="0" class="p-input" data-gidx="${globalIdx}" data-field="table_unit_price" value="${Number(it.table_unit_price || 0).toFixed(2)}" style="text-align:right;padding:4px 6px;font-size:12px;" />
              <div data-conv-unit="${globalIdx}" style="font-size:10.5px;font-weight:700;color:#1d4ed8;margin-top:2px;min-height:14px;">${esc(convBadgeText)}</div>
            </td>
            <td class="num">
              <input type="number" step="1" min="0" class="p-input" data-gidx="${globalIdx}" data-field="quantity" value="${Number(it.quantity || 0)}" style="text-align:right;padding:4px 6px;font-size:12px;" />
            </td>
            <td class="num" data-part-tab="${globalIdx}" style="font-weight:700;padding-top:10px;">
              ${fmtBRL(it._part_tabela || 0)}
            </td>
            <td class="num">
              <input type="number" step="0.01" min="0" class="p-input" data-gidx="${globalIdx}" data-field="net_total" value="${Number(it.net_total || 0).toFixed(2)}" ${isManual ? '' : 'readonly'} style="text-align:right;padding:4px 6px;font-size:12px;font-weight:800;${isManual ? 'background:#ecfdf5;' : 'background:#f8fafc;'}" />
            </td>
            <td style="text-align:center;">
              <button type="button" class="btn-r btn-sm btn-r-danger" data-rem="${globalIdx}" title="Remover">×</button>
            </td>
          </tr>
        `;
      }).join('');
      }

      const sumQtd = pItems.reduce((s, x) => s + (Number(x.it.quantity) || 0), 0);
      const sumTab = pItems.reduce((s, x) => s + (Number(x.it._part_tabela) || 0), 0);
      const sumNet = Math.round(pItems.reduce((s, x) => s + (Number(x.it.net_total) || 0), 0) * 100) / 100;
      const diff = Math.round(((Number(per.net_total) || 0) - sumNet) * 100) / 100;

      const pill = $('balancePill');
      if (Math.abs(diff) <= 0.02) {
        pill.className = 'balance-pill balance-ok';
        pill.textContent = `Fechado: ${fmtBRL(sumNet)}`;
      } else {
        pill.className = 'balance-pill balance-warn';
        pill.textContent = `Diferença: ${fmtBRL(diff)}`;
      }

      tfoot.innerHTML = `
        <tr style="background:#f1f5f9;font-weight:800;">
          <td colspan="4">TOTAL DO PERÍODO (${esc(per.label)})</td>
          <td class="num">${fmtNum(sumQtd, 0)}</td>
          <td class="num">${fmtBRL(sumTab)}</td>
          <td class="num" style="color:#047857;">${fmtBRL(sumNet)}</td>
          <td></td>
        </tr>
      `;
    }

    // Memorando preview table (Emissora x Períodos)
    const emitterOrder = [];
    const matrix = {};
    cur.periods.forEach((p, idx) => {
      cur.items
        .filter((it) => Number(it.period_index || 0) === idx)
        .forEach((it) => {
          const name = (it.vehicle_name || getVehicleName(it.vehicle_id)).trim();
          const key = name.toLowerCase();
          if (!matrix[key]) {
            emitterOrder.push(key);
            matrix[key] = { name, values: Array(cur.periods.length).fill(0) };
          }
          matrix[key].values[idx] = Math.round((matrix[key].values[idx] + (Number(it.net_total) || 0)) * 100) / 100;
        });
    });

    const rows = emitterOrder.map((k) => matrix[k]);
    const showTotalCol = cur.periods.length > 1;
    const grandTotal = cur.periods.reduce((acc, p) => acc + (Number(p.net_total) || 0), 0);
    const headHtml = `<thead><tr><th>EMISSORA</th>${cur.periods.map((p) => `<th class="num">${esc((p.label || '').toUpperCase())} (líquidos)</th>`).join('')}${showTotalCol ? '<th class="num" style="background:#e2e8f0;">TOTAL (líquidos)</th>' : ''}</tr></thead>`;
    const bodyHtml = `<tbody>${rows.map((r) => {
      const rowTot = r.values.reduce((a, b) => a + (Number(b) || 0), 0);
      return `<tr><td><strong>${esc(r.name)}</strong></td>${r.values.map((v) => `<td class="num">${fmtBRL(v)}</td>`).join('')}${showTotalCol ? `<td class="num" style="font-weight:700;background:#f8fafc;">${fmtBRL(rowTot)}</td>` : ''}</tr>`;
    }).join('')}</tbody><tfoot><tr><td><strong>Valor (líquido)</strong></td>${cur.periods.map((p) => `<td class="num"><strong>${fmtBRL(p.net_total || 0)}</strong></td>`).join('')}${showTotalCol ? `<td class="num" style="background:#e2e8f0;"><strong>${fmtBRL(grandTotal)}</strong></td>` : ''}</tr></tfoot>`;
    $('memoPreviewTable').innerHTML = headHtml + bodyHtml;
  }

  function renderSidebar() {
    const vFilter = $('filterVehicle').value;
    const ptFilter = $('filterPriceTable').value;
    const q = ($('filterEntrySearch').value || '').toLowerCase().trim();

    const entries = [];
    state.priceTables.forEach((pt) => {
      if (ptFilter && String(pt.id) !== ptFilter) return;
      (pt.entries || []).forEach((e) => {
        const effVehId = e.vehicle_id || pt.vehicle_id;
        if (vFilter && String(effVehId) !== vFilter) return;
        const vehName = e.vehicle?.name || pt.vehicle?.name || getVehicleName(effVehId);
        const text = `${vehName} ${pt.title} ${e.name} ${e.format_label || ''}`.toLowerCase();
        if (q && !text.includes(q)) return;
        entries.push({ pt, e, vehName });
      });
    });

    $('priceEntriesList').innerHTML = !entries.length
      ? '<div style="color:var(--muted);text-align:center;padding:18px;">Nenhum item encontrado.</div>'
      : entries.map(({ pt, e, vehName }) => `
          <div class="cat-item">
            <div>
              <span class="badge-v">${esc(vehName)}</span>
              <div style="font-weight:800;font-size:12px;margin-top:3px;">${esc(e.name)}</div>
              <div style="font-size:11px;color:var(--muted);">${esc([e.format_label, e.frequency_schedule].filter(Boolean).join(' • '))}</div>
              <div style="font-weight:800;color:#1d4ed8;font-size:12px;margin-top:2px;">${fmtBRL(e.base_price)}</div>
            </div>
            <button type="button" class="btn-r btn-sm btn-r-primary" data-add-entry="${e.id}" data-pt-id="${pt.id}">+ Add</button>
          </div>
        `).join('');

    $('proposalsImportList').innerHTML = !state.proposals.length
      ? '<div style="color:var(--muted);text-align:center;padding:18px;">Nenhuma proposta encontrada.</div>'
      : state.proposals.map((pr) => `
          <div class="cat-item">
            <div>
              <span class="badge-v">${esc(pr.proposal_number || ('#' + pr.id))}</span>
              <div style="font-weight:800;font-size:12px;margin-top:3px;">${esc(pr.title)}</div>
              <div style="font-size:11px;color:var(--muted);">${esc(pr.client?.trade_name || pr.client?.name || pr.client_name || '')} • ${fmtBRL(pr.net_total)}</div>
            </div>
            <button type="button" class="btn-r btn-sm" data-import-prop="${pr.id}">Importar</button>
          </div>
        `).join('');

    const sq = ($('filterSavedSearch').value || '').toLowerCase().trim();
    const filtered = state.allocations.filter((a) => {
      if (!sq) return true;
      return `${a.code} ${a.pi_numbers || ''} ${a.title} ${a.client_name || ''} ${a.campaign_name || ''}`.toLowerCase().includes(sq);
    });
    $('savedCountBadge').textContent = state.allocations.length;
    $('savedAllocationsList').innerHTML = !filtered.length
      ? '<div style="color:var(--muted);text-align:center;padding:18px;">Nenhum rateio salvo.</div>'
      : filtered.map((a) => `
          <div class="cat-item">
            <div>
              <span class="badge-v">${esc(a.pi_numbers ? 'PI ' + a.pi_numbers : a.code)}</span>
              <div style="font-weight:800;font-size:12px;margin-top:3px;">${esc(a.client_name || a.title)}</div>
              <div style="font-size:11px;color:var(--muted);">${esc(a.campaign_name || '')} • Líq. ${fmtBRL(a.net_total)}</div>
            </div>
            <div style="display:flex;flex-direction:column;gap:4px;">
              <button type="button" class="btn-r btn-sm btn-r-primary" data-load-alloc="${a.id}">Abrir</button>
              <button type="button" class="btn-r btn-sm btn-r-danger" data-del-alloc="${a.id}">Excluir</button>
            </div>
          </div>
        `).join('');
  }

  function addEntryFromPriceTable(ptId, entryId) {
    const pt = state.priceTables.find((t) => Number(t.id) === Number(ptId));
    const entry = pt?.entries?.find((x) => Number(x.id) === Number(entryId));
    if (!pt || !entry) return;

    const vehId = entry.vehicle_id || pt.vehicle_id || '';
    const vehName = entry.vehicle?.name || pt.vehicle?.name || getVehicleName(vehId);

    state.current.items.push({
      period_index: state.activePeriod,
      vehicle_id: vehId,
      vehicle_name: vehName,
      price_table_id: pt.id,
      price_table_entry_id: entry.id,
      commercial_format_id: entry.commercial_format_id || null,
      entry_type: entry.entry_type || null,
      item_name: buildEntryFormatTitle(entry),
      format_label: buildEntryFormatTitle(entry),
      frequency_schedule: [entry.frequency_schedule, entry.time_slot].filter(Boolean).join(' • ').slice(0, 155),
      delivery_summary: buildEntryDeliverySummary(entry),
      description: entry.observations || '',
      duration_label: '',
      conversion_multiplier: 1,
      quantity: 1,
      table_unit_price: Number(entry.base_price) || 0,
      unit_price: Number(entry.base_price) || 0,
      gross_total: 0,
      share_percent: 0,
      net_total: 0,
    });

    renderAll();
  }

  function loadAllocation(id) {
    const found = state.allocations.find((a) => Number(a.id) === Number(id));
    if (!found) return;
    state.activePeriod = 0;
    state.current = {
      id: found.id,
      code: found.code,
      status: found.status || 'draft',
      title: found.title || '',
      campaign_name: found.campaign_name || '',
      pi_numbers: found.pi_numbers || '',
      client_id: found.client_id || '',
      client_name: found.client_name || '',
      agency_id: found.agency_id || '',
      agency_name: found.agency_name || '',
      executive_id: found.executive_id || '',
      plan_proposal_id: found.plan_proposal_id || null,
      billing_type: found.billing_type || 'direct',
      period_label: found.period_label || '',
      start_date: found.start_date ? String(found.start_date).slice(0, 10) : '',
      end_date: found.end_date ? String(found.end_date).slice(0, 10) : '',
      payment_terms: found.payment_terms || '10 DFQ',
      memo_from: found.memo_from || 'Alexandre Gadret',
      memo_from_role: found.memo_from_role || 'Presidente',
      memo_to: found.memo_to || '',
      periods: Array.isArray(found.periods) && found.periods.length
        ? JSON.parse(JSON.stringify(found.periods))
        : [{
            label: found.period_label || 'COMPETÊNCIA ÚNICA',
            date_range: found.period_label || '',
            start_date: found.start_date ? String(found.start_date).slice(0, 10) : '',
            end_date: found.end_date ? String(found.end_date).slice(0, 10) : '',
            gross_total: Number(found.gross_total) || 0,
            discount_percent: Number(found.discount_percent) || 0,
            net_total: Number(found.net_total) || 0,
          }],
      allocation_mode: found.allocation_mode || 'proportional',
      items: (found.items || []).map((it) => ({
        period_index: Number(it.period_index) || 0,
        vehicle_id: it.vehicle_id || '',
        vehicle_name: it.vehicle?.name || it.vehicle_name || '',
        price_table_id: it.price_table_id || null,
        price_table_entry_id: it.price_table_entry_id || null,
        commercial_format_id: it.commercial_format_id || null,
        entry_type: it.entry_type || null,
        item_name: it.item_name || it.format_label || 'Veiculação',
        format_label: it.format_label || it.item_name || '',
        frequency_schedule: it.frequency_schedule || '',
        delivery_summary: it.delivery_summary || '',
        description: it.description || '',
        duration_label: it.duration_label || '',
        conversion_multiplier: Number(it.conversion_multiplier) || 1,
        quantity: Number(it.quantity) || 1,
        table_unit_price: Number(it.table_unit_price) || 0,
        unit_price: Number(it.unit_price) || 0,
        gross_total: Number(it.gross_total) || 0,
        share_percent: Number(it.share_percent) || 0,
        net_total: Number(it.net_total) || 0,
      })),
    };
    renderAll();
  }

  async function saveAllocation() {
    const cur = state.current;
    const title = (cur.campaign_name || cur.client_name || cur.title || '').trim();
    if (!title) {
      toast('Informe o Cliente ou a Campanha antes de salvar.');
      return false;
    }
    if (!cur.items.length) {
      toast('Adicione pelo menos uma emissora/item ao rateio.');
      return false;
    }

    const payload = {
      ...cur,
      title,
      items: cur.items.map((it) => ({
        ...it,
        item_name: it.format_label || it.item_name || 'Veiculação',
        duration_label: it.duration_label === 'custom' ? (fmtNum(it.conversion_multiplier || 1) + 'x') : String(it.duration_label || '').slice(0, 35),
        delivery_summary: String(it.delivery_summary || '').slice(0, 250),
        frequency_schedule: String(it.frequency_schedule || '').slice(0, 155),
      })),
    };

    const res = await fetch('/api/portal/rateios', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
      body: JSON.stringify(payload),
    });
    const json = await res.json();
    if (!res.ok) {
      toast(json.message || 'Erro ao salvar rateio.');
      return false;
    }

    const saved = json.allocation;
    const idx = state.allocations.findIndex((x) => Number(x.id) === Number(saved.id));
    if (idx >= 0) state.allocations[idx] = saved;
    else state.allocations.unshift(saved);

    const prevPeriod = state.activePeriod;
    loadAllocation(saved.id);
    state.activePeriod = Math.min(prevPeriod, state.current.periods.length - 1);
    renderAll();
    renderSidebar();
    toast(`Rateio ${saved.code} salvo! Já pode baixar o Excel (.xlsx) e o Memorando (.docx).`);
    return true;
  }

  async function bootstrap() {
    const res = await fetch('/api/portal/rateios/bootstrap', { headers: { 'Accept': 'application/json' } });
    const data = await res.json();

    state.vehicles = data.vehicles || [];
    state.priceTables = data.priceTables || [];
    state.defaultConversions = data.defaultConversions || [];
    state.clients = data.clients || [];
    state.agencies = data.agencies || [];
    state.executives = data.executives || [];
    state.proposals = data.proposals || [];
    state.allocations = data.allocations || [];
    state.pricingPlans = data.pricingPlans || [];

    $('filterVehicle').innerHTML = '<option value="">Todos os veículos</option>' +
      state.vehicles.map((v) => `<option value="${v.id}">${esc(v.name)}</option>`).join('');
    $('filterPriceTable').innerHTML = '<option value="">Todas as tabelas vigentes</option>' +
      state.priceTables.map((t) => `<option value="${t.id}">${esc(t.title)}</option>`).join('');
    $('fClientId').innerHTML = '<option value="">— Selecionar cliente —</option>' +
      state.clients.map((c) => `<option value="${c.id}">${esc(c.trade_name || c.name)}</option>`).join('');
    $('fAgencyId').innerHTML = '<option value="">— Selecione a agência —</option>' +
      state.agencies.map((a) => `<option value="${a.id}">${esc(a.name)}</option>`).join('');

    state.current = emptyAllocation();
    renderSidebar();

    const initId = $('rateioApp')?.dataset?.initialId;
    if (initId) loadAllocation(initId);
    else renderAll();
  }

  // Sidebar tabs & filters
  document.querySelectorAll('.side-tab').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.side-tab').forEach((b) => b.classList.remove('active'));
      btn.classList.add('active');
      ['tabela', 'propostas', 'salvos'].forEach((k) => {
        $('sidePanel-' + k).style.display = btn.dataset.sidetab === k ? 'block' : 'none';
      });
    });
  });

  ['filterVehicle', 'filterPriceTable', 'filterEntrySearch', 'filterSavedSearch'].forEach((id) => {
    $(id).addEventListener('input', renderSidebar);
    $(id).addEventListener('change', renderSidebar);
  });

  $('priceEntriesList').addEventListener('click', (e) => {
    const btn = e.target.closest('[data-add-entry]');
    if (btn) addEntryFromPriceTable(btn.dataset.ptId, btn.dataset.addEntry);
  });

  $('proposalsImportList').addEventListener('click', (e) => {
    const btn = e.target.closest('[data-import-prop]');
    if (!btn) return;
    const pr = state.proposals.find((x) => String(x.id) === String(btn.dataset.importProp));
    if (!pr) return;

    const items = [];
    (pr.products || []).forEach((p) => {
      const mult = Math.max(0.01, Number(p.quantity_multiplier) || 1);
      const sel = (p.items || []).filter((it) => it.is_selected);
      if (!sel.length) {
        items.push({
          period_index: 0,
          vehicle_id: p.vehicle_id || '',
          vehicle_name: p.vehicle?.name || getVehicleName(p.vehicle_id),
          item_name: p.name,
          format_label: p.name,
          quantity: mult,
          table_unit_price: Number(p.negotiated_price) || 0,
          unit_price: Number(p.negotiated_price) || 0,
        });
      } else {
        sel.forEach((it) => {
          const vId = it.vehicle_id || p.vehicle_id || '';
          items.push({
            period_index: 0,
            vehicle_id: vId,
            vehicle_name: it.vehicle?.name || p.vehicle?.name || getVehicleName(vId),
            item_name: it.title,
            format_label: it.title,
            quantity: (Number(it.quantity) || 1) * mult,
            table_unit_price: Number(it.unit_value) || 0,
            unit_price: Number(it.unit_value) || 0,
          });
        });
      }
    });

    state.activePeriod = 0;
    state.current = {
      ...emptyAllocation(),
      title: pr.title || '',
      campaign_name: pr.campaign_name || pr.title || '',
      client_id: pr.client_id || '',
      client_name: pr.client?.trade_name || pr.client?.name || pr.client_name || '',
      agency_id: pr.agency_id || '',
      agency_name: pr.agency?.name || pr.agency_name || '',
      plan_proposal_id: pr.id,
      billing_type: pr.billing_type || 'direct',
      period_label: pr.period_label || '',
      periods: [{
        label: pr.period_label || 'COMPETÊNCIA 1',
        date_range: pr.period_label || '',
        start_date: pr.start_date ? String(pr.start_date).slice(0, 10) : '',
        end_date: pr.end_date ? String(pr.end_date).slice(0, 10) : '',
        gross_total: Number(pr.gross_total) || 0,
        discount_percent: Number(pr.discount_percent) || 0,
        net_total: Number(pr.net_total) || 0,
      }],
      items,
    };
    renderAll();
    toast('Proposta importada para rateio.');
  });

  $('savedAllocationsList').addEventListener('click', async (e) => {
    const loadBtn = e.target.closest('[data-load-alloc]');
    if (loadBtn) {
      loadAllocation(loadBtn.dataset.loadAlloc);
      return;
    }
    const delBtn = e.target.closest('[data-del-alloc]');
    if (delBtn) {
      if (!confirm('Deseja excluir este rateio?')) return;
      const id = delBtn.dataset.delAlloc;
      await fetch(`/api/portal/rateios/${id}`, {
        method: 'DELETE',
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
      });
      state.allocations = state.allocations.filter((x) => String(x.id) !== String(id));
      if (String(state.current.id) === String(id)) {
        state.current = emptyAllocation();
        renderAll();
      }
      renderSidebar();
      toast('Rateio excluído.');
    }
  });

  $('btnAddManualItem').addEventListener('click', () => {
    const firstVeh = state.vehicles[0];
    state.current.items.push({
      period_index: state.activePeriod,
      vehicle_id: firstVeh?.id || '',
      vehicle_name: firstVeh?.name || 'TV Pampa',
      item_name: 'comercial',
      format_label: 'comercial',
      conversion_multiplier: 1,
      quantity: 1,
      table_unit_price: 0,
      unit_price: 0,
      gross_total: 0,
      share_percent: 0,
      net_total: 0,
    });
    renderAll();
  });

  // Header inputs
  $('fClientId').addEventListener('change', (e) => {
    state.current.client_id = e.target.value;
    const c = state.clients.find((x) => String(x.id) === e.target.value);
    if (c) state.current.client_name = c.trade_name || c.name;
    renderAll();
  });
  $('fClientName').addEventListener('input', (e) => { state.current.client_name = e.target.value; renderAll(); });
  $('fCampaign').addEventListener('input', (e) => { state.current.campaign_name = e.target.value; renderAll(); });
  $('fPiNumbers').addEventListener('input', (e) => { state.current.pi_numbers = e.target.value; renderAll(); });
  $('fPeriodLabel').addEventListener('input', (e) => { state.current.period_label = e.target.value; });
  $('fBillingType').addEventListener('change', (e) => { state.current.billing_type = e.target.value; renderAll(); });
  $('fAgencyId').addEventListener('change', (e) => {
    state.current.agency_id = e.target.value;
    const ag = state.agencies.find((x) => String(x.id) === e.target.value);
    if (ag) state.current.agency_name = ag.name;
  });
  $('fPaymentTerms').addEventListener('input', (e) => { state.current.payment_terms = e.target.value; });
  $('fMemoFrom').addEventListener('input', (e) => { state.current.memo_from = e.target.value; });
  $('fMemoFromRole').addEventListener('input', (e) => { state.current.memo_from_role = e.target.value; });
  $('fMemoTo').addEventListener('input', (e) => { state.current.memo_to = e.target.value; });
  $('fAllocationMode').addEventListener('change', (e) => { state.current.allocation_mode = e.target.value; renderAll(); });

  // Period management
  $('periodTabsBar').addEventListener('click', (e) => {
    const tab = e.target.closest('[data-sel-period]');
    if (!tab) return;
    state.activePeriod = Number(tab.dataset.selPeriod);
    renderAll();
  });

  $('btnAddPeriod').addEventListener('click', () => {
    const srcIdx = state.activePeriod;
    const srcPer = state.current.periods[srcIdx] || defaultPeriod(0);
    const nextIdx = state.current.periods.length;
    state.current.periods.push({
      label: suggestNextPeriodLabel(srcPer.label, nextIdx),
      date_range: '',
      start_date: '',
      end_date: '',
      gross_total: 0,
      discount_percent: Number(srcPer.discount_percent ?? 20),
      net_total: 0,
    });
    const copied = cloneItemsFromPeriod(srcIdx, nextIdx);
    state.activePeriod = nextIdx;
    renderAll();
    toast(copied > 0
      ? `Novo período criado com ${copied} emissora(s) e aproveitamento copiados.`
      : 'Novo período criado.');
  });

  $('btnClonePeriod').addEventListener('click', () => {
    const srcIdx = state.activePeriod;
    const srcPer = state.current.periods[srcIdx];
    const nextIdx = state.current.periods.length;
    state.current.periods.push({
      ...JSON.parse(JSON.stringify(srcPer)),
      label: suggestNextPeriodLabel(srcPer.label, nextIdx),
      date_range: '',
    });
    const copied = cloneItemsFromPeriod(srcIdx, nextIdx);
    state.activePeriod = nextIdx;
    renderAll();
    toast(`Período duplicado com ${copied} item(ns), valores e aproveitamentos.`);
  });

  if ($('btnClearPeriodItems')) {
    $('btnClearPeriodItems').addEventListener('click', () => {
      if (!confirm('Remover todos os itens apenas do período atual?')) return;
      const pIdx = state.activePeriod;
      state.current.items = state.current.items.filter((it) => Number(it.period_index || 0) !== pIdx);
      renderAll();
      toast('Itens do período atual removidos.');
    });
  }

  $('btnRemovePeriod').addEventListener('click', () => {
    if (state.current.periods.length <= 1) return;
    if (!confirm('Remover este período e seus lançamentos?')) return;
    const remIdx = state.activePeriod;
    state.current.periods.splice(remIdx, 1);
    state.current.items = state.current.items
      .filter((it) => Number(it.period_index || 0) !== remIdx)
      .map((it) => ({
        ...it,
        period_index: Number(it.period_index || 0) > remIdx ? Number(it.period_index) - 1 : Number(it.period_index || 0),
      }));
    state.activePeriod = Math.max(0, remIdx - 1);
    renderAll();
  });

  // Active period inputs
  $('pLabel').addEventListener('input', (e) => { state.current.periods[state.activePeriod].label = e.target.value; renderAll(); });
  $('pDateRange').addEventListener('input', (e) => { state.current.periods[state.activePeriod].date_range = e.target.value; });
  $('pStartDate').addEventListener('change', (e) => { state.current.periods[state.activePeriod].start_date = e.target.value; });
  $('pEndDate').addEventListener('change', (e) => { state.current.periods[state.activePeriod].end_date = e.target.value; });

  $('pGrossTotal').addEventListener('input', (e) => {
    const per = state.current.periods[state.activePeriod];
    per.gross_total = Math.max(0, Number(e.target.value) || 0);
    const disc = Math.max(0, Math.min(100, Number(per.discount_percent) || 0));
    per.net_total = Math.round(per.gross_total * (1 - disc / 100) * 100) / 100;
    renderAll();
  });

  $('pDiscountPct').addEventListener('input', (e) => {
    const per = state.current.periods[state.activePeriod];
    per.discount_percent = Math.max(0, Math.min(100, Number(e.target.value) || 0));
    per.net_total = Math.round((Number(per.gross_total) || 0) * (1 - per.discount_percent / 100) * 100) / 100;
    renderAll();
  });

  $('pNetTotal').addEventListener('input', (e) => {
    const per = state.current.periods[state.activePeriod];
    per.net_total = Math.max(0, Number(e.target.value) || 0);
    if ((Number(per.gross_total) || 0) > 0) {
      per.discount_percent = Math.max(0, Math.round(((per.gross_total - per.net_total) / per.gross_total) * 10000) / 100);
    }
    renderAll();
  });

  // Table items input
  $('allocationItemsBody').addEventListener('input', (e) => {
    const el = e.target;
    const idx = Number(el.dataset.gidx);
    const it = state.current.items[idx];
    if (!it) return;
    const field = el.dataset.field;
    if (field === 'vehicle_name' || field === 'format_label' || field === 'delivery_summary') {
      it[field] = el.value;
      if (field === 'format_label') it.item_name = el.value;
    } else if (field === 'table_unit_price' || field === 'quantity') {
      it[field] = Math.max(0, Number(el.value) || 0);
    } else if (field === 'conversion_multiplier') {
      it.conversion_multiplier = Math.max(0.01, Number(el.value) || 1);
    } else if (field === 'net_total') {
      state.current.allocation_mode = 'manual';
      it.net_total = Math.max(0, Number(el.value) || 0);
    }
    renderAll({ skipItemsBody: true });
  });

  $('allocationItemsBody').addEventListener('change', (e) => {
    const el = e.target;
    const idx = Number(el.dataset.gidx);
    const it = state.current.items[idx];
    if (!it) return;

    if (el.dataset.conv) {
      if (el.value === 'custom') {
        it.duration_label = 'custom';
        if (!it.conversion_multiplier || Number(it.conversion_multiplier) <= 0) {
          it.conversion_multiplier = 1;
        }
      } else {
        const [multStr, durLabel] = String(el.value).split('|');
        it.conversion_multiplier = Number(multStr) || 1;
        it.duration_label = durLabel || '';
      }
      renderAll();
      return;
    }

    if (el.dataset.field === 'vehicle_id') {
      it.vehicle_id = el.value;
      if (el.value) {
        it.vehicle_name = getVehicleName(el.value);
        const pt = state.priceTables.find((t) => Number(t.vehicle_id) === Number(el.value));
        if (pt) it.price_table_id = pt.id;
      }
      renderAll();
    }
  });

  $('allocationItemsBody').addEventListener('click', (e) => {
    const rem = e.target.closest('[data-rem]');
    if (!rem) return;
    state.current.items.splice(Number(rem.dataset.rem), 1);
    renderAll();
  });

  $('btnRecalcProportional').addEventListener('click', () => {
    state.current.allocation_mode = 'proportional';
    renderAll();
    toast('Rateio proporcional recalculado.');
  });

  $('btnNewAlloc').addEventListener('click', () => {
    state.activePeriod = 0;
    state.current = emptyAllocation();
    renderAll();
  });

  $('btnSaveAlloc').addEventListener('click', () => saveAllocation());

  $('btnConvertPis').addEventListener('click', async () => {
    if (!state.current.id) return;
    if (!confirm('Gerar PIs em rascunho agrupadas por emissora e período?')) return;
    const ok = await saveAllocation();
    if (!ok) return;
    const res = await fetch(`/api/portal/rateios/${state.current.id}/converter-pis`, {
      method: 'POST',
      headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
    });
    const json = await res.json();
    toast(json.message || 'PIs geradas.');
    await bootstrap();
  });

  const NETWORK_COMBO_DEFS = {
    rede_praia:   { label: 'Rede Praia',          vehicles: ['Capão FM', 'Imbé FM', 'Torres FM', 'Tramandaí FM', 'Xangri-Lá FM'], preferEntry: '06h às 19h' },
    rede_poa:     { label: 'Rede POA',            vehicles: ['Rádio 104', 'Rádio Caiçara', 'Rádio Grenal', 'Rádio Continental', 'Rádio Pampa', 'Rádio Liberdade', 'Rádio Eldorado'], preferEntry: '06h às 19h' },
    rede_pop:     { label: 'Rede POP',            vehicles: ['Rádio 104', 'Rádio Caiçara', 'Rádio Eldorado', 'Rádio Liberdade'], preferEntry: '06h às 19h' },
    rede_premium: { label: 'Rede Premium',        vehicles: ['Rádio Grenal', 'Rádio Pampa', 'Rádio Continental'], preferEntry: '06h às 19h' },
    rede_104:     { label: 'Rede 104',            vehicles: ['Rádio 104', 'Rádio 104 Serra'], preferEntry: '06h às 19h' },
    rede_grenal:  { label: 'Rede Grenal',         vehicles: ['Rádio Grenal', 'Rádio Grenal Litoral Norte', 'Rádio Grenal Litoral Sul SC'], preferEntry: '06h às 19h' },
    rede_pampa:   { label: 'Rede Pampa',          vehicles: ['Rádio Pampa', 'Rádio Pampa Litoral Norte'], preferEntry: '06h às 19h' },
    tv_interior:  { label: 'TV Pampa Interior',   vehicles: ['TV Pampa Centro', 'TV Pampa Norte', 'TV Pampa Sul'], preferEntry: 'INDETERMINADO 24h' },
  };

  function findVehicleExactOrPartial(targetName) {
    const t = targetName.toLowerCase();
    return state.vehicles.find((v) => String(v.name || '').toLowerCase() === t)
      || state.vehicles.find((v) => String(v.name || '').toLowerCase().includes(t));
  }

  function addNetworkCombo(comboKey) {
    const def = NETWORK_COMBO_DEFS[comboKey];
    if (!def) return;
    let added = 0;

    def.vehicles.forEach((vName) => {
      const v = findVehicleExactOrPartial(vName);
      if (!v) return;
      const pt = state.priceTables.find((t) => Number(t.vehicle_id) === Number(v.id));
      const entries = pt?.entries || [];
      const pref = def.preferEntry.toLowerCase();
      const entry = entries.find((e) => String(e.name || '').toLowerCase().includes(pref))
        || entries.find((e) => e.entry_type === 'avulso')
        || entries[0]
        || null;

      state.current.items.push({
        period_index: state.activePeriod,
        vehicle_id: v.id,
        vehicle_name: v.name,
        price_table_id: pt?.id || null,
        price_table_entry_id: entry?.id || null,
        commercial_format_id: entry?.commercial_format_id || null,
        entry_type: entry?.entry_type || 'avulso',
        item_name: entry ? buildEntryFormatTitle(entry) : 'Comercial 30"',
        format_label: entry ? buildEntryFormatTitle(entry) : 'Comercial 30"',
        frequency_schedule: entry ? [entry.frequency_schedule, entry.time_slot].filter(Boolean).join(' • ').slice(0, 155) : '',
        delivery_summary: entry ? buildEntryDeliverySummary(entry) : '',
        description: entry?.observations || '',
        duration_label: '',
        conversion_multiplier: 1,
        quantity: 1,
        table_unit_price: Number(entry?.base_price) || 0,
        unit_price: Number(entry?.base_price) || 0,
        gross_total: 0,
        share_percent: 0,
        net_total: 0,
      });
      added++;
    });

    renderAll();
    toast(`${def.label}: ${added} emissora(s) inserida(s) separadamente com seus valores de tabela.`);
  }

  const netBar = $('networkQuickBar');
  if (netBar) {
    netBar.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-net-combo]');
      if (btn) addNetworkCombo(btn.dataset.netCombo);
    });
  }

  
  // === Vínculo 1-clique: Gestão de Rateio -> Precificação ===
  function __openAllocFromQuery() {
    const openId = parseInt(new URLSearchParams(window.location.search).get('open') || '0', 10);
    if (openId > 0 && Array.isArray(state.allocations) && state.allocations.some((a) => Number(a.id) === openId)) {
      loadAllocation(openId);
      return true;
    }
    return false;
  }

  (function __bindSendToPricing() {
    const btn = $('btnSendToPricing');
    if (!btn) return;
    btn.addEventListener('click', async () => {
      const ok = await saveAllocation();
      const allocId = Number(state.current?.id || 0);
      if (!ok || !allocId) return;

      const origText = btn.textContent;
      btn.disabled = true;
      btn.textContent = 'Verificando vínculo...';

      try {
        const url = `/api/portal/rateios/${allocId}/enviar-precificacao`;
        const chkRes = await fetch(url, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
          body: JSON.stringify({ mode: 'check' }),
        });
        const chk = await chkRes.json();

        let mode = 'auto';
        if (chk.ok && chk.linked) {
          const title = chk.pricing_plan_title ? ` (${chk.pricing_plan_title})` : '';
          const upd = confirm(
            `Este rateio já está vinculado à Precificação #${chk.pricing_plan_id}${title}.\n\n` +
            `Clique em OK para ATUALIZAR essa Precificação com os dados atuais do Rateio.\n` +
            `Clique em Cancelar para abortar.`
          );
          if (!upd) return;
          mode = 'auto';
        }

        btn.textContent = 'Enviando p/ Precificação...';
        const res = await fetch(url, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
          body: JSON.stringify({ mode }),
        });
        const data = await res.json();
        if (!res.ok || !data.ok) {
          toast(data.message || 'Não foi possível enviar para a Precificação.');
          return;
        }

        if (state.current) state.current.pricing_plan_id = data.pricing_plan_id;
        const verb = data.action === 'updated' ? 'atualizada' : 'criada';
        toast(`Precificação #${data.pricing_plan_id} ${verb} com sucesso!`);
        if (data.url && confirm(`Precificação #${data.pricing_plan_id} ${verb} com sucesso!\n\nDeseja abrir a Precificação agora?`)) {
          window.location.href = data.url;
        }
      } catch (err) {
        console.error(err);
        toast('Erro de comunicação ao enviar para a Precificação.');
      } finally {
        btn.disabled = false;
        btn.textContent = origText;
      }
    });
  })();

  Promise.resolve(bootstrap()).then(() => __openAllocFromQuery());


  // === Duplicar Rateio & Importar Itens (Rateio / Precificação) ===
  function __convertPricingItemToAlloc(it, periodIdx) {
    const qty = Math.max(0.01, Number(it.quantity) || 1);
    const mult = Math.max(0.01, Number(it.multiplier) || 1);
    const basePrice = Math.max(0, Number(it.base_price) || 0);
    const itemDisc = Math.min(100, Math.max(0, Number(it.item_discount_percent) || 0));
    const unitApplied = Math.round(basePrice * mult * 100) / 100;
    const grossTable = it.billing_type === 'cpm'
      ? Math.round(((unitApplied * qty) / 1000) * 100) / 100
      : Math.round(unitApplied * qty * 100) / 100;
    const afterItem = Math.round(grossTable * (1 - itemDisc / 100) * 100) / 100;
    const unitEff = qty > 0 ? Math.round((afterItem / qty) * 100) / 100 : 0;

    return {
      period_index: Number(periodIdx) || 0,
      vehicle_id: it.vehicle_id || '',
      vehicle_name: it.vehicle_name || (it.vehicle_id ? getVehicleName(it.vehicle_id) : ''),
      price_table_id: it.price_table_id || null,
      price_table_entry_id: it.price_table_entry_id || null,
      commercial_format_id: null,
      entry_type: it.entry_type || 'avulso',
      item_name: it.name || it.format_label || 'Veiculação',
      format_label: it.format_label || it.name || '',
      frequency_schedule: '',
      delivery_summary: it.billing_type === 'cpm' ? 'CPM' : '',
      description: it.observations || '',
      duration_label: it.duration_label || '',
      conversion_multiplier: mult,
      quantity: qty,
      table_unit_price: basePrice,
      unit_price: unitEff,
      gross_total: afterItem,
      share_percent: 0,
      net_total: 0,
    };
  }

  function __cloneAllocItemForPeriod(it, periodIdx) {
    return {
      period_index: Number(periodIdx) || 0,
      vehicle_id: it.vehicle_id || '',
      vehicle_name: it.vehicle?.name || it.vehicle_name || '',
      price_table_id: it.price_table_id || null,
      price_table_entry_id: it.price_table_entry_id || null,
      commercial_format_id: it.commercial_format_id || null,
      entry_type: it.entry_type || null,
      item_name: it.item_name || it.format_label || 'Veiculação',
      format_label: it.format_label || it.item_name || '',
      frequency_schedule: it.frequency_schedule || '',
      delivery_summary: it.delivery_summary || '',
      description: it.description || '',
      duration_label: it.duration_label || '',
      conversion_multiplier: Number(it.conversion_multiplier) || 1,
      quantity: Number(it.quantity) || 1,
      table_unit_price: Number(it.table_unit_price) || 0,
      unit_price: Number(it.unit_price) || 0,
      gross_total: Number(it.gross_total) || 0,
      share_percent: 0,
      net_total: 0,
    };
  }

  function __openAllocImportModal() {
    const old = document.getElementById('allocImportModal');
    if (old) old.remove();

    const sources = [];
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
          label: it.item_name || it.format_label || 'Veiculação',
          sub: [it.vehicle?.name || it.vehicle_name, it.duration_label, `${it.quantity || 0}x`, it.period_label].filter(Boolean).join(' · '),
          raw: it,
        })),
      });
    });

    (state.pricingPlans || []).forEach((p) => {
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

    const pIdx = Number(state.activePeriod) || 0;
    const pLabel = state.current?.periods?.[pIdx]?.label || `Período ${pIdx + 1}`;

    const overlay = document.createElement('div');
    overlay.id = 'allocImportModal';
    overlay.style.cssText = 'position:fixed;inset:0;z-index:9999;background:rgba(15,23,42,.55);display:flex;align-items:center;justify-content:center;padding:16px;';

    overlay.innerHTML = `
      <div style="background:#fff;border-radius:14px;max-width:920px;width:100%;max-height:86vh;display:flex;flex-direction:column;overflow:hidden;box-shadow:0 20px 50px rgba(15,23,42,.3);font-family:inherit;">
        <div style="padding:14px 18px;border-bottom:1px solid #e2e8f0;display:flex;align-items:center;justify-content:space-between;gap:10px;background:#f8fafc;">
          <div>
            <div style="font-size:15px;font-weight:800;color:#0f172a;">Importar Itens para: ${esc(pLabel)}</div>
            <div style="font-size:12px;color:#64748b;">Copie todos ou apenas os itens marcados de qualquer Rateio ou Precificação salvo</div>
          </div>
          <button type="button" data-close style="border:1px solid #cbd5e1;background:#fff;border-radius:8px;padding:5px 10px;font-weight:700;cursor:pointer;">✕</button>
        </div>
        <div style="padding:10px 18px;border-bottom:1px solid #e2e8f0;display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
          <input type="text" id="allocImpSearch" placeholder="Buscar por título, código RAT ou cliente..." style="flex:1;min-width:210px;padding:7px 10px;border:1px solid #cbd5e1;border-radius:8px;font-size:12.5px;" />
          <select id="allocImpKind" style="padding:7px 10px;border:1px solid #cbd5e1;border-radius:8px;font-size:12.5px;font-weight:600;">
            <option value="all">Todos (Rateio + Precificação)</option>
            <option value="allocation">Somente Gestão de Rateio</option>
            <option value="pricing">Somente Precificações</option>
          </select>
        </div>
        <div style="display:grid;grid-template-columns:minmax(240px,1fr) minmax(300px,1.35fr);flex:1;min-height:300px;overflow:hidden;">
          <div id="allocImpList" style="border-right:1px solid #e2e8f0;overflow-y:auto;padding:10px;display:flex;flex-direction:column;gap:6px;background:#f8fafc;"></div>
          <div style="display:flex;flex-direction:column;overflow:hidden;">
            <div style="padding:8px 14px;border-bottom:1px solid #e2e8f0;display:flex;align-items:center;justify-content:space-between;font-size:12px;background:#fff;">
              <strong id="allocImpSelTitle" style="color:#0f172a;">Selecione um plano à esquerda</strong>
              <div style="display:flex;gap:8px;">
                <button type="button" id="allocImpAll" style="font-size:11.5px;color:#2563eb;font-weight:700;background:none;border:none;cursor:pointer;">Marcar todos</button>
                <button type="button" id="allocImpNone" style="font-size:11.5px;color:#64748b;font-weight:700;background:none;border:none;cursor:pointer;">Limpar</button>
              </div>
            </div>
            <div id="allocImpItems" style="flex:1;overflow-y:auto;padding:10px 14px;display:flex;flex-direction:column;gap:6px;"></div>
          </div>
        </div>
        <div style="padding:12px 18px;border-top:1px solid #e2e8f0;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;background:#f8fafc;">
          <div style="display:flex;gap:14px;font-size:12.5px;font-weight:600;color:#334155;">
            <label style="display:inline-flex;align-items:center;gap:5px;cursor:pointer;"><input type="radio" name="allocImpMode" value="append" checked /> Adicionar ao período ativo</label>
            <label style="display:inline-flex;align-items:center;gap:5px;cursor:pointer;"><input type="radio" name="allocImpMode" value="replace" /> Substituir itens do período ativo</label>
          </div>
          <div style="display:flex;gap:8px;">
            <button type="button" data-close style="padding:8px 14px;border-radius:8px;border:1px solid #cbd5e1;background:#fff;font-weight:700;font-size:12.5px;cursor:pointer;">Cancelar</button>
            <button type="button" id="allocImpConfirm" style="padding:8px 16px;border-radius:8px;border:none;background:#0f766e;color:#fff;font-weight:700;font-size:12.5px;cursor:pointer;">Copiar Itens Selecionados</button>
          </div>
        </div>
      </div>`;

    document.body.appendChild(overlay);

    let selectedSource = null;
    const listEl = overlay.querySelector('#allocImpList');
    const itemsEl = overlay.querySelector('#allocImpItems');
    const titleEl = overlay.querySelector('#allocImpSelTitle');
    const searchEl = overlay.querySelector('#allocImpSearch');
    const kindEl = overlay.querySelector('#allocImpKind');

    function renderItemsList() {
      if (!selectedSource) {
        titleEl.textContent = 'Selecione um plano à esquerda';
        itemsEl.innerHTML = '<div style="font-size:12px;color:#94a3b8;padding:18px 4px;">Escolha um Rateio ou Precificação na lista ao lado para visualizar e escolher os itens.</div>';
        return;
      }
      titleEl.textContent = `${selectedSource.title} (${selectedSource.items.length} itens)`;
      itemsEl.innerHTML = selectedSource.items.map((it, idx) => `
        <label style="display:flex;align-items:flex-start;gap:8px;padding:8px 10px;border:1px solid #e2e8f0;border-radius:8px;background:#fff;cursor:pointer;">
          <input type="checkbox" class="alloc-imp-chk" value="${idx}" checked style="margin-top:2px;" />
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
        return `<button type="button" data-src-key="${esc(s.key)}" style="text-align:left;padding:9px 10px;border-radius:8px;border:1px solid ${active ? '#0f766e' : '#e2e8f0'};background:${active ? '#f0fdfa' : '#fff'};cursor:pointer;width:100%;">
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
    overlay.querySelector('#allocImpAll').addEventListener('click', () => {
      overlay.querySelectorAll('.alloc-imp-chk').forEach((c) => { c.checked = true; });
    });
    overlay.querySelector('#allocImpNone').addEventListener('click', () => {
      overlay.querySelectorAll('.alloc-imp-chk').forEach((c) => { c.checked = false; });
    });

    overlay.querySelector('#allocImpConfirm').addEventListener('click', () => {
      if (!selectedSource) {
        toast('Selecione um plano de origem primeiro.');
        return;
      }
      const chosenIdxs = Array.from(overlay.querySelectorAll('.alloc-imp-chk:checked')).map((c) => Number(c.value));
      if (!chosenIdxs.length) {
        toast('Marque pelo menos 1 item para copiar.');
        return;
      }

      const mode = overlay.querySelector('input[name="allocImpMode"]:checked')?.value || 'append';
      const copied = chosenIdxs.map((i) => {
        const raw = selectedSource.items[i].raw;
        return selectedSource.kind === 'allocation'
          ? __cloneAllocItemForPeriod(raw, pIdx)
          : __convertPricingItemToAlloc(raw, pIdx);
      });

      if (!state.current) state.current = emptyAllocation();
      if (!Array.isArray(state.current.items)) state.current.items = [];

      if (mode === 'replace') {
        state.current.items = state.current.items
          .filter((it) => Number(it.period_index || 0) !== pIdx)
          .concat(copied);
      } else {
        state.current.items = state.current.items.concat(copied);
      }

      recalculateAll();
      renderAll();
      overlay.remove();
      toast(`${copied.length} item(ns) copiado(s) para ${pLabel}!`);
    });

    if (sources.length) selectedSource = sources[0];
    renderSources();
    renderItemsList();
  }

  (function __bindCopyAndDuplicateAlloc() {
    const btnDup = $('btnDupAlloc');
    if (btnDup) {
      btnDup.addEventListener('click', () => {
        if (!state.current || !Array.isArray(state.current.items) || !state.current.items.length) {
          toast('Abra ou monte um rateio com itens antes de duplicar.');
          return;
        }
        const clone = JSON.parse(JSON.stringify(state.current));
        clone.id = null;
        clone.code = null;
        clone.status = 'draft';
        clone.pi_numbers = '';
        clone.plan_proposal_id = null;
        clone.pricing_plan_id = null;
        clone.client_id = '';
        clone.client_name = '';
        clone.agency_id = '';
        clone.agency_name = '';
        const cleanTitle = String(clone.title || '').replace(/\s*\(Cópia\)\s*$/i, '').trim();
        clone.title = (cleanTitle || 'Novo Rateio') + ' (Cópia)';
        if (clone.campaign_name) {
          const cleanCamp = String(clone.campaign_name).replace(/\s*\(Cópia\)\s*$/i, '').trim();
          clone.campaign_name = cleanCamp + ' (Cópia)';
        }
        state.current = clone;
        recalculateAll();
        renderAll();
        toast('Rateio duplicado! Troque o cliente, ajuste os itens e clique em Salvar Rateio.');
      });
    }

    const btnCopy = $('btnCopyItemsAlloc');
    if (btnCopy) {
      btnCopy.addEventListener('click', async () => {
        if (!Array.isArray(state.pricingPlans)) {
          try {
            const res = await fetch('/api/portal/rateios/bootstrap', { headers: { Accept: 'application/json' } });
            const d = await res.json();
            state.pricingPlans = d.pricingPlans || [];
          } catch (_) {
            state.pricingPlans = [];
          }
        }
        __openAllocImportModal();
      });
    }
  })();
})();
