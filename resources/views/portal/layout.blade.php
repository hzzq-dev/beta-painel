<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Comercial Rede Pampa')</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: #f1f5f9;
            color: #0f172a;
            font-size: 14px;
        }
        .topbar {
            background: #0f172a;
            color: #fff;
            padding: 12px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }
        .topbar-left { display: flex; align-items: center; gap: 14px; }
        .logo-pill {
            background: #b91c1c;
            color: #fff;
            font-weight: 700;
            font-size: 12px;
            letter-spacing: .6px;
            text-transform: uppercase;
            padding: 5px 10px;
            border-radius: 6px;
            text-decoration: none;
        }
        .topbar-title { font-weight: 600; font-size: 15px; color: #f8fafc; }
        .topbar-right { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
        .user-chip { font-size: 13px; color: #cbd5e1; }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 7px;
            border: 1px solid transparent;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: background .15s;
        }
        .btn-primary { background: #b91c1c; color: #fff; }
        .btn-primary:hover { background: #991b1b; }
        .btn-dark { background: #1e293b; color: #fff; border-color: #334155; }
        .btn-dark:hover { background: #334155; }
        .btn-outline { background: #fff; color: #334155; border-color: #cbd5e1; }
        .btn-outline:hover { background: #f8fafc; }
        .btn-success { background: #15803d; color: #fff; }
        .btn-success:hover { background: #166534; }
        .btn-sm { padding: 5px 10px; font-size: 12px; }
        .container { max-width: 1480px; margin: 0 auto; padding: 20px 24px 48px; }
        .card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 18px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        }
        .alert-success {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: #166534;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 16px;
            font-weight: 500;
        }
        .alert-error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 16px;
        }
        .badge {
            display: inline-block;
            padding: 3px 9px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
        }
        .badge-draft { background: #e2e8f0; color: #334155; }
        .badge-pending { background: #fef3c7; color: #92400e; }
        .badge-approved { background: #dcfce7; color: #166534; }
        .badge-invoiced { background: #dbeafe; color: #1e40af; }
        .badge-cancelled { background: #fee2e2; color: #991b1b; }
    </style>
    @stack('styles')
  @include('portal.partials.pwa-head')
</head>
<body>
    <header class="topbar">
        <div class="topbar-left">
            <a href="{{ route('portal.orders.index') }}" class="logo-pill">Rede Pampa</a>
            <span class="topbar-title">Módulo PI — Pedido de Inserção</span>
        </div>
        <div class="topbar-right">
            <span class="user-chip">{{ auth()->user()->name }}</span>
            @if (auth()->user()->isAdminOrManager())
                <a href="/admin" class="btn btn-dark btn-sm">Painel Admin</a>
            @endif
            <form method="POST" action="{{ route('logout') }}" style="margin:0;">
                @csrf
                <button type="submit" class="btn btn-dark btn-sm">Sair</button>
            </form>
        </div>
    </header>

    <main class="container">
        @if (session('success'))
            <div class="alert-success">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert-error">
                <strong>Confira os campos abaixo:</strong>
                <ul style="margin:6px 0 0 18px; padding:0;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    @stack('scripts')
</body>
</html>
