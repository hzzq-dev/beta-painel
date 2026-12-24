@php
  $subActive = $activeSection ?? 'gerador';
  $showEditais = \App\Models\ModuleSetting::isEnabled('portal_opec_editais', true);
  $showGam = \App\Models\ModuleSetting::isEnabled('portal_opec_gam', true);
@endphp

@once
<style>
  .opec-subnav {
    background: #ffffff;
    border-bottom: 1px solid #e2e8f0;
    padding: 8px 18px;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
    flex-shrink: 0;
    font-family: Inter, 'Segoe UI', system-ui, -apple-system, sans-serif;
  }
  .opec-subnav-label {
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: .06em;
    color: #64748b;
    margin-right: 4px;
  }
  .opec-subnav-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 12px;
    border-radius: 8px;
    font-size: 12.5px;
    font-weight: 700;
    color: #334155;
    background: #f1f5f9;
    border: 1px solid #e2e8f0;
    text-decoration: none;
    line-height: 1.2;
    cursor: pointer;
    transition: background .15s, color .15s, border-color .15s;
  }
  .opec-subnav-pill:hover {
    background: #e2e8f0;
    color: #0f172a;
  }
  .opec-subnav-pill.is-active {
    background: #0f172a;
    border-color: #0f172a;
    color: #ffffff;
  }
  .opec-pill-badge {
    background: rgba(148,163,184,.25);
    padding: 1px 6px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 800;
  }
  .opec-subnav-pill.is-active .opec-pill-badge {
    background: rgba(255,255,255,.22);
    color: #fff;
  }
</style>
@endonce

<nav class="opec-subnav no-print" aria-label="Ferramentas OPEC">
  <span class="opec-subnav-label">OPEC</span>
  @if($showEditais)
    <a href="{{ route('portal.opec.editais', ['aba' => 'gerador']) }}" data-opec-tab="gerador" class="opec-subnav-pill {{ $subActive === 'gerador' ? 'is-active' : '' }}">
      Gerador de Editais
    </a>
    <a href="{{ route('portal.opec.editais', ['aba' => 'lista']) }}" data-opec-tab="lista" class="opec-subnav-pill {{ $subActive === 'lista' ? 'is-active' : '' }}">
      Editais Salvos <span id="badgeEditaisCount" class="opec-pill-badge">0</span>
    </a>
    <a href="{{ route('portal.opec.editais', ['aba' => 'montador']) }}" data-opec-tab="montador" class="opec-subnav-pill {{ $subActive === 'montador' ? 'is-active' : '' }}">
      Montador de Faixa (Calhau)
    </a>
    <a href="{{ route('portal.opec.editais', ['aba' => 'calhaus']) }}" data-opec-tab="calhaus" class="opec-subnav-pill {{ $subActive === 'calhaus' ? 'is-active' : '' }}">
      Biblioteca de Calhaus <span id="badgeCalhausCount" class="opec-pill-badge">0</span>
    </a>
  @endif
  @if($showGam)
    <a href="{{ route('portal.opec.gam') }}" class="opec-subnav-pill {{ $subActive === 'gam' ? 'is-active' : '' }}">
      Relatórios Ad Manager
    </a>
  @endif
</nav>
