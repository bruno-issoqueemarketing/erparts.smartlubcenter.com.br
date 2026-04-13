<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — ERParts</title>
    <link rel="manifest" href="/manifest.json">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500;9..40,600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/erparts.css') }}">
    <style>
        body { background: #0f172a; display: flex; align-items: center; justify-content: center; min-height: 100vh; }

        .login-wrap {
            display: grid;
            grid-template-columns: 1fr 1fr;
            width: 860px;
            max-width: calc(100vw - 32px);
            min-height: 520px;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 32px 80px rgba(0,0,0,.4);
        }

        /* Lado esquerdo — visual */
        .login-visual {
            background: linear-gradient(145deg, #1a0a0c 0%, #2d0f12 40%, #0f172a 100%);
            padding: 48px 40px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
        }
        .login-visual::before {
            content: '';
            position: absolute;
            width: 320px; height: 320px;
            background: radial-gradient(circle, rgba(230,57,70,.25) 0%, transparent 70%);
            top: -60px; right: -60px;
            pointer-events: none;
        }
        .login-visual::after {
            content: '';
            position: absolute;
            width: 200px; height: 200px;
            background: radial-gradient(circle, rgba(230,57,70,.15) 0%, transparent 70%);
            bottom: 40px; left: 20px;
            pointer-events: none;
        }

        .login-brand { display: flex; align-items: center; gap: 12px; z-index: 1; }
        .login-brand__mark {
            width: 40px; height: 40px;
            background: #e63946;
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
        }
        .login-brand__name { font-size: 1.3rem; font-weight: 700; color: #fff; letter-spacing: -.3px; }

        .login-visual__content { z-index: 1; }
        .login-visual__headline {
            font-size: 1.7rem;
            font-weight: 600;
            color: #fff;
            line-height: 1.35;
            margin-bottom: 14px;
        }
        .login-visual__headline em { color: #e63946; font-style: normal; }
        .login-visual__desc { font-size: .9rem; color: rgba(255,255,255,.5); line-height: 1.7; }

        .login-features { display: flex; flex-direction: column; gap: 10px; z-index: 1; }
        .login-feature { display: flex; align-items: center; gap: 10px; }
        .login-feature__dot {
            width: 6px; height: 6px;
            border-radius: 50%;
            background: #e63946;
            flex-shrink: 0;
        }
        .login-feature span { font-size: .82rem; color: rgba(255,255,255,.55); }

        /* Lado direito — formulário */
        .login-form-side {
            background: #ffffff;
            padding: 48px 44px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .login-form-side h1 { font-size: 1.5rem; font-weight: 600; color: #111827; margin-bottom: 4px; }
        .login-form-side p  { font-size: .875rem; color: #6b7280; margin-bottom: 32px; }

        .login-form { display: flex; flex-direction: column; gap: 18px; }

        .login-input-group { display: flex; flex-direction: column; gap: 6px; }
        .login-input-group label { font-size: .82rem; font-weight: 500; color: #374151; }

        .login-input {
            height: 44px;
            padding: 0 14px;
            border: 1.5px solid #e5e7eb;
            border-radius: 10px;
            font-size: .9rem;
            color: #111827;
            background: #f9fafb;
            transition: border-color .15s, background .15s, box-shadow .15s;
            width: 100%;
            font-family: inherit;
        }
        .login-input:focus {
            outline: none;
            border-color: #e63946;
            background: #fff;
            box-shadow: 0 0 0 3px rgba(230,57,70,.1);
        }
        .login-input::placeholder { color: #9ca3af; }

        .login-input-wrap { position: relative; }
        .login-input-wrap .login-input { padding-right: 44px; }
        .btn-toggle-senha {
            position: absolute; right: 12px; top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
            padding: 4px;
            transition: color .15s;
        }
        .btn-toggle-senha:hover { color: #374151; }

        .login-options { display: flex; align-items: center; justify-content: space-between; }
        .login-lembrar { display: flex; align-items: center; gap: 8px; font-size: .82rem; color: #6b7280; cursor: pointer; }
        .login-lembrar input { accent-color: #e63946; width: 15px; height: 15px; }

        .btn-login {
            height: 46px;
            background: #e63946;
            color: #fff;
            border: none;
            border-radius: 10px;
            font-size: .95rem;
            font-weight: 600;
            cursor: pointer;
            transition: background .15s, transform .1s;
            letter-spacing: .01em;
            font-family: inherit;
        }
        .btn-login:hover { background: #c1121f; }
        .btn-login:active { transform: scale(.99); }

        .login-error {
            background: rgba(230,57,70,.08);
            border: 1px solid rgba(230,57,70,.25);
            border-radius: 8px;
            padding: 10px 14px;
            font-size: .83rem;
            color: #9f1239;
        }

        @media (max-width: 640px) {
            .login-wrap { grid-template-columns: 1fr; }
            .login-visual { display: none; }
            .login-form-side { padding: 36px 24px; }
        }
    </style>
</head>
<body>

<div class="login-wrap">

    {{-- Visual esquerdo --}}
    <div class="login-visual">
        <div class="login-brand">
            <div class="login-brand__mark">
                <svg width="22" height="22" viewBox="0 0 36 36" fill="none">
                    <path d="M8 10h12a6 6 0 010 12H8V10z" fill="white" opacity=".9"/>
                    <path d="M14 22h10a4 4 0 010 8H14v-8z" fill="white" opacity=".6"/>
                </svg>
            </div>
            <span class="login-brand__name">ERParts</span>
        </div>

        <div class="login-visual__content">
            <h2 class="login-visual__headline">Gestão completa para <em>oficinas</em> e autopeças</h2>
            <p class="login-visual__desc">Controle de OS, PDV, estoque, financeiro e muito mais em uma plataforma integrada.</p>
        </div>

        <div class="login-features">
            <div class="login-feature"><div class="login-feature__dot"></div><span>Ordens de Serviço com assinatura digital</span></div>
            <div class="login-feature"><div class="login-feature__dot"></div><span>PDV com controle de estoque em tempo real</span></div>
            <div class="login-feature"><div class="login-feature__dot"></div><span>Integração WhatsApp + NF-e + NFS-e</span></div>
            <div class="login-feature"><div class="login-feature__dot"></div><span>Multiempresa com dados compartilhados</span></div>
        </div>
    </div>

    {{-- Formulário --}}
    <div class="login-form-side">
        <h1>Bem-vindo de volta</h1>
        <p>Entre com suas credenciais para acessar o sistema</p>

        @if($errors->any())
            <div class="login-error">{{ $errors->first() }}</div>
        @endif

        <form class="login-form" method="POST" action="{{ route('login.store') }}">
            @csrf

            <div class="login-input-group">
                <label for="email">E-mail</label>
                <input type="email" id="email" name="email" class="login-input"
                       value="{{ old('email') }}" placeholder="seu@email.com.br"
                       autocomplete="email" autofocus required>
            </div>

            <div class="login-input-group">
                <label for="senha">Senha</label>
                <div class="login-input-wrap">
                    <input type="password" id="senha" name="senha" class="login-input"
                           placeholder="••••••••" autocomplete="current-password" required>
                    <button type="button" class="btn-toggle-senha" id="toggle-senha" aria-label="Mostrar senha">
                        <svg id="eye-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                    </button>
                </div>
            </div>

            <div class="login-options">
                <label class="login-lembrar">
                    <input type="checkbox" name="lembrar" value="1"> Lembrar de mim
                </label>
            </div>

            <button type="submit" class="btn-login">Entrar no sistema</button>
        </form>
    </div>

</div>

<script>
document.getElementById('toggle-senha')?.addEventListener('click', function() {
    const input = document.getElementById('senha');
    const icon  = document.getElementById('eye-icon');
    if (input.type === 'password') {
        input.type = 'text';
        icon.innerHTML = '<path d="M17.94 17.94A10.07 10.07 0 0112 20c-7 0-11-8-11-8a18.45 18.45 0 015.06-5.94M9.9 4.24A9.12 9.12 0 0112 4c7 0 11 8 11 8a18.5 18.5 0 01-2.16 3.19m-6.72-1.07a3 3 0 11-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/>';
    } else {
        input.type = 'password';
        icon.innerHTML = '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>';
    }
});
</script>

</body>
</html>
