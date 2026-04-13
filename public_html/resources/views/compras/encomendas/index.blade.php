@extends('layouts.app')
@section('title', 'Encomendas')

@pushOnce('styles')
<style>
/* ── Status badges ─────────────────────────────── */
.enc-status{display:inline-flex;align-items:center;gap:4px;padding:3px 10px;border-radius:20px;font-size:.71rem;font-weight:700;white-space:nowrap;}
.enc-status--aguardando{background:rgba(245,158,11,.12);color:#92400e;}
.enc-status--comprado{background:rgba(16,185,129,.12);color:#065f46;}
.enc-status--cancelado{background:rgba(156,163,175,.12);color:#374151;}

/* ── Stat cards ────────────────────────────────── */
.enc-stats{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:20px;}
@media(max-width:768px){.enc-stats{grid-template-columns:repeat(2,1fr);}}
.enc-stat{background:#fff;border-radius:12px;padding:16px 20px;border:1px solid #f1f5f9;display:flex;align-items:center;gap:14px;}
.enc-stat__icon{width:40px;height:40px;border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0;}
.enc-stat__val{font-size:1.6rem;font-weight:800;line-height:1;}
.enc-stat__lbl{font-size:.72rem;color:#9ca3af;margin-top:2px;}

/* ── Layout 2-col ──────────────────────────────── */
.enc-layout{display:grid;grid-template-columns:340px 1fr;gap:18px;align-items:start;}
@media(max-width:960px){.enc-layout{grid-template-columns:1fr;}}

/* ── Formulário ────────────────────────────────── */
.enc-form-card{background:#fff;border-radius:14px;border:1px solid #e5e7eb;position:sticky;top:80px;}
.enc-form-card__head{padding:16px 20px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;gap:10px;}
.enc-form-card__body{padding:18px 20px;}

/* ── Tabela ────────────────────────────────────── */
.btn-ac{padding:4px 8px;border-radius:6px;border:1px solid #e5e7eb;background:#fff;cursor:pointer;color:#6b7280;font-size:.73rem;display:inline-flex;align-items:center;gap:4px;transition:all .12s;}
.btn-ac:hover{border-color:#e63946;color:#e63946;}
.btn-ac.btn-ac--green:hover{border-color:#10b981;color:#10b981;}
.btn-ac.btn-ac--purple:hover{border-color:#8b5cf6;color:#8b5cf6;}
.btn-ac.btn-ac--amber:hover{border-color:#f59e0b;color:#f59e0b;}

/* ── Prioridade ────────────────────────────────── */
.prioridade-star{cursor:pointer;color:#d1d5db;transition:color .12s;}
.prioridade-star.ativo{color:#f59e0b;}

/* ── Filtros ───────────────────────────────────── */
.filtro-btn{padding:5px 11px;border-radius:8px;border:1px solid #e5e7eb;background:#fff;font-size:.75rem;cursor:pointer;color:#374151;text-decoration:none;display:inline-flex;align-items:center;transition:all .12s;}
.filtro-btn:hover,.filtro-btn.ativo{border-color:#e63946;color:#e63946;background:#fff5f5;}
.enc-filtros{background:#fff;border-radius:12px;border:1px solid #e5e7eb;padding:13px 16px;margin-bottom:14px;}

/* ── Modal genérico ────────────────────────────── */
.enc-modal-wrap{display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:950;align-items:center;justify-content:center;padding:16px;}
.enc-modal{background:#fff;border-radius:16px;width:520px;max-width:98vw;max-height:90vh;overflow-y:auto;box-shadow:0 24px 64px rgba(0,0,0,.22);}
.enc-modal__head{display:flex;align-items:center;justify-content:space-between;padding:16px 20px;border-bottom:1px solid #e5e7eb;position:sticky;top:0;background:#fff;z-index:2;}
.enc-modal__body{padding:20px;}

/* ── Select2 custom ────────────────────────────── */
.select2-container--default .select2-selection--single{height:38px;border:1px solid #e5e7eb;border-radius:8px;display:flex;align-items:center;}
.select2-container--default .select2-selection--single .select2-selection__rendered{line-height:36px;font-size:.85rem;color:#111827;}
.select2-container--default .select2-selection--single .select2-selection__arrow{height:36px;right:8px;}
.select2-container--default .select2-results__option--highlighted{background:#e63946!important;}
.select2-dropdown{border:1px solid #e5e7eb;border-radius:8px;box-shadow:0 8px 24px rgba(0,0,0,.1);}
.select2-search__field{border:1px solid #e5e7eb!important;border-radius:6px!important;padding:4px 8px!important;}

/* ── Produto hint ──────────────────────────────── */
.produto-hint{background:#f9fafb;border-radius:8px;padding:10px 12px;margin-top:8px;font-size:.8rem;display:none;}

/* ── Dias espera chip ──────────────────────────── */
.dias-chip{display:inline-block;padding:1px 6px;border-radius:4px;font-size:.68rem;font-weight:700;}
.dias-chip--ok{background:#f0fdf4;color:#166534;}
.dias-chip--alert{background:#fefce8;color:#854d0e;}
.dias-chip--danger{background:#fef2f2;color:#991b1b;}

/* ── Fotos modal ───────────────────────────────── */
#modal-fotos-enc{background:rgba(0,0,0,.9);}
#modal-fotos-enc img{max-height:75vh;border-radius:10px;object-fit:contain;}
</style>
@endPushOnce

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Encomendas</h1>
        <p class="page-subtitle">Produtos pedidos no balcão ou identificados para reposição</p>
    </div>
</div>

{{-- ── Stats ─────────────────────────────────────────────────────────────── --}}
<div class="enc-stats">
    <div class="enc-stat">
        <div class="enc-stat__icon" style="background:#fef3c7;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#d97706" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
        </div>
        <div>
            <div class="enc-stat__val" style="color:#d97706;">{{ $stats['aguardando'] }}</div>
            <div class="enc-stat__lbl">Aguardando compra</div>
        </div>
    </div>
    <div class="enc-stat">
        <div class="enc-stat__icon" style="background:#d1fae5;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
        </div>
        <div>
            <div class="enc-stat__val" style="color:#10b981;">{{ $stats['comprado'] }}</div>
            <div class="enc-stat__lbl">Comprado hoje</div>
        </div>
    </div>
    <div class="enc-stat">
        <div class="enc-stat__icon" style="background:#fee2e2;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
        </div>
        <div>
            <div class="enc-stat__val" style="color:#ef4444;">{{ $stats['cancelado'] }}</div>
            <div class="enc-stat__lbl">Canceladas</div>
        </div>
    </div>
    <div class="enc-stat">
        <div class="enc-stat__icon" style="background:#fef9c3;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#ca8a04" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
        </div>
        <div>
            <div class="enc-stat__val" style="color:#ca8a04;">{{ $stats['prioritario'] }}</div>
            <div class="enc-stat__lbl">Prioritárias</div>
        </div>
    </div>
</div>

{{-- ── Layout 2 colunas ──────────────────────────────────────────────────── --}}
<div class="enc-layout">

    {{-- ── Formulário Nova Encomenda ──────────────────────────────────────── --}}
    <div class="enc-form-card">
        <div class="enc-form-card__head">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#e63946" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
            <span style="font-weight:600;font-size:.92rem;">Nova Encomenda</span>
        </div>
        <div class="enc-form-card__body">
            <form id="form-encomenda">
                @csrf

                {{-- Produto --}}
                <div class="form-group">
                    <label class="form-label">Produto <span style="color:#e63946">*</span></label>
                    <select id="sel-produto" name="produto_id" style="width:100%;" required></select>
                    {{-- Hint com dados do produto --}}
                    <div class="produto-hint" id="produto-hint">
                        <div id="produto-hint-info" style="display:flex;gap:10px;align-items:flex-start;">
                            <div>
                                <div id="ph-titulo" style="font-weight:600;color:#111827;"></div>
                                <div id="ph-sub" style="color:#6b7280;margin-top:2px;"></div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Quantidade --}}
                <div class="form-group" style="margin-top:14px;">
                    <label class="form-label">Quantidade <span style="color:#e63946">*</span></label>
                    <input type="number" name="quantidade" id="enc-qtd" class="form-control"
                           value="1" min="0.001" step="any" required>
                </div>

                {{-- Cliente (opcional) --}}
                <div class="form-group" style="margin-top:14px;">
                    <label class="form-label">Cliente <span style="color:#9ca3af;font-weight:400;font-size:.78rem;">(opcional — para encomenda de cliente)</span></label>
                    <select id="sel-cliente" name="cliente_id" style="width:100%;"></select>
                </div>

                {{-- Observação --}}
                <div class="form-group" style="margin-top:14px;">
                    <label class="form-label">Observação</label>
                    <textarea name="observacao" class="form-control" rows="3"
                              placeholder="Ex: cliente pediu 2 unidades, verificar disponibilidade..."
                              style="resize:vertical;"></textarea>
                </div>

                {{-- Prioridade --}}
                <div style="margin-top:14px;display:flex;align-items:center;gap:8px;">
                    <input type="checkbox" name="prioridade" id="enc-prioridade" value="1"
                           style="width:16px;height:16px;accent-color:#f59e0b;cursor:pointer;">
                    <label for="enc-prioridade" style="cursor:pointer;font-size:.84rem;font-weight:500;color:#374151;">
                        Marcar como prioritária (urgente)
                    </label>
                </div>

                <button type="submit" class="btn btn--primary" style="width:100%;margin-top:18px;" id="btn-salvar-enc">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                    Registrar Encomenda
                </button>
            </form>
        </div>
    </div>

    {{-- ── Lista de Encomendas ─────────────────────────────────────────────── --}}
    <div>

        {{-- Filtros --}}
        <div class="enc-filtros">
            <form method="GET" id="form-filtros">
                {{-- Períodos rápidos --}}
                <div style="display:flex;gap:5px;flex-wrap:wrap;margin-bottom:10px;">
                    <a href="{{ route('compras.encomendas.index') }}"
                       class="filtro-btn {{ !request('periodo') && !request('data_inicio') ? 'ativo' : '' }}">Todas</a>
                    <a href="{{ route('compras.encomendas.index', array_merge(request()->except('periodo','data_inicio','data_fim'), ['periodo'=>'hoje'])) }}"
                       class="filtro-btn {{ request('periodo')==='hoje' ? 'ativo' : '' }}">Hoje</a>
                    <a href="{{ route('compras.encomendas.index', array_merge(request()->except('periodo','data_inicio','data_fim'), ['periodo'=>'semana'])) }}"
                       class="filtro-btn {{ request('periodo')==='semana' ? 'ativo' : '' }}">Esta semana</a>
                    <a href="{{ route('compras.encomendas.index', array_merge(request()->except('periodo','data_inicio','data_fim'), ['periodo'=>'mes'])) }}"
                       class="filtro-btn {{ request('periodo')==='mes' ? 'ativo' : '' }}">Este mês</a>
                </div>

                {{-- Status --}}
                <div style="display:flex;gap:5px;flex-wrap:wrap;margin-bottom:10px;">
                    <span style="font-size:.74rem;font-weight:600;color:#9ca3af;align-self:center;">Status:</span>
                    @foreach([''=>'Todos','aguardando'=>'Aguardando','comprado'=>'Comprado','cancelado'=>'Cancelado'] as $val => $label)
                    <a href="{{ route('compras.encomendas.index', array_merge(request()->except('status'), $val ? ['status'=>$val] : [])) }}"
                       class="filtro-btn {{ request('status', '') === $val ? 'ativo' : '' }}">{{ $label }}</a>
                    @endforeach
                </div>

                {{-- Campos de texto + selects --}}
                <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:8px;">
                    <input type="text" name="titulo" class="form-control" placeholder="Título do produto"
                           value="{{ request('titulo') }}" style="height:34px;font-size:.82rem;">

                    <input type="text" name="codigo_interno" class="form-control" placeholder="Código interno"
                           value="{{ request('codigo_interno') }}" style="height:34px;font-size:.82rem;">

                    <input type="text" name="codigo_fabricante" class="form-control" placeholder="Cód. fabricante"
                           value="{{ request('codigo_fabricante') }}" style="height:34px;font-size:.82rem;">

                    <select name="marca_id" class="form-control" style="height:34px;font-size:.82rem;">
                        <option value="">Todas as marcas</option>
                        @foreach($marcas as $marca)
                            <option value="{{ $marca->id }}" {{ request('marca_id') == $marca->id ? 'selected' : '' }}>
                                {{ $marca->nome }}
                            </option>
                        @endforeach
                    </select>

                    {{-- Filtro de cliente --}}
                    <select id="sel-cliente-filtro" name="cliente_id" style="width:100%;height:34px;font-size:.82rem;">
                        @if($clienteFiltro)
                            <option value="{{ $clienteFiltro->id }}" selected>
                                {{ $clienteFiltro->nome_completo ?? $clienteFiltro->razao_social ?? $clienteFiltro->nome_fantasia }}
                            </option>
                        @else
                            <option value="">Todos os clientes</option>
                        @endif
                    </select>
                </div>

                {{-- Período manual --}}
                <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-top:8px;">
                    <span style="font-size:.74rem;font-weight:600;color:#9ca3af;">Período:</span>
                    <input type="date" name="data_inicio" class="form-control" value="{{ request('data_inicio') }}"
                           style="height:32px;font-size:.8rem;width:140px;">
                    <span style="color:#9ca3af;font-size:.8rem;">até</span>
                    <input type="date" name="data_fim" class="form-control" value="{{ request('data_fim') }}"
                           style="height:32px;font-size:.8rem;width:140px;">
                    <button type="submit" class="btn btn--primary btn--sm">Filtrar</button>
                    <a href="{{ route('compras.encomendas.index') }}" class="btn btn--secondary btn--sm">Limpar</a>
                </div>
            </form>
        </div>

        {{-- Tabela --}}
        <div class="card">
            <div style="overflow-x:auto;">
                <table class="erp-table">
                    <thead>
                        <tr>
                            <th style="width:30px;"></th>
                            <th>Produto</th>
                            <th>Qtd</th>
                            <th>Cliente</th>
                            <th>Registrado por</th>
                            <th>Data</th>
                            <th>Status</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($encomendas as $enc)
                        <tr id="row-enc-{{ $enc->id }}" style="{{ $enc->prioridade ? 'background:#fffbeb;' : '' }}">
                            {{-- Prioridade star --}}
                            <td style="text-align:center;">
                                <span class="prioridade-star {{ $enc->prioridade ? 'ativo' : '' }}"
                                      onclick="togglePrioridade({{ $enc->id }}, this)"
                                      title="{{ $enc->prioridade ? 'Remover prioridade' : 'Marcar como prioritário' }}">
                                    <svg width="15" height="15" viewBox="0 0 24 24"
                                         fill="{{ $enc->prioridade ? '#f59e0b' : 'none' }}"
                                         stroke="{{ $enc->prioridade ? '#f59e0b' : '#d1d5db' }}" stroke-width="2">
                                        <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                                    </svg>
                                </span>
                            </td>

                            {{-- Produto --}}
                            <td>
                                <div style="display:flex;align-items:center;gap:10px;">
                                    @if($enc->produto->imagemPrincipal)
                                        @php $imgUrl = $enc->produto->imagemPrincipal->url; @endphp
                                        <img src="{{ str_starts_with($imgUrl, 'http') ? $imgUrl : '/' . ltrim($imgUrl, '/') }}"
                                             alt="" style="width:36px;height:36px;object-fit:cover;border-radius:6px;border:1px solid #f1f5f9;">
                                    @else
                                        <div style="width:36px;height:36px;border-radius:6px;background:#f1f5f9;display:flex;align-items:center;justify-content:center;">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#d1d5db" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="3"/><path d="M3 9h18"/><path d="M3 15h18"/></svg>
                                        </div>
                                    @endif
                                    <div>
                                        <div style="font-weight:600;font-size:.84rem;color:#111827;max-width:220px;">{{ $enc->produto->titulo }}</div>
                                        <div style="font-size:.72rem;color:#9ca3af;">
                                            @if($enc->produto->marca)
                                                <span>{{ $enc->produto->marca->nome }}</span>
                                                @if($enc->produto->codigo_fabricante) · @endif
                                            @endif
                                            @if($enc->produto->codigo_fabricante)
                                                <span style="font-family:'DM Mono',monospace;">{{ $enc->produto->codigo_fabricante }}</span>
                                            @endif
                                        </div>
                                        @if($enc->observacao)
                                        <div style="font-size:.72rem;color:#6b7280;font-style:italic;max-width:220px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="{{ $enc->observacao }}">
                                            💬 {{ $enc->observacao }}
                                        </div>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            {{-- Quantidade --}}
                            <td style="font-weight:700;font-size:.9rem;">{{ number_format($enc->quantidade, 0) }}</td>

                            {{-- Cliente --}}
                            <td>
                                @if($enc->cliente)
                                    <div style="font-size:.82rem;font-weight:500;">
                                        {{ $enc->cliente->nome_exibicao }}
                                    </div>
                                @else
                                    <span style="color:#d1d5db;font-size:.8rem;">—</span>
                                @endif
                            </td>

                            {{-- Usuário --}}
                            <td style="font-size:.8rem;color:#6b7280;">{{ $enc->usuario->nome_completo ?? '—' }}</td>

                            {{-- Data --}}
                            <td style="font-size:.8rem;white-space:nowrap;">
                                {{ $enc->created_at->format('d/m/Y') }}
                                @if($enc->status === 'aguardando')
                                    @php $dias = $enc->diasEspera(); @endphp
                                    <div>
                                        <span class="dias-chip {{ $dias <= 3 ? 'dias-chip--ok' : ($dias <= 7 ? 'dias-chip--alert' : 'dias-chip--danger') }}">
                                            {{ $dias }}d
                                        </span>
                                    </div>
                                @elseif($enc->status === 'comprado' && $enc->comprado_em)
                                    <div style="font-size:.7rem;color:#10b981;">✅ {{ $enc->comprado_em->format('d/m/Y') }}</div>
                                @elseif($enc->status === 'cancelado' && $enc->cancelado_em)
                                    <div style="font-size:.7rem;color:#9ca3af;">✗ {{ $enc->cancelado_em->format('d/m/Y') }}</div>
                                @endif
                            </td>

                            {{-- Status --}}
                            <td>
                                <span class="enc-status {{ $enc->statusClasse() }}">
                                    @if($enc->status === 'aguardando')
                                        <svg width="9" height="9" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="12" r="10"/></svg>
                                    @elseif($enc->status === 'comprado')
                                        <svg width="9" height="9" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>
                                    @else
                                        <svg width="9" height="9" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M18 6L6 18M6 6l12 12"/></svg>
                                    @endif
                                    {{ $enc->statusLabel() }}
                                </span>
                                @if($enc->cancelado_motivo)
                                    <div style="font-size:.68rem;color:#9ca3af;margin-top:2px;" title="{{ $enc->cancelado_motivo }}">
                                        {{ Str::limit($enc->cancelado_motivo, 30) }}
                                    </div>
                                @endif
                                @if($enc->notificado_whatsapp_em)
                                    <div style="font-size:.68rem;color:#25d366;margin-top:2px;">
                                        📲 {{ $enc->notificado_whatsapp_em->format('d/m H:i') }}
                                    </div>
                                @endif
                            </td>

                            {{-- Ações --}}
                            <td>
                                <div style="display:flex;gap:3px;flex-wrap:wrap;">
                                    {{-- Ver Produto --}}
                                    <button class="btn-ac" onclick="editarProduto({{ $enc->produto_id }})"
                                            title="Ver produto">
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                        Produto
                                    </button>

                                    {{-- Ver Fotos --}}
                                    <button class="btn-ac btn-ac--purple" onclick="verFotosEnc({{ $enc->produto_id }})"
                                            title="Ver fotos">
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                                        Fotos
                                    </button>

                                    @if($enc->status === 'aguardando')
                                    {{-- Marcar Comprado --}}
                                    <button class="btn-ac btn-ac--green" onclick="marcarComprado({{ $enc->id }})"
                                            title="Marcar como comprado">
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
                                        Comprado
                                    </button>

                                    {{-- WhatsApp (só se tiver cliente) --}}
                                    @if($enc->cliente_id)
                                    <button class="btn-ac" onclick="abrirWhatsapp({{ $enc->id }})"
                                            title="Enviar via WhatsApp"
                                            style="color:#25d366;border-color:#d1fae5;">
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="#25d366" stroke="none"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                                        WhatsApp
                                    </button>
                                    @endif

                                    {{-- Cancelar --}}
                                    <button class="btn-ac" onclick="cancelarEncomenda({{ $enc->id }})"
                                            title="Cancelar encomenda"
                                            style="border-color:#fecaca;color:#ef4444;">
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
                                        Cancelar
                                    </button>
                                    @endif

                                    @if($enc->status === 'cancelado')
                                    {{-- Reativar --}}
                                    <button class="btn-ac btn-ac--amber" onclick="reativarEncomenda({{ $enc->id }})"
                                            title="Reativar encomenda">
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 102.13-9.36L1 10"/></svg>
                                        Reativar
                                    </button>
                                    @endif

                                    @if($enc->status === 'comprado' && $enc->cliente_id)
                                    {{-- WhatsApp pós-compra --}}
                                    <button class="btn-ac" onclick="abrirWhatsapp({{ $enc->id }})"
                                            title="Avisar cliente que chegou"
                                            style="color:#25d366;border-color:#d1fae5;">
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="#25d366" stroke="none"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                                        Avisar Cliente
                                    </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" style="text-align:center;padding:52px;color:#9ca3af;">
                                <svg width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="#d1d5db" stroke-width="1.5" style="margin:0 auto 14px;display:block;">
                                    <path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 01-8 0"/>
                                </svg>
                                <div style="font-weight:600;color:#374151;margin-bottom:4px;">Nenhuma encomenda encontrada</div>
                                <div style="font-size:.82rem;">Use o formulário ao lado para registrar a primeira.</div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Paginação --}}
            @if($encomendas->hasPages())
            <div style="padding:13px 18px;border-top:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
                <span style="font-size:.82rem;color:#9ca3af;">{{ $encomendas->firstItem() }}–{{ $encomendas->lastItem() }} de {{ $encomendas->total() }}</span>
                <div style="display:flex;gap:4px;">
                    @if($encomendas->onFirstPage())<span class="btn btn--secondary btn--sm" style="opacity:.4;cursor:default;">‹</span>
                    @else <a href="{{ $encomendas->previousPageUrl() }}" class="btn btn--secondary btn--sm">‹</a>@endif
                    @foreach($encomendas->getUrlRange(max(1,$encomendas->currentPage()-2),min($encomendas->lastPage(),$encomendas->currentPage()+2)) as $page => $url)
                        @if($page==$encomendas->currentPage())<span class="btn btn--primary btn--sm">{{ $page }}</span>
                        @else <a href="{{ $url }}" class="btn btn--secondary btn--sm">{{ $page }}</a>@endif
                    @endforeach
                    @if($encomendas->hasMorePages())<a href="{{ $encomendas->nextPageUrl() }}" class="btn btn--secondary btn--sm">›</a>
                    @else <span class="btn btn--secondary btn--sm" style="opacity:.4;cursor:default;">›</span>@endif
                </div>
            </div>
            @endif
        </div>
    </div>{{-- fim coluna lista --}}
</div>{{-- fim enc-layout --}}

{{-- ── Modal: Cancelar ──────────────────────────────────────────────────── --}}
<div id="modal-cancelar" class="enc-modal-wrap">
    <div class="enc-modal" style="width:420px;">
        <div class="enc-modal__head">
            <h3 style="font-size:.95rem;font-weight:600;">Cancelar Encomenda</h3>
            <button onclick="fecharModal('modal-cancelar')" style="padding:4px;border-radius:6px;color:#9ca3af;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="enc-modal__body">
            <input type="hidden" id="cancelar-id">
            <div class="form-group">
                <label class="form-label">Motivo do cancelamento <span style="color:#9ca3af;font-weight:400;font-size:.78rem;">(opcional)</span></label>
                <input type="text" id="cancelar-motivo" class="form-control" placeholder="Ex: produto indisponível no distribuidor">
            </div>
            <div style="display:flex;gap:8px;margin-top:16px;">
                <button onclick="fecharModal('modal-cancelar')" class="btn btn--secondary" style="flex:1;">Voltar</button>
                <button onclick="confirmarCancelar()" class="btn btn--primary" style="flex:1;background:#ef4444;border-color:#ef4444;">
                    Confirmar Cancelamento
                </button>
            </div>
        </div>
    </div>
</div>

{{-- ── Modal: WhatsApp ──────────────────────────────────────────────────── --}}
<div id="modal-whatsapp-enc" class="enc-modal-wrap">
    <div class="enc-modal" style="width:560px;">
        <div class="enc-modal__head">
            <h3 style="font-size:.95rem;font-weight:600;display:flex;align-items:center;gap:8px;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="#25d366" stroke="none"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                Enviar via WhatsApp
            </h3>
            <button onclick="fecharModal('modal-whatsapp-enc')" style="padding:4px;border-radius:6px;color:#9ca3af;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="enc-modal__body">
            <input type="hidden" id="wpp-enc-id">

            {{-- Preview do produto --}}
            <div id="wpp-produto-preview" style="background:#f9fafb;border-radius:10px;padding:12px;margin-bottom:14px;display:none;">
                <div style="display:flex;gap:12px;align-items:flex-start;">
                    <img id="wpp-produto-img" src="" alt="" style="width:52px;height:52px;object-fit:cover;border-radius:7px;display:none;border:1px solid #e5e7eb;">
                    <div>
                        <div id="wpp-produto-nome" style="font-weight:600;font-size:.88rem;color:#111827;"></div>
                        <div id="wpp-produto-sub" style="font-size:.77rem;color:#6b7280;margin-top:3px;"></div>
                    </div>
                </div>
            </div>

            {{-- Número --}}
            <div class="form-group" style="margin-bottom:12px;">
                <label class="form-label">Número WhatsApp</label>
                <div style="display:flex;gap:8px;">
                    <input type="text" id="wpp-numero" class="form-control"
                           placeholder="(99) 99999-9999" style="flex:1;">
                    <div id="wpp-whatsapp-cliente" style="display:flex;align-items:center;gap:4px;font-size:.78rem;color:#6b7280;white-space:nowrap;"></div>
                </div>
            </div>

            {{-- Mensagem --}}
            <div class="form-group">
                <label class="form-label" style="display:flex;justify-content:space-between;">
                    <span>Mensagem</span>
                    <span id="wpp-char-count" style="font-size:.74rem;color:#9ca3af;font-weight:400;">0 / 2000</span>
                </label>
                <textarea id="wpp-mensagem" class="form-control" rows="7"
                          style="resize:vertical;"
                          oninput="document.getElementById('wpp-char-count').textContent = this.value.length + ' / 2000'"></textarea>
                <div style="font-size:.74rem;color:#9ca3af;margin-top:5px;">
                    Você pode usar *negrito*, _itálico_ e emojis na mensagem.
                </div>
            </div>

            <div style="display:flex;gap:8px;margin-top:16px;">
                <button onclick="fecharModal('modal-whatsapp-enc')" class="btn btn--secondary" style="flex:1;">Cancelar</button>
                <button onclick="enviarWhatsappEnc()" class="btn btn--primary" style="flex:1;background:#25d366;border-color:#25d366;" id="btn-enviar-wpp">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                    Enviar Mensagem
                </button>
            </div>
        </div>
    </div>
</div>

{{-- ── Modal: Fotos ─────────────────────────────────────────────────────── --}}
<div id="modal-fotos-enc" class="enc-modal-wrap" style="background:rgba(0,0,0,.9);z-index:1100;">
    <button onclick="fecharModal('modal-fotos-enc')"
            style="position:absolute;top:16px;right:16px;background:rgba(255,255,255,.15);border:none;border-radius:50%;width:36px;height:36px;display:flex;align-items:center;justify-content:center;cursor:pointer;color:#fff;">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
    </button>
    <div style="text-align:center;max-width:90vw;">
        <img id="foto-enc-atual" src="" alt="" style="max-height:75vh;border-radius:10px;object-fit:contain;display:block;margin:0 auto;">
        <div id="foto-enc-nav" style="margin-top:14px;display:flex;align-items:center;justify-content:center;gap:14px;">
            <button onclick="navegarFotoEnc(-1)" class="btn btn--secondary btn--sm" style="background:rgba(255,255,255,.1);border-color:rgba(255,255,255,.2);color:#fff;">‹ Ant.</button>
            <span id="foto-enc-contador" style="color:#fff;font-size:.82rem;"></span>
            <button onclick="navegarFotoEnc(1)" class="btn btn--secondary btn--sm" style="background:rgba(255,255,255,.1);border-color:rgba(255,255,255,.2);color:#fff;">Próx. ›</button>
        </div>
    </div>
</div>

{{-- Modal produto (re-use do módulo de produtos) --}}
@include('produtos.modal-form')

@endsection

{{-- Mapa de imagens por produto_id (inline, sem AJAX) --}}
<script>
const _encImagens = @json($encomendas->mapWithKeys(fn($e) => [$e->produto_id => $e->produto->imagens->pluck('url')->values()]));
</script>

@pushOnce('scripts')
<script>
// ── Rotas ─────────────────────────────────────────────────────────────────
const ENC_ROUTES = {
    buscarProduto : '{{ route("compras.encomendas.buscar-produto") }}',
    buscarCliente : '{{ route("compras.encomendas.buscar-cliente") }}',
    store         : '{{ route("compras.encomendas.store") }}',
    comprado      : (id) => `/compras/encomendas/${id}/comprado`,
    cancelar      : (id) => `/compras/encomendas/${id}/cancelar`,
    reativar      : (id) => `/compras/encomendas/${id}/reativar`,
    prioridade    : (id) => `/compras/encomendas/${id}/prioridade`,
    whatsapp      : (id) => `/compras/encomendas/${id}/whatsapp`,
    dadosWhatsapp : (id) => `/compras/encomendas/${id}/dados-whatsapp`,
};

// ── Select2 (inicializa dentro do ready pois depende do jQuery) ───────────
$(function() {
if ($.fn.select2) {
    $('#sel-produto').select2({
        width: '100%',
        placeholder: 'Busque por título, código interno ou código do fabricante...',
        allowClear: true,
        minimumInputLength: 1,
        ajax: {
            url: ENC_ROUTES.buscarProduto,
            dataType: 'json',
            delay: 300,
            data: function(params) { return { q: params.term }; },
            processResults: function(data) { return { results: data.results }; },
        },
        templateResult: function(p) {
            if (p.loading) return 'Buscando...';
            if (!p.id) return p.text;
            var sub = [p.marca, p.codigo_fabricante ? 'Cód: ' + p.codigo_fabricante : null].filter(Boolean).join(' · ');
            return $('<div><strong style="font-size:.85rem;">' + p.text + '</strong><div style="font-size:.74rem;color:#9ca3af;">' + sub + '</div></div>');
        },
        templateSelection: function(p) { return p.text || p.id; },
    });

    $('#sel-produto').on('select2:select', function(e) {
        var p = e.params.data;
        var preco = p.preco_venda ? 'R$ ' + parseFloat(p.preco_venda).toFixed(2).replace('.', ',') : null;
        var sub = [p.marca, p.codigo_fabricante ? 'Cód: ' + p.codigo_fabricante : null, preco].filter(Boolean).join(' · ');
        document.getElementById('ph-titulo').textContent = p.text;
        document.getElementById('ph-sub').textContent = sub || '—';
        document.getElementById('produto-hint').style.display = 'block';
    });
    $('#sel-produto').on('select2:unselect', function() {
        document.getElementById('produto-hint').style.display = 'none';
    });

    // ── Select2: Cliente (formulário) ─────────────────────────────────────────
    $('#sel-cliente').select2({
        width: '100%',
        placeholder: 'Selecione o cliente (opcional)...',
        allowClear: true,
        minimumInputLength: 1,
        ajax: {
            url: ENC_ROUTES.buscarCliente,
            dataType: 'json',
            delay: 300,
            data: function(params) { return { q: params.term }; },
            processResults: function(data) { return { results: data.results }; },
        },
    });

    // ── Select2: Cliente (filtro) ─────────────────────────────────────────────
    $('#sel-cliente-filtro').select2({
        width: '100%',
        placeholder: 'Todos os clientes',
        allowClear: true,
        minimumInputLength: 1,
        ajax: {
            url: ENC_ROUTES.buscarCliente,
            dataType: 'json',
            delay: 300,
            data: function(params) { return { q: params.term }; },
            processResults: function(data) { return { results: data.results }; },
        },
    });
} // fim if $.fn.select2
}); // fim $(function)

// ── Formulário de nova encomenda ──────────────────────────────────────────
document.getElementById('form-encomenda').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = document.getElementById('btn-salvar-enc');
    btn.disabled = true;
    btn.textContent = 'Salvando...';

    // Coleta os dados como objeto JSON (a função ajax() do sistema espera objeto)
    const body = {
        produto_id : $('#sel-produto').val()                              || null,
        quantidade : document.getElementById('enc-qtd').value,
        cliente_id : $('#sel-cliente').val()                              || null,
        observacao : document.querySelector('[name="observacao"]').value  || null,
        prioridade : document.getElementById('enc-prioridade').checked ? 1 : 0,
    };

    const { ok, data } = await ajax(ENC_ROUTES.store, { method: 'POST', body });

    btn.disabled = false;
    btn.innerHTML = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg> Registrar Encomenda';

    if (ok) {
        Swal.fire({ icon: 'success', title: 'Encomenda registrada!', timer: 1800, showConfirmButton: false });
        setTimeout(() => location.reload(), 1800);
    } else {
        const msg = data?.mensagem ?? 'Verifique os campos e tente novamente.';
        Swal.fire({ icon: 'error', title: 'Erro ao salvar', text: msg });
    }
});

// ── Marcar comprado ───────────────────────────────────────────────────────
window.marcarComprado = async function(id) {
    const conf = await Swal.fire({
        title: 'Marcar como Comprado?',
        text: 'Os usuários da empresa serão notificados.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Sim, marcar',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#10b981',
    });
    if (!conf.isConfirmed) return;

    const { ok } = await ajax(ENC_ROUTES.comprado(id), { method: 'PATCH' });
    if (ok) {
        Swal.fire({ icon: 'success', title: 'Produto comprado! ✅', text: 'Notificação enviada para a equipe.', timer: 2200, showConfirmButton: false });
        setTimeout(() => location.reload(), 2200);
    }
};

// ── Cancelar ──────────────────────────────────────────────────────────────
window.cancelarEncomenda = function(id) {
    document.getElementById('cancelar-id').value = id;
    document.getElementById('cancelar-motivo').value = '';
    abrirModal('modal-cancelar');
};

window.confirmarCancelar = async function() {
    const id     = document.getElementById('cancelar-id').value;
    const motivo = document.getElementById('cancelar-motivo').value;

    const { ok } = await ajax(ENC_ROUTES.cancelar(id), { method: 'PATCH', body: { motivo } });
    if (ok) {
        fecharModal('modal-cancelar');
        Swal.fire({ icon: 'success', title: 'Encomenda cancelada', timer: 1500, showConfirmButton: false });
        setTimeout(() => location.reload(), 1500);
    }
};

// ── Reativar ──────────────────────────────────────────────────────────────
window.reativarEncomenda = async function(id) {
    const conf = await Swal.fire({
        title: 'Reativar encomenda?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Sim, reativar',
        cancelButtonText: 'Cancelar',
    });
    if (!conf.isConfirmed) return;

    const { ok } = await ajax(ENC_ROUTES.reativar(id), { method: 'PATCH' });
    if (ok) {
        Swal.fire({ icon: 'success', title: 'Encomenda reativada!', timer: 1500, showConfirmButton: false });
        setTimeout(() => location.reload(), 1500);
    }
};

// ── Toggle prioridade ─────────────────────────────────────────────────────
window.togglePrioridade = async function(id, el) {
    const { ok, data } = await ajax(ENC_ROUTES.prioridade(id), { method: 'PATCH' });
    if (!ok) return;
    const ativo = data?.dados?.prioridade ?? !el.classList.contains('ativo');
    el.classList.toggle('ativo', ativo);
    const svg = el.querySelector('svg');
    svg.setAttribute('fill', ativo ? '#f59e0b' : 'none');
    svg.setAttribute('stroke', ativo ? '#f59e0b' : '#d1d5db');
    const row = document.getElementById('row-enc-' + id);
    if (row) row.style.background = ativo ? '#fffbeb' : '';
};

// ── WhatsApp ──────────────────────────────────────────────────────────────
window.abrirWhatsapp = async function(id) {
    document.getElementById('wpp-enc-id').value = id;
    document.getElementById('wpp-produto-preview').style.display = 'none';
    document.getElementById('wpp-produto-img').style.display = 'none';
    document.getElementById('wpp-numero').value = '';
    document.getElementById('wpp-mensagem').value = '';
    document.getElementById('wpp-whatsapp-cliente').innerHTML = '';
    document.getElementById('wpp-char-count').textContent = '0 / 2000';
    abrirModal('modal-whatsapp-enc');

    const { ok, data } = await ajax(ENC_ROUTES.dadosWhatsapp(id), { method: 'GET' });
    if (!ok) return;

    const d = data?.dados ?? {};
    const p = d.produto ?? {};
    const c = d.cliente ?? {};

    if (p.titulo) {
        document.getElementById('wpp-produto-nome').textContent = p.titulo;
        const subParts = [p.marca, p.codigo_fabricante ? 'Cód: ' + p.codigo_fabricante : null,
                          p.preco_venda ? 'R$ ' + parseFloat(p.preco_venda).toFixed(2).replace('.', ',') : null].filter(Boolean);
        document.getElementById('wpp-produto-sub').textContent = subParts.join(' · ');
        if (p.imagem_url) {
            const img = document.getElementById('wpp-produto-img');
            img.src = p.imagem_url;
            img.style.display = 'block';
        }
        document.getElementById('wpp-produto-preview').style.display = 'block';
    }

    if (c.whatsapp) {
        document.getElementById('wpp-numero').value = c.whatsapp;
        document.getElementById('wpp-whatsapp-cliente').textContent = '📱 Do cadastro';
    }

    const msg = d.mensagem_padrao ?? '';
    document.getElementById('wpp-mensagem').value = msg;
    document.getElementById('wpp-char-count').textContent = msg.length + ' / 2000';
};

window.enviarWhatsappEnc = async function() {
    const id       = document.getElementById('wpp-enc-id').value;
    const numero   = document.getElementById('wpp-numero').value.trim();
    const mensagem = document.getElementById('wpp-mensagem').value.trim();

    if (!numero)   { Swal.fire({ icon: 'warning', title: 'Informe o número do WhatsApp.' }); return; }
    if (!mensagem) { Swal.fire({ icon: 'warning', title: 'Escreva a mensagem antes de enviar.' }); return; }

    const btn = document.getElementById('btn-enviar-wpp');
    btn.disabled = true;
    btn.textContent = 'Enviando...';

    const { ok } = await ajax(ENC_ROUTES.whatsapp(id), { method: 'POST', body: { numero, mensagem } });
    btn.disabled = false;
    btn.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg> Enviar Mensagem';

    if (ok) {
        fecharModal('modal-whatsapp-enc');
        Swal.fire({ icon: 'success', title: 'Mensagem enviada! 📲', timer: 2000, showConfirmButton: false });
        setTimeout(() => location.reload(), 2000);
    } else {
        Swal.fire({ icon: 'error', title: 'Falha ao enviar', text: 'Verifique a configuração do WhatsApp.' });
    }
};

// ── Fotos ─────────────────────────────────────────────────────────────────
let fotosEncAtual = [], fotosEncIdx = 0;

window.verFotosEnc = function(produtoId) {
    const urls = _encImagens[produtoId] ?? [];
    if (!urls.length) { Swal.fire({ icon: 'info', title: 'Nenhuma foto cadastrada para este produto.' }); return; }

    fotosEncAtual = urls;
    fotosEncIdx   = 0;
    _renderFotoEnc();
    abrirModal('modal-fotos-enc');
};

function _renderFotoEnc() {
    const url = fotosEncAtual[fotosEncIdx];
    const safeUrl = url.startsWith('http') ? url : '/' + url.replace(/^\//, '');
    document.getElementById('foto-enc-atual').src = safeUrl;
    document.getElementById('foto-enc-contador').textContent = (fotosEncIdx + 1) + ' / ' + fotosEncAtual.length;
    document.getElementById('foto-enc-nav').style.display = fotosEncAtual.length > 1 ? 'flex' : 'none';
}

window.navegarFotoEnc = function(dir) {
    fotosEncIdx = (fotosEncIdx + dir + fotosEncAtual.length) % fotosEncAtual.length;
    _renderFotoEnc();
};

// ── Helpers de modal ──────────────────────────────────────────────────────
function abrirModal(id) { document.getElementById(id).style.display = 'flex'; }
function fecharModal(id) { document.getElementById(id).style.display = 'none'; }
window.fecharModal = fecharModal;

// Fechar modais ao clicar fora
['modal-cancelar','modal-whatsapp-enc','modal-fotos-enc'].forEach(function(id) {
    document.getElementById(id).addEventListener('click', function(e) {
        if (e.target === this) fecharModal(id);
    });
});

// Fechar com ESC
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        ['modal-cancelar','modal-whatsapp-enc','modal-fotos-enc'].forEach(function(id) {
            if (document.getElementById(id)?.style.display === 'flex') fecharModal(id);
        });
    }
});
</script>
@endPushOnce
