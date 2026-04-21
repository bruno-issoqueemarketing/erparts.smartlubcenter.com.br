<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Redefinir senha — ERParts</title>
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

        .login-brand { display: flex; align-items: center; z-index: 1; }
        .login-brand__logo { height: 56px; width: auto; object-fit: contain; }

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
            background: none;
            border: none;
            cursor: pointer;
            display: flex; align-items: center;
        }
        .btn-toggle-senha:hover { color: #374151; }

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
            margin-bottom: 4px;
        }

        .link-voltar {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: .82rem;
            color: #6b7280;
            text-decoration: none;
            margin-top: 8px;
            transition: color .15s;
        }
        .link-voltar:hover { color: #e63946; }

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
            <img src="{{ asset('images/logotipo.png') }}" alt="ERParts" class="login-brand__logo">
        </div>

        <div class="login-visual__content">
            <h2 class="login-visual__headline">Crie uma <em>nova senha</em> segura</h2>
            <p class="login-visual__desc">Use uma senha forte com letras, números e símbolos para proteger sua conta.</p>
        </div>

        <div class="login-features">
            <div class="login-feature"><div class="login-feature__dot"></div><span>Mínimo de 8 caracteres</span></div>
            <div class="login-feature"><div class="login-feature__dot"></div><span>Senha criptografada com segurança</span></div>
            <div class="login-feature"><div class="login-feature__dot"></div><span>Acesso restabelecido imediatamente</span></div>
        </div>
    </div>

    {{-- Formulário --}}
    <div class="login-form-side">
        <h1>Redefinir senha</h1>
        <p>Crie uma nova senha para a sua conta.</p>

        @if ($errors->any())
            <div class="login-error">{{ $errors->first() }}</div>
        @endif

        <form class="login-form" method="POST" action="{{ route('password.store') }}">
            @csrf

            <input type="hidden" name="token" value="{{ $request->route('token') }}">

            <div class="login-input-group">
                <label for="email">E-mail</label>
                <input type="email" id="email" name="email" class="login-input"
                       value="{{ old('email', $request->email) }}"
                       placeholder="seu@email.com.br"
                       autocomplete="username" autofocus required>
            </div>

            <div class="login-input-group">
                <label for="password">Nova senha</label>
                <div class="login-input-wrap">
                    <input type="password" id="password" name="password" class="login-input"
                           placeholder="••••••••" autocomplete="new-password" required>
                    <button type="button" class="btn-toggle-senha" id="toggle-senha" aria-label="Mostrar senha">
                        <svg id="eye-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                    </button>
                </div>
            </div>

            <div class="login-input-group">
                <label for="password_confirmation">Confirmar nova senha</label>
                <div class="login-input-wrap">
                    <input type="password" id="password_confirmation" name="password_confirmation" class="login-input"
                           placeholder="••••••••" autocomplete="new-password" required>
                    <button type="button" class="btn-toggle-senha" id="toggle-confirmacao" aria-label="Mostrar confirmação">
                        <svg id="eye-icon-confirmacao" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn-login">Redefinir senha</button>
        </form>

        <a href="{{ route('login') }}" class="link-voltar">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M19 12H5M12 5l-7 7 7 7"/>
            </svg>
            Voltar para o login
        </a>
    </div>

</div>

<script>
function toggleSenha(inputId, iconId) {
    const input = document.getElementById(inputId);
    const icon  = document.getElementById(iconId);
    if (!input || !icon) return;
    if (input.type === 'password') {
        input.type = 'text';
        icon.innerHTML = '<path d="M17.94 17.94A10.07 10.07 0 0112 20c-7 0-11-8-11-8a18.45 18.45 0 015.06-5.94M9.9 4.24A9.12 9.12 0 0112 4c7 0 11 8 11 8a18.5 18.5 0 01-2.16 3.19m-6.72-1.07a3 3 0 11-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/>';
    } else {
        input.type = 'password';
        icon.innerHTML = '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>';
    }
}
document.getElementById('toggle-senha')?.addEventListener('click', () => toggleSenha('password', 'eye-icon'));
document.getElementById('toggle-confirmacao')?.addEventListener('click', () => toggleSenha('password_confirmation', 'eye-icon-confirmacao'));
</script>

</body>
</html>
