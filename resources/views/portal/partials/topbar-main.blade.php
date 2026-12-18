@php
  $topUser = auth()->user();
  $topCanAdmin = $topUser && method_exists($topUser, 'canAccessAdminPanel')
      ? $topUser->canAccessAdminPanel()
      : ($topUser && method_exists($topUser, 'isAdminOrManager') && $topUser->isAdminOrManager());
  $portalLogoUrl = \App\Models\ModuleSetting::portalLogoUrl();
  $brandName = \App\Models\ModuleSetting::getValue('portal_brand_name', 'Rede Pampa') ?: 'Rede Pampa';
  $brandSubtitle = \App\Models\ModuleSetting::getValue('portal_brand_subtitle', 'Portal Comercial') ?: 'Portal Comercial';
  $activeMod = $activeModule ?? '';

  $canPi = \App\Models\ModuleSetting::isEnabled('module_pi') && $topUser && $topUser->canAccessCommercial();
  $canPlanning = \App\Models\ModuleSetting::isEnabled('module_planning') && $topUser && $topUser->canAccessPlanning();
  $canAlloc = \App\Models\ModuleSetting::isEnabled('module_allocations') && $topUser && (! method_exists($topUser, 'canAccessAllocations') || $topUser->canAccessAllocations());
  $canCrm = \App\Models\ModuleSetting::isEnabled('module_crm') && $topUser && $topUser->canAccessCrm();
  $canOpec = \App\Models\ModuleSetting::isEnabled('module_opec') && $topUser && method_exists($topUser, 'canAccessOpec') && $topUser->canAccessOpec();
  $canFinance = \App\Models\ModuleSetting::isEnabled('module_finance') && $topUser && $topUser->canAccessFinance();

  $homeUrl = $topUser && method_exists($topUser, 'defaultHomeUrl')
      ? $topUser->defaultHomeUrl()
      : route('portal.orders.index');
  $roleLabel = $topUser && method_exists($topUser, 'profileLabel')
      ? $topUser->profileLabel()
      : ($topCanAdmin ? 'Administração' : 'Executivo');
@endphp

@once
<style>
  .portal-header-v2,
  .portal-header-v2 * {
    box-sizing: border-box;
    font-family: Inter, 'Segoe UI', system-ui, -apple-system, sans-serif;
  }
  .portal-header-v2 .portal-brand-logo-img {
    max-height: 38px;
    max-width: 190px;
    width: auto;
    height: auto;
    object-fit: contain;
    display: block;
  }
  .portal-header-v2 .portal-primary-btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    line-height: 1.2;
    white-space: nowrap;
    font-family: inherit;
    text-decoration: none;
  }
</style>
@endonce

<div class="portal-bar-main">
  <a href="{{ $homeUrl }}" class="portal-brand-slot" title="{{ $brandSubtitle }} — {{ $brandName }}">
    @if($portalLogoUrl)
      <img src="{{ $portalLogoUrl }}" alt="{{ $brandName }}" class="portal-brand-logo-img" />
    @else
      <span class="portal-brand-fallback-badge">RP</span>
      <span class="portal-brand-fallback-text">
        <strong>{{ $brandName }}</strong>
        <small>{{ $brandSubtitle }}</small>
      </span>
    @endif
  </a>

  <nav class="portal-primary-nav" aria-label="Navegação Principal">
    @if($canPi)
      @if($activeMod === 'pi')
        <button type="button" id="btnPrimaryPi" class="portal-primary-btn is-active" data-primary-module="pi">
          PI (Inclusão/Criação)
          <span class="portal-caret">▾</span>
        </button>
      @else
        <a href="{{ route('portal.orders.index') }}" class="portal-primary-btn">PI (Inclusão/Criação)</a>
      @endif
    @endif

    @if($canPlanning)
      <a href="{{ route('portal.planning.index') }}" class="portal-primary-btn {{ $activeMod === 'planning' ? 'is-active' : '' }}">Planejamento</a>
    @endif

    @if($canAlloc)
      <a href="{{ route('portal.allocations.index') }}" class="portal-primary-btn {{ $activeMod === 'allocations' ? 'is-active' : '' }}">Gestão de Rateio</a>
    @endif

    @if($canCrm)
      <a href="{{ route('portal.crm.index') }}" class="portal-primary-btn {{ $activeMod === 'crm' ? 'is-active' : '' }}">CRM</a>
    @endif

    @if($canOpec)
      <a href="{{ route('portal.opec.index') }}" class="portal-primary-btn {{ $activeMod === 'opec' ? 'is-active' : '' }}">OPEC</a>
    @endif

    @if($canFinance)
      @if($activeMod === 'pi')
        <button type="button" class="btn btn-tab portal-primary-btn portal-fin-btn" data-tab="relatorio">Meu Financeiro</button>
      @else
        <a href="{{ route('portal.orders.index') }}?tab=financeiro" class="portal-primary-btn">Meu Financeiro</a>
      @endif
    @endif
  </nav>

  <div class="portal-user-zone">
    <div class="portal-user-info">
      <span class="portal-user-name">{{ $topUser->name ?? '' }}</span>
      <span class="portal-user-role">{{ $roleLabel }}</span>
    </div>
    @if($topCanAdmin)
      <a href="/admin" class="portal-util-btn portal-util-admin">Admin</a>
    @endif
    <form method="POST" action="{{ route('logout') }}" style="margin:0;">
      @csrf
      <button type="submit" class="portal-util-btn portal-util-logout">Sair</button>
    </form>
  </div>
</div>
