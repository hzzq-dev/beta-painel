@once
@php
  $pwaVer = is_file(public_path('manifest.json')) ? filemtime(public_path('manifest.json')) : 1;
  $pwaTheme = \App\Models\ModuleSetting::getValue('pwa_theme_color', '#0f172a');
@endphp
<link rel="manifest" href="{{ asset('manifest.json') }}?v={{ $pwaVer }}" />
<meta name="theme-color" content="{{ $pwaTheme }}" />
<meta name="mobile-web-app-capable" content="yes" />
<meta name="apple-mobile-web-app-capable" content="yes" />
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent" />
<link rel="icon" type="image/png" sizes="32x32" href="{{ asset('pwa/favicon-32.png') }}?v={{ $pwaVer }}" />
<link rel="apple-touch-icon" href="{{ asset('pwa/apple-touch-icon.png') }}?v={{ $pwaVer }}" />
<style>
  .pwa-install-btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 6px 11px;
    border-radius: 8px;
    border: 1px solid #38bdf8;
    background: rgba(14, 165, 233, 0.16);
    color: #e0f2fe !important;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    white-space: nowrap;
    line-height: 1.2;
    transition: background .15s, border-color .15s;
  }
  .pwa-install-btn:hover {
    background: #0284c7;
    border-color: #0284c7;
    color: #fff !important;
  }
</style>
<script>
(() => {
  if ('serviceWorker' in navigator && window.isSecureContext) {
    window.addEventListener('load', () => {
      navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {});
    });
  }

  let deferredPrompt = null;

  function isStandalone() {
    return window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
  }

  function mountInstallButton() {
    if (!deferredPrompt || isStandalone() || document.getElementById('btnPwaInstall')) return;
    const zone = document.querySelector('.portal-user-zone');
    if (!zone) return;

    const btn = document.createElement('button');
    btn.id = 'btnPwaInstall';
    btn.type = 'button';
    btn.className = 'pwa-install-btn';
    btn.title = 'Instalar este portal como aplicativo no computador';
    btn.textContent = '⬇ Instalar App';
    btn.addEventListener('click', async () => {
      if (!deferredPrompt) return;
      deferredPrompt.prompt();
      try { await deferredPrompt.userChoice; } catch (_) {}
      deferredPrompt = null;
      btn.remove();
    });

    zone.insertBefore(btn, zone.firstChild);
  }

  window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    deferredPrompt = e;
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', mountInstallButton, { once: true });
    } else {
      mountInstallButton();
    }
  });

  window.addEventListener('appinstalled', () => {
    deferredPrompt = null;
    document.getElementById('btnPwaInstall')?.remove();
  });
})();
</script>
@endonce
