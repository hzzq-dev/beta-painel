<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>OPEC — {{ \App\Models\ModuleSetting::getValue('portal_brand_name', 'Rede Pampa') }}</title>
  <style>
    * { box-sizing: border-box; }
    body { margin: 0; font-family: Inter, 'Segoe UI', system-ui, sans-serif; background: #f1f5f9; color: #0f172a; }
    .opec-hub-box { max-width: 680px; margin: 48px auto; background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 28px; text-align: center; box-shadow: 0 2px 8px rgba(15,23,42,.05); }
    .opec-hub-btn { display: inline-flex; align-items: center; gap: 6px; padding: 10px 16px; border-radius: 9px; background: #0f172a; color: #fff; text-decoration: none; font-size: 13px; font-weight: 700; margin-top: 12px; }
  </style>
  @include('portal.partials.pwa-head')
</head>
<body>
  @include('portal.partials.menu-v2-styles')
  <header class="portal-header-v2 no-print">
    @include('portal.partials.topbar-main', ['activeModule' => 'opec'])
  </header>
  @include('portal.partials.opec-subnav', ['activeSection' => 'hub'])

  <main style="padding: 0 18px;">
    <div class="opec-hub-box">
      <h1 style="margin:0 0 8px;font-size:20px;">Módulo OPEC</h1>
      <p style="margin:0;font-size:13.5px;color:#475569;">Nenhuma ferramenta está habilitada no momento. Ative as ferramentas em <strong>Admin → Módulos, Menus &amp; Logo</strong>.</p>
      @if(\App\Models\ModuleSetting::isEnabled('portal_opec_editais', true))
        <a href="{{ route('portal.opec.editais') }}" class="opec-hub-btn">Abrir Gerador de Editais</a>
      @endif
      @if(\App\Models\ModuleSetting::isEnabled('portal_opec_gam', true))
        <a href="{{ route('portal.opec.gam') }}" class="opec-hub-btn" style="margin-left:8px;">Relatórios Ad Manager</a>
      @endif
    </div>
  </main>
</body>
</html>
