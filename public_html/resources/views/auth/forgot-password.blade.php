<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Esqueci minha senha — ERParts</title>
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
        .login-form-side p  { font-size: .875rem; color: #6b7280; margin-bottom: 32px; line-height: 1.6; }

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

        .login-success {
            background: rgba(16,185,129,.08);
            border: 1px solid rgba(16,185,129,.25);
            border-radius: 8px;
            padding: 10px 14px;
            font-size: .83rem;
            color: #065f46;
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
            <h2 class="login-visual__headline">Recupere o acesso à sua <em>conta</em></h2>
            <p class="login-visual__desc">Enviaremos um link seguro para o seu e-mail. Basta clicar e criar uma nova senha.</p>
        </div>

        <div class="login-features">
            <div class="login-feature"><div class="login-feature__dot"></div><span>Link válido por 60 minutos</span></div>
            <div class="login-feature"><div class="login-feature__dot"></div><span>E-mail enviado com segurança</span></div>
            <div class="login-feature"><div class="login-feature__dot"></div><span>Sem custo adicional</span></div>
        </div>
    </div>

    {{-- Formulário --}}
    <div class="login-form-side">
        <h1>Esqueci minha senha</h1>
        <p>Informe o e-mail da sua conta e enviaremos um link para redefinir sua senha.</p>

        @if (session('status'))
            <div class="login-success">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="login-error">{{ $errors->first() }}</div>
        @endif

        <form class="login-form" method="POST" action="{{ route('password.email') }}">
            @csrf

            <div class="login-input-group">
                <label for="email">E-mail</label>
                <input type="email" id="email" name="email" class="login-input"
                       value="{{ old('email') }}" placeholder="seu@email.com.br"
                       autocomplete="email" autofocus required>
            </div>

            <button type="submit" class="btn-login">Enviar link de redefinição</button>
        </form>

        <a href="{{ route('login') }}" class="link-voltar">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M19 12H5M12 5l-7 7 7 7"/>
            </svg>
            Voltar para o login
        </a>
    </div>

</div>

</body>
</html>
