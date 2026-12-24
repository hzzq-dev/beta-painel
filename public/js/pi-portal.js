(function () {
  'use strict';

  const CFG = window.PI_PORTAL_CONFIG || {};
  const IS_ADMIN = Boolean(CFG.user && CFG.user.isAdmin);
  const ROUTES = CFG.routes || {};
  const MESES = ['JANEIRO', 'FEVEREIRO', 'MARÇO', 'ABRIL', 'MAIO', 'JUNHO', 'JULHO', 'AGOSTO', 'SETEMBRO', 'OUTUBRO', 'NOVEMBRO', 'DEZEMBRO'];
  const DOW = ['D', 'S', 'T', 'Q', 'Q', 'S', 'S'];
  const DOW_SHORT = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];
  const UFS_BR = ['AC', 'AL', 'AP', 'AM', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MT', 'MS', 'MG', 'PA', 'PB', 'PR', 'PE', 'PI', 'RJ', 'RN', 'RS', 'RO', 'RR', 'SC', 'SP', 'SE', 'TO', 'EXT'];
  const DEFAULT_GRUPOS = (CFG.grupos && CFG.grupos.length) ? CFG.grupos : ['Jornal', 'Digital', 'Rádio', 'TV', 'Rede'];

  const db = {
    veiculos: CFG.veiculos || [],
    clientes: CFG.clientes || [],
    agencias: CFG.agencias || [],
    aproveitamentos: CFG.aproveitamentos || [],
    tabelasPrecos: CFG.tabelasPrecos || [],
    conversoesPadrao: CFG.conversoesPadrao || [],
    historico: CFG.historico || [],
    ultimoSequencial: Number(CFG.ultimoSequencial) || 0
  };

  let pi = JSON.parse(JSON.stringify(CFG.initialPi || {}));
  let currentZoom = 1;
  let confirmAction = null;
  let fcTipoPessoa = 'PJ';

  const $ = (id) => document.getElementById(id);

  function esc(str) {
    return String(str == null ? '' : str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function pad2(n) { return String(parseInt(n, 10) || 0).padStart(2, '0'); }

  function fmtBRL(val) {
    return (Number(val) || 0).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
  }

  function fmtInt(val) {
    return Math.round(Number(val) || 0).toLocaleString('pt-BR');
  }

  function fmtDateBR(iso) {
    if (!iso) return '';
    const p = String(iso).split('-');
    return p.length === 3 ? `${p[2]}/${p[1]}/${p[0]}` : iso;
  }

  function fmtDDMMAA(iso) {
    if (!iso) return '000000';
    const p = String(iso).split('-');
    if (p.length !== 3) return '000000';
    return `${p[2]}${p[1]}${p[0].slice(-2)}`;
  }

  function todayISO() {
    const d = new Date();
    return `${d.getFullYear()}-${pad2(d.getMonth() + 1)}-${pad2(d.getDate())}`;
  }

  function daysInMonth(year, month) { return new Date(year, month, 0).getDate(); }
  function dayOfWeek(year, month, day) { return new Date(year, month - 1, day).getDay(); }

  function defaultMonthRange() {
    const maxD = daysInMonth(pi.ano, pi.mes);
    return {
      start: `${pi.ano}-${pad2(pi.mes)}-01`,
      end: `${pi.ano}-${pad2(pi.mes)}-${pad2(maxD)}`
    };
  }

  function maskCEP(v) {
    const d = String(v || '').replace(/\D/g, '').slice(0, 8);
    return d.replace(/^(\d{5})(\d)/, '$1-$2');
  }

  function maskCNPJ(v) {
    const d = String(v || '').replace(/\D/g, '').slice(0, 14);
    return d
      .replace(/^(\d{2})(\d)/, '$1.$2')
      .replace(/^(\d{2})\.(\d{3})(\d)/, '$1.$2.$3')
      .replace(/\.(\d{3})(\d)/, '.$1/$2')
      .replace(/(\d{4})(\d)/, '$1-$2');
  }

  function maskCPF(v) {
    const d = String(v || '').replace(/\D/g, '').slice(0, 11);
    return d
      .replace(/(\d{3})(\d)/, '$1.$2')
      .replace(/(\d{3})(\d)/, '$1.$2')
      .replace(/(\d{3})(\d{1,2})$/, '$1-$2');
  }

  function maskPhone(v) {
    const d = String(v || '').replace(/\D/g, '').slice(0, 11);
    if (d.length <= 10) {
      return d.replace(/^(\d{2})(\d)/, '($1) $2').replace(/(\d{4})(\d)/, '$1-$2');
    }
    return d.replace(/^(\d{2})(\d)/, '($1) $2').replace(/(\d{5})(\d)/, '$1-$2');
  }

  function formatLoc(obj, prefixCep) {
    if (!obj) return '';
    const cep = String(obj.cep || '').trim();
    const cidade = String(obj.cidade || '').trim();
    const uf = String(obj.uf || '').trim().toUpperCase();
    const cidUf = cidade && uf ? `${cidade}/${uf}` : (cidade || uf);
    const cepStr = cep ? (prefixCep ? `CEP ${cep}` : cep) : '';
    if (cepStr && cidUf) return `${cepStr} - ${cidUf}`;
    return cepStr || cidUf;
  }

  function formatTipoCobrancaLabel(tipo) {
    if (tipo === 'cpm') return 'CPM (1.000 imp.)';
    if (tipo === 'pacote') return 'Valor Fechado';
    return 'Inserção';
  }

  function toast(msg, type = 'success') {
    const box = $('toastContainer');
    if (!box) return;
    const el = document.createElement('div');
    el.className = `toast ${type}`;
    el.textContent = msg;
    box.appendChild(el);
    setTimeout(() => el.remove(), 3200);
  }

  function openConfirm(title, msg, onOk) {
    $('confirmTitle').textContent = title;
    $('confirmMsg').textContent = msg;
    confirmAction = onOk;
    $('modalConfirm').classList.add('open');
  }

  function closeConfirm() {
    $('modalConfirm').classList.remove('open');
    confirmAction = null;
  }

  async function apiRequest(url, method, payload) {
    const res = await fetch(url, {
      method: method,
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': CFG.csrfToken || document.querySelector('meta[name="csrf-token"]').content
      },
      body: payload !== undefined ? JSON.stringify(payload) : undefined
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) {
      const firstErr = data.errors ? Object.values(data.errors).flat()[0] : null;
      throw new Error(firstErr || data.message || 'Erro ao comunicar com o servidor.');
    }
    return data;
  }

  function populateUfSelects() {
    const opts = '<option value="">UF</option>' + UFS_BR.map((u) => `<option value="${u}">${u}</option>`).join('');
    document.querySelectorAll('select.uf-select').forEach((sel) => { sel.innerHTML = opts; });
  }

  async function lookupViaCEP(rawCep, onResult) {
    const digits = String(rawCep || '').replace(/\D/g, '');
    if (digits.length !== 8) return;
    try {
      const res = await fetch(`https://viacep.com.br/ws/${digits}/json/`);
      if (!res.ok) return;
      const data = await res.json();
      if (data && !data.erro) {
        onResult({
          logradouro: data.logradouro || '',
          bairro: data.bairro || '',
          cidade: data.localidade || '',
          uf: (data.uf || '').toUpperCase()
        });
      }
    } catch (e) {}
  }

  function bindCepField(cepId, cidadeId, ufId, endId, onChangeObj) {
    const cepEl = $(cepId);
    if (!cepEl) return;
    cepEl.addEventListener('input', (e) => {
      e.target.value = maskCEP(e.target.value);
      if (onChangeObj) onChangeObj('cep', e.target.value);
      const digits = e.target.value.replace(/\D/g, '');
      if (digits.length === 8) {
        lookupViaCEP(digits, (addr) => {
          const cidEl = $(cidadeId);
          const ufEl = $(ufId);
          const eEl = $(endId);
          if (cidEl && addr.cidade) {
            cidEl.value = addr.cidade;
            if (onChangeObj) onChangeObj('cidade', addr.cidade);
          }
          if (ufEl && addr.uf) {
            ufEl.value = addr.uf;
            if (onChangeObj) onChangeObj('uf', addr.uf);
          }
          if (eEl && !eEl.value.trim() && addr.logradouro) {
            const fullEnd = addr.bairro ? `${addr.logradouro} - ${addr.bairro}` : addr.logradouro;
            eEl.value = fullEnd;
            if (onChangeObj) onChangeObj('endereco', fullEnd);
          }
        });
      }
    });
  }

  function getGruposDisponiveis() {
    const map = new Map();
    DEFAULT_GRUPOS.forEach((g) => map.set(g.toLowerCase(), g));
    db.veiculos.forEach((v) => {
      const g = String(v.grupo || '').trim();
      if (g && !map.has(g.toLowerCase())) map.set(g.toLowerCase(), g);
    });
    return Array.from(map.values());
  }

  function populateGruposDatalist() {
    const dl = $('gruposVeiculosList');
    if (!dl) return;
    dl.innerHTML = getGruposDisponiveis().map((g) => `<option value="${esc(g)}"></option>`).join('');
  }

  function populateVinculoSelect(selectEl, isFilter) {
    if (!selectEl) return;
    const prev = selectEl.value;
    const grupos = getGruposDisponiveis();
    const firstOpt = isFilter
      ? '<option value="__all__">Todos os Vínculos (Mostrar Tudo)</option><option value="todos">Somente Geral (Todos os Veículos)</option>'
      : '<option value="todos">Todos os Veículos (Geral)</option>';
    const grpOpts = grupos.map((g) => `<option value="grupo:${esc(g)}">Grupo: ${esc(g)}</option>`).join('');
    const veiOpts = db.veiculos.map((v) => `<option value="vei:${esc(v.id)}">Veículo: ${esc(v.nome)}</option>`).join('');
    selectEl.innerHTML = `${firstOpt}<optgroup label="Grupo de Veículos">${grpOpts}</optgroup><optgroup label="Veículo Específico">${veiOpts}</optgroup>`;
    if (prev && Array.from(selectEl.options).some((o) => o.value === prev)) {
      selectEl.value = prev;
    }
  }

  function formatVinculoLabel(vinculo) {
    const v = String(vinculo || 'todos');
    if (!v || v === 'todos') return 'Todos os Veículos';
    if (v.startsWith('grupo:')) return `Grupo: ${v.slice(6)}`;
    if (v.startsWith('vei:')) {
      const id = v.slice(4);
      const found = db.veiculos.find((x) => String(x.id) === String(id));
      return found ? `Veículo: ${found.nome}` : 'Veículo (removido)';
    }
    return 'Todos os Veículos';
  }

  function getTabelasPrecoParaVeiculo(veiculo) {
    const veiId = veiculo && veiculo.id ? String(veiculo.id) : '';
    if (!veiId) return [];
    return (db.tabelasPrecos || []).filter((t) =>
      String(t.vehicle_id || '') === veiId
      || (Array.isArray(t.entries) && t.entries.some((e) => String(e.vehicle_id || '') === veiId))
    );
  }

  function getPriceEntriesParaVeiculo(veiculo) {
    const veiId = veiculo && veiculo.id ? String(veiculo.id) : '';
    if (!veiId) return [];
    const entries = [];
    (db.tabelasPrecos || []).forEach((pt) => {
      (pt.entries || []).forEach((e) => {
        const effVehId = String(e.vehicle_id || pt.vehicle_id || '');
        if (effVehId === veiId) {
          entries.push(e);
        }
      });
    });
    return entries;
  }

  function getConversoesParaVeiculo(veiculo) {
    const pts = getTabelasPrecoParaVeiculo(veiculo);
    for (const pt of pts) {
      if (Array.isArray(pt.conversions) && pt.conversions.length) {
        return pt.conversions;
      }
    }
    const grupo = String(veiculo?.grupo || '').trim().toLowerCase();
    if (grupo.includes('rádio') || grupo.includes('radio') || grupo.includes('praia') || grupo === 'tv') {
      return db.conversoesPadrao || [];
    }
    return [];
  }

  function applyDurationToLabel(baseLabel, durLabel) {
    const base = String(baseLabel || '').trim();
    const dur = String(durLabel || '').trim();
    if (!base || !dur || dur === 'custom') return base;
    if (/30["”]/u.test(base)) {
      return base.replace(/30["”]/u, dur).slice(0, 120);
    }
    if (base.toLowerCase().includes(dur.toLowerCase())) {
      return base.slice(0, 120);
    }
    return `${base} — ${dur}`.slice(0, 120);
  }

  function fmtFator(mult) {
    return (Number(mult) || 1).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }

  function getAproveitamentosParaVeiculo(veiculo) {
    const veiId = veiculo && veiculo.id ? String(veiculo.id) : '';
    const veiGrupo = veiculo && veiculo.grupo ? String(veiculo.grupo).trim().toLowerCase() : '';
    return db.aproveitamentos.filter((a) => {
      const v = String(a.vinculo || 'todos').trim();
      if (!v || v === 'todos') return true;
      if (v.startsWith('vei:')) return veiId && v.slice(4) === veiId;
      if (v.startsWith('grupo:')) return veiGrupo && v.slice(6).trim().toLowerCase() === veiGrupo;
      return true;
    });
  }

  function buildPiNumber(seq, cliCod, emissaoIso) {
    return `${parseInt(seq, 10) || 1}${pad2(cliCod || 0)}${fmtDDMMAA(emissaoIso)}`;
  }

  function updatePiNumber() {
    const cliCod = pi.cliente && pi.cliente.codigo ? pi.cliente.codigo : 0;
    if (!pi.manualNumero) {
      pi.numero = buildPiNumber(pi.sequencial, cliCod, pi.emissao);
      $('edNumero').value = pi.numero;
    }
    $('edNumero').readOnly = !pi.manualNumero;
    $('edPiBreakdown').textContent = `Seq: ${pi.sequencial || 1} • Cliente: ${pad2(cliCod)} • Data: ${fmtDDMMAA(pi.emissao)}`;
    $('edCliCodigoBadge').textContent = `#${pad2(cliCod)}`;
  }

  function updatePdfButton() {
    const btn = $('btnPdfServidor');
    if (!btn) return;
    if (pi && pi.id) {
      btn.href = `${ROUTES.pdfBase}/${pi.id}/pdf`;
      btn.classList.remove('hidden');
    } else {
      btn.href = '#';
      btn.classList.add('hidden');
    }
  }

  function clampDayQty(val) {
    const n = parseInt(String(val ?? '').replace(/\D/g, ''), 10);
    if (!Number.isFinite(n) || n <= 0) return 0;
    return Math.min(99, n);
  }

  function normalizeDaysMap(raw) {
    const map = {};
    if (Array.isArray(raw)) {
      raw.forEach((d) => {
        const dInt = parseInt(d, 10);
        if (dInt >= 1 && dInt <= 31) {
          map[dInt] = Math.min(99, (map[dInt] || 0) + 1);
        }
      });
    } else if (raw && typeof raw === 'object') {
      Object.keys(raw).forEach((k) => {
        const dInt = parseInt(k, 10);
        const q = clampDayQty(raw[k]);
        if (dInt >= 1 && dInt <= 31 && q > 0) {
          map[dInt] = q;
        }
      });
    }
    return map;
  }

  function getLineInsertions(l) {
    const map = normalizeDaysMap(l && l.dias);
    return Object.values(map).reduce((acc, q) => acc + (Number(q) || 0), 0);
  }

  function getLineActiveDaysCount(l) {
    return Object.keys(normalizeDaysMap(l && l.dias)).length;
  }

  function clampItemDiscount(val) {
    const n = Number(val);
    if (!Number.isFinite(n) || n <= 0) return 0;
    if (n >= 100) return 100;
    return Math.round(n * 100) / 100;
  }

  function getLineNetUnit(l) {
    const unit = Math.max(0, Number(l && l.custoUnitario) || 0);
    const desc = clampItemDiscount(l && l.descontoItem);
    return Math.round(unit * (1 - desc / 100) * 100) / 100;
  }

  function fmtPct(val) {
    const n = clampItemDiscount(val);
    return n.toLocaleString('pt-BR', { minimumFractionDigits: 0, maximumFractionDigits: 2 }) + '%';
  }

  function calcLineSubtotal(l) {
    const tipo = l.tipoCobranca || 'insercao';
    const unit = Math.max(0, Number(l.custoUnitario) || 0);
    const desc = clampItemDiscount(l.descontoItem);
    let gross = 0;
    if (tipo === 'cpm') {
      const imp = Math.max(0, Number(l.impressoes) || 0);
      gross = (imp / 1000) * unit;
    } else if (tipo === 'pacote') {
      gross = unit;
    } else {
      gross = getLineInsertions(l) * unit;
    }
    return Math.round(gross * (1 - desc / 100) * 100) / 100;
  }

  function calcTotals(targetPi) {
    const p = targetPi || pi;
    let insercoes = 0;
    let impressoes = 0;
    let pacotes = 0;
    let bruto = 0;

    (p.linhas || []).forEach((l) => {
      const tipo = l.tipoCobranca || 'insercao';
      if (tipo === 'cpm') {
        impressoes += Math.max(0, Number(l.impressoes) || 0);
      } else if (tipo === 'pacote') {
        pacotes += 1;
      } else {
        insercoes += getLineInsertions(l);
      }
      bruto += calcLineSubtotal(l);
    });

    const descPct = Number(p.descontoPadrao) || 0;
    const descVal = bruto * (descPct / 100);
    const liquido = bruto - descVal;
    const parts = [];
    if (insercoes > 0) parts.push(`${insercoes} inser.`);
    if (impressoes > 0) parts.push(`${fmtInt(impressoes)} imp.`);
    if (pacotes > 0) parts.push(`${pacotes} pct.`);
    const volumeTexto = parts.length ? parts.join(' + ') : '0';

    return { insercoes, impressoes, pacotes, volumeTexto, bruto, descPct, descVal, liquido };
  }

  function syncDatesFromLines() {
    const maxD = daysInMonth(pi.ano, pi.mes);
    const isoDates = [];

    pi.linhas.forEach((l) => {
      const tipo = l.tipoCobranca || 'insercao';
      if (tipo === 'insercao') {
        const map = normalizeDaysMap(l.dias);
        const filtered = {};
        Object.keys(map).forEach((k) => {
          const d = Number(k);
          const q = clampDayQty(map[k]);
          if (d >= 1 && d <= maxD && q > 0) {
            filtered[d] = q;
            isoDates.push(`${pi.ano}-${pad2(pi.mes)}-${pad2(d)}`);
          }
        });
        l.dias = filtered;
      } else {
        if (l.dataInicio) isoDates.push(l.dataInicio);
        if (l.dataFim) isoDates.push(l.dataFim);
      }
    });

    if (isoDates.length > 0) {
      isoDates.sort();
      pi.inicio = isoDates[0];
      pi.termino = isoDates[isoDates.length - 1];
      $('edInicio').value = pi.inicio;
      $('edTermino').value = pi.termino;
    }
  }

  function processLogoFile(file, callback) {
    if (!file) return;
    const allowed = ['image/png', 'image/jpeg', 'image/svg+xml', 'image/webp'];
    if (!allowed.includes(file.type)) {
      toast('Use uma imagem PNG, JPG, SVG ou WebP.', 'error');
      return;
    }
    const reader = new FileReader();
    reader.onerror = () => toast('Erro ao ler imagem.', 'error');
    reader.onload = (ev) => {
      const dataUrl = ev.target.result;
      if (file.type === 'image/svg+xml') {
        callback(dataUrl);
        return;
      }
      const img = new Image();
      img.onerror = () => toast('Imagem inválida.', 'error');
      img.onload = () => {
        const maxW = 420;
        let w = img.naturalWidth || img.width;
        let h = img.naturalHeight || img.height;
        if (w > maxW) {
          h = Math.round((h * maxW) / w);
          w = maxW;
        }
        const canvas = document.createElement('canvas');
        canvas.width = w;
        canvas.height = h;
        const ctx = canvas.getContext('2d');
        ctx.clearRect(0, 0, w, h);
        ctx.drawImage(img, 0, 0, w, h);
        callback(canvas.toDataURL('image/png'));
      };
      img.src = dataUrl;
    };
    reader.readAsDataURL(file);
  }

  function renderSelects() {
    const sVei = $('edSelectVeiculo');
    sVei.innerHTML = '<option value="">— Selecione um veículo —</option>' +
      db.veiculos.map((v) => `<option value="${esc(v.id)}">${esc(v.nome)}</option>`).join('');
    sVei.value = pi.veiculo && pi.veiculo.id ? String(pi.veiculo.id) : '';

    const sCli = $('edSelectCliente');
    sCli.innerHTML = '<option value="">— Cliente avulso (#00) —</option>' +
      db.clientes.map((c) => `<option value="${esc(c.id)}">#${pad2(c.codigo)} — ${esc(c.nome)}</option>`).join('');
    sCli.value = pi.cliente && pi.cliente.id ? String(pi.cliente.id) : '';

    const sAg = $('edSelectAgencia');
    sAg.innerHTML = '<option value="">— Selecionar agência cadastrada —</option>' +
      db.agencias.map((a) => `<option value="${esc(a.id)}">${esc(a.razao)} (${a.descontoPadrao}%)</option>`).join('');
    sAg.value = pi.agencia && pi.agencia.id ? String(pi.agencia.id) : '';
  }

  function syncEditorLogoUI() {
    const hasLogo = Boolean(pi.veiculo && pi.veiculo.logoData);
    $('edLogoThumb').src = hasLogo ? pi.veiculo.logoData : '';
    $('edLogoThumb').classList.toggle('hidden', !hasLogo);
    $('edLogoEmpty').classList.toggle('hidden', hasLogo);
    if ($('btnEdRemoverLogo')) {
      $('btnEdRemoverLogo').classList.toggle('hidden', !hasLogo);
    }
    $('edLogoModo').value = (pi.veiculo && pi.veiculo.logoModo) || 'imagem';
  }

  function syncEditorModalidadeUI() {
    const isAg = pi.modalidade === 'AGENCIA';
    $('btnModDireto').classList.toggle('active', !isAg);
    $('btnModAgencia').classList.toggle('active', isAg);
    $('edBlocoAgencia').classList.toggle('hidden', !isAg);
    $('edMsgDireto').classList.toggle('hidden', isAg);
  }

  function syncEditorTipoPessoaUI() {
    const isPF = pi.cliente && pi.cliente.tipoPessoa === 'PF';
    $('btnEdPJ').classList.toggle('active', !isPF);
    $('btnEdPF').classList.toggle('active', isPF);
    $('lblEdCliNome').textContent = isPF ? 'Nome Completo' : 'Nome da Empresa';
    $('wrapEdCliRazao').classList.toggle('hidden', isPF);
    $('wrapEdCliCnpj').classList.toggle('hidden', isPF);
    $('wrapEdCliCpf').classList.toggle('hidden', !isPF);
    $('wrapEdCliNasc').classList.toggle('hidden', !isPF);
  }

  function populateEditor() {
    populateGruposDatalist();
    renderSelects();

    $('edVeiNome').value = pi.veiculo.nome || '';
    $('edVeiSigla').value = pi.veiculo.sigla || '';
    $('edVeiGrupo').value = pi.veiculo.grupo || '';
    if ($('edTipoFaturamento')) {
      const defInv = pi.tipoFaturamentoId || window.PORTAL_DEFAULT_INVOICING_TYPE_ID || '';
      $('edTipoFaturamento').value = defInv ? String(defInv) : ($('edTipoFaturamento').options[0]?.value || '');
      pi.tipoFaturamentoId = $('edTipoFaturamento').value ? Number($('edTipoFaturamento').value) : null;
      pi.tipoFaturamentoNome = $('edTipoFaturamento').options[$('edTipoFaturamento').selectedIndex]?.textContent || 'Normal';
    }
    $('edVeiEmpresa').value = pi.veiculo.empresa || '';
    $('edVeiEndereco').value = pi.veiculo.endereco || '';
    $('edVeiCep').value = pi.veiculo.cep || '';
    $('edVeiCidade').value = pi.veiculo.cidade || '';
    $('edVeiUf').value = pi.veiculo.uf || '';
    $('edVeiFone').value = pi.veiculo.fone || '';
    syncEditorLogoUI();

    $('edSequencial').value = pi.sequencial || 1;
    $('edManualNumero').checked = Boolean(pi.manualNumero);
    $('edNumero').value = pi.numero || '';
    $('edMes').value = String(pi.mes || 12);
    $('edAno').value = pi.ano || 2026;
    $('edEmissao').value = pi.emissao || '';
    $('edCampanha').value = pi.campanha || '';
    $('edProduto').value = pi.produto || '';
    $('edInicio').value = pi.inicio || '';
    $('edTermino').value = pi.termino || '';
    updatePiNumber();
    updatePdfButton();

    syncEditorModalidadeUI();
    $('edAgRazao').value = pi.agencia.razao || '';
    $('edAgCnpj').value = pi.agencia.cnpj || '';
    $('edAgFone').value = pi.agencia.fone || '';
    $('edAgEndereco').value = pi.agencia.endereco || '';
    $('edAgCep').value = pi.agencia.cep || '';
    $('edAgCidade').value = pi.agencia.cidade || '';
    $('edAgUf').value = pi.agencia.uf || '';

    syncEditorTipoPessoaUI();
    $('edCliNome').value = pi.cliente.nome || '';
    $('edCliRazao').value = pi.cliente.razao || '';
    $('edCliCnpj').value = pi.cliente.cnpj || '';
    $('edCliCpf').value = pi.cliente.cpf || '';
    $('edCliNasc').value = pi.cliente.dataNascimento || '';
    $('edCliEndereco').value = pi.cliente.endereco || '';
    $('edCliCep').value = pi.cliente.cep || '';
    $('edCliCidade').value = pi.cliente.cidade || '';
    $('edCliUf').value = pi.cliente.uf || '';
    $('edCliEmailNf').value = pi.cliente.emailNf || '';
    $('edCliEmailCob').value = pi.cliente.emailCob || '';

    $('edPrazo').value = pi.prazo || '';
    $('edVencimento').value = pi.vencimento || '';
    $('edDescontoPadrao').value = pi.descontoPadrao || 0;
    if ($('edExibirSomenteBruto')) $('edExibirSomenteBruto').checked = Boolean(pi.exibirSomenteBruto);
    $('edMidia').value = pi.midia || '';
    $('edContatoCliente').value = pi.contatoCliente || '';
    $('edObs').value = pi.observacoes || '';

    renderLinhas();
    renderPreview();
  }

  function updateLineSummaryBadge(idx) {
    const l = pi.linhas[idx];
    if (!l) return;
    const summaryEl = $('edLinhasContainer').querySelector(`[data-line-summary="${idx}"]`);
    const formulaEl = $('edLinhasContainer').querySelector(`[data-cpm-formula="${idx}"]`);
    const sub = calcLineSubtotal(l);
    const tipo = l.tipoCobranca || 'insercao';

    if (summaryEl) {
      if (tipo === 'cpm') {
        const imp = Math.max(0, Number(l.impressoes) || 0);
        summaryEl.innerHTML = `<strong>${fmtInt(imp)}</strong> imp. (${(imp / 1000).toLocaleString('pt-BR')} CPM) • <strong style="color:var(--success);">${fmtBRL(sub)}</strong>`;
      } else if (tipo === 'pacote') {
        summaryEl.innerHTML = `<strong>Valor Fechado</strong> • <strong style="color:var(--success);">${fmtBRL(sub)}</strong>`;
      } else {
        const ins = getLineInsertions(l);
        const dCnt = getLineActiveDaysCount(l);
        summaryEl.innerHTML = `<strong>${ins}</strong> inser. <span style="color:#64748b;font-weight:500;">(${dCnt} ${dCnt === 1 ? 'dia' : 'dias'})</span> • <strong style="color:var(--success);">${fmtBRL(sub)}</strong>`;
      }
    }

    if (formulaEl && tipo === 'cpm') {
      const imp = Math.max(0, Number(l.impressoes) || 0);
      const unit = Math.max(0, Number(l.custoUnitario) || 0);
      const desc = clampItemDiscount(l.descontoItem);
      const netUnit = getLineNetUnit(l);
      formulaEl.textContent = desc > 0
        ? `Cálculo CPM: ${fmtInt(imp)} impressões ÷ 1.000 × ${fmtBRL(unit)} (-${fmtPct(desc)} → ${fmtBRL(netUnit)}) = ${fmtBRL(sub)}`
        : `Cálculo CPM: ${fmtInt(imp)} impressões ÷ 1.000 × ${fmtBRL(unit)} = ${fmtBRL(sub)}`;
    }

    const tot = calcTotals();
    $('edTotalInsercoesBadge').textContent = `Total: ${tot.volumeTexto} (${fmtBRL(tot.liquido)})`;
  }

  function renderLinhas() {
    const container = $('edLinhasContainer');
    const maxD = daysInMonth(pi.ano, pi.mes);
    const apsDisponiveis = getAproveitamentosParaVeiculo(pi.veiculo);
    const subEl = $('edLinhasSubtitulo');
    if (subEl) {
      const vNome = pi.veiculo && pi.veiculo.nome ? pi.veiculo.nome : 'Veículo não selecionado';
      const vGrupo = pi.veiculo && pi.veiculo.grupo ? ` (${pi.veiculo.grupo})` : '';
      subEl.textContent = `Formatos disponíveis para: ${vNome}${vGrupo} — suporta Grade de Dias, Digital CPM e Valor Fechado`;
    }
    container.innerHTML = '';

    const ptEntries = getPriceEntriesParaVeiculo(pi.veiculo);
    const vehConversoes = getConversoesParaVeiculo(pi.veiculo);

    pi.linhas.forEach((l, idx) => {
      if (!l.tipoCobranca) l.tipoCobranca = 'insercao';
      const tipo = l.tipoCobranca;
      const total = calcLineSubtotal(l);

      let matchPt = null;
      if (l._ptEntryId) {
        matchPt = ptEntries.find((e) => String(e.id) === String(l._ptEntryId)) || null;
      }
      if (!matchPt && l._source !== 'cf' && l.aproveitamento) {
        matchPt = ptEntries.find((e) => e.label === l.aproveitamento || e.name === l.aproveitamento) || null;
      }
      const matchAp = !matchPt ? apsDisponiveis.find((a) => a.nome === l.aproveitamento) : null;
      const isCustom = Boolean(l.aproveitamento && !matchPt && !matchAp);

      const ptGroupsOrder = [
        ['avulso', 'Tabela de Preços — Mídia / Comercial Avulso'],
        ['patrocinio_programa', 'Tabela de Preços — Patrocínios de Programa'],
        ['patrocinio_quadro', 'Tabela de Preços — Quadros / Produtos / Blitz'],
        ['rede_especial', 'Tabela de Preços — Pacotes / Especiais'],
      ];

      let ptOptsHtml = '';
      ptGroupsOrder.forEach(([gType, gLabel]) => {
        const items = ptEntries.filter((e) => e.entry_type === gType);
        if (!items.length) return;
        const opts = items.map((e) => {
          const tag = e.tipoCobranca === 'cpm' ? '/CPM' : (e.tipoCobranca === 'pacote' ? ' fechado' : '');
          const sel = matchPt && String(matchPt.id) === String(e.id) ? 'selected' : '';
          return `<option value="pt:${e.id}" ${sel}>${esc(e.label)} (${fmtBRL(e.valor)}${tag})</option>`;
        }).join('');
        ptOptsHtml += `<optgroup label="${esc(gLabel)}">${opts}</optgroup>`;
      });

      const cfOptsInner = apsDisponiveis.map((a) => {
        const tag = a.tipoCobranca === 'cpm' ? '/CPM' : (a.tipoCobranca === 'pacote' ? ' fechado' : '');
        const sel = matchAp && matchAp.nome === a.nome ? 'selected' : '';
        return `<option value="cf:${esc(a.nome)}" ${sel}>${esc(a.nome)} (${fmtBRL(a.valor)}${tag})</option>`;
      }).join('');

      const apOpts = ptOptsHtml + (cfOptsInner ? `<optgroup label="Aproveitamentos Comerciais (Cadastro)">${cfOptsInner}</optgroup>` : '');

      const curMult = Number(l._fator) || 1;
      const curDur = String(l._duracao || '').trim();
      const matchesConvPreset = !curDur
        ? Math.abs(curMult - 1) < 0.001
        : vehConversoes.some((c) => String(c.duration_label) === curDur && Math.abs(Number(c.multiplier) - curMult) < 0.001);
      const isCustomConv = curDur === 'custom' || !matchesConvPreset;

      const convOpts = `<option value="1|" ${!curDur && !isCustomConv ? 'selected' : ''}>Padrão (1,00x)</option>` +
        vehConversoes.map((c) => {
          const val = `${c.multiplier}|${c.duration_label}`;
          const sel = !isCustomConv && curDur === String(c.duration_label) ? 'selected' : '';
          return `<option value="${esc(val)}" ${sel}>${esc(c.duration_label)} (${fmtFator(c.multiplier)}x)</option>`;
        }).join('') +
        `<option value="custom" ${isCustomConv ? 'selected' : ''}>Outro fator...</option>`;

      const baseRefPrice = Number(l._baseTablePrice ?? l.custoUnitario) || 0;
      const convHintText = Math.abs(curMult - 1) > 0.0001
        ? `Base: ${fmtBRL(baseRefPrice)} × ${fmtFator(curMult)} = ${fmtBRL(l.custoUnitario)}`
        : '';

      const priceLabel = tipo === 'cpm'
        ? 'Valor Tabela CPM (R$ / 1.000)'
        : (tipo === 'pacote' ? 'Valor Tabela Fechado (R$)' : 'Valor Tabela (R$)');
      const netPriceLabel = tipo === 'cpm'
        ? 'CPM c/ Desconto (R$)'
        : (tipo === 'pacote' ? 'Valor Fechado c/ Desc. (R$)' : 'Valor c/ Desconto (R$)');
      const itemDesc = clampItemDiscount(l.descontoItem);
      const netUnit = getLineNetUnit(l);
      const discSaveUnit = Math.max(0, (Number(l.custoUnitario) || 0) - netUnit);
      const discHintText = itemDesc > 0
        ? `Desconto de ${fmtBRL(discSaveUnit)} por ${tipo === 'cpm' ? 'CPM' : (tipo === 'pacote' ? 'pacote' : 'inserção')}`
        : '';

      let bottomSection = '';
      if (tipo === 'cpm') {
        const imp = Math.max(0, Number(l.impressoes) || 0);
        const unit = Number(l.custoUnitario) || 0;
        bottomSection = `
          <div class="cpm-period-box">
            <div class="grid grid-4">
              <div class="field">
                <label>Período — Data Início</label>
                <input data-lf="${idx}:dataInicio" type="date" value="${esc(l.dataInicio || '')}" />
              </div>
              <div class="field">
                <label>Período — Data Término</label>
                <input data-lf="${idx}:dataFim" type="date" value="${esc(l.dataFim || '')}" />
              </div>
              <div class="field span-2">
                <label>Impressões Contratadas (Ex: 100000 = 100 mil)</label>
                <input data-lf="${idx}:impressoes" type="number" min="0" step="1000" value="${imp}" placeholder="100000" />
              </div>
            </div>
            <div class="cpm-formula" data-cpm-formula="${idx}">
              Cálculo CPM: ${fmtInt(imp)} impressões ÷ 1.000 × ${fmtBRL(unit)} = ${fmtBRL(total)}
            </div>
          </div>
        `;
      } else if (tipo === 'pacote') {
        bottomSection = `
          <div class="cpm-period-box">
            <div class="grid grid-2">
              <div class="field">
                <label>Período — Data Início</label>
                <input data-lf="${idx}:dataInicio" type="date" value="${esc(l.dataInicio || '')}" />
              </div>
              <div class="field">
                <label>Período — Data Término</label>
                <input data-lf="${idx}:dataFim" type="date" value="${esc(l.dataFim || '')}" />
              </div>
            </div>
          </div>
        `;
      } else {
        const daysMap = normalizeDaysMap(l.dias);
        l.dias = daysMap;
        const batchQty = clampDayQty(l._batchQty || 1) || 1;
        l._batchQty = batchQty;

        let daysHtml = '';
        for (let d = 1; d <= 31; d++) {
          const valid = d <= maxD;
          const dow = valid ? dayOfWeek(pi.ano, pi.mes, d) : -1;
          const wknd = dow === 0 || dow === 6;
          const dayQty = valid ? (daysMap[d] || 0) : 0;
          const marked = dayQty > 0;
          daysHtml += `
            <div class="day-cell ${marked ? 'marked' : ''} ${wknd ? 'wknd' : ''} ${!valid ? 'is-disabled' : ''}" data-day-cell="${idx}:${d}">
              <button type="button" class="day-cell-head" data-day="${idx}:${d}" ${!valid ? 'disabled' : ''} title="${valid ? 'Clique para marcar/desmarcar com ' + batchQty + ' inserção(ões)' : ''}">
                <span class="d-dow">${valid ? DOW_SHORT[dow] : '-'}</span>
                <span class="d-num">${d}</span>
              </button>
              <input
                type="text"
                inputmode="numeric"
                maxlength="2"
                class="day-qty-input"
                data-day-qty="${idx}:${d}"
                value="${marked ? dayQty : ''}"
                placeholder="–"
                aria-label="Inserções no dia ${d}"
                ${!valid ? 'disabled' : ''}
              />
            </div>
          `;
        }

        const activeDaysCount = Object.keys(daysMap).length;
        const totalInsLine = getLineInsertions(l);
        bottomSection = `
          <div class="cal-batch-bar">
            <div class="cal-batch-qty-wrap">
              <label for="batchQty_${idx}">Qtd/dia (1–99):</label>
              <input id="batchQty_${idx}" type="text" inputmode="numeric" maxlength="2" class="cal-batch-qty-input" data-batch-qty="${idx}" value="${batchQty}" />
            </div>
            <div class="cal-batch-actions">
              <button type="button" class="cal-batch-btn" data-day-batch="${idx}:all">Todos os dias</button>
              <button type="button" class="cal-batch-btn" data-day-batch="${idx}:weekdays">Seg–Sex</button>
              <button type="button" class="cal-batch-btn" data-day-batch="${idx}:weekend">Fim de semana</button>
              <button type="button" class="cal-batch-btn is-clear" data-day-batch="${idx}:clear">Limpar</button>
            </div>
            <span class="cal-batch-meta" data-line-days-meta="${idx}">Dias: <strong>${activeDaysCount}</strong> &bull; Qtd: <strong>${totalInsLine}</strong></span>
          </div>
          <div class="cal-editor-grid">${daysHtml}</div>
        `;
      }

      const lineInsCount = getLineInsertions(l);
      const lineDaysCount = getLineActiveDaysCount(l);
      const summaryHtml = tipo === 'cpm'
        ? `<strong>${fmtInt(l.impressoes)}</strong> imp. (${((Number(l.impressoes) || 0) / 1000).toLocaleString('pt-BR')} CPM) • <strong style="color:var(--success);">${fmtBRL(total)}</strong>`
        : (tipo === 'pacote'
          ? `<strong>Valor Fechado</strong> • <strong style="color:var(--success);">${fmtBRL(total)}</strong>`
          : `<strong>${lineInsCount}</strong> inser. <span style="color:#64748b;font-weight:500;">(${lineDaysCount} ${lineDaysCount === 1 ? 'dia' : 'dias'})</span> • <strong style="color:var(--success);">${fmtBRL(total)}</strong>`);

      const isCollapsed = Boolean(l._collapsed);
      const nomeResumo = (l.peca || l.aproveitamento || '').trim();
      const tituloExtra = nomeResumo ? ` <span style="font-weight:500;color:#475569;">— ${esc(nomeResumo)}</span>` : '';

      const card = document.createElement('div');
      card.className = 'linha-card' + (isCollapsed ? ' is-collapsed' : '');
      card.innerHTML = `
        <div class="linha-top" data-toggle-peca-header="${idx}" style="cursor:pointer;user-select:none;${isCollapsed ? 'margin-bottom:0;' : ''}">
          <div style="display:flex;align-items:center;gap:8px;min-width:0;overflow:hidden;">
            <span style="display:inline-flex;align-items:center;justify-content:center;width:20px;height:20px;border-radius:6px;background:#f1f5f9;color:#334155;font-size:11px;flex-shrink:0;">${isCollapsed ? '▸' : '▾'}</span>
            <strong style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">Peça #${idx + 1}${tituloExtra}</strong>
          </div>
          <div style="display:flex;align-items:center;gap:8px;flex-shrink:0;">
            <span data-line-summary="${idx}">${summaryHtml}</span>
            <button type="button" class="btn btn-sm btn-outline" data-toggle-peca="${idx}">${isCollapsed ? 'Expandir' : 'Recolher'}</button>
            ${pi.linhas.length > 1 ? `<button type="button" class="btn btn-sm btn-danger" data-rm-linha="${idx}">Remover</button>` : ''}
          </div>
        </div>
        <div class="peca-collapse-body${isCollapsed ? ' hidden' : ''}">
                    <div class="grid grid-3">
            <div class="field"><label>Peça</label><input data-lf="${idx}:peca" type="text" value="${esc(l.peca)}" placeholder="Ex: Banner Campanha, Institucional" /></div>
            <div class="field">
              <label>Tabela de Preços / Aproveitamento</label>
              <select data-ap-sel="${idx}">
                <option value="">— Selecione —</option>
                ${apOpts}
                <option value="__custom__" ${isCustom ? 'selected' : ''}>Personalizado (preencher manualmente)...</option>
              </select>
              <input data-lf="${idx}:aproveitamento" data-ap-custom="${idx}" type="text" value="${esc(l.aproveitamento)}" placeholder="Digite o aproveitamento manualmente" class="${isCustom ? '' : 'hidden'}" style="margin-top:4px;" />
            </div>
            <div class="field">
              <label>Modelo de Cobrança</label>
              <select data-tipo-sel="${idx}">
                <option value="insercao" ${tipo === 'insercao' ? 'selected' : ''}>Inserção (Grade de Dias)</option>
                <option value="cpm" ${tipo === 'cpm' ? 'selected' : ''}>CPM — Digital (1.000 impressões)</option>
                <option value="pacote" ${tipo === 'pacote' ? 'selected' : ''}>Valor Fechado (Período)</option>
              </select>
            </div>
          </div>
          <div class="grid grid-3" style="margin-top:8px;">
            <div class="field"><label>Material</label><input data-lf="${idx}:material" type="text" value="${esc(l.material)}" /></div>
            <div class="field"><label>Colocação</label><input data-lf="${idx}:colocacao" type="text" value="${esc(l.colocacao)}" /></div>
            <div class="field">
              <label>Tempo / Secundagem</label>
              <select data-conv-sel="${idx}">
                ${convOpts}
              </select>
              ${isCustomConv ? `<input type="number" step="0.01" min="0.01" data-conv-custom="${idx}" value="${curMult}" placeholder="Ex: 0.40" style="margin-top:4px;" />` : ''}
            </div>
          </div>
          <div class="grid grid-3" style="margin-top:8px;">
            <div class="field">
              <label>${priceLabel}</label>
              <input data-lf="${idx}:custoUnitario" type="number" min="0" step="0.01" value="${l.custoUnitario}" />
              <div data-conv-hint="${idx}" style="font-size:11px;font-weight:700;color:#1d4ed8;margin-top:2px;min-height:14px;">${esc(convHintText)}</div>
            </div>
            <div class="field">
              <label>Desconto (%)</label>
              <input data-lf="${idx}:descontoItem" type="number" min="0" max="100" step="0.01" value="${itemDesc}" placeholder="0" />
            </div>
            <div class="field">
              <label>${netPriceLabel}</label>
              <input data-net-unit="${idx}" type="number" min="0" step="0.01" value="${netUnit.toFixed(2)}" style="font-weight:700;color:#0f766e;" />
              <div data-disc-hint="${idx}" style="font-size:11px;font-weight:600;color:#0f766e;margin-top:2px;min-height:14px;">${esc(discHintText)}</div>
            </div>
          </div>
          ${bottomSection}
        </div>
      `;
      container.appendChild(card);
    });

    const tot = calcTotals();
    $('edTotalInsercoesBadge').textContent = `Total: ${tot.volumeTexto} (${fmtBRL(tot.liquido)})`;
  }

  function renderPreview() {
    const sheet = $('piSheet');
    const maxD = daysInMonth(pi.ano, pi.mes);
    const mesNome = MESES[(pi.mes || 1) - 1] || '';
    const periodo = `${pad2(pi.mes)}-${pi.ano}`;
    const tot = calcTotals();
    const isPF = pi.cliente.tipoPessoa === 'PF';
    const isAg = pi.modalidade === 'AGENCIA';

    let thNums = '';
    let thDows = '';
    for (let d = 1; d <= 31; d++) {
      const valid = d <= maxD;
      const dow = valid ? dayOfWeek(pi.ano, pi.mes, d) : -1;
      const wknd = dow === 0 || dow === 6;
      const cls = !valid ? 'pi-inv' : wknd ? 'pi-wknd' : '';
      thNums += `<th class="pi-day-col fb ${cls}">${d}</th>`;
      thDows += `<th class="pi-day-col ${cls}" style="color:#475569;">${valid ? DOW[dow] : ''}</th>`;
    }

    const lineRows = [];
    const lineMeta = [];
    pi.linhas.forEach((l, idx) => {
      const tipo = l.tipoCobranca || 'insercao';
      const sub = calcLineSubtotal(l);
      const unit = Math.max(0, Number(l.custoUnitario) || 0);
      const itemDesc = clampItemDiscount(l.descontoItem);
      const netUnit = getLineNetUnit(l);
      const descStr = fmtPct(itemDesc);
      lineMeta.push({
        peca: String(l.peca || ''),
        aprov: String(l.aproveitamento || ''),
        mat: String(l.material || ''),
        col: String(l.colocacao || '')
      });

      if (tipo === 'cpm') {
        const imp = Math.max(0, Number(l.impressoes) || 0);
        const dIni = fmtDateBR(l.dataInicio || pi.inicio);
        const dFim = fmtDateBR(l.dataFim || pi.termino);
        const pStr = dIni && dFim ? `${dIni} a ${dFim}` : (dIni || dFim || 'A definir');
        lineRows.push(`
          <tr>
            <td class="fb">${esc(l.peca)}</td>
            <td class="tc">${esc(l.aproveitamento)}</td>
            <td class="tc">${esc(l.material)}</td>
            <td class="tc">${esc(l.colocacao)}</td>
            <td colspan="31" class="pi-period-bar">PERÍODO: ${esc(pStr)} &nbsp;&bull;&nbsp; CPM (${fmtInt(imp)} impressões)</td>
            <td class="tc fb">${fmtInt(imp)}<div style="font-size:6.2px; font-weight:400; color:#475569;">imp.</div></td>
            <td class="tr nw">${fmtBRL(unit)}<div style="font-size:6.2px; color:#475569;">CPM</div></td>
            <td class="tc nw">${descStr}</td>
            <td class="tr nw">${fmtBRL(netUnit)}</td>
            <td class="tr fb nw">${fmtBRL(sub)}</td>
          </tr>
        `);
      } else if (tipo === 'pacote') {
        const dIni = fmtDateBR(l.dataInicio || pi.inicio);
        const dFim = fmtDateBR(l.dataFim || pi.termino);
        const pStr = dIni && dFim ? `${dIni} a ${dFim}` : (dIni || dFim || 'A definir');
        lineRows.push(`
          <tr>
            <td class="fb">${esc(l.peca)}</td>
            <td class="tc">${esc(l.aproveitamento)}</td>
            <td class="tc">${esc(l.material)}</td>
            <td class="tc">${esc(l.colocacao)}</td>
            <td colspan="31" class="pi-period-bar">PERÍODO: ${esc(pStr)} &nbsp;&bull;&nbsp; VALOR FECHADO / PACOTE</td>
            <td class="tc fb">1<div style="font-size:6.2px; font-weight:400; color:#475569;">pct.</div></td>
            <td class="tr nw">${fmtBRL(unit)}<div style="font-size:6.2px; color:#475569;">fechado</div></td>
            <td class="tc nw">${descStr}</td>
            <td class="tr nw">${fmtBRL(netUnit)}</td>
            <td class="tr fb nw">${fmtBRL(sub)}</td>
          </tr>
        `);
      } else {
        const daysMap = normalizeDaysMap(l.dias);
        const qtd = getLineInsertions(l);
        let dCells = '';
        for (let d = 1; d <= 31; d++) {
          const valid = d <= maxD;
          const dow = valid ? dayOfWeek(pi.ano, pi.mes, d) : -1;
          const wknd = dow === 0 || dow === 6;
          const dayQty = valid ? (daysMap[d] || 0) : 0;
          const cls = !valid ? 'pi-inv' : `pi-day-click ${wknd ? 'pi-wknd' : ''}`;
          dCells += `<td class="pi-day-col fb ${cls}" ${valid ? `data-pday="${idx}:${d}"` : ''}>${dayQty > 0 ? dayQty : ''}</td>`;
        }
        lineRows.push(`
          <tr>
            <td class="fb">${esc(l.peca)}</td>
            <td class="tc">${esc(l.aproveitamento)}</td>
            <td class="tc">${esc(l.material)}</td>
            <td class="tc">${esc(l.colocacao)}</td>
            ${dCells}
            <td class="tc fb">${qtd}</td>
            <td class="tr nw">${fmtBRL(unit)}</td>
            <td class="tc nw">${descStr}</td>
            <td class="tr nw">${fmtBRL(netUnit)}</td>
            <td class="tr fb nw">${fmtBRL(sub)}</td>
          </tr>
        `);
      }
    });

    const emptyCount = Math.max(0, 2 - pi.linhas.length);
    for (let r = 0; r < emptyCount; r++) {
      let eCells = '';
      for (let d = 1; d <= 31; d++) {
        const valid = d <= maxD;
        const dow = valid ? dayOfWeek(pi.ano, pi.mes, d) : -1;
        eCells += `<td class="pi-day-col ${!valid ? 'pi-inv' : (dow === 0 || dow === 6) ? 'pi-wknd' : ''}">&nbsp;</td>`;
      }
      lineRows.push(`<tr><td>&nbsp;</td><td></td><td></td><td></td>${eCells}<td></td><td></td><td></td><td></td><td></td></tr>`);
      lineMeta.push({ peca: '', aprov: '', mat: '', col: '' });
    }

    const logoData = pi.veiculo.logoData || '';
    const logoModo = pi.veiculo.logoModo || 'imagem';
    let logoHtml = '';
    let logoSmallHtml = '';
    if (logoData && logoModo === 'imagem') {
      logoHtml = `<div class="pi-logo-img-wrap"><img src="${logoData}" alt="${esc(pi.veiculo.nome)}" class="pi-logo-img" /></div>`;
      logoSmallHtml = `<div class="pi-logo-img-wrap" style="min-width:56px; max-width:84px;"><img src="${logoData}" alt="${esc(pi.veiculo.nome)}" class="pi-logo-img" style="max-height:28px; max-width:80px;" /></div>`;
    } else if (logoData && logoModo === 'imagem_texto') {
      logoHtml = `<div class="pi-logo-img-wrap"><img src="${logoData}" alt="${esc(pi.veiculo.nome)}" class="pi-logo-img" style="max-height:30px;" /><div class="pi-logo-caption">${esc(pi.veiculo.sigla)}</div></div>`;
      logoSmallHtml = `<div class="pi-logo-img-wrap" style="min-width:56px; max-width:84px;"><img src="${logoData}" alt="${esc(pi.veiculo.nome)}" class="pi-logo-img" style="max-height:24px; max-width:78px;" /></div>`;
    } else {
      logoHtml = `<div class="pi-logo-box"><div class="pi-logo-main">${esc(pi.veiculo.sigla || 'REDE PAMPA')}</div><div class="pi-logo-sub">REDE PAMPA</div></div>`;
      logoSmallHtml = `<div class="pi-logo-box" style="padding:4px 7px; min-width:58px;"><div class="pi-logo-main" style="font-size:11px;">${esc(pi.veiculo.sigla || 'REDE PAMPA')}</div></div>`;
    }

    const veiLoc = formatLoc(pi.veiculo, true);
    const cliLoc = formatLoc(pi.cliente, false);
    const agLoc = formatLoc(pi.agencia, false);

    const campanhaTxt = String(pi.campanha || '').trim();
      const hasCampanha = campanhaTxt !== '' && campanhaTxt !== '-';
      const produtoTxt = String(pi.produto || '').trim();
      const hasProduto = produtoTxt !== '' && produtoTxt !== '-';

      const cliLines = isPF
        ? [
            ['Nome Completo:', `<span class="fb">${esc(pi.cliente.nome)}</span>`, false],
            ['CPF / Nasc.:', `<span class="fb">${esc(pi.cliente.cpf)}</span> <span style="margin-left:6px; font-weight:700; color:#475569;">NASC.:</span> <span class="fb">${fmtDateBR(pi.cliente.dataNascimento) || '-'}</span>`, false],
            ['Endereço:', esc(pi.cliente.endereco), false],
            ['CEP / Munic / UF:', esc(cliLoc), false],
            [hasProduto ? 'Produto:' : '', hasProduto ? `<span class="fb">${esc(produtoTxt)}</span>` : '', false],
            ['Local Cobrança:', esc(pi.cliente.emailCob), true]
          ]
        : [
            ['Nome Empresa:', `<span class="fb">${esc(pi.cliente.nome)}</span>`, false],
            ['Razão Social:', esc(pi.cliente.razao), false],
            ['Endereço:', esc(pi.cliente.endereco), false],
            ['CEP / Munic / UF:', esc(cliLoc), false],
            [
              hasProduto ? 'CNPJ / Produto:' : 'CNPJ:',
              `<span class="fb">${esc(pi.cliente.cnpj)}</span>${hasProduto ? ` <span style="margin-left:6px; font-weight:700; color:#475569;">PRODUTO:</span> <span class="fb">${esc(produtoTxt)}</span>` : ''}`,
              false
            ],
            ['Local Cobrança:', esc(pi.cliente.emailCob), true]
          ];

    const headLeftHtml = `
      <div class="pi-head-flex">
        ${logoHtml}
        <div style="font-size:7.9px; line-height:1.22;">
          <div style="font-weight:800; font-size:9.5px; text-transform:uppercase;">${esc(pi.veiculo.empresa)}</div>
          <div>${esc(pi.veiculo.endereco)}</div>
          <div>${esc(veiLoc)}${veiLoc && pi.veiculo.fone ? ' &nbsp;•&nbsp; ' : ''}${pi.veiculo.fone ? 'Fone: ' + esc(pi.veiculo.fone) : ''}</div>
          <div style="font-weight:700; margin-top:1px; text-transform:uppercase;">VEÍCULO: ${esc(pi.veiculo.nome)}</div>
        </div>
      </div>
    `;

    const headCenterHtml = `
        <div style="font-size:13.5px; font-weight:900; letter-spacing:0.3px;">PEDIDO DE INSERÇÃO</div>
        ${hasCampanha ? `<div style="font-size:8.5px; margin-top:2px;"><span style="font-weight:700; color:#475569;">${isAg ? 'AGÊNCIA' : 'DIRETO'}</span> / Campanha: <strong>${esc(campanhaTxt)}</strong></div>` : ''}
      `;

    const headRightHtml = `
      <div style="font-size:8px; font-weight:700; color:#475569;">Nº DO PI</div>
      <div style="font-size:14.5px; font-weight:900;">${esc(pi.numero)}</div>
      <div style="font-size:7.8px; color:#475569; margin-top:1px;">Período: <strong>${periodo}</strong> &bull; <strong>__PAGE_LABEL__</strong></div>
    `;

    let topTableHtml = '';
    if (isAg) {
      topTableHtml = `
        <table class="pi-top-table">
          <colgroup>
            <col style="width:11%;" /><col style="width:33%;" /><col style="width:11%;" /><col style="width:23%;" /><col style="width:9%;" /><col style="width:13%;" />
          </colgroup>
          <tbody>
            <tr>
              <td colspan="2" class="pi-top-head-left">${headLeftHtml}</td>
              <td colspan="2" class="pi-top-head-center">${headCenterHtml}</td>
              <td colspan="2" class="pi-top-head-right">${headRightHtml}</td>
            </tr>
            <tr>
              <td class="pi-label">${cliLines[0][0]}</td><td>${cliLines[0][1]}</td>
              <td colspan="2" class="pi-label tc" style="background:#e2e8f0;">Dados da Agência</td>
              <td class="pi-label">Período:</td><td class="tc fb">${periodo}</td>
            </tr>
            <tr>
              <td class="pi-label">${cliLines[1][0]}</td><td>${cliLines[1][1]}</td>
              <td class="pi-label">Razão Social:</td><td class="fb">${esc(pi.agencia.razao)}</td>
              <td class="pi-label">Data Emissão:</td><td class="tc">${fmtDateBR(pi.emissao)}</td>
            </tr>
            <tr>
              <td class="pi-label">${cliLines[2][0]}</td><td>${cliLines[2][1]}</td>
              <td class="pi-label">Endereço:</td><td>${esc(pi.agencia.endereco)}</td>
              <td class="pi-label">Início:</td><td class="tc fb">${fmtDateBR(pi.inicio)}</td>
            </tr>
            <tr>
              <td class="pi-label">${cliLines[3][0]}</td><td>${cliLines[3][1]}</td>
              <td class="pi-label">CEP / Munic / UF:</td><td>${esc(agLoc)}</td>
              <td class="pi-label">Término:</td><td class="tc fb">${fmtDateBR(pi.termino)}</td>
            </tr>
            <tr>
              <td class="pi-label">${cliLines[4][0]}</td><td>${cliLines[4][1]}</td>
              <td class="pi-label">CNPJ:</td><td>${esc(pi.agencia.cnpj)}</td>
              <td rowspan="2" class="pi-label">Local NF/F:</td>
              <td rowspan="2" class="pi-email-cell">${esc(pi.cliente.emailNf)}</td>
            </tr>
            <tr>
              <td class="pi-label">${cliLines[5][0]}</td><td class="pi-email-cell">${cliLines[5][1]}</td>
              <td class="pi-label">Fone:</td><td>${esc(pi.agencia.fone)}</td>
            </tr>
          </tbody>
        </table>
      `;
    } else {
      topTableHtml = `
        <table class="pi-top-table">
          <colgroup>
            <col style="width:12%;" /><col style="width:32%;" /><col style="width:34%;" /><col style="width:9%;" /><col style="width:13%;" />
          </colgroup>
          <tbody>
            <tr>
              <td colspan="2" class="pi-top-head-left">${headLeftHtml}</td>
              <td class="pi-top-head-center">${headCenterHtml}</td>
              <td colspan="2" class="pi-top-head-right">${headRightHtml}</td>
            </tr>
            <tr><td class="pi-label">${cliLines[0][0]}</td><td colspan="2">${cliLines[0][1]}</td><td class="pi-label">Período:</td><td class="tc fb">${periodo}</td></tr>
            <tr><td class="pi-label">${cliLines[1][0]}</td><td colspan="2">${cliLines[1][1]}</td><td class="pi-label">Data Emissão:</td><td class="tc">${fmtDateBR(pi.emissao)}</td></tr>
            <tr><td class="pi-label">${cliLines[2][0]}</td><td colspan="2">${cliLines[2][1]}</td><td class="pi-label">Início:</td><td class="tc fb">${fmtDateBR(pi.inicio)}</td></tr>
            <tr><td class="pi-label">${cliLines[3][0]}</td><td colspan="2">${cliLines[3][1]}</td><td class="pi-label">Término:</td><td class="tc fb">${fmtDateBR(pi.termino)}</td></tr>
            ${isPF && !hasProduto
                ? `<tr><td class="pi-label">${cliLines[5][0]}</td><td colspan="2" class="pi-email-cell">${cliLines[5][1]}</td><td class="pi-label">Local NF/F:</td><td class="pi-email-cell">${esc(pi.cliente.emailNf)}</td></tr>`
                : `<tr><td class="pi-label">${cliLines[4][0]}</td><td colspan="2">${cliLines[4][1]}</td><td rowspan="2" class="pi-label">Local NF/F:</td><td rowspan="2" class="pi-email-cell">${esc(pi.cliente.emailNf)}</td></tr>
              <tr><td class="pi-label">${cliLines[5][0]}</td><td colspan="2" class="pi-email-cell">${cliLines[5][1]}</td></tr>`
              }
          </tbody>
        </table>
      `;
    }

    const contHeaderHtml = `
      <table class="pi-top-table pi-cont-table">
        <tbody>
          <tr>
            <td style="width:38%;" class="pi-top-head-left">
              <div class="pi-head-flex" style="gap:8px;">
                ${logoSmallHtml}
                <div style="font-size:7.8px; line-height:1.2;">
                  <div style="font-weight:800; text-transform:uppercase;">${esc(pi.veiculo.nome)}</div>
                  <div>Cliente: <strong>${esc(pi.cliente.nome)}</strong></div>
                  ${isAg && pi.agencia.razao ? `<div>Agência: <strong>${esc(pi.agencia.razao)}</strong></div>` : ''}
                </div>
              </div>
            </td>
            <td style="width:38%;" class="pi-top-head-center">
              <div style="font-size:11px; font-weight:900; letter-spacing:0.3px;">PEDIDO DE INSERÇÃO &mdash; CONTINUAÇÃO</div>
              <div style="font-size:7.8px; margin-top:1px;">${hasCampanha ? `<span style="font-weight:700; color:#475569;">${isAg ? 'AGÊNCIA' : 'DIRETO'}</span> / Campanha: <strong>${esc(campanhaTxt)}</strong> &bull; ` : ''}Período: <strong>${periodo}</strong></div>
            </td>
            <td style="width:24%;" class="pi-top-head-right">
              <div style="font-size:7.5px; font-weight:700; color:#475569;">Nº DO PI</div>
              <div style="font-size:12.5px; font-weight:900;">${esc(pi.numero)}</div>
              <div style="font-size:7.6px; font-weight:700; color:#334155;">__PAGE_LABEL__</div>
            </td>
          </tr>
        </tbody>
      </table>
    `;

    const theadHtml = `
      <thead>
        <tr style="background:#e2e8f0;">
          <th rowspan="2" style="width:10.5%; text-align:left;">PEÇA</th>
          <th rowspan="2" style="width:10.0%; font-size:6.5px; line-height:1.1;">APROVEITAMENTO<br/>COMERCIAL</th>
          <th rowspan="2" style="width:4.0%; font-size:6.5px;">MAT.</th>
          <th rowspan="2" style="width:5.0%; font-size:6.5px;">COLOCAÇÃO</th>
          <th colspan="31" style="background:#0f172a; color:#fff; font-size:8.4px; letter-spacing:0.6px; padding:2.5px;">${mesNome} / ${pi.ano}</th>
          <th rowspan="2" style="width:4.5%; font-size:6.4px;">QTD /<br/>IMP.</th>
          <th rowspan="2" style="width:6.8%; text-align:right; font-size:6.4px;">VLR.<br/>TABELA</th>
          <th rowspan="2" style="width:4.4%; font-size:6.4px;">DESC.<br/>(%)</th>
          <th rowspan="2" style="width:7.2%; text-align:right; font-size:6.4px;">VLR. C/<br/>DESC.</th>
          <th rowspan="2" style="width:7.92%; text-align:right; font-size:6.4px;">CUSTO<br/>TOTAL</th>
        </tr>
        <tr style="background:#f8fafc;">${thNums}</tr>
        <tr style="background:#f8fafc;">
          <th colspan="4" style="text-align:right; font-size:7px; color:#64748b; padding-right:4px;">Dia da Semana &rarr;</th>
          ${thDows}
          <th colspan="5"></th>
        </tr>
      </thead>
    `;

    const tfootFinalHtml = `
      <tfoot>
        <tr style="background:#e2e8f0; font-weight:800;">
          <td colspan="35" style="text-align:right; padding-right:8px; font-size:8.2px;">TOTAL CONTRATADO &rarr;</td>
          <td class="tc" style="font-size:7.6px; background:#dbeafe;">${esc(tot.volumeTexto)}</td>
          <td colspan="3" style="text-align:right; font-size:7.6px; color:#475569; padding-right:4px;">SUBTOTAL:</td>
          <td class="tr nw" style="font-size:9px; background:#dbeafe;">${fmtBRL(tot.bruto)}</td>
        </tr>
      </tfoot>
    `;

    const tfootContHtml = `
      <tfoot>
        <tr style="background:#f8fafc;">
          <td colspan="40" style="text-align:right; font-size:7.6px; color:#475569; font-style:italic; padding:3px 6px;">Continua na próxima página...</td>
        </tr>
      </tfoot>
    `;

    const footerBlockHtml = `
      <div class="pi-footer-grid">
        <div class="pi-footer-left">
          <table class="pi-table" style="margin:0; height:100%;">
            <tbody>
              <tr>
                <td class="pi-label" style="width:26%;">Prazo Pagamento:</td>
                <td class="fb" style="width:24%;">${esc(pi.prazo)}</td>
                <td class="pi-label" style="width:20%;">Vencimento:</td>
                <td class="fb" style="width:30%;">${fmtDateBR(pi.vencimento)}</td>
              </tr>
              <tr>
                <td class="pi-label" style="vertical-align:top;">Observações:</td>
                <td colspan="3" style="height:30px; vertical-align:top; white-space:pre-line;">${esc(pi.observacoes || '—')}</td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="pi-footer-right">
          <table class="pi-table" style="margin:0; height:100%;">
            <tbody>
              <tr><td class="pi-label" style="width:58%;">Volume Contratado</td><td class="tr fb">${esc(tot.volumeTexto)}</td></tr>
              ${pi.exibirSomenteBruto
                ? `<tr style="background:#0f172a; color:#fff;"><td style="font-weight:800; font-size:8.8px;">VALOR TOTAL</td><td class="tr" style="font-weight:800; font-size:8.8px;">${fmtBRL(tot.bruto)}</td></tr>`
                : `<tr><td class="pi-label">Total Bruto</td><td class="tr fb">${fmtBRL(tot.bruto)}</td></tr>
                   <tr><td class="pi-label">Desconto Padrão (${tot.descPct}%)</td><td class="tr">${tot.descVal > 0 ? '- ' + fmtBRL(tot.descVal) : 'R$ 0,00'}</td></tr>
                   <tr style="background:#0f172a; color:#fff;"><td style="font-weight:800; font-size:8.8px;">TOTAL LÍQUIDO</td><td class="tr" style="font-weight:800; font-size:8.8px;">${fmtBRL(tot.liquido)}</td></tr>`}
            </tbody>
          </table>
        </div>
      </div>

      <div class="pi-signatures">
        <div><div class="pi-sig-line">Mídia / Vendedor</div><div class="pi-sig-name">${esc(pi.midia)}</div></div>
        <div><div class="pi-sig-line">Veículo</div><div class="pi-sig-name">${esc(pi.veiculo.nome)}</div></div>
        <div><div class="pi-sig-line">Cliente / Aprovação</div><div class="pi-sig-name">${esc(pi.contatoCliente)}</div></div>
      </div>
    `;

    // Medição real no DOM (unscaled via offsetHeight) para paginar com precisão em folhas A4 paisagem
    sheet.innerHTML = `
      <div class="pi-page pi-measure-page">
        <div class="pi-m-head">${topTableHtml}</div>
        <div class="pi-m-cont">${contHeaderHtml}</div>
        <table class="pi-table pi-m-table">${theadHtml}<tbody>${lineRows.join('')}</tbody>${tfootFinalHtml}</table>
        <div class="pi-m-foot">${footerBlockHtml}</div>
      </div>
    `;

    const PAGE_MAX_H = 665;
    const pageFootH = 18;
    const headNode = sheet.querySelector('.pi-m-head');
    const contNode = sheet.querySelector('.pi-m-cont');
    const theadNode = sheet.querySelector('.pi-m-table thead');
    const tfootNode = sheet.querySelector('.pi-m-table tfoot');
    const footNode = sheet.querySelector('.pi-m-foot');
    const trNodes = Array.from(sheet.querySelectorAll('.pi-m-table tbody tr'));

    const domVisible = (headNode && headNode.offsetHeight > 0);
    const headH = domVisible ? headNode.offsetHeight : (isAg ? 156 : 144);
    const contH = domVisible && contNode ? contNode.offsetHeight : 54;
    const theadH = domVisible && theadNode ? theadNode.offsetHeight : 44;
    const tfootH = domVisible && tfootNode ? tfootNode.offsetHeight : 22;
    const footH = domVisible && footNode ? footNode.offsetHeight : 122;

    const rowHs = lineRows.map((_, i) => {
      if (domVisible && trNodes[i] && trNodes[i].offsetHeight > 0) {
        return trNodes[i].offsetHeight;
      }
      const m = lineMeta[i] || { peca: '', aprov: '', mat: '', col: '' };
      const linesEst = Math.max(
        1,
        Math.ceil(m.peca.length / 26),
        Math.ceil(m.aprov.length / 24),
        Math.ceil(m.mat.length / 10),
        Math.ceil(m.col.length / 13)
      );
      return linesEst * 10.5 + 8;
    });

    const pages = [];
    let curRows = [];
    let curH = 0;

    const getRowBudget = (pageIdx) => {
      const hTop = pageIdx === 0 ? headH : contH;
      return Math.max(120, PAGE_MAX_H - hTop - theadH - pageFootH - 22);
    };

    for (let i = 0; i < lineRows.length; i++) {
      const rH = rowHs[i];
      const budget = getRowBudget(pages.length);
      if (curRows.length > 0 && (curH + rH > budget)) {
        pages.push({ rows: curRows, usedH: curH });
        curRows = [i];
        curH = rH;
      } else {
        curRows.push(i);
        curH += rH;
      }
    }
    if (curRows.length > 0 || pages.length === 0) {
      pages.push({ rows: curRows, usedH: curH });
    }

    const lastIdx = pages.length - 1;
    const lastTopH = lastIdx === 0 ? headH : contH;
    const lastNeeded = lastTopH + theadH + pages[lastIdx].usedH + tfootH + footH + pageFootH;

    if (lastNeeded > PAGE_MAX_H) {
      if (pages[lastIdx].rows.length > 1) {
        const moved = [];
        let movedH = 0;
        const maxRowsLast = Math.max(90, PAGE_MAX_H - contH - theadH - tfootH - footH - pageFootH);
        while (pages[lastIdx].rows.length > 1) {
          const idx = pages[lastIdx].rows.pop();
          pages[lastIdx].usedH -= rowHs[idx];
          moved.unshift(idx);
          movedH += rowHs[idx];
          const prevOk = (lastTopH + theadH + pages[lastIdx].usedH + 22 + pageFootH) <= PAGE_MAX_H;
          if (prevOk && movedH <= maxRowsLast) break;
        }
        pages.push({ rows: moved, usedH: movedH });
      } else {
        pages.push({ rows: [], usedH: 0 });
      }
    }

    const totalPages = pages.length;
    const nowLabel = new Date().toLocaleString('pt-BR', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' });

    const pagesHtml = pages.map((pg, idx) => {
      const pageNum = idx + 1;
      const isLast = pageNum === totalPages;
      const pageLabel = `Página ${pageNum} de ${totalPages}`;
      const headerHtml = (idx === 0 ? topTableHtml : contHeaderHtml).replaceAll('__PAGE_LABEL__', pageLabel);
      const bodyRowsHtml = pg.rows.map((rIdx) => lineRows[rIdx]).join('');

      const tableSection = (pg.rows.length > 0 || isLast)
        ? `<table class="pi-table">${theadHtml}<tbody>${bodyRowsHtml}</tbody>${isLast ? tfootFinalHtml : tfootContHtml}</table>`
        : '';

      return `
        <div class="pi-page" data-page="${pageNum}">
          ${headerHtml}
          ${tableSection}
          ${isLast ? footerBlockHtml : ''}
          <div class="pi-page-foot">
            <span>PI ${esc(pi.numero)} &bull; ${esc(pi.veiculo.nome)}</span>
            <span>${pageLabel}${isLast ? ' &bull; Emitido em ' + nowLabel : ''}</span>
          </div>
        </div>
      `;
    }).join('');

    sheet.innerHTML = pagesHtml;
  }

  function applyZoom(z) {
    currentZoom = Math.min(1.2, Math.max(0.4, z));
    const vp = $('previewViewport');
    const wrap = $('previewScaleWrap');
    const sheetW = 1062;
    const availW = vp ? (vp.clientWidth - 32) : sheetW;
    if (sheetW * currentZoom > availW) {
      vp.style.justifyContent = 'flex-start';
      wrap.style.transformOrigin = 'top left';
    } else {
      vp.style.justifyContent = 'center';
      wrap.style.transformOrigin = 'top center';
    }
    wrap.style.transform = `scale(${currentZoom})`;
    $('zoomLabel').textContent = `${Math.round(currentZoom * 100)}%`;
  }

  function fitZoom() {
    const vp = $('previewViewport');
    if (!vp) return;
    const availW = vp.clientWidth - 32;
    const sheetW = 1062;
    if (availW >= sheetW) applyZoom(1);
    else if (availW > 200) applyZoom(availW / sheetW);
  }

  function renderVeiculosTab() {
    if (!IS_ADMIN || !$('tbodyVeiculos')) return;
    populateGruposDatalist();
    $('tbodyVeiculos').innerHTML = db.veiculos.map((v) => `
      <tr>
        <td>${v.logoData ? `<img src="${v.logoData}" style="max-height:30px; max-width:90px; object-fit:contain;" />` : `<span class="badge">${esc(v.sigla)}</span>`}</td>
        <td><strong>${esc(v.nome)}</strong></td>
        <td><span class="badge">${esc(v.grupo || 'Sem grupo')}</span></td>
        <td>${esc(v.empresa)}</td>
        <td style="font-size:11.5px;">${esc(v.endereco)}${formatLoc(v, false) ? ' • ' + esc(formatLoc(v, false)) : ''}${v.fone ? ' • ' + esc(v.fone) : ''}</td>
        <td class="tr nw">
          <button type="button" class="btn btn-sm btn-success" data-use-vei="${v.id}">Usar</button>
          <button type="button" class="btn btn-sm btn-outline" data-edit-vei="${v.id}">Editar</button>
          <button type="button" class="btn btn-sm btn-outline" data-dup-vei="${v.id}">Duplicar</button>
          <button type="button" class="btn btn-sm btn-danger" data-del-vei="${v.id}">Excluir</button>
        </td>
      </tr>
    `).join('') || '<tr><td colspan="6" class="tc">Nenhum veículo cadastrado.</td></tr>';
  }

  function getNextCliCodigo() {
    return db.clientes.reduce((max, c) => Math.max(max, parseInt(c.codigo, 10) || 0), 0) + 1;
  }

  function renderClientesTab() {
    $('cliNextBadge').textContent = `Próximo ID: #${pad2(getNextCliCodigo())}`;
    $('tbodyClientes').innerHTML = db.clientes.map((c) => `
      <tr>
        <td><span class="badge">#${pad2(c.codigo)}</span></td>
        <td><strong>${esc(c.nome)}</strong></td>
        <td style="font-size:11.5px;">${c.tipoPessoa === 'PF' ? `PF • ${esc(c.cpf)}` : `PJ • ${esc(c.cnpj)}`}</td>
        <td>${esc(formatLoc(c, false))}</td>
        <td style="font-size:11.5px;">${esc(c.emailNf)}</td>
        <td class="tr nw">
          <button type="button" class="btn btn-sm btn-success" data-use-cli="${c.id}">Usar</button>
          <button type="button" class="btn btn-sm btn-outline" data-edit-cli="${c.id}">Editar</button>
          ${IS_ADMIN ? `<button type="button" class="btn btn-sm btn-danger" data-del-cli="${c.id}">Excluir</button>` : ''}
        </td>
      </tr>
    `).join('') || '<tr><td colspan="6" class="tc">Nenhum cliente cadastrado.</td></tr>';
  }

  function renderAgenciasTab() {
    $('tbodyAgencias').innerHTML = db.agencias.map((a) => `
      <tr>
        <td><strong>${esc(a.razao)}</strong></td>
        <td>${esc(a.nomeFantasia || '—')}</td>
        <td>${esc(a.cnpj)}</td>
        <td style="font-size:11.5px;">${esc(a.endereco)}${formatLoc(a, false) ? ' • ' + esc(formatLoc(a, false)) : ''}</td>
        <td>${esc(a.fone)}</td>
        <td><strong>${a.descontoPadrao}%</strong></td>
        <td class="tr nw">
          <button type="button" class="btn btn-sm btn-success" data-use-ag="${a.id}">Usar</button>
          <button type="button" class="btn btn-sm btn-outline" data-edit-ag="${a.id}">Editar</button>
          ${IS_ADMIN ? `<button type="button" class="btn btn-sm btn-danger" data-del-ag="${a.id}">Excluir</button>` : ''}
        </td>
      </tr>
    `).join('') || '<tr><td colspan="6" class="tc">Nenhuma agência cadastrada.</td></tr>';
  }

  function renderAproveitamentosTab() {
    if (!IS_ADMIN || !$('tbodyAproveitamentos')) return;
    populateGruposDatalist();
    populateVinculoSelect($('fapVinculo'), false);
    populateVinculoSelect($('filtroAproveitamentos'), true);
    const filtro = $('filtroAproveitamentos').value || '__all__';
    const lista = db.aproveitamentos.filter((a) => filtro === '__all__' || (a.vinculo || 'todos') === filtro);
    $('tbodyAproveitamentos').innerHTML = lista.map((a) => `
      <tr>
        <td><strong>${esc(a.nome)}</strong></td>
        <td><span class="badge">${esc(formatTipoCobrancaLabel(a.tipoCobranca))}</span></td>
        <td><span class="badge">${esc(formatVinculoLabel(a.vinculo))}</span></td>
        <td>${fmtBRL(a.valor)}${a.tipoCobranca === 'cpm' ? ' / CPM' : ''}</td>
        <td class="tr nw">
          <button type="button" class="btn btn-sm btn-outline" data-edit-ap="${a.id}">Editar</button>
          <button type="button" class="btn btn-sm btn-danger" data-del-ap="${a.id}">Excluir</button>
        </td>
      </tr>
    `).join('') || '<tr><td colspan="5" class="tc">Nenhum aproveitamento cadastrado para este filtro.</td></tr>';
  }

  function renderHistoricoTab() {
    const q = ($('buscaHistorico').value || '').trim().toLowerCase();
    const execSel = $('filtroHistExecutivo');
    const showExecCol = Boolean(execSel);
    const execFilter = (execSel && execSel.value) || '';
    const invFilter = ($('filtroHistTipoFaturamento') && $('filtroHistTipoFaturamento').value) || '';
    const filtered = db.historico.filter((h) => {
      if (execFilter && String(h.executiveId || '') !== String(execFilter)) return false;
      if (invFilter && String(h.tipoFaturamentoId || '') !== String(invFilter)) return false;
      if (!q) return true;
      return `${h.numero} ${h.cliente?.nome || ''} ${h.campanha || ''} ${h.executiveName || ''} ${h.midia || ''} ${h.tipoFaturamentoNome || ''}`.toLowerCase().includes(q);
    });
    $('tbodyHistorico').innerHTML = filtered.map((h) => {
      const t = calcTotals(h);
      return `
        <tr>
          <td><strong>${esc(h.numero)}</strong></td>
          <td>${esc(h.cliente?.nome || '-')}</td>
          <td>${esc(h.campanha || '-')}</td>
          ${showExecCol ? `<td>${esc(h.executiveName || h.midia || '-')}</td>` : ''}
          <td>${pad2(h.mes)}/${h.ano}</td>
          <td>${esc(t.volumeTexto)}</td>
          <td><strong>${fmtBRL(t.liquido)}</strong></td>
          <td class="tr nw">
            <button type="button" class="btn btn-sm btn-primary" data-open-pi="${h.id}">Abrir</button>
            <a href="${ROUTES.pdfBase}/${h.id}/pdf" target="_blank" class="btn btn-sm btn-success">PDF</a>
            <button type="button" class="btn btn-sm btn-outline" data-dup-pi="${h.id}">Duplicar</button>
            <button type="button" class="btn btn-sm btn-danger" data-del-pi="${h.id}">Excluir</button>
          </td>
        </tr>
      `;
    }).join('') || `<tr><td colspan="${showExecCol ? 8 : 7}" class="tc">Nenhuma PI encontrada.</td></tr>`;
  }

  function switchTab(tab) {
    const panel = $(`tab-${tab}`);
    if (!panel) return;
    document.querySelectorAll('.tab-panel').forEach((p) => p.classList.remove('active'));
    document.querySelectorAll('.btn-tab[data-tab]').forEach((b) => b.classList.remove('active'));
    panel.classList.add('active');
    const navBtn = document.querySelector(`.btn-tab[data-tab="${tab}"]`);
    if (navBtn) navBtn.classList.add('active');
    if (tab === 'veiculos') renderVeiculosTab();
    if (tab === 'clientes') renderClientesTab();
    if (tab === 'agencias') renderAgenciasTab();
    if (tab === 'aproveitamentos') renderAproveitamentosTab();
    if (tab === 'historico') renderHistoricoTab();
    if (tab === 'relatorio') loadRelatorioTab();
  }

  document.querySelectorAll('.btn-tab[data-tab]').forEach((btn) => {
    btn.addEventListener('click', () => switchTab(btn.dataset.tab));
  });

  $('btnIrPrevia').addEventListener('click', () => {
    switchTab('editor');
    $('previewSection').scrollIntoView({ behavior: 'smooth' });
  });

  $('btnZoomIn').addEventListener('click', () => applyZoom(currentZoom + 0.1));
  $('btnZoomOut').addEventListener('click', () => applyZoom(currentZoom - 0.1));
  $('btnZoomFit').addEventListener('click', fitZoom);

  $('btnNovaPi').addEventListener('click', () => {
    const nextSeq = Math.max(db.ultimoSequencial || 0, ...db.historico.map((h) => parseInt(h.sequencial, 10) || 0)) + 1;
    const hoje = todayISO();
    const [anoS, mesS] = hoje.split('-');
    const vei = db.veiculos[0] ? { ...db.veiculos[0] } : { ...pi.veiculo };
    const apsVei = getAproveitamentosParaVeiculo(vei);
    const firstAp = apsVei[0];
    const firstTipo = firstAp ? (firstAp.tipoCobranca || 'insercao') : 'insercao';
    pi = {
      id: null,
      sequencial: nextSeq,
      manualNumero: false,
      numero: buildPiNumber(nextSeq, 0, hoje),
      status: 'draft',
      veiculo: vei,
      campanha: '',
      produto: '',
      mes: parseInt(mesS, 10),
      ano: parseInt(anoS, 10),
      emissao: hoje,
      inicio: '',
      termino: '',
      modalidade: 'DIRETO',
      tipoFaturamentoId: window.PORTAL_DEFAULT_INVOICING_TYPE_ID || null,
      agencia: { id: '', razao: '', endereco: '', cep: '', cidade: '', uf: '', cnpj: '', fone: '', descontoPadrao: 20 },
      cliente: { id: '', codigo: 0, tipoPessoa: 'PJ', nome: '', razao: '', cnpj: '', cpf: '', dataNascimento: '', endereco: '', cep: '', cidade: '', uf: '', emailNf: '', emailCob: '' },
      linhas: [{
        peca: '',
        aproveitamento: firstAp ? firstAp.nome : '',
        material: 'EMAIL',
        colocacao: 'INDETERMINADO',
        tipoCobranca: firstTipo,
        impressoes: firstTipo === 'cpm' ? 100000 : 0,
        dataInicio: '',
        dataFim: '',
        custoUnitario: firstAp ? firstAp.valor : 0,
        dias: []
      }],
      prazo: '10DFQ',
      vencimento: '',
      descontoPadrao: 0,
      exibirSomenteBruto: false,
      midia: (CFG.user && CFG.user.name) || pi.midia || '',
      contatoCliente: '',
      observacoes: ''
    };
    switchTab('editor');
    populateEditor();
    toast(`Nova PI iniciada (Sequencial ${nextSeq}).`, 'info');
  });

  $('btnSalvarPi').addEventListener('click', async () => {
    const btn = $('btnSalvarPi');
    btn.disabled = true;
    btn.textContent = 'Salvando...';
    try {
      const data = await apiRequest(ROUTES.savePi, 'POST', pi);
      pi = data.order;
      db.ultimoSequencial = Math.max(db.ultimoSequencial, Number(data.ultimoSequencial) || 0);
      const idx = db.historico.findIndex((h) => String(h.id) === String(pi.id));
      if (idx >= 0) db.historico[idx] = JSON.parse(JSON.stringify(pi));
      else db.historico.unshift(JSON.parse(JSON.stringify(pi)));
      populateEditor();
      toast(`PI ${pi.numero} salva no banco de dados!`);
    } catch (err) {
      toast(err.message, 'error');
    } finally {
      btn.disabled = false;
      btn.textContent = 'Salvar PI';
    }
  });

  $('btnImprimir').addEventListener('click', () => {
    switchTab('editor');
    const origTitle = document.title;
    const clean = String(pi.numero || 'PI').replace(/[^\w\-]/g, '');
    document.title = `PI_${clean}`;
    const restore = () => {
      document.title = origTitle;
      window.removeEventListener('afterprint', restore);
    };
    window.addEventListener('afterprint', restore);
    const sheetEl = document.querySelector('.pi-sheet');
    if (sheetEl) {
      sheetEl.setAttribute('data-print-ts', new Date().toLocaleString('pt-BR', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' }));
    }
    setTimeout(() => {
      window.print();
      setTimeout(restore, 1500);
    }, 80);
  });

  function bindEd(id, setter, evt = 'input') {
    const el = $(id);
    if (!el) return;
    el.addEventListener(evt, (e) => {
      setter(e.target.value);
      renderPreview();
    });
  }

  bindEd('edVeiNome', (v) => { pi.veiculo.nome = v; renderLinhas(); });
  bindEd('edVeiSigla', (v) => { pi.veiculo.sigla = v; });
  $('edVeiGrupo').addEventListener('input', (e) => {
    pi.veiculo.grupo = e.target.value;
    populateGruposDatalist();
    renderLinhas();
    renderPreview();
  });
  bindEd('edVeiEmpresa', (v) => { pi.veiculo.empresa = v; });
  bindEd('edVeiEndereco', (v) => { pi.veiculo.endereco = v; });
  bindEd('edVeiCidade', (v) => { pi.veiculo.cidade = v; });
  bindEd('edVeiUf', (v) => { pi.veiculo.uf = v; }, 'change');
  bindEd('edVeiFone', (v) => { pi.veiculo.fone = v; });
  bindCepField('edVeiCep', 'edVeiCidade', 'edVeiUf', 'edVeiEndereco', (k, v) => {
    pi.veiculo[k] = v;
    renderPreview();
  });

  $('edSelectVeiculo').addEventListener('change', (e) => {
    const v = db.veiculos.find((x) => String(x.id) === String(e.target.value));
    if (v) {
      pi.veiculo = { ...v };
      populateEditor();
    }
  });

  if ($('btnEdUploadLogo')) {
    $('btnEdUploadLogo').addEventListener('click', () => $('edLogoFile').click());
    $('edLogoFile').addEventListener('change', (e) => {
      processLogoFile(e.target.files[0], (b64) => {
        pi.veiculo.logoData = b64;
        if (pi.veiculo.logoModo === 'texto') pi.veiculo.logoModo = 'imagem';
        syncEditorLogoUI();
        renderPreview();
        toast('Logo carregada (salve a PI ou o veículo para gravar).');
      });
      e.target.value = '';
    });
  }

  $('edLogoModo').addEventListener('change', (e) => {
    pi.veiculo.logoModo = e.target.value;
    renderPreview();
  });

  if ($('btnEdRemoverLogo')) {
    $('btnEdRemoverLogo').addEventListener('click', () => {
      pi.veiculo.logoData = '';
      syncEditorLogoUI();
      renderPreview();
      toast('Logo removida.', 'info');
    });
  }

  $('edSequencial').addEventListener('input', (e) => {
    pi.sequencial = parseInt(e.target.value, 10) || 1;
    updatePiNumber();
    renderPreview();
  });

  $('edManualNumero').addEventListener('change', (e) => {
    pi.manualNumero = e.target.checked;
    updatePiNumber();
    renderPreview();
  });

  $('edNumero').addEventListener('input', (e) => {
    if (pi.manualNumero) {
      pi.numero = e.target.value;
      renderPreview();
    }
  });

  $('edMes').addEventListener('change', (e) => {
    pi.mes = parseInt(e.target.value, 10) || 1;
    syncDatesFromLines();
    renderLinhas();
    renderPreview();
  });

  $('edAno').addEventListener('input', (e) => {
    const y = parseInt(e.target.value, 10);
    if (y >= 2020 && y <= 2099) {
      pi.ano = y;
      syncDatesFromLines();
      renderLinhas();
      renderPreview();
    }
  });

  $('edEmissao').addEventListener('change', (e) => {
    pi.emissao = e.target.value;
    updatePiNumber();
    renderPreview();
  });

  bindEd('edCampanha', (v) => { pi.campanha = v; });
  bindEd('edProduto', (v) => { pi.produto = v; });
  bindEd('edInicio', (v) => { pi.inicio = v; });
  bindEd('edTermino', (v) => { pi.termino = v; });
  if ($('edTipoFaturamento')) {
    $('edTipoFaturamento').addEventListener('change', (e) => {
      pi.tipoFaturamentoId = e.target.value ? Number(e.target.value) : null;
      pi.tipoFaturamentoNome = e.target.options[e.target.selectedIndex]?.textContent || 'Normal';
    });
  }

  $('btnModDireto').addEventListener('click', () => {
    pi.modalidade = 'DIRETO';
    pi.descontoPadrao = 0;
    $('edDescontoPadrao').value = 0;
    syncEditorModalidadeUI();
    renderLinhas();
    renderPreview();
  });

  $('btnModAgencia').addEventListener('click', () => {
    pi.modalidade = 'AGENCIA';
    if (!pi.agencia.razao && db.agencias[0]) {
      pi.agencia = { ...db.agencias[0] };
      $('edSelectAgencia').value = String(pi.agencia.id);
      $('edAgRazao').value = pi.agencia.razao;
      $('edAgCnpj').value = pi.agencia.cnpj;
      $('edAgFone').value = pi.agencia.fone;
      $('edAgEndereco').value = pi.agencia.endereco;
      $('edAgCep').value = pi.agencia.cep || '';
      $('edAgCidade').value = pi.agencia.cidade || '';
      $('edAgUf').value = pi.agencia.uf || '';
    }
    pi.descontoPadrao = Number(pi.agencia.descontoPadrao) || 20;
    $('edDescontoPadrao').value = pi.descontoPadrao;
    syncEditorModalidadeUI();
    renderLinhas();
    renderPreview();
  });

  $('edSelectAgencia').addEventListener('change', (e) => {
    const a = db.agencias.find((x) => String(x.id) === String(e.target.value));
    if (a) {
      pi.agencia = { ...a };
      pi.descontoPadrao = Number(a.descontoPadrao) || 20;
      $('edAgRazao').value = a.razao;
      $('edAgCnpj').value = a.cnpj;
      $('edAgFone').value = a.fone;
      $('edAgEndereco').value = a.endereco;
      $('edAgCep').value = a.cep || '';
      $('edAgCidade').value = a.cidade || '';
      $('edAgUf').value = a.uf || '';
      $('edDescontoPadrao').value = pi.descontoPadrao;
      renderLinhas();
      renderPreview();
    }
  });

  bindEd('edAgRazao', (v) => { pi.agencia.razao = v; });
  bindEd('edAgEndereco', (v) => { pi.agencia.endereco = v; });
  bindEd('edAgCidade', (v) => { pi.agencia.cidade = v; });
  bindEd('edAgUf', (v) => { pi.agencia.uf = v; }, 'change');
  bindCepField('edAgCep', 'edAgCidade', 'edAgUf', 'edAgEndereco', (k, v) => {
    pi.agencia[k] = v;
    renderPreview();
  });
  $('edAgCnpj').addEventListener('input', (e) => { e.target.value = maskCNPJ(e.target.value); pi.agencia.cnpj = e.target.value; renderPreview(); });
  $('edAgFone').addEventListener('input', (e) => { e.target.value = maskPhone(e.target.value); pi.agencia.fone = e.target.value; renderPreview(); });

  $('btnEdSalvarAgencia').addEventListener('click', async () => {
    if (!pi.agencia.razao || !pi.agencia.razao.trim()) {
      toast('Informe a Razão Social da agência.', 'error');
      return;
    }
    try {
      const payload = { ...pi.agencia, descontoPadrao: Number(pi.descontoPadrao) || 20 };
      const data = await apiRequest(ROUTES.saveAgencia, 'POST', payload);
      const saved = data.agencia;
      const idx = db.agencias.findIndex((x) => String(x.id) === String(saved.id));
      if (idx >= 0) db.agencias[idx] = saved;
      else db.agencias.unshift(saved);
      pi.agencia = { ...saved };
      renderSelects();
      renderPreview();
      toast('Agência salva no banco!');
    } catch (err) {
      toast(err.message, 'error');
    }
  });

  $('btnEdPJ').addEventListener('click', () => { pi.cliente.tipoPessoa = 'PJ'; syncEditorTipoPessoaUI(); renderPreview(); });
  $('btnEdPF').addEventListener('click', () => { pi.cliente.tipoPessoa = 'PF'; syncEditorTipoPessoaUI(); renderPreview(); });

  $('edSelectCliente').addEventListener('change', (e) => {
    const c = db.clientes.find((x) => String(x.id) === String(e.target.value));
    if (c) {
      pi.cliente = { ...c };
    } else {
      pi.cliente.id = '';
      pi.cliente.codigo = 0;
    }
    populateEditor();
  });

  bindEd('edCliNome', (v) => { pi.cliente.nome = v; });
  bindEd('edCliRazao', (v) => { pi.cliente.razao = v; });
  bindEd('edCliNasc', (v) => { pi.cliente.dataNascimento = v; });
  bindEd('edCliEndereco', (v) => { pi.cliente.endereco = v; });
  bindEd('edCliCidade', (v) => { pi.cliente.cidade = v; });
  bindEd('edCliUf', (v) => { pi.cliente.uf = v; }, 'change');
  bindEd('edCliEmailNf', (v) => { pi.cliente.emailNf = v; });
  bindEd('edCliEmailCob', (v) => { pi.cliente.emailCob = v; });
  bindCepField('edCliCep', 'edCliCidade', 'edCliUf', 'edCliEndereco', (k, v) => {
    pi.cliente[k] = v;
    renderPreview();
  });
  $('edCliCnpj').addEventListener('input', (e) => { e.target.value = maskCNPJ(e.target.value); pi.cliente.cnpj = e.target.value; renderPreview(); });
  $('edCliCpf').addEventListener('input', (e) => { e.target.value = maskCPF(e.target.value); pi.cliente.cpf = e.target.value; renderPreview(); });

  $('btnEdSalvarCliente').addEventListener('click', async () => {
    if (!pi.cliente.nome || !pi.cliente.nome.trim()) {
      toast('Informe o nome do cliente.', 'error');
      return;
    }
    try {
      const data = await apiRequest(ROUTES.saveCliente, 'POST', pi.cliente);
      const saved = data.cliente;
      const idx = db.clientes.findIndex((x) => String(x.id) === String(saved.id));
      if (idx >= 0) db.clientes[idx] = saved;
      else db.clientes.push(saved);
      pi.cliente = { ...saved };
      updatePiNumber();
      renderSelects();
      renderPreview();
      toast(`Cliente #${pad2(saved.codigo)} salvo no banco!`);
    } catch (err) {
      toast(err.message, 'error');
    }
  });

  $('btnAddLinha').addEventListener('click', () => {
    const apsDisponiveis = getAproveitamentosParaVeiculo(pi.veiculo);
    const firstAp = apsDisponiveis[0];
    const firstTipo = firstAp ? (firstAp.tipoCobranca || 'insercao') : 'insercao';
    const range = defaultMonthRange();
    pi.linhas.push({
      peca: '',
      aproveitamento: firstAp ? firstAp.nome : '',
      material: 'EMAIL',
      colocacao: 'INDETERMINADO',
      tipoCobranca: firstTipo,
      impressoes: firstTipo === 'cpm' ? 100000 : 0,
      dataInicio: firstTipo !== 'insercao' ? (pi.inicio || range.start) : '',
      dataFim: firstTipo !== 'insercao' ? (pi.termino || range.end) : '',
      custoUnitario: firstAp ? firstAp.valor : 0,
      dias: [], _collapsed: false
    });
    syncDatesFromLines();
    renderLinhas();
    renderPreview();
  });

  function toggleDay(linhaIdx, day) {
    const l = pi.linhas[linhaIdx];
    if (!l || (l.tipoCobranca && l.tipoCobranca !== 'insercao')) return;
    const map = normalizeDaysMap(l.dias);
    const batchQty = clampDayQty(l._batchQty || 1) || 1;
    if (map[day]) {
      delete map[day];
    } else {
      map[day] = batchQty;
    }
    l.dias = map;
    syncDatesFromLines();
    renderLinhas();
    renderPreview();
  }

  function applyDayBatch(linhaIdx, mode) {
    const l = pi.linhas[linhaIdx];
    if (!l || (l.tipoCobranca && l.tipoCobranca !== 'insercao')) return;
    if (mode === 'clear') {
      l.dias = {};
      syncDatesFromLines();
      renderLinhas();
      renderPreview();
      return;
    }
    const maxD = daysInMonth(pi.ano, pi.mes);
    const batchQty = clampDayQty(l._batchQty || 1) || 1;
    const map = {};
    for (let d = 1; d <= maxD; d++) {
      const dow = dayOfWeek(pi.ano, pi.mes, d);
      const isWknd = dow === 0 || dow === 6;
      if (mode === 'all' || (mode === 'weekdays' && !isWknd) || (mode === 'weekend' && isWknd)) {
        map[d] = batchQty;
      }
    }
    l.dias = map;
    syncDatesFromLines();
    renderLinhas();
    renderPreview();
  }

  $('edLinhasContainer').addEventListener('click', (e) => {
    const togglePecaEl = e.target.closest('[data-toggle-peca]') || e.target.closest('[data-toggle-peca-header]');
    if (togglePecaEl && !e.target.closest('[data-rm-linha]')) {
      const pIdx = Number(togglePecaEl.dataset.togglePeca ?? togglePecaEl.dataset.togglePecaHeader);
      if (pi.linhas[pIdx]) {
        pi.linhas[pIdx]._collapsed = !pi.linhas[pIdx]._collapsed;
        renderLinhas();
      }
      return;
    }
    const batchBtn = e.target.closest('[data-day-batch]');
    if (batchBtn) {
      const [iStr, mode] = batchBtn.dataset.dayBatch.split(':');
      applyDayBatch(Number(iStr), mode);
      return;
    }
    const dayBtn = e.target.closest('[data-day]');
    if (dayBtn) {
      const [i, d] = dayBtn.dataset.day.split(':').map(Number);
      toggleDay(i, d);
      return;
    }
    const rmBtn = e.target.closest('[data-rm-linha]');
    if (rmBtn) {
      pi.linhas.splice(Number(rmBtn.dataset.rmLinha), 1);
      syncDatesFromLines();
      renderLinhas();
      renderPreview();
    }
  });

  $('edLinhasContainer').addEventListener('focusin', (e) => {
    const inp = e.target.closest('[data-day-qty], [data-batch-qty]');
    if (inp && typeof inp.select === 'function') {
      inp.select();
    }
  });

  $('edLinhasContainer').addEventListener('input', (e) => {
    const batchInp = e.target.closest('[data-batch-qty]');
    if (batchInp) {
      e.stopImmediatePropagation();
      const idx = Number(batchInp.dataset.batchQty);
      const clean = String(batchInp.value || '').replace(/\D/g, '').slice(0, 2);
      if (batchInp.value !== clean) batchInp.value = clean;
      const qty = clampDayQty(clean);
      if (pi.linhas[idx] && qty > 0) {
        pi.linhas[idx]._batchQty = qty;
      }
      return;
    }

    const dayInp = e.target.closest('[data-day-qty]');
    if (dayInp) {
      e.stopImmediatePropagation();
      const [idx, d] = dayInp.dataset.dayQty.split(':').map(Number);
      const l = pi.linhas[idx];
      if (!l) return;

      const clean = String(dayInp.value || '').replace(/\D/g, '').slice(0, 2);
      const qty = clampDayQty(clean);
      const normalizedVal = qty > 0 ? String(qty) : '';
      if (dayInp.value !== normalizedVal) dayInp.value = normalizedVal;

      const map = normalizeDaysMap(l.dias);
      if (qty > 0) {
        map[d] = qty;
      } else {
        delete map[d];
      }
      l.dias = map;

      const cell = dayInp.closest('[data-day-cell]');
      if (cell) cell.classList.toggle('marked', qty > 0);

      syncDatesFromLines();
      updateLineSummaryBadge(idx);

      const metaEl = $('edLinhasContainer').querySelector(`[data-line-days-meta="${idx}"]`);
      if (metaEl) {
        metaEl.innerHTML = `Dias: <strong>${getLineActiveDaysCount(l)}</strong> &bull; Qtd: <strong>${getLineInsertions(l)}</strong>`;
      }
      renderPreview();
    }
  });

  $('edLinhasContainer').addEventListener('change', (e) => {
    const tipoSel = e.target.closest('[data-tipo-sel]');
    if (tipoSel) {
      const idx = Number(tipoSel.dataset.tipoSel);
      const novoTipo = tipoSel.value;
      const l = pi.linhas[idx];
      l.tipoCobranca = novoTipo;
      if (novoTipo !== 'insercao') {
        const range = defaultMonthRange();
        if (!l.dataInicio) l.dataInicio = pi.inicio || range.start;
        if (!l.dataFim) l.dataFim = pi.termino || range.end;
        if (novoTipo === 'cpm' && (!l.impressoes || Number(l.impressoes) === 0)) {
          l.impressoes = 100000;
        }
      }
      syncDatesFromLines();
      renderLinhas();
      renderPreview();
      return;
    }

    const convSel = e.target.closest('[data-conv-sel]');
    if (convSel) {
      const idx = Number(convSel.dataset.convSel);
      const l = pi.linhas[idx];
      if (!l) return;
      if (l._baseTablePrice === undefined || l._baseTablePrice === null) {
        l._baseTablePrice = Number(l.custoUnitario) || 0;
      }
      if (!l._baseLabel) {
        l._baseLabel = String(l.aproveitamento || '').trim();
      }
      if (convSel.value === 'custom') {
        l._duracao = 'custom';
        if (!l._fator || Number(l._fator) <= 0) l._fator = 1;
      } else {
        const [multStr, durLabel] = String(convSel.value).split('|');
        const mult = Number(multStr) || 1;
        l._fator = mult;
        l._duracao = durLabel || '';
        l.custoUnitario = Math.round((Number(l._baseTablePrice) || 0) * mult * 100) / 100;
        if (l._baseLabel) {
          l.aproveitamento = durLabel ? applyDurationToLabel(l._baseLabel, durLabel) : l._baseLabel;
        }
      }
      renderLinhas();
      renderPreview();
      return;
    }

    const sel = e.target.closest('[data-ap-sel]');
    if (!sel) return;
    const idx = Number(sel.dataset.apSel);
    const val = sel.value;
    const customInput = $('edLinhasContainer').querySelector(`[data-ap-custom="${idx}"]`);
    const l = pi.linhas[idx];
    if (!l) return;

    if (val === '__custom__') {
      l._ptEntryId = null;
      l._source = 'custom';
      l._baseLabel = l.aproveitamento || '';
      if (customInput) { customInput.classList.remove('hidden'); customInput.focus(); }
      return;
    }

    if (customInput) customInput.classList.add('hidden');
    l._duracao = '';
    l._fator = 1;

    if (val.startsWith('pt:')) {
      const entryId = val.slice(3);
      const ptEntries = getPriceEntriesParaVeiculo(pi.veiculo);
      const entry = ptEntries.find((en) => String(en.id) === String(entryId));
      if (entry) {
        l._source = 'pt';
        l._ptEntryId = entry.id;
        l._baseLabel = entry.label;
        l._baseTablePrice = Number(entry.valor) || 0;
        l.aproveitamento = entry.label;
        l.custoUnitario = Number(entry.valor) || 0;
        l.tipoCobranca = entry.tipoCobranca || 'insercao';
        if (entry.time_slot) {
          l.colocacao = entry.time_slot;
        }
      }
    } else {
      const cfName = val.startsWith('cf:') ? val.slice(3) : val;
      l._source = 'cf';
      l._ptEntryId = null;
      l._baseLabel = cfName;
      l.aproveitamento = cfName;
      const apsDisponiveis = getAproveitamentosParaVeiculo(pi.veiculo);
      const found = apsDisponiveis.find((a) => a.nome === cfName) || db.aproveitamentos.find((a) => a.nome === cfName);
      if (found) {
        if (found.valor > 0) l.custoUnitario = found.valor;
        l._baseTablePrice = Number(found.valor) || 0;
        l.tipoCobranca = found.tipoCobranca || 'insercao';
      }
    }

    if (l.tipoCobranca !== 'insercao') {
      const range = defaultMonthRange();
      if (!l.dataInicio) l.dataInicio = pi.inicio || range.start;
      if (!l.dataFim) l.dataFim = pi.termino || range.end;
      if (l.tipoCobranca === 'cpm' && (!l.impressoes || Number(l.impressoes) === 0)) {
        l.impressoes = 100000;
      }
    }
    syncDatesFromLines();
    renderLinhas();
    renderPreview();
  });

  $('edLinhasContainer').addEventListener('input', (e) => {
    const convCust = e.target.closest('[data-conv-custom]');
    if (convCust) {
      const idx = Number(convCust.dataset.convCustom);
      const l = pi.linhas[idx];
      if (!l) return;
      const mult = Math.max(0.01, Number(convCust.value) || 1);
      if (l._baseTablePrice === undefined || l._baseTablePrice === null) {
        l._baseTablePrice = Number(l.custoUnitario) || 0;
      }
      l._fator = mult;
      l.custoUnitario = Math.round((Number(l._baseTablePrice) || 0) * mult * 100) / 100;
      const priceInp = $('edLinhasContainer').querySelector(`[data-lf="${idx}:custoUnitario"]`);
      if (priceInp) priceInp.value = l.custoUnitario;
      const netInpSync = $('edLinhasContainer').querySelector(`[data-net-unit="${idx}"]`);
      if (netInpSync) netInpSync.value = getLineNetUnit(l).toFixed(2);
      const discHintSync = $('edLinhasContainer').querySelector(`[data-disc-hint="${idx}"]`);
      if (discHintSync) {
        const dPct = clampItemDiscount(l.descontoItem);
        const saveU = Math.max(0, (Number(l.custoUnitario) || 0) - getLineNetUnit(l));
        const unitName = l.tipoCobranca === 'cpm' ? 'CPM' : (l.tipoCobranca === 'pacote' ? 'pacote' : 'inserção');
        discHintSync.textContent = dPct > 0 ? `Desconto de ${fmtBRL(saveU)} por ${unitName}` : '';
      }
      const hintEl = $('edLinhasContainer').querySelector(`[data-conv-hint="${idx}"]`);
      if (hintEl) {
        hintEl.textContent = Math.abs(mult - 1) > 0.0001
          ? `Base: ${fmtBRL(l._baseTablePrice)} × ${fmtFator(mult)} = ${fmtBRL(l.custoUnitario)}`
          : '';
      }
      updateLineSummaryBadge(idx);
      renderPreview();
      return;
    }

    const netInp = e.target.closest('[data-net-unit]');
    if (netInp) {
      const idx = Number(netInp.dataset.netUnit);
      const l = pi.linhas[idx];
      if (!l) return;
      const targetNet = Math.max(0, Number(netInp.value) || 0);
      const tableVal = Math.max(0, Number(l.custoUnitario) || 0);
      if (tableVal > 0) {
        l.descontoItem = targetNet <= tableVal
          ? clampItemDiscount((1 - (targetNet / tableVal)) * 100)
          : 0;
        const discInp = $('edLinhasContainer').querySelector(`[data-lf="${idx}:descontoItem"]`);
        if (discInp) discInp.value = l.descontoItem;
      } else {
        l.custoUnitario = targetNet;
        l.descontoItem = 0;
        if (Math.abs((Number(l._fator) || 1) - 1) < 0.0001) {
          l._baseTablePrice = targetNet;
        }
        const priceInp = $('edLinhasContainer').querySelector(`[data-lf="${idx}:custoUnitario"]`);
        if (priceInp) priceInp.value = targetNet;
        const discInp = $('edLinhasContainer').querySelector(`[data-lf="${idx}:descontoItem"]`);
        if (discInp) discInp.value = 0;
      }
      const discHint = $('edLinhasContainer').querySelector(`[data-disc-hint="${idx}"]`);
      if (discHint) {
        const dPct = clampItemDiscount(l.descontoItem);
        const saveU = Math.max(0, (Number(l.custoUnitario) || 0) - getLineNetUnit(l));
        const unitName = l.tipoCobranca === 'cpm' ? 'CPM' : (l.tipoCobranca === 'pacote' ? 'pacote' : 'inserção');
        discHint.textContent = dPct > 0 ? `Desconto de ${fmtBRL(saveU)} por ${unitName}` : '';
      }
      updateLineSummaryBadge(idx);
      renderPreview();
      return;
    }

    const inp = e.target.closest('[data-lf]');
    if (!inp) return;
    const [iStr, field] = inp.dataset.lf.split(':');
    const idx = Number(iStr);
    const l = pi.linhas[idx];
    if (!l) return;

    if (field === 'custoUnitario') {
      const v = Math.max(0, Number(inp.value) || 0);
      l[field] = v;
      if (Math.abs((Number(l._fator) || 1) - 1) < 0.0001) {
        l._baseTablePrice = v;
      }
      const netInpSync = $('edLinhasContainer').querySelector(`[data-net-unit="${idx}"]`);
      if (netInpSync) netInpSync.value = getLineNetUnit(l).toFixed(2);
      const discHint = $('edLinhasContainer').querySelector(`[data-disc-hint="${idx}"]`);
      if (discHint) {
        const dPct = clampItemDiscount(l.descontoItem);
        const saveU = Math.max(0, v - getLineNetUnit(l));
        const unitName = l.tipoCobranca === 'cpm' ? 'CPM' : (l.tipoCobranca === 'pacote' ? 'pacote' : 'inserção');
        discHint.textContent = dPct > 0 ? `Desconto de ${fmtBRL(saveU)} por ${unitName}` : '';
      }
    } else if (field === 'descontoItem') {
      const pct = clampItemDiscount(inp.value);
      l.descontoItem = pct;
      const netInpSync = $('edLinhasContainer').querySelector(`[data-net-unit="${idx}"]`);
      if (netInpSync) netInpSync.value = getLineNetUnit(l).toFixed(2);
      const discHint = $('edLinhasContainer').querySelector(`[data-disc-hint="${idx}"]`);
      if (discHint) {
        const saveU = Math.max(0, (Number(l.custoUnitario) || 0) - getLineNetUnit(l));
        const unitName = l.tipoCobranca === 'cpm' ? 'CPM' : (l.tipoCobranca === 'pacote' ? 'pacote' : 'inserção');
        discHint.textContent = pct > 0 ? `Desconto de ${fmtBRL(saveU)} por ${unitName}` : '';
      }
    } else if (field === 'impressoes') {
      l[field] = Math.max(0, parseInt(inp.value, 10) || 0);
    } else {
      l[field] = inp.value;
      if (field === 'aproveitamento') {
        l._baseLabel = inp.value;
      }
    }
    if (field === 'dataInicio' || field === 'dataFim') {
      syncDatesFromLines();
    }
    updateLineSummaryBadge(idx);
    renderPreview();
  });

  $('piSheet').addEventListener('click', (e) => {
    const td = e.target.closest('[data-pday]');
    if (!td) return;
    const [i, d] = td.dataset.pday.split(':').map(Number);
    toggleDay(i, d);
  });

  bindEd('edPrazo', (v) => { pi.prazo = v; });
  bindEd('edVencimento', (v) => { pi.vencimento = v; });
  bindEd('edMidia', (v) => { pi.midia = v; });
  bindEd('edContatoCliente', (v) => { pi.contatoCliente = v; });
  bindEd('edObs', (v) => { pi.observacoes = v; });
  if ($('edExibirSomenteBruto')) {
    $('edExibirSomenteBruto').addEventListener('change', (e) => {
      pi.exibirSomenteBruto = Boolean(e.target.checked);
      renderPreview();
    });
  }
  $('edDescontoPadrao').addEventListener('input', (e) => {
    pi.descontoPadrao = Number(e.target.value) || 0;
    const tot = calcTotals();
    $('edTotalInsercoesBadge').textContent = `Total: ${tot.volumeTexto} (${fmtBRL(tot.liquido)})`;
    renderPreview();
  });

  if (IS_ADMIN && $('formVeiculo')) {
    bindCepField('fvCep', 'fvCidade', 'fvUf', 'fvEndereco');

    const syncFvLogoUI = () => {
      const has = Boolean($('fvLogoData').value);
      $('fvLogoThumb').src = has ? $('fvLogoData').value : '';
      $('fvLogoThumb').classList.toggle('hidden', !has);
      $('fvLogoEmpty').classList.toggle('hidden', has);
      $('btnFvRemoverLogo').classList.toggle('hidden', !has);
    };

    const resetVeiForm = () => {
      $('fvId').value = '';
      $('fvLogoData').value = '';
      $('formVeiculo').reset();
      $('fvLogoModo').value = 'imagem';
      $('veiFormTitle').textContent = 'Cadastrar Veículo';
      syncFvLogoUI();
    };

    $('btnVeiLimpar').addEventListener('click', resetVeiForm);
    $('btnFvUpload').addEventListener('click', () => $('fvLogoFile').click());
    $('fvLogoFile').addEventListener('change', (e) => {
      processLogoFile(e.target.files[0], (b64) => {
        $('fvLogoData').value = b64;
        syncFvLogoUI();
      });
      e.target.value = '';
    });
    $('btnFvRemoverLogo').addEventListener('click', () => { $('fvLogoData').value = ''; syncFvLogoUI(); });

    $('formVeiculo').addEventListener('submit', async (e) => {
      e.preventDefault();
      try {
        const payload = {
          id: $('fvId').value || null,
          nome: $('fvNome').value.trim(),
          sigla: $('fvSigla').value.trim(),
          grupo: $('fvGrupo').value.trim(),
          empresa: $('fvEmpresa').value.trim(),
          endereco: $('fvEndereco').value.trim(),
          cep: $('fvCep').value.trim(),
          cidade: $('fvCidade').value.trim(),
          uf: $('fvUf').value,
          fone: $('fvFone').value.trim(),
          logoData: $('fvLogoData').value || '',
          logoModo: $('fvLogoModo').value || 'imagem'
        };
        const data = await apiRequest(ROUTES.saveVeiculo, 'POST', payload);
        const saved = data.veiculo;
        const idx = db.veiculos.findIndex((x) => String(x.id) === String(saved.id));
        if (idx >= 0) db.veiculos[idx] = saved;
        else db.veiculos.push(saved);
        if (String(pi.veiculo.id) === String(saved.id)) pi.veiculo = { ...saved };
        renderVeiculosTab();
        populateEditor();
        resetVeiForm();
        toast('Veículo salvo no banco!');
      } catch (err) {
        toast(err.message, 'error');
      }
    });

    $('tbodyVeiculos').addEventListener('click', (e) => {
      const useB = e.target.closest('[data-use-vei]');
      const editB = e.target.closest('[data-edit-vei]');
      const dupB = e.target.closest('[data-dup-vei]');
      const delB = e.target.closest('[data-del-vei]');
      if (useB) {
        const v = db.veiculos.find((x) => String(x.id) === String(useB.dataset.useVei));
        if (v) { pi.veiculo = { ...v }; switchTab('editor'); populateEditor(); toast(`Veículo ${v.nome} selecionado.`, 'info'); }
      } else if (editB) {
        const v = db.veiculos.find((x) => String(x.id) === String(editB.dataset.editVei));
        if (v) {
          $('fvId').value = v.id; $('fvNome').value = v.nome; $('fvSigla').value = v.sigla;
          $('fvGrupo').value = v.grupo || '';
          $('fvEmpresa').value = v.empresa; $('fvEndereco').value = v.endereco;
          $('fvCep').value = v.cep || ''; $('fvCidade').value = v.cidade || ''; $('fvUf').value = v.uf || '';
          $('fvFone').value = v.fone;
          $('fvLogoData').value = v.logoData || ''; $('fvLogoModo').value = v.logoModo || 'imagem';
          $('veiFormTitle').textContent = 'Editando Veículo';
          syncFvLogoUI();
        }
      } else if (dupB) {
        const v = db.veiculos.find((x) => String(x.id) === String(dupB.dataset.dupVei));
        if (v) {
          $('fvId').value = '';
          $('fvNome').value = '';
          $('fvSigla').value = '';
          $('fvGrupo').value = v.grupo || '';
          $('fvEmpresa').value = v.empresa || '';
          $('fvEndereco').value = v.endereco || '';
          $('fvCep').value = v.cep || '';
          $('fvCidade').value = v.cidade || '';
          $('fvUf').value = v.uf || '';
          $('fvFone').value = v.fone || '';
          $('fvLogoData').value = '';
          $('fvLogoModo').value = v.logoModo || 'imagem';
          $('veiFormTitle').textContent = `Duplicando de: ${v.nome} (Novo Veículo)`;
          syncFvLogoUI();
          $('formVeiculo').scrollIntoView({ behavior: 'smooth', block: 'start' });
          $('fvNome').focus();
          toast(`Dados copiados de ${v.nome}! Informe o novo nome, sigla e grupo e salve.`, 'info');
        }
      } else if (delB) {
        const targetId = delB.dataset.delVei;
        openConfirm('Excluir Veículo', 'Deseja remover este veículo do banco de dados?', async () => {
          try {
            await apiRequest(`${ROUTES.deleteVeiculoBase}/${targetId}`, 'DELETE');
            db.veiculos = db.veiculos.filter((x) => String(x.id) !== String(targetId));
            renderVeiculosTab();
            renderSelects();
            toast('Veículo excluído.', 'info');
          } catch (err) {
            toast(err.message, 'error');
          }
        });
      }
    });
  }

  bindCepField('fcCep', 'fcCidade', 'fcUf', 'fcEndereco');

  function syncFcTipoUI() {
    const isPF = fcTipoPessoa === 'PF';
    $('btnFcPJ').classList.toggle('active', !isPF);
    $('btnFcPF').classList.toggle('active', isPF);
    $('lblFcNome').textContent = isPF ? 'Nome Completo *' : 'Nome da Empresa *';
    $('wrapFcRazao').classList.toggle('hidden', isPF);
    $('wrapFcCnpj').classList.toggle('hidden', isPF);
    $('wrapFcCpf').classList.toggle('hidden', !isPF);
    $('wrapFcNasc').classList.toggle('hidden', !isPF);
  }

  $('btnFcPJ').addEventListener('click', () => { fcTipoPessoa = 'PJ'; syncFcTipoUI(); });
  $('btnFcPF').addEventListener('click', () => { fcTipoPessoa = 'PF'; syncFcTipoUI(); });
  $('fcCnpj').addEventListener('input', (e) => { e.target.value = maskCNPJ(e.target.value); });
  $('fcCpf').addEventListener('input', (e) => { e.target.value = maskCPF(e.target.value); });

  function resetCliForm() {
    $('fcId').value = '';
    $('formCliente').reset();
    fcTipoPessoa = 'PJ';
    syncFcTipoUI();
    $('cliFormTitle').textContent = 'Cadastrar Cliente';
  }

  $('btnCliLimpar').addEventListener('click', resetCliForm);

  $('formCliente').addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
      const payload = {
        id: $('fcId').value || null,
        tipoPessoa: fcTipoPessoa,
        nome: $('fcNome').value.trim(),
        razao: fcTipoPessoa === 'PJ' ? $('fcRazao').value.trim() : '',
        cnpj: fcTipoPessoa === 'PJ' ? $('fcCnpj').value.trim() : '',
        cpf: fcTipoPessoa === 'PF' ? $('fcCpf').value.trim() : '',
        dataNascimento: fcTipoPessoa === 'PF' ? $('fcNasc').value : '',
        endereco: $('fcEndereco').value.trim(),
        cep: $('fcCep').value.trim(),
        cidade: $('fcCidade').value.trim(),
        uf: $('fcUf').value,
        emailNf: $('fcEmailNf').value.trim(),
        emailCob: $('fcEmailCob').value.trim()
      };
      const data = await apiRequest(ROUTES.saveCliente, 'POST', payload);
      const saved = data.cliente;
      const idx = db.clientes.findIndex((x) => String(x.id) === String(saved.id));
      if (idx >= 0) db.clientes[idx] = saved;
      else db.clientes.push(saved);
      renderClientesTab();
      renderSelects();
      resetCliForm();
      toast(`Cliente #${pad2(saved.codigo)} salvo no banco!`);
    } catch (err) {
      toast(err.message, 'error');
    }
  });

  $('tbodyClientes').addEventListener('click', (e) => {
    const useB = e.target.closest('[data-use-cli]');
    const editB = e.target.closest('[data-edit-cli]');
    const delB = e.target.closest('[data-del-cli]');
    if (useB) {
      const c = db.clientes.find((x) => String(x.id) === String(useB.dataset.useCli));
      if (c) { pi.cliente = { ...c }; switchTab('editor'); populateEditor(); toast(`Cliente #${pad2(c.codigo)} selecionado.`, 'info'); }
    } else if (editB) {
      const c = db.clientes.find((x) => String(x.id) === String(editB.dataset.editCli));
      if (c) {
        $('fcId').value = c.id; fcTipoPessoa = c.tipoPessoa || 'PJ'; syncFcTipoUI();
        $('fcNome').value = c.nome; $('fcRazao').value = c.razao || '';
        $('fcCnpj').value = c.cnpj || ''; $('fcCpf').value = c.cpf || '';
        $('fcNasc').value = c.dataNascimento || '';
        $('fcEndereco').value = c.endereco || '';
        $('fcCep').value = c.cep || ''; $('fcCidade').value = c.cidade || ''; $('fcUf').value = c.uf || '';
        $('fcEmailNf').value = c.emailNf || ''; $('fcEmailCob').value = c.emailCob || '';
        $('cliFormTitle').textContent = `Editando Cliente #${pad2(c.codigo)}`;
      }
    } else if (delB) {
      const targetId = delB.dataset.delCli;
      openConfirm('Excluir Cliente', 'Deseja remover este cliente?', async () => {
        try {
          await apiRequest(`${ROUTES.deleteClienteBase}/${targetId}`, 'DELETE');
          db.clientes = db.clientes.filter((x) => String(x.id) !== String(targetId));
          renderClientesTab();
          renderSelects();
          toast('Cliente excluído.', 'info');
        } catch (err) {
          toast(err.message, 'error');
        }
      });
    }
  });

  bindCepField('faCep', 'faCidade', 'faUf', 'faEndereco');
  $('faCnpj').addEventListener('input', (e) => { e.target.value = maskCNPJ(e.target.value); });
  $('faFone').addEventListener('input', (e) => { e.target.value = maskPhone(e.target.value); });

  function resetAgForm() {
    $('faId').value = '';
    $('formAgencia').reset();
    $('faDesconto').value = 20;
    $('agFormTitle').textContent = 'Cadastrar Agência';
  }

  $('btnAgLimpar').addEventListener('click', resetAgForm);

  $('formAgencia').addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
      const payload = {
        id: $('faId').value || null,
        razao: $('faRazao').value.trim(),
        cnpj: $('faCnpj').value.trim(),
        fone: $('faFone').value.trim(),
        endereco: $('faEndereco').value.trim(),
        cep: $('faCep').value.trim(),
        cidade: $('faCidade').value.trim(),
        uf: $('faUf').value,
        descontoPadrao: Number($('faDesconto').value) || 0
      };
      const data = await apiRequest(ROUTES.saveAgencia, 'POST', payload);
      const saved = data.agencia;
      const idx = db.agencias.findIndex((x) => String(x.id) === String(saved.id));
      if (idx >= 0) db.agencias[idx] = saved;
      else db.agencias.push(saved);
      renderAgenciasTab();
      renderSelects();
      resetAgForm();
      toast('Agência salva no banco!');
    } catch (err) {
      toast(err.message, 'error');
    }
  });

  $('tbodyAgencias').addEventListener('click', (e) => {
    const useB = e.target.closest('[data-use-ag]');
    const editB = e.target.closest('[data-edit-ag]');
    const delB = e.target.closest('[data-del-ag]');
    if (useB) {
      const a = db.agencias.find((x) => String(x.id) === String(useB.dataset.useAg));
      if (a) {
        pi.modalidade = 'AGENCIA';
        pi.agencia = { ...a };
        pi.descontoPadrao = Number(a.descontoPadrao) || 20;
        switchTab('editor');
        populateEditor();
        toast(`Agência aplicada (${pi.descontoPadrao}%).`, 'info');
      }
    } else if (editB) {
      const a = db.agencias.find((x) => String(x.id) === String(editB.dataset.editAg));
      if (a) {
        $('faId').value = a.id; $('faRazao').value = a.razao; $('faCnpj').value = a.cnpj;
        $('faFone').value = a.fone; $('faEndereco').value = a.endereco;
        $('faCep').value = a.cep || ''; $('faCidade').value = a.cidade || ''; $('faUf').value = a.uf || '';
        $('faDesconto').value = a.descontoPadrao;
        $('agFormTitle').textContent = 'Editando Agência';
      }
    } else if (delB) {
      const targetId = delB.dataset.delAg;
      openConfirm('Excluir Agência', 'Deseja remover esta agência?', async () => {
        try {
          await apiRequest(`${ROUTES.deleteAgenciaBase}/${targetId}`, 'DELETE');
          db.agencias = db.agencias.filter((x) => String(x.id) !== String(targetId));
          renderAgenciasTab();
          renderSelects();
          toast('Agência excluída.', 'info');
        } catch (err) {
          toast(err.message, 'error');
        }
      });
    }
  });

  if (IS_ADMIN && $('formAproveitamento')) {
    const syncFapLabel = () => {
      const t = $('fapTipoCobranca') ? $('fapTipoCobranca').value : 'insercao';
      const lbl = $('lblFapValor');
      if (!lbl) return;
      lbl.textContent = t === 'cpm'
        ? 'Valor do CPM (R$ / 1.000)'
        : (t === 'pacote' ? 'Valor Fechado Padrão (R$)' : 'Valor Unitário Padrão (R$)');
    };

    const resetApForm = () => {
      $('fapId').value = '';
    renderFapVehiclesSelector([]);
      $('formAproveitamento').reset();
      if ($('fapTipoCobranca')) $('fapTipoCobranca').value = 'insercao';
      $('fapVinculo').value = 'todos';
      $('apFormTitle').textContent = 'Cadastrar Aproveitamento Comercial';
      syncFapLabel();
    };

    if ($('fapTipoCobranca')) $('fapTipoCobranca').addEventListener('change', syncFapLabel);
    $('btnApLimpar').addEventListener('click', resetApForm);
    $('filtroAproveitamentos').addEventListener('change', renderAproveitamentosTab);

    $('formAproveitamento').addEventListener('submit', async (e) => {
      e.preventDefault();
      try {
        const payload = {
          id: $('fapId').value || null,
          nome: $('fapNome').value.trim(),
          tipoCobranca: $('fapTipoCobranca') ? $('fapTipoCobranca').value : 'insercao',
          valor: Number($('fapValor').value) || 0,
          vinculo: $('fapVinculo').value || 'todos',
          vehicleIds: getSelectedFapVehicleIds(),
        };
        const data = await apiRequest(ROUTES.saveAproveitamento, 'POST', payload);
        const saved = data.aproveitamento;
        const idx = db.aproveitamentos.findIndex((x) => String(x.id) === String(saved.id));
        if (idx >= 0) db.aproveitamentos[idx] = saved;
        else db.aproveitamentos.push(saved);
        renderAproveitamentosTab();
        renderLinhas();
        resetApForm();
        toast('Aproveitamento comercial salvo!');
      } catch (err) {
        toast(err.message, 'error');
      }
    });

    $('tbodyAproveitamentos').addEventListener('click', (e) => {
      const editB = e.target.closest('[data-edit-ap]');
      const delB = e.target.closest('[data-del-ap]');
      if (editB) {
        const a = db.aproveitamentos.find((x) => String(x.id) === String(editB.dataset.editAp));
        if (a) {
          populateVinculoSelect($('fapVinculo'), false);
          $('fapId').value = a.id;
          $('fapNome').value = a.nome;
          if ($('fapTipoCobranca')) $('fapTipoCobranca').value = a.tipoCobranca || 'insercao';
          $('fapValor').value = a.valor;
          $('fapVinculo').value = a.vinculo || 'todos';
      renderFapVehiclesSelector(a.vehicleIds || (a.veiculoId ? [a.veiculoId] : []));
          $('apFormTitle').textContent = 'Editando Aproveitamento Comercial';
          syncFapLabel();
        }
      } else if (delB) {
        const targetId = delB.dataset.delAp;
        openConfirm('Excluir Aproveitamento', 'Deseja remover este item?', async () => {
          try {
            await apiRequest(`${ROUTES.deleteAproveitamentoBase}/${targetId}`, 'DELETE');
            db.aproveitamentos = db.aproveitamentos.filter((x) => String(x.id) !== String(targetId));
            renderAproveitamentosTab();
            renderLinhas();
            toast('Item excluído.', 'info');
          } catch (err) {
            toast(err.message, 'error');
          }
        });
      }
    });
  }

  $('buscaHistorico').addEventListener('input', renderHistoricoTab);

  $('tbodyHistorico').addEventListener('click', (e) => {
    const openB = e.target.closest('[data-open-pi]');
    const dupB = e.target.closest('[data-dup-pi]');
    const delB = e.target.closest('[data-del-pi]');
    if (openB) {
      const found = db.historico.find((x) => String(x.id) === String(openB.dataset.openPi));
      if (found) {
        pi = JSON.parse(JSON.stringify(found));
        switchTab('editor');
        populateEditor();
        toast(`PI ${pi.numero} aberta.`, 'info');
      }
    } else if (dupB) {
      const found = db.historico.find((x) => String(x.id) === String(dupB.dataset.dupPi));
      if (found) {
        const nextSeq = Math.max(db.ultimoSequencial || 0, ...db.historico.map((h) => parseInt(h.sequencial, 10) || 0)) + 1;
        const hoje = todayISO();
        pi = JSON.parse(JSON.stringify(found));
        pi.id = null;
        pi.sequencial = nextSeq;
        pi.manualNumero = false;
        pi.emissao = hoje;
        pi.numero = buildPiNumber(nextSeq, pi.cliente?.codigo || 0, hoje);
        switchTab('editor');
        populateEditor();
        toast(`PI duplicada com sequencial ${nextSeq}. Clique em Salvar PI para gravar.`, 'info');
      }
    } else if (delB) {
      const targetId = delB.dataset.delPi;
      openConfirm('Excluir PI', 'Deseja excluir esta PI do histórico?', async () => {
        try {
          await apiRequest(`${ROUTES.deletePiBase}/${targetId}`, 'DELETE');
          db.historico = db.historico.filter((x) => String(x.id) !== String(targetId));
          if (String(pi.id) === String(targetId)) {
            pi.id = null;
            updatePdfButton();
          }
          renderHistoricoTab();
          toast('PI excluída.', 'info');
        } catch (err) {
          toast(err.message, 'error');
        }
      });
    }
  });

  $('btnConfirmCancel').addEventListener('click', closeConfirm);
  $('btnConfirmOk').addEventListener('click', () => {
    if (confirmAction) confirmAction();
    closeConfirm();
  });

  
  let relFiltersInitialized = false;

  function initRelatorioFilters() {
    if (!$('relMes')) return;
    if (!relFiltersInitialized) {
      const now = new Date();
      $('relMes').value = String(pi.mes ?? (now.getMonth() + 1));
      $('relAno').value = String(pi.ano ?? now.getFullYear());
      $('relExecutivo').value = (CFG.user && CFG.user.name) ? CFG.user.name : '';

      ['relMes', 'relAno', 'relGrupo', 'relVeiculo', 'relExecutivo', 'relModalidade'].forEach((id) => {
        const el = $(id);
        if (el) {
          el.addEventListener('change', loadRelatorioTab);
        }
      });
      relFiltersInitialized = true;
    }

    const prevGrupo = $('relGrupo').value;
    $('relGrupo').innerHTML = '<option value="">Todos os grupos</option>' +
      getGruposDisponiveis().map((g) => `<option value="${esc(g)}">${esc(g)}</option>`).join('');
    if (prevGrupo) $('relGrupo').value = prevGrupo;

    const prevVei = $('relVeiculo').value;
    $('relVeiculo').innerHTML = '<option value="">Todos os veículos</option>' +
      db.veiculos.map((v) => `<option value="${esc(v.id)}">${esc(v.nome)}</option>`).join('');
    if (prevVei) $('relVeiculo').value = prevVei;
  }

  function getRelatorioQueryString() {
    const params = new URLSearchParams({
      month: $('relMes').value,
      year: $('relAno').value,
      group_name: $('relGrupo').value,
      vehicle_id: $('relVeiculo').value,
      executive_id: ($('relExecutivo') && $('relExecutivo').tagName === 'SELECT') ? $('relExecutivo').value : '',
      billing_type: $('relModalidade').value,
      invoicing_type: $('relTipoFaturamento') ? $('relTipoFaturamento').value : 'all'
    });
    return params.toString();
  }

  function renderRelatorio(data) {
    const s = data.summary;
    const statusMap = {
      approved: 'Aprovada',
      invoiced: 'Faturada',
      pending: 'Aguardando Aprovação'
    };

    $('relKpiRealizado').textContent = fmtBRL(s.realized.net);
    $('relKpiRealizadoSub').textContent = `Bruto: ${fmtBRL(s.realized.gross)} • ${s.realized.orders_count} PI(s)`;

    $('relKpiPendente').textContent = fmtBRL(s.pending.net);
    $('relKpiPendenteSub').textContent = `Bruto: ${fmtBRL(s.pending.gross)} • ${s.pending.orders_count} PI(s)`;

    $('relKpiProjetado').textContent = fmtBRL(s.projected.net);
    $('relKpiProjetadoSub').textContent = `Bruto Projetado: ${fmtBRL(s.projected.gross)}`;

    $('relKpiMetaPct').textContent = s.attainment_pct !== null ? `${s.attainment_pct}%` : 'Sem meta';
    const projPart = s.projected_pct !== null ? ` • Proj.: <strong>${s.projected_pct}%</strong>` : '';
    $('relKpiMetaSub').innerHTML = `Meta: ${fmtBRL(s.target_total)}${projPart}`;

        const mtBox = $('relManagerTeamsBox');
    if (mtBox) {
      const teams = Array.isArray(data.manager_teams) ? data.manager_teams : [];
      if (teams.length > 0) {
        mtBox.style.display = 'block';
        mtBox.innerHTML = teams.map((mt) => {
          const badgeBg = mt.status === 'met' ? '#dcfce7' : (mt.status === 'blocked' ? '#fee2e2' : '#fef3c7');
          const badgeCol = mt.status === 'met' ? '#166534' : (mt.status === 'blocked' ? '#b91c1c' : '#b45309');
          const membersHtml = (mt.members || []).map((m) => {
            let rightTxt = '<span style="color:#64748b;font-size:11.5px;">Sem meta no período</span>';
            if (m.has_target) {
              rightTxt = m.met
                ? `<span style="color:#15803d;font-weight:700;font-size:12px;">${m.attainment_pct}% • Meta Batida</span>`
                : `<span style="color:#b91c1c;font-weight:700;font-size:12px;">${m.attainment_pct}% • Falta ${fmtBRL(m.gap_amount)}</span>`;
            }
            return `<div style="display:flex;justify-content:space-between;align-items:center;padding:6px 10px;border-radius:7px;background:#f8fafc;border:1px solid #e2e8f0;font-size:12.5px;">
              <strong>${esc(m.name)}</strong>
              <div>${rightTxt}</div>
            </div>`;
          }).join('');
          return `<div class="cr-card" style="margin-bottom:14px;border-left:4px solid ${badgeCol};">
            <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px;margin-bottom:10px;">
              <div>
                <div class="cr-sec-title" style="margin:0;">Meta de Gerência — ${esc(mt.manager_name)}</div>
                <div style="font-size:12px;color:#64748b;">Equipe: <strong>${mt.members_met}/${mt.members_with_target}</strong> bateram a meta${mt.require_team_goal ? ' • Trava 100% ativa' : ''}</div>
              </div>
              <span style="background:${badgeBg};color:${badgeCol};padding:4px 10px;border-radius:999px;font-size:11.5px;font-weight:800;">${esc(mt.status_label)}</span>
            </div>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:6px;">${membersHtml}</div>
          </div>`;
        }).join('');
      } else {
        mtBox.style.display = 'none';
        mtBox.innerHTML = '';
      }
    }

    $('relTbodyExec').innerHTML = (data.executives && data.executives.length)
      ? data.executives.map((r) => `
          <tr>
            <td><strong>${esc(r.name)}</strong></td>
            <td class="num">${fmtBRL(r.target)}</td>
            <td class="num" style="color:#059669; font-weight:700;">${fmtBRL(r.realized_goal_basis)}</td>
            <td class="num" style="font-weight:700;">${r.attainment_pct !== null ? r.attainment_pct + '%' : '—'}</td>
            <td class="num" style="color:#d97706;">${fmtBRL(r.pending_goal_basis)}</td>
            <td class="num" style="color:#1d4ed8; font-weight:700;">${fmtBRL(r.projected_goal_basis)}</td>
            <td class="num" style="color:#1d4ed8; font-weight:700;">${r.projected_pct !== null ? r.projected_pct + '%' : '—'}</td>
          </tr>
        `).join('')
      : '<tr><td colspan="7" class="cr-empty">Nenhuma meta ou PI encontrada no período.</td></tr>';

    $('relTbodyGrupos').innerHTML = (data.groups && data.groups.length)
      ? data.groups.map((g) => `
          <tr>
            <td><strong>${esc(g.name)}</strong></td>
            <td class="num" style="color:#059669; font-weight:700;">${fmtBRL(g.realized_net)}</td>
            <td class="num" style="color:#d97706;">${fmtBRL(g.pending_net)}</td>
            <td class="num" style="color:#1d4ed8; font-weight:700;">${fmtBRL(g.projected_net)}</td>
          </tr>
        `).join('')
      : '<tr><td colspan="4" class="cr-empty">Sem movimentação no período.</td></tr>';

    $('relTbodyVeiculos').innerHTML = (data.vehicles && data.vehicles.length)
      ? data.vehicles.map((v) => `
          <tr>
            <td><strong>${esc(v.name)}</strong></td>
            <td>${v.target_basis === 'gross' ? 'Bruto' : 'Líquido'}</td>
            <td class="num" style="color:#059669; font-weight:700;">${fmtBRL(v.realized_net)}</td>
            <td class="num" style="color:#1d4ed8; font-weight:700;">${fmtBRL(v.projected_net)}</td>
          </tr>
        `).join('')
      : '<tr><td colspan="4" class="cr-empty">Sem movimentação no período.</td></tr>';

    $('relTbodyOrders').innerHTML = (data.orders && data.orders.length)
      ? data.orders.map((o) => `
          <tr>
            <td><strong>${esc(o.pi_number)}</strong></td>
            <td>${esc(o.origin ?? 'Sistema')}</td>
            <td>${esc(statusMap[o.status] ?? o.status)}</td>
            <td>${esc(o.executive_name || '—')}</td>
            <td>${esc(o.vehicle_name)}</td>
            <td>${esc(o.client_name)}</td>
            <td class="num">${fmtBRL(o.gross_total)}</td>
            <td class="num" style="font-weight:700;">${fmtBRL(o.net_total)}</td>
          </tr>
        `).join('')
      : '<tr><td colspan="8" class="cr-empty">Nenhuma PI encontrada com os filtros atuais.</td></tr>';
  }

  async function loadRelatorioTab() {
    if (!$('relMes') || !ROUTES.reportData) return;
    initRelatorioFilters();
    const qs = getRelatorioQueryString();
    $('btnRelExcel').href = `${ROUTES.reportExcel}?${qs}`;
    $('btnRelCsv').href = `${ROUTES.reportCsv}?${qs}`;
    $('btnRelPdf').href = `${ROUTES.reportPdf}?${qs}`;
    try {
      const data = await apiRequest(`${ROUTES.reportData}?${qs}`, 'GET');
      renderRelatorio(data);
    } catch (err) {
      toast(err.message, 'error');
    }
  }

    function getPortalVehiclesList() {
    if (typeof db !== 'undefined' && Array.isArray(db.veiculos) && db.veiculos.length) return db.veiculos;
    if (typeof CFG !== 'undefined' && Array.isArray(CFG.veiculos) && CFG.veiculos.length) return CFG.veiculos;
    const sel = document.getElementById('veiculoSelect') || document.getElementById('piVeiculo') || document.querySelector('select[id*="veiculo" i]');
    if (sel) {
      return Array.from(sel.options)
        .filter((o) => o.value && String(o.value) !== '0')
        .map((o) => ({ id: o.value, nome: o.textContent.trim() }));
    }
    return [];
  }

  function escapeHtmlFap(str) {
    return String(str ?? '').replace(/[&<>"']/g, (m) => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[m]));
  }

  function renderFapVehiclesSelector(selectedIds = []) {
    const wrap = document.getElementById('fapVeiculosWrap');
    const box = document.getElementById('fapVeiculosLista');
    if (!wrap || !box) return;
    wrap.style.display = 'block';
    const selSet = new Set((Array.isArray(selectedIds) ? selectedIds : []).map(String));
    const vinculoEl = document.getElementById('fapVinculo');
    if (vinculoEl && String(vinculoEl.value || '').startsWith('vei:')) {
      selSet.add(String(vinculoEl.value).slice(4));
    }
    const lista = getPortalVehiclesList();
    if (!lista.length) {
      box.innerHTML = '<span style="font-size:12px;color:#64748b;">Nenhum veículo disponível.</span>';
      return;
    }
    box.innerHTML = lista.map((ve) => {
      const vid = ve.id ?? ve.value ?? '';
      const vlabel = ve.nome || ve.name || ve.label || ('Veículo #' + vid);
      const checked = selSet.has(String(vid)) ? 'checked' : '';
      return `<label style="display:inline-flex;align-items:center;gap:6px;font-size:12.5px;cursor:pointer;"><input type="checkbox" class="fap-veh-chk" value="${escapeHtmlFap(vid)}" ${checked} /> ${escapeHtmlFap(vlabel)}</label>`;
    }).join('');
  }

  function getSelectedFapVehicleIds() {
    return Array.from(document.querySelectorAll('#fapVeiculosLista .fap-veh-chk:checked'))
      .map((c) => Number(c.value))
      .filter((n) => n > 0);
  }

  const fapVincEl = document.getElementById('fapVinculo');
  if (fapVincEl) {
    fapVincEl.addEventListener('change', () => renderFapVehiclesSelector(getSelectedFapVehicleIds()));
  }
  document.addEventListener('click', (ev) => {
    const btn = ev.target.closest('[data-tab="aproveitamentos"], #btnApLimpar');
    if (btn) setTimeout(() => renderFapVehiclesSelector(getSelectedFapVehicleIds()), 80);
  });
  setTimeout(() => renderFapVehiclesSelector(getSelectedFapVehicleIds()), 250);

  populateUfSelects();
  populateGruposDatalist();
  populateEditor();
  fitZoom();
  window.addEventListener('resize', fitZoom);

  // INVOICING_TYPE_LISTENERS_V1
  if ($('filtroHistExecutivo')) {
    $('filtroHistExecutivo').addEventListener('change', () => {
      if (typeof renderHistoricoTab === 'function') renderHistoricoTab();
    });
  }
  if ($('filtroHistTipoFaturamento')) {
    $('filtroHistTipoFaturamento').addEventListener('change', () => {
      if (typeof renderHistoricoTab === 'function') renderHistoricoTab();
    });
  }
  if ($('relTipoFaturamento')) {
    $('relTipoFaturamento').addEventListener('change', () => {
      if (typeof loadRelatorioTab === 'function') loadRelatorioTab();
    });
  }
})();
