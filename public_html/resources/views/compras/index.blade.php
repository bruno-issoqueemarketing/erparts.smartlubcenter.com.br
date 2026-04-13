@extends('layouts.app')
@section('title', 'Compras')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Compras</h1>
        <p class="page-subtitle">Notas fiscais de entrada</p>
    </div>
    <button class="btn btn--primary">Dar Entrada</button>
</div>

<div class="card">
    <div class="card__body" style="text-align:center;padding:60px 20px;">
        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#d1d5db" stroke-width="1.5" style="margin-bottom:16px;">
            <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/>
            <polyline points="14 2 14 8 20 8"/>
        </svg>
        <p style="color:#9ca3af;font-size:.95rem;margin-bottom:8px;">Nenhum registro encontrado</p>
        <p style="color:#d1d5db;font-size:.82rem;">Esta tela está em desenvolvimento.</p>
    </div>
</div>
@endsection
