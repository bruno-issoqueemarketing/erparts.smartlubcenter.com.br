@extends('layouts.app')
@section('title', 'Meu Perfil')

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Meu Perfil</h1>
        <p class="page-subtitle">Gerencie suas informações pessoais e senha de acesso</p>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 2fr;gap:24px;align-items:start;">

    {{-- Card lateral: avatar + info --}}
    <div class="card" style="padding:28px;text-align:center;">
        <div id="preview-perfil-foto"
             style="width:90px;height:90px;border-radius:50%;background:rgba(230,57,70,.1);display:flex;align-items:center;justify-content:center;font-size:1.5rem;font-weight:700;color:#e63946;margin:0 auto 16px;overflow:hidden;">
            @if($usuario->foto)
                <img src="{{ asset($usuario->foto) }}" style="width:100%;height:100%;object-fit:cover;">
            @else
                {{ strtoupper(substr($usuario->nome_completo, 0, 2)) }}
            @endif
        </div>
        <h3 style="font-size:1rem;font-weight:600;margin-bottom:4px;">{{ $usuario->nome_completo }}</h3>
        <p style="font-size:.83rem;color:#9ca3af;margin-bottom:12px;">{{ $usuario->email }}</p>

        @if($usuario->permissao)
            <span style="font-size:.75rem;background:#f1f5f9;padding:4px 12px;border-radius:20px;color:#374151;font-weight:500;">
                {{ $usuario->permissao->nome }}
            </span>
        @endif

        <hr style="border:none;border-top:1px solid #f1f5f9;margin:16px 0;">

        <div style="text-align:left;">
            <p style="font-size:.7rem;color:#9ca3af;text-transform:uppercase;letter-spacing:.05em;margin-bottom:8px;">Empresas com Acesso</p>
            @foreach($usuario->empresas as $emp)
                <div style="display:flex;align-items:center;gap:8px;padding:6px 0;border-bottom:1px solid #f9fafb;">
                    <div style="width:8px;height:8px;border-radius:50%;background:{{ $emp->id === $usuario->empresa_ativa_id ? '#e63946' : '#d1d5db' }};flex-shrink:0;"></div>
                    <span style="font-size:.8rem;color:#374151;">{{ $emp->nome_fantasia ?? $emp->razao_social }}</span>
                    @if($emp->id === $usuario->empresa_ativa_id)
                        <span style="font-size:.65rem;color:#e63946;margin-left:auto;">ativa</span>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    {{-- Formulários --}}
    <div style="display:flex;flex-direction:column;gap:20px;">

        {{-- Dados pessoais --}}
        <div class="card">
            <div style="padding:20px 24px;border-bottom:1px solid #f1f5f9;">
                <h3 style="font-size:.95rem;font-weight:600;">Dados Pessoais</h3>
            </div>
            <form id="form-perfil" style="padding:22px 24px;">
                @csrf
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                    <div class="form-group" style="grid-column:1/-1;">
                        <label class="form-label">Foto de Perfil</label>
                        <input type="file" name="foto" id="perfil-foto" accept="image/*" class="form-control"
                               style="padding:8px;" onchange="previewPerfilFoto(this)">
                    </div>
                    <div class="form-group" style="grid-column:1/-1;">
                        <label class="form-label required">Nome Completo</label>
                        <input type="text" name="nome_completo" id="perfil-nome" class="form-control"
                               value="{{ $usuario->nome_completo }}" maxlength="150" required>
                    </div>
                    <div class="form-group" style="grid-column:1/-1;">
                        <label class="form-label">E-mail</label>
                        <input type="email" class="form-control" value="{{ $usuario->email }}" disabled
                               style="background:#f9fafb;color:#9ca3af;">
                        <span style="font-size:.72rem;color:#9ca3af;">O e-mail só pode ser alterado pelo administrador.</span>
                    </div>
                </div>
                <div style="display:flex;justify-content:flex-end;margin-top:16px;">
                    <button type="submit" class="btn btn--primary">Salvar Dados</button>
                </div>
            </form>
        </div>

        {{-- Alterar senha --}}
        <div class="card">
            <div style="padding:20px 24px;border-bottom:1px solid #f1f5f9;">
                <h3 style="font-size:.95rem;font-weight:600;">Alterar Senha</h3>
            </div>
            <form id="form-senha" style="padding:22px 24px;">
                @csrf
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                    <div class="form-group" style="grid-column:1/-1;">
                        <label class="form-label required">Senha Atual</label>
                        <div style="position:relative;">
                            <input type="password" name="senha_atual" id="perfil-senha-atual" class="form-control"
                                   placeholder="Digite sua senha atual" style="padding-right:42px;">
                            <button type="button" onclick="toggleSenhaVis('perfil-senha-atual', this)"
                                    style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:#9ca3af;">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Nova Senha</label>
                        <div style="position:relative;">
                            <input type="password" name="senha" id="perfil-senha" class="form-control"
                                   placeholder="Mínimo 8 caracteres" style="padding-right:42px;">
                            <button type="button" onclick="toggleSenhaVis('perfil-senha', this)"
                                    style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:#9ca3af;">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Confirmar Nova Senha</label>
                        <div style="position:relative;">
                            <input type="password" name="senha_confirmation" id="perfil-senha-conf" class="form-control"
                                   placeholder="Repita a nova senha" style="padding-right:42px;">
                            <button type="button" onclick="toggleSenhaVis('perfil-senha-conf', this)"
                                    style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:#9ca3af;">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                    </div>
                </div>
                <div style="display:flex;justify-content:flex-end;margin-top:16px;">
                    <button type="submit" class="btn btn--primary">Alterar Senha</button>
                </div>
            </form>
        </div>

    </div>
</div>

@pushOnce('scripts')
<script>
function previewPerfilFoto(input) {
    if (!input.files[0]) return;
    const r = new FileReader();
    r.onload = e => {
        document.getElementById('preview-perfil-foto').innerHTML =
            `<img src="${e.target.result}" style="width:100%;height:100%;object-fit:cover;border-radius:50%;">`;
    };
    r.readAsDataURL(input.files[0]);
}

function toggleSenhaVis(inputId, btn) {
    const input = document.getElementById(inputId);
    const oculto = input.type === 'password';
    input.type = oculto ? 'text' : 'password';
    btn.style.color = oculto ? '#e63946' : '#9ca3af';
}

// Submit perfil (multipart — contém arquivo de foto)
document.getElementById('form-perfil')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    formData.append('_method', 'PUT');
    const res  = await fetch('{{ route("perfil.update") }}', {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
        body: formData,
    });
    const data = await res.json();
    if (res.ok) { alerta('success', data.mensagem); }
    else        { alerta('error', data.mensagem ?? 'Erro ao salvar.'); }
});

// Submit senha
document.getElementById('form-senha')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const senha = document.getElementById('perfil-senha').value;
    const conf  = document.getElementById('perfil-senha-conf').value;
    if (senha !== conf) { alerta('error', 'As senhas não coincidem.'); return; }
    const fd = new FormData(this);
    const payload = {
        senha_atual:          fd.get('senha_atual'),
        senha:                fd.get('senha'),
        senha_confirmation:   fd.get('senha_confirmation'),
    };
    const { ok, data } = await ajax('{{ route("perfil.senha") }}', { method: 'PUT', body: payload });
    if (ok) { alerta('success', data.mensagem); this.reset(); }
    else    { alerta('error', data.mensagem ?? 'Erro ao alterar senha.'); }
});
</script>
@endPushOnce

@endsection
