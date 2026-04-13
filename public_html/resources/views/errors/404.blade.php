<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Página não encontrada — ERParts</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500;9..40,600&display=swap" rel="stylesheet">

    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'DM Sans', system-ui, sans-serif;
            background: #f4f6fa;
            color: #111827;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 32px 16px;
        }

        .card {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 16px;
            box-shadow: 0 4px 24px rgba(0,0,0,.06);
            padding: 56px 48px;
            max-width: 520px;
            width: 100%;
            text-align: center;
        }

        /* Logo mark */
        .logo {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            margin-bottom: 40px;
        }
        .logo__mark rect { fill: #e63946; }
        .logo__name {
            font-size: 1.15rem;
            font-weight: 600;
            color: #111827;
            letter-spacing: -.3px;
        }

        /* 404 number */
        .err-code {
            font-size: 6rem;
            font-weight: 700;
            line-height: 1;
            color: #e63946;
            letter-spacing: -4px;
        }

        /* Divider dot */
        .err-code span {
            color: #e5e7eb;
            letter-spacing: 0;
        }

        .err-title {
            margin-top: 16px;
            font-size: 1.2rem;
            font-weight: 600;
            color: #111827;
        }

        .err-desc {
            margin-top: 10px;
            font-size: .9rem;
            color: #6b7280;
            line-height: 1.6;
        }

        /* Icon */
        .icon-wrap {
            width: 72px;
            height: 72px;
            background: rgba(230,57,70,.08);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 24px;
        }

        /* Actions */
        .actions {
            margin-top: 32px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 11px 24px;
            border-radius: 8px;
            font-family: inherit;
            font-size: .88rem;
            font-weight: 500;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid transparent;
            transition: background .15s, border-color .15s, color .15s;
        }

        .btn--primary {
            background: #e63946;
            color: #fff;
            border-color: #e63946;
        }
        .btn--primary:hover { background: #c1121f; border-color: #c1121f; }

        .btn--secondary {
            background: #fff;
            color: #374151;
            border-color: #d1d5db;
        }
        .btn--secondary:hover { background: #f9fafb; border-color: #9ca3af; }

        /* Footer */
        .footer {
            margin-top: 40px;
            font-size: .76rem;
            color: #9ca3af;
        }

        @media (max-width: 480px) {
            .card { padding: 40px 24px; }
            .err-code { font-size: 4.5rem; }
        }
    </style>
</head>
<body>

<div class="card">

    {{-- Logo --}}
    <a href="{{ auth()->check() ? route('dashboard') : url('/') }}" class="logo">
        <svg class="logo__mark" width="28" height="28" viewBox="0 0 36 36" fill="none">
            <rect width="36" height="36" rx="10"/>
            <path d="M8 10h12a6 6 0 010 12H8V10z" fill="white" opacity=".9"/>
            <path d="M14 22h10a4 4 0 010 8H14v-8z" fill="white" opacity=".6"/>
            <circle cx="27" cy="12" r="3" fill="white" opacity=".4"/>
        </svg>
        <span class="logo__name">ERParts</span>
    </a>

    {{-- Ícone --}}
    <div class="icon-wrap">
        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#e63946" stroke-width="1.6">
            <circle cx="11" cy="11" r="8"/>
            <line x1="21" y1="21" x2="16.65" y2="16.65"/>
            <line x1="11" y1="8" x2="11" y2="11"/>
            <line x1="11" y1="14" x2="11.01" y2="14"/>
        </svg>
    </div>

    {{-- Código --}}
    <div class="err-code">404</div>

    {{-- Texto --}}
    <p class="err-title">Página não encontrada</p>
    <p class="err-desc">
        O endereço que você tentou acessar não existe ou foi movido.<br>
        Verifique o link ou use os atalhos abaixo.
    </p>

    {{-- Ações --}}
    <div class="actions">
        @auth
            <a href="{{ route('dashboard') }}" class="btn btn--primary">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/>
                    <rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>
                </svg>
                Ir para o Dashboard
            </a>
            <a href="javascript:history.back()" class="btn btn--secondary">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polyline points="15 18 9 12 15 6"/>
                </svg>
                Voltar à página anterior
            </a>
        @else
            <a href="{{ url('/') }}" class="btn btn--primary">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/>
                    <polyline points="9 22 9 12 15 12 15 22"/>
                </svg>
                Voltar ao início
            </a>
        @endauth
    </div>

</div>

<p class="footer">© {{ date('Y') }} ERParts — Todos os direitos reservados</p>

</body>
</html>
