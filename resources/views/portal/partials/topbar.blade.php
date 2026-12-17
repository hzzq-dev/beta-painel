@include('portal.partials.menu-v2-styles')
<header class="portal-header-v2 no-print">
  @include('portal.partials.topbar-main', ['activeModule' => $activeModule ?? ''])
</header>
