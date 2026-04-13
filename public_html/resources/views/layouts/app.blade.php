<!DOCTYPE html>
<html lang="pt-BR" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'ERParts') — ERParts</title>

    {{-- PWA --}}
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#0f172a">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">

    {{-- Fonte: DM Sans (body) + DM Mono (código) --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;0,9..40,600;1,9..40,400&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">

    {{-- Select2, SweetAlert2 --}}
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">

    {{-- CSS principal do ERParts --}}
    <link rel="stylesheet" href="{{ asset('css/erparts.css') }}">

    @stack('styles')
</head>
<body>

{{-- =========================================================
     PWA install prompt
     ========================================================= --}}
<div id="pwa-prompt" class="pwa-prompt" style="display:none">
    <div class="pwa-prompt__icon">
        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
            <path d="M12 18.5a6.5 6.5 0 100-13 6.5 6.5 0 000 13z"/>
            <path d="M12 2v2M12 20v2M4.22 4.22l1.42 1.42M18.36 18.36l1.42 1.42M2 12h2M20 12h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42"/>
        </svg>
    </div>
    <div class="pwa-prompt__text">
        <strong>Instale o ERParts</strong>
        <span>Acesse mais rápido direto da tela inicial</span>
    </div>
    <button class="btn-pwa-install" id="pwa-install-btn">Instalar</button>
    <button class="btn-pwa-dismiss" id="pwa-dismiss-btn">Agora não</button>
</div>

{{-- =========================================================
     Wrapper principal
     ========================================================= --}}
<div class="erp-wrapper" id="erp-wrapper">

    {{-- Sidebar --}}
    @include('layouts.sidebar')

    {{-- Conteúdo principal --}}
    <div class="erp-main" id="erp-main">

        {{-- Top Header --}}
        @include('layouts.header')

        {{-- Área de conteúdo --}}
        <main class="erp-content">
            @yield('content')
        </main>

    </div>
</div>

{{-- SweetAlert2 flash --}}
@if(session('sweetalert'))
    @php $sa = session('sweetalert'); @endphp
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            Swal.fire({
                icon: '{{ $sa['tipo'] }}',
                title: '{{ $sa['tipo'] === 'success' ? 'Sucesso!' : 'Erro!' }}',
                text: '{{ $sa['mensagem'] }}',
                timer: {{ $sa['tipo'] === 'success' ? 2500 : 0 }},
                timerProgressBar: {{ $sa['tipo'] === 'success' ? 'true' : 'false' }},
                showConfirmButton: {{ $sa['tipo'] !== 'success' ? 'true' : 'false' }},
                toast: true,
                position: 'top-end',
            });
        });
    </script>
@endif

{{-- Scripts --}}
<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
<script src="{{ asset('js/erparts.js') }}"></script>

@stack('scripts')

</body>
</html>
