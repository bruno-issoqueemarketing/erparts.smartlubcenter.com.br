@extends('layouts.app')
@section('title', 'Meu Perfil')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Meu Perfil</h1>
        <p class="page-subtitle">Gerencie suas informações pessoais</p>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;max-width:900px;">

    {{-- Dados pessoais --}}
    <div class="card">
        <div class="card__header">Dados Pessoais</div>
        <div class="card__body">
            <form method="POST" action="{{ route('perfil.update') }}" enctype="multipart/form-data">
                @csrf @method('PUT')

                <div style="display:flex;flex-direction:column;gap:18px;">

                    {{-- Avatar --}}
                    <div style="display:flex;align-items:center;gap:16px;">
                        <div style="width:64px;height:64px;border-radius:50%;background:rgba(230,57,70,.12);border:2px solid #e5e7eb;display:flex;align-items:center;justify-content:center;font-size:1.3rem;font-weight:700;color:#e63946;overflow:hidden;flex-shrink:0;">
                            @if($usuario->foto)
                                <img src="{{ asset($usuario->foto) }}" style="width:100%;height:100%;object-fit:cover;">
                            @else
                                {{ $usuario->inicial_nome }}
                            @endif
                        </div>
                        <div>
                            <label class="btn btn--secondary btn--sm" style="cursor:pointer;">
                                Alterar foto
                                <input type="file" name="foto" accept="image/*" style="display:none;" onchange="this.closest('form').submit()">
                            </label>
                            <p style="font-size:.75rem;color:#9ca3af;margin-top:4px;">JPG, PNG ou WEBP · máx 2MB</p>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label required">Nome completo</label>
                        <input type="text" name="nome_completo" class="form-control" value="{{ old('nome_completo', $usuario->nome_completo) }}" required>
                        @error('nome_completo')<span style="color:#e63946;font-size:.78rem;">{{ $message }}</span>@enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label">E-mail</label>
                        <input type="email" class="form-control" value="{{ $usuario->email }}" disabled style="background:#f9fafb;color:#9ca3af;">
                        <span style="font-size:.75rem;color:#9ca3af;">O e-mail não pode ser alterado aqui.</span>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Perfil de acesso</label>
                        <input type="text" class="form-control" value="{{ $usuario->permissao?->nome ?? '—' }}" disabled style="background:#f9fafb;color:#9ca3af;">
                    </div>

                    <button type="submit" class="btn btn--primary">Salvar alterações</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Alterar senha --}}
    <div class="card">
        <div class="card__header">Alterar Senha</div>
        <div class="card__body">
            <form method="POST" action="{{ route('perfil.senha') }}">
                @csrf @method('PUT')

                <div style="display:flex;flex-direction:column;gap:18px;">

                    <div class="form-group">
                        <label class="form-label required">Senha atual</label>
                        <input type="password" name="senha_atual" class="form-control" required>
                        @error('senha_atual')<span style="color:#e63946;font-size:.78rem;">{{ $message }}</span>@enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label required">Nova senha</label>
                        <input type="password" name="nova_senha" class="form-control" required>
                        <span style="font-size:.75rem;color:#9ca3af;">Mínimo 8 caracteres, letras maiúsculas, números e símbolos.</span>
                        @error('nova_senha')<span style="color:#e63946;font-size:.78rem;">{{ $message }}</span>@enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label required">Confirmar nova senha</label>
                        <input type="password" name="nova_senha_confirmation" class="form-control" required>
                    </div>

                    <button type="submit" class="btn btn--primary">Alterar senha</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
