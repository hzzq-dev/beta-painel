@php
  $subUser = $user ?? auth()->user();
  $subTools = $planningTools ?? (\Illuminate\Support\Facades\Schema::hasTable('planning_tools')
      ? \App\Models\PlanningTool::visibleForUser($subUser)
      : collect());
  $subShowGen = $showProposalGenerator ?? \App\Models\ModuleSetting::isEnabled('portal_planning_proposal_generator', false);
  $subShowStudio = $showStudioBtn ?? \App\Models\ModuleSetting::isEnabled('portal_planning_studio', true);
  $subShowPricing = $showPricingBtn ?? \App\Models\ModuleSetting::isEnabled('portal_planning_pricing', true);
  $subShowAnnual = $showAnnualBtn ?? \App\Models\ModuleSetting::isEnabled('portal_planning_annual', true);
  $subActive = $activeSection ?? ($subShowGen ? 'propostas' : 'hub');
  $subCanManage = $subUser && method_exists($subUser, 'hasPermission') && $subUser->hasPermission('admin_planning');
  $subHasItems = $subShowGen || $subShowStudio || $subShowPricing || $subShowAnnual || $subTools->isNotEmpty() || $subCanManage;
@endphp

@once
<style>
  .plan-subnav-wrap {
    background: #ffffff;
    border-bottom: 1px solid #e2e8f0;
    padding: 9px 22px;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
  }
  .plan-subnav-list {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 7px;
  }
  .plan-subnav-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 13px;
    border-radius: 8px;
    border: 1px solid #cbd5e1;
    background: #f8fafc;
    color: #1e293b !important;
    font-size: 12.5px;
    font-weight: 700;
    text-decoration: none !important;
    line-height: 1.2;
    transition: background .15s, border-color .15s, color .15s;
    white-space: nowrap;
  }
  .plan-subnav-pill:hover {
    background: #eff6ff;
    border-color: #93c5fd;
    color: #1d4ed8 !important;
  }
  .plan-subnav-pill.is-active {
    background: #0f172a;
    border-color: #0f172a;
    color: #ffffff !important;
  }
  .plan-subnav-badge {
    font-size: 10px;
    font-weight: 800;
    padding: 1px 6px;
    border-radius: 999px;
    background: #dbeafe;
    color: #1d4ed8;
    text-transform: uppercase;
    letter-spacing: .03em;
  }
  .plan-subnav-pill.is-active .plan-subnav-badge {
    background: rgba(255, 255, 255, 0.22);
    color: #ffffff;
  }
  .plan-subnav-manage {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 6px 11px;
    border-radius: 8px;
    border: 1px dashed #94a3b8;
    background: transparent;
    color: #475569 !important;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none !important;
    white-space: nowrap;
  }
  .plan-subnav-manage:hover {
    border-color: #2563eb;
    color: #1d4ed8 !important;
    background: #eff6ff;
  }
  /* Evita duplicar o botão do Estúdio dentro da barra antiga do gerador */
  .plan-topbar a[href*="/planejamento/estudio"] {
    display: none !important;
  }
</style>
@endonce

@php $subHasItems = true; @endphp
@if($subHasItems)
<div class="plan-subnav-wrap no-print">
  <nav class="plan-subnav-list" aria-label="Opções de Planejamento">
    <a href="{{ route('portal.planning.pauta') }}" class="plan-subnav-pill {{ $subActive === 'pauta' ? 'is-active' : '' }}">
      Gestão de Pauta
    </a>
    @foreach($subTools as $tool)
      @php
        $isExt = $tool->tool_type === 'link';
        $isAct = ! $isExt && $subActive === $tool->slug;
      @endphp
      <a
        href="{{ $tool->href() }}"
        @if($isExt && $tool->open_in_new_tab) target="_blank" rel="noopener noreferrer" @endif
        class="plan-subnav-pill {{ $isAct ? 'is-active' : '' }}"
      >
        <span>{{ $tool->title }}</span>
        @if(filled($tool->badge_text))
          <span class="plan-subnav-badge">{{ $tool->badge_text }}</span>
        @endif
        @if($isExt)
          <span style="font-size:11px;opacity:.7;">↗</span>
        @endif
      </a>
    @endforeach

    @if($subShowPricing)
      <a href="{{ route('portal.pricing.index') }}" class="plan-subnav-pill {{ $subActive === 'precificacao' ? 'is-active' : '' }}">
        Precificação
      </a>
    @endif

    @if($subShowAnnual)
      <a href="{{ route('portal.planning.annual') }}" class="plan-subnav-pill {{ $subActive === 'anual' ? 'is-active' : '' }}">
        Planejamento Anual (YoY)
      </a>
    @endif

    @if($subShowGen)
      <a
        href="{{ route('portal.planning.index', ['opcao' => 'propostas']) }}"
        class="plan-subnav-pill {{ $subActive === 'propostas' ? 'is-active' : '' }}"
      >
        Gerador de Propostas
      </a>
    @endif

    @if($subShowStudio)
      <a href="{{ route('portal.planning.studio') }}" class="plan-subnav-pill">
        Estúdio Visual 16:9
      </a>
    @endif
  </nav>

  @if($subCanManage)
    <a href="{{ url('/admin/planning-tools') }}" class="plan-subnav-manage">
      + Gerenciar Opções
    </a>
  @endif
</div>
@endif

