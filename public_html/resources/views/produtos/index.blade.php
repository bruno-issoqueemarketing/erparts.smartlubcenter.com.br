@extends('layouts.app')
@section('title', 'Produtos')

@push('styles')
<style>
.filtro-bar{background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:14px 18px;margin-bottom:20px;}
.filtro-bar .filtros{display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;}
.filtro-bar .filtros .form-group{margin:0;flex:1;min-width:130px;}
.col-estoque{display:flex;gap:6px;flex-wrap:wrap;}
.estoque-tag{font-size:.72rem;padding:2px 8px;border-radius:20px;font-weight:500;}
.estoque-positivo{background:rgba(16,185,129,.1);color:#065f46;}
.estoque-zero{background:rgba(239,68,68,.1);color:#991b1b;}
.estoque-negativo{background:rgba(245,158,11,.1);color:#92400e;}
.btn-acoes{padding:5px 8px;border-radius:6px;border:1px solid #e5e7eb;background:#fff;cursor:pointer;color:#6b7280;transition:all .12s;display:inline-flex;align-items:center;}
.btn-acoes:hover{border-color:#e63946;color:#e63946;background:#fff9f9;}
.col-gerenciar button{font-size:.72rem;padding:2px 8px;border:1px solid #e5e7eb;border-radius:6px;background:#fff;cursor:pointer;color:#6b7280;transition:all .12s;}
.col-gerenciar button:hover{border-color:#e63946;color:#e63946;}

/* estilos de .mnu-item movidos para erparts.css (global) */
</style>
@endpush

@section('content')

{{-- Page header --}}
<div class="page-header">
    <div>
        <h1 class="page-title">Produtos</h1>
        <p class="page-subtitle">{{ $produtos->total() }} produto(s) cadastrado(s)</p>
    </div>
    <div style="display:flex;gap:8px;">
        <a href="{{ route('produtos.marcas.index') }}" class="btn btn--secondary btn--sm">Marcas</a>
        <a href="{{ route('produtos.categorias.index') }}" class="btn btn--secondary btn--sm">Categorias</a>
        <a href="{{ route('produtos.tabelas-preco.index') }}" class="btn btn--secondary btn--sm">Tabelas de Preço</a>
        <button class="btn btn--secondary" onclick="abrirConsulta()" title="Consulta rápida por código de barras ou fabricante">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="8" height="8" rx="1"/><rect x="14" y="2" width="8" height="8" rx="1"/><rect x="2" y="14" width="8" height="8" rx="1"/><path d="M14 14h2v2h-2zM18 14h2v2h-2zM14 18h2v2h-2zM18 18h2v2h-2z"/></svg>
            Consulta
        </button>
        <button class="btn btn--primary" onclick="abrirModalProduto()">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
            Novo Produto
        </button>
    </div>
</div>

{{-- Filtros --}}
<div class="filtro-bar">
    <form method="GET" action="{{ route('produtos.index') }}" id="form-filtros">
        <div class="filtros">
            <div class="form-group" style="flex:2;min-width:220px;">
                <label class="form-label">Buscar produto</label>
                <input type="text" name="busca" class="form-control" placeholder="Nome, código, EAN, fabricante, similar..." value="{{ request('busca') }}">
            </div>
            <div class="form-group">
                <label class="form-label">Marca do veículo</label>
                <input type="text" name="veiculo_marca" class="form-control" placeholder="Ex: Toyota" value="{{ request('veiculo_marca') }}">
            </div>
            <div class="form-group">
                <label class="form-label">Modelo</label>
                <input type="text" name="veiculo_modelo" class="form-control" placeholder="Ex: Corolla" value="{{ request('veiculo_modelo') }}">
            </div>
            <div class="form-group">
                <label class="form-label">Motor</label>
                <input type="text" name="veiculo_motor" class="form-control" placeholder="Ex: 2.0" value="{{ request('veiculo_motor') }}">
            </div>
            <div class="form-group" style="min-width:90px;">
                <label class="form-label">Ano inicial</label>
                <input type="number" name="ano_inicial" class="form-control" placeholder="2018" value="{{ request('ano_inicial') }}" min="1900" max="2099">
            </div>
            <div class="form-group" style="min-width:90px;">
                <label class="form-label">Ano final</label>
                <input type="number" name="ano_final" class="form-control" placeholder="2024" value="{{ request('ano_final') }}" min="1900" max="2099">
            </div>
            <div class="form-group" style="min-width:160px;">
                <label class="form-label">Categoria</label>
                <select name="categoria_id" class="form-control">
                    <option value="">Todas</option>
                    @foreach($categorias as $cat)
                        <option value="{{ $cat->id }}" {{ request('categoria_id') == $cat->id ? 'selected' : '' }}>{{ $cat->nome }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group" style="min-width:140px;">
                <label class="form-label">Marca do produto</label>
                <select name="marca_id" class="form-control">
                    <option value="">Todas</option>
                    @foreach($marcas as $marca)
                        <option value="{{ $marca->id }}" {{ request('marca_id') == $marca->id ? 'selected' : '' }}>{{ $marca->nome }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group" style="min-width:110px;">
                <label class="form-label">Status</label>
                <select name="status" class="form-control">
                    <option value="">Todos</option>
                    <option value="ativo"   {{ request('status') === 'ativo'   ? 'selected' : '' }}>Ativo</option>
                    <option value="inativo" {{ request('status') === 'inativo' ? 'selected' : '' }}>Inativo</option>
                </select>
            </div>
            <div style="display:flex;gap:6px;align-items:flex-end;">
                <button type="submit" class="btn btn--primary btn--sm">Filtrar</button>
                <a href="{{ route('produtos.index') }}" class="btn btn--secondary btn--sm">Limpar</a>
            </div>
        </div>
    </form>
</div>

{{-- Tabela --}}
<div class="card">
    <div style="overflow-x:auto;">
        <table class="erp-table">
            <thead>
                <tr>
                    <th>Código Interno</th>
                    <th>Cód. Fabricante</th>
                    <th>Título</th>
                    <th>Marca</th>
                    <th>Estoque</th>
                    <th>Preço Venda</th>
                    <th>Status</th>
                    <th style="width:50px;"></th>
                </tr>
            </thead>
            <tbody>
                @forelse($produtos as $produto)
                <tr>
                    <td>
                        <span style="font-family:'DM Mono',monospace;font-size:.8rem;color:#6b7280;">
                            {{ $produto->codigo_interno ?? '—' }}
                        </span>
                    </td>
                    <td>
                        <span style="font-family:'DM Mono',monospace;font-size:.8rem;">
                            {{ $produto->codigo_fabricante ?? '—' }}
                        </span>
                    </td>
                    <td>
                        <div style="font-weight:500;max-width:260px;">{{ $produto->titulo }}</div>
                        @if($produto->categorias->count())
                            <div style="display:flex;gap:4px;flex-wrap:wrap;margin-top:3px;">
                                @foreach($produto->categorias->take(2) as $cat)
                                    <span style="font-size:.68rem;background:#f1f5f9;color:#64748b;padding:1px 7px;border-radius:20px;">{{ $cat->nome }}</span>
                                @endforeach
                            </div>
                        @endif
                    </td>
                    <td>{{ $produto->marca?->nome ?? '—' }}</td>
                    <td>
                        <div style="display:flex;gap:6px;flex-wrap:wrap;">
                            @forelse($produto->estoques as $est)
                                @php $cls = $est->quantidade > 0 ? 'estoque-positivo' : ($est->quantidade < 0 ? 'estoque-negativo' : 'estoque-zero'); @endphp
                                <div>
                                    <span class="estoque-tag {{ $cls }}">{{ number_format($est->quantidade, 0, ',', '.') }}@if($produto->estoques->count() > 1)<span style="opacity:.6;font-size:.65rem;"> · {{ $est->empresa?->nome_fantasia ?? 'E'.$est->empresa_id }}</span>@endif</span>
                                    @if($est->prateleira)
                                        <div style="font-size:.65rem;color:#9ca3af;margin-top:2px;padding-left:2px;">📦 {{ $est->prateleira }}</div>
                                    @endif
                                </div>
                            @empty
                                <span class="estoque-tag estoque-zero">0</span>
                            @endforelse
                        </div>
                    </td>
                    <td style="font-weight:600;color:#111827;">
                        R$ {{ number_format($produto->preco_venda, 2, ',', '.') }}
                        @if($produto->margem_lucro > 0)
                            <div style="font-size:.72rem;color:#10b981;font-weight:400;">{{ number_format($produto->margem_lucro, 1) }}% margem</div>
                        @endif
                    </td>
                    <td>
                        @if($produto->status === 'ativo')
                            <span class="badge badge--green">Ativo</span>
                        @else
                            <span class="badge badge--gray">Inativo</span>
                        @endif
                    </td>
                    <td>
                        <button class="btn-acoes"
                                onclick="abrirMenuAcoes(event, {{ $produto->id }}, '{{ addslashes($produto->titulo) }}')"
                                title="Ações">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="5" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="12" cy="19" r="1"/>
                            </svg>
                        </button>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" style="text-align:center;padding:48px;color:#9ca3af;">
                        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#d1d5db" stroke-width="1.5" style="margin:0 auto 12px;display:block;">
                            <path d="M21 16V8a2 2 0 00-1-1.73l-7-4a2 2 0 00-2 0l-7 4A2 2 0 002 8v8a2 2 0 001 1.73l7 4a2 2 0 002 0l7-4A2 2 0 0021 16z"/>
                        </svg>
                        Nenhum produto encontrado.
                        <button class="btn btn--primary btn--sm" style="margin-top:12px;display:block;margin-left:auto;margin-right:auto;" onclick="abrirModalProduto()">Cadastrar primeiro produto</button>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Paginação --}}
    @if($produtos->hasPages())
    <div style="padding:16px 20px;border-top:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
        <span style="font-size:.82rem;color:#9ca3af;">
            Exibindo {{ $produtos->firstItem() }}–{{ $produtos->lastItem() }} de {{ $produtos->total() }} produtos
        </span>
        <div style="display:flex;gap:4px;">
            @if($produtos->onFirstPage())
                <span class="btn btn--secondary btn--sm" style="opacity:.4;cursor:default;">‹ Anterior</span>
            @else
                <a href="{{ $produtos->previousPageUrl() }}" class="btn btn--secondary btn--sm">‹ Anterior</a>
            @endif

            @foreach($produtos->getUrlRange(max(1, $produtos->currentPage()-2), min($produtos->lastPage(), $produtos->currentPage()+2)) as $page => $url)
                @if($page == $produtos->currentPage())
                    <span class="btn btn--primary btn--sm">{{ $page }}</span>
                @else
                    <a href="{{ $url }}" class="btn btn--secondary btn--sm">{{ $page }}</a>
                @endif
            @endforeach

            @if($produtos->hasMorePages())
                <a href="{{ $produtos->nextPageUrl() }}" class="btn btn--secondary btn--sm">Próximo ›</a>
            @else
                <span class="btn btn--secondary btn--sm" style="opacity:.4;cursor:default;">Próximo ›</span>
            @endif
        </div>
    </div>
    @endif
</div>

{{-- Modal Fotos --}}
<div id="modal-fotos" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.85);z-index:1050;align-items:center;justify-content:center;">
    <button onclick="document.getElementById('modal-fotos').style.display='none'"
            style="position:absolute;top:16px;right:20px;background:none;border:none;color:#fff;cursor:pointer;font-size:1.6rem;line-height:1;">✕</button>
    <button id="fotos-prev" onclick="navegarFoto(-1)"
            style="position:absolute;left:16px;top:50%;transform:translateY(-50%);background:rgba(255,255,255,.15);border:none;color:#fff;cursor:pointer;font-size:1.8rem;padding:10px 14px;border-radius:8px;">‹</button>
    <button id="fotos-next" onclick="navegarFoto(1)"
            style="position:absolute;right:16px;top:50%;transform:translateY(-50%);background:rgba(255,255,255,.15);border:none;color:#fff;cursor:pointer;font-size:1.8rem;padding:10px 14px;border-radius:8px;">›</button>
    <div style="display:flex;flex-direction:column;align-items:center;gap:12px;max-width:90vw;max-height:90vh;">
        <img id="fotos-img" src="" alt="" style="max-width:80vw;max-height:75vh;object-fit:contain;border-radius:10px;">
        <div id="fotos-contador" style="color:rgba(255,255,255,.7);font-size:.83rem;"></div>
    </div>
</div>

{{-- Menu de ações global — position:fixed, nunca cortado por overflow --}}
<div id="menu-acoes-global" style="
    display:none;
    position:fixed;
    z-index:9999;
    background:#fff;
    border:1px solid #e5e7eb;
    border-radius:10px;
    box-shadow:0 8px 28px rgba(0,0,0,.13);
    padding:4px;
    min-width:200px;
"></div>

{{-- Modal Movimentações (standalone) --}}
<div id="modal-mov-idx"
     style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:1000;align-items:flex-start;justify-content:center;overflow-y:auto;padding:24px;">
    <div style="background:#fff;border-radius:16px;width:860px;max-width:98vw;margin:auto;box-shadow:0 24px 64px rgba(0,0,0,.2);">

        {{-- Header --}}
        <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 24px;border-bottom:1px solid #e5e7eb;">
            <div>
                <h2 id="mov-idx-titulo" style="font-size:1rem;font-weight:600;color:#111827;">Movimentações</h2>
                <p id="mov-idx-subtitulo" style="font-size:.78rem;color:#9ca3af;margin-top:2px;"></p>
            </div>
            <button onclick="document.getElementById('modal-mov-idx').style.display='none'"
                    style="padding:6px;border-radius:8px;color:#9ca3af;background:none;border:none;cursor:pointer;"
                    onmouseover="this.style.background='#f3f4f6'" onmouseout="this.style.background='none'">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>

        {{-- Corpo --}}
        <div style="padding:20px 24px;">

            {{-- Loading --}}
            <div id="mov-idx-loading" style="text-align:center;padding:48px;color:#9ca3af;font-size:.85rem;">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                     style="animation:spin 1s linear infinite;vertical-align:-5px;margin-right:6px;display:inline-block;">
                    <path d="M21 12a9 9 0 11-6.219-8.56"/>
                </svg>
                Carregando movimentações...
            </div>

            {{-- Empty --}}
            <div id="mov-idx-empty" style="display:none;text-align:center;padding:48px;color:#9ca3af;">
                <svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="#d1d5db" stroke-width="1.5" style="margin:0 auto 10px;display:block;">
                    <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>
                </svg>
                <p style="font-size:.85rem;">Nenhuma movimentação encontrada.</p>
            </div>

            {{-- Tabela --}}
            <div id="mov-idx-tabela" style="display:none;">
                <div style="overflow-x:auto;">
                    <table style="width:100%;border-collapse:collapse;font-size:.8rem;">
                        <thead>
                            <tr style="background:#f9fafb;border-bottom:2px solid #e5e7eb;">
                                <th style="padding:9px 10px;font-size:.68rem;font-weight:600;color:#9ca3af;text-transform:uppercase;letter-spacing:.04em;text-align:left;">Data / Hora</th>
                                <th style="padding:9px 10px;font-size:.68rem;font-weight:600;color:#9ca3af;text-transform:uppercase;letter-spacing:.04em;text-align:left;">Referência</th>
                                <th style="padding:9px 10px;font-size:.68rem;font-weight:600;color:#9ca3af;text-transform:uppercase;letter-spacing:.04em;text-align:center;">Tipo</th>
                                <th style="padding:9px 10px;font-size:.68rem;font-weight:600;color:#9ca3af;text-transform:uppercase;letter-spacing:.04em;text-align:left;">Fornecedor / Cliente</th>
                                <th style="padding:9px 10px;font-size:.68rem;font-weight:600;color:#9ca3af;text-transform:uppercase;letter-spacing:.04em;text-align:right;">Qtd</th>
                                <th style="padding:9px 10px;font-size:.68rem;font-weight:600;color:#9ca3af;text-transform:uppercase;letter-spacing:.04em;text-align:right;">Valor Unit.</th>
                                <th style="padding:9px 10px;font-size:.68rem;font-weight:600;color:#9ca3af;text-transform:uppercase;letter-spacing:.04em;text-align:center;">Ação</th>
                            </tr>
                        </thead>
                        <tbody id="mov-idx-tbody"></tbody>
                    </table>
                </div>

                {{-- Paginação --}}
                <div id="mov-idx-paginacao"
                     style="display:flex;align-items:center;justify-content:space-between;padding:12px 4px 0;margin-top:8px;border-top:1px solid #f1f5f9;flex-wrap:wrap;gap:8px;">
                    <span id="mov-idx-info" style="font-size:.78rem;color:#9ca3af;"></span>
                    <div id="mov-idx-paginas" style="display:flex;gap:4px;flex-wrap:wrap;"></div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal detalhe de movimentação (reutilizado) --}}
<div id="modal-mov-idx-detalhe"
     style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:1100;align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:14px;width:480px;max-width:96vw;box-shadow:0 20px 60px rgba(0,0,0,.25);overflow:hidden;">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:16px 20px;border-bottom:1px solid #e5e7eb;">
            <h3 id="movd-titulo" style="font-size:1rem;font-weight:600;color:#111827;">Detalhes</h3>
            <button onclick="document.getElementById('modal-mov-idx-detalhe').style.display='none'"
                    style="padding:5px;border-radius:7px;color:#9ca3af;background:none;border:none;cursor:pointer;"
                    onmouseover="this.style.background='#f3f4f6'" onmouseout="this.style.background='none'">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>
        <div id="movd-loading" style="text-align:center;padding:36px;color:#9ca3af;font-size:.82rem;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                 style="animation:spin 1s linear infinite;vertical-align:-4px;margin-right:6px;"><path d="M21 12a9 9 0 11-6.219-8.56"/></svg>
            Carregando...
        </div>
        <div id="movd-body" style="display:none;padding:20px;">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:14px;">
                <div>
                    <p style="font-size:.68rem;font-weight:600;color:#9ca3af;text-transform:uppercase;margin-bottom:3px;">Referência</p>
                    <p id="movd-ref" style="font-size:.88rem;font-weight:700;color:#1e40af;font-family:monospace;"></p>
                </div>
                <div>
                    <p id="movd-pessoa-label" style="font-size:.68rem;font-weight:600;color:#9ca3af;text-transform:uppercase;margin-bottom:3px;">Pessoa</p>
                    <p id="movd-pessoa" style="font-size:.85rem;color:#374151;"></p>
                </div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:14px;">
                <div>
                    <p style="font-size:.68rem;font-weight:600;color:#9ca3af;text-transform:uppercase;margin-bottom:3px;">Data</p>
                    <p id="movd-data" style="font-size:.85rem;color:#374151;"></p>
                </div>
                <div>
                    <p style="font-size:.68rem;font-weight:600;color:#9ca3af;text-transform:uppercase;margin-bottom:3px;">Status</p>
                    <p id="movd-status" style="font-size:.85rem;color:#374151;"></p>
                </div>
            </div>
            <div style="border-top:1px solid #f1f5f9;margin:14px 0;"></div>
            <p style="font-size:.72rem;font-weight:600;color:#9ca3af;text-transform:uppercase;margin-bottom:10px;">Este produto na movimentação</p>
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px;margin-bottom:14px;">
                <div style="background:#f9fafb;border-radius:8px;padding:10px 12px;text-align:center;">
                    <p style="font-size:.67rem;color:#9ca3af;font-weight:600;text-transform:uppercase;margin-bottom:4px;">Quantidade</p>
                    <p id="movd-qtd" style="font-size:1rem;font-weight:700;color:#111827;"></p>
                </div>
                <div style="background:#f9fafb;border-radius:8px;padding:10px 12px;text-align:center;">
                    <p style="font-size:.67rem;color:#9ca3af;font-weight:600;text-transform:uppercase;margin-bottom:4px;">Valor Unit.</p>
                    <p id="movd-vunit" style="font-size:1rem;font-weight:700;color:#111827;"></p>
                </div>
                <div style="background:#f0fdf4;border-radius:8px;padding:10px 12px;text-align:center;">
                    <p style="font-size:.67rem;color:#9ca3af;font-weight:600;text-transform:uppercase;margin-bottom:4px;">Subtotal</p>
                    <p id="movd-subtotal" style="font-size:1rem;font-weight:700;color:#15803d;"></p>
                </div>
            </div>
            <div style="background:#eff6ff;border-radius:8px;padding:10px 16px;display:flex;align-items:center;justify-content:space-between;">
                <span style="font-size:.8rem;color:#1e40af;font-weight:500;">Total do documento</span>
                <span id="movd-total" style="font-size:.95rem;font-weight:700;color:#1e40af;"></span>
            </div>
        </div>
    </div>
</div>

{{-- Modal Novo/Editar Produto --}}
@include('produtos.modal-form')

{{-- Mapa global: produto_id → array de URLs das imagens --}}
<script>
const _prodImagens = @json($produtos->mapWithKeys(fn($p) => [$p->id => $p->imagens->pluck('url')->values()]));
</script>

@push('scripts')
<script>
// ── Menu de ações global (posição fixed, nunca cortado pelo overflow) ──
let _menuAcoesAtivo = null;

function abrirMenuAcoes(event, id, titulo) {
    event.stopPropagation();

    const menu = document.getElementById('menu-acoes-global');

    // Se já está aberto para o mesmo botão, fecha
    if (_menuAcoesAtivo === id && menu.style.display !== 'none') {
        menu.style.display = 'none';
        _menuAcoesAtivo = null;
        return;
    }

    const imagens  = _prodImagens[id] ?? [];
    const temFoto  = imagens.length > 0;

    // Monta as opções do menu
    menu.innerHTML = `
        <button class="mnu-item" onclick="editarProduto(${id});fecharMenuAcoes()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
            Editar
        </button>
        <button class="mnu-item" onclick="duplicarProduto(${id},'${titulo.replace(/'/g,"\\'")}');fecharMenuAcoes()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>
            Duplicar
        </button>
        <button class="mnu-item" onclick="abrirWhatsapp(${id});fecharMenuAcoes()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>
            Enviar via WhatsApp
        </button>
        ${temFoto ? `<button class="mnu-item" onclick="verFotos(${id});fecharMenuAcoes()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
            Ver Fotos (${imagens.length})
        </button>` : ''}
        <button class="mnu-item" onclick="abrirPdvComProduto(${id});fecharMenuAcoes()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/></svg>
            Abrir no PDV
        </button>
        <button class="mnu-item" onclick="abrirMovimentacoesProduto(${id},'${titulo.replace(/'/g,"\\'")}');fecharMenuAcoes()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
            Ver Movimentações
        </button>
        <div style="height:1px;background:#f1f5f9;margin:4px 0;"></div>
        <button class="mnu-item mnu-item--danger" onclick="excluirProduto(${id},'${titulo.replace(/'/g,"\\'")}');fecharMenuAcoes()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4h6v2"/></svg>
            Excluir
        </button>`;

    // Posiciona usando getBoundingClientRect (position:fixed = relativo à viewport)
    const btn  = event.currentTarget;
    const rect = btn.getBoundingClientRect();
    const menuW = 200;
    const menuH = 240;

    let top  = rect.bottom + 6;
    let left = rect.right - menuW;

    // Garante que não sai da tela
    if (left < 8) left = 8;
    if (top + menuH > window.innerHeight - 8) top = rect.top - menuH - 6;

    menu.style.top           = top  + 'px';
    menu.style.left          = left + 'px';
    menu.style.display       = 'flex';
    menu.style.flexDirection = 'column';
    _menuAcoesAtivo          = id;
}

function fecharMenuAcoes() {
    const menu = document.getElementById('menu-acoes-global');
    if (menu) menu.style.display = 'none';
    _menuAcoesAtivo = null;
}

document.addEventListener('click', e => {
    if (!e.target.closest('#menu-acoes-global') && !e.target.closest('.btn-acoes')) {
        fecharMenuAcoes();
    }
});

// Fecha ao rolar a página
document.addEventListener('scroll', fecharMenuAcoes, true);

// abrirModalProduto() e editarProduto() são definidos em modal-form.blade.php

// ── Ver Fotos (lightbox) ────────────────────────────────────
let _fotosLista = [];
let _fotoIdx    = 0;

function verFotos(id) {
    _fotosLista = _prodImagens[id] ?? [];
    if (!_fotosLista.length) return;
    _fotoIdx = 0;
    _renderFoto();
    document.getElementById('modal-fotos').style.display = 'flex';
}

function _renderFoto() {
    const url = _fotosLista[_fotoIdx];
    document.getElementById('fotos-img').src = url.startsWith('http') ? url : '/' + url;
    document.getElementById('fotos-contador').textContent = `${_fotoIdx + 1} / ${_fotosLista.length}`;
    document.getElementById('fotos-prev').style.display = _fotosLista.length > 1 ? 'block' : 'none';
    document.getElementById('fotos-next').style.display = _fotosLista.length > 1 ? 'block' : 'none';
}

function navegarFoto(dir) {
    _fotoIdx = (_fotoIdx + dir + _fotosLista.length) % _fotosLista.length;
    _renderFoto();
}

document.addEventListener('keydown', e => {
    const modal = document.getElementById('modal-fotos');
    if (modal.style.display !== 'flex') return;
    if (e.key === 'Escape')      modal.style.display = 'none';
    if (e.key === 'ArrowLeft')   navegarFoto(-1);
    if (e.key === 'ArrowRight')  navegarFoto(1);
});

// ── Duplicar ────────────────────────────────────────────────
async function duplicarProduto(id, titulo) {
    const ok = await Swal.fire({
        icon: 'question', title: 'Duplicar produto?',
        text: `Será criada uma cópia de "${titulo}" sem o código do fabricante.`,
        showCancelButton: true,
        confirmButtonText: 'Duplicar',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#e63946',
    });
    if (!ok.isConfirmed) return;

    const { ok: success, data } = await ajax(`/produtos/${id}/duplicar`, { method: 'POST' });
    if (success) {
        alerta('success', data.mensagem);
        setTimeout(() => location.reload(), 1500);
    } else {
        alerta('error', data.mensagem ?? 'Erro ao duplicar.');
    }
}

// ── Excluir ─────────────────────────────────────────────────
async function excluirProduto(id, titulo) {
    const ok = await confirmarExclusao(`Excluir "${titulo}"?`);
    if (!ok) return;

    const { ok: success, data } = await ajax(`/produtos/${id}`, { method: 'DELETE' });
    if (success) {
        alerta('success', data.mensagem);
        setTimeout(() => location.reload(), 1500);
    } else {
        alerta('error', data.mensagem);
    }
}

// ── Enviar WhatsApp ─────────────────────────────────────────
function abrirWhatsapp(id) {
    document.getElementById('wpp-produto-id').value = id;
    document.getElementById('modal-whatsapp').style.display = 'flex';
}

async function enviarWhatsapp() {
    const id   = document.getElementById('wpp-produto-id').value;
    const tipo = document.querySelector('input[name="wpp-tipo"]:checked').value;
    const dest = tipo === 'cliente'
        ? document.getElementById('wpp-cliente-id').value
        : document.getElementById('wpp-numero').value;

    if (!dest) { alerta('warning', 'Informe o destino.'); return; }

    const { ok, data } = await ajax(`/produtos/${id}/whatsapp`, { body: { tipo, destino: dest } });
    if (ok) {
        alerta('success', data.mensagem);
        document.getElementById('modal-whatsapp').style.display = 'none';
    } else {
        alerta('error', data.mensagem);
    }
}

// ── Abrir no PDV ────────────────────────────────────────────
function abrirPdvComProduto(id) {
    window.location.href = `/pdv?produto_id=${id}`;
}

// ── Auto-abrir modal via query params ?editar=id ou ?novo=1 ─
(function () {
    const params = new URLSearchParams(window.location.search);
    const editId = params.get('editar');
    if (editId) {
        history.replaceState(null, '', window.location.pathname);
        editarProduto(editId);
    } else if (params.get('novo') === '1') {
        history.replaceState(null, '', window.location.pathname);
        abrirModalProduto();
    }
})();

// ── Abas do modal ───────────────────────────────────────────
function abrirAba(abaId) {
    document.querySelectorAll('.modal-aba').forEach(a => a.classList.remove('modal-aba--active'));
    document.querySelectorAll('.aba-conteudo').forEach(c => c.style.display = 'none');
    document.querySelector(`[data-aba="${abaId}"]`)?.classList.add('modal-aba--active');
    document.getElementById(abaId).style.display = 'block';
}

// ── Cálculo automático de margem ────────────────────────────
function calcularMargem() {
    const custo = parseFloat(document.getElementById('p-preco-custo').value.replace(',', '.')) || 0;
    const venda = parseFloat(document.getElementById('p-preco-venda').value.replace(',', '.')) || 0;
    if (custo > 0 && venda > 0) {
        const margem = ((venda - custo) / custo * 100).toFixed(2);
        document.getElementById('p-margem').value = margem;
    }
}

function calcularVendaPorMargem() {
    const custo  = parseFloat(document.getElementById('p-preco-custo').value.replace(',', '.')) || 0;
    const margem = parseFloat(document.getElementById('p-margem').value) || 0;
    if (custo > 0 && margem > 0 && !document.getElementById('p-preco-venda').value) {
        const venda = (custo * (1 + margem / 100)).toFixed(2).replace('.', ',');
        document.getElementById('p-preco-venda').value = venda;
    }
}

// ── Similar: adicionar linha ────────────────────────────────
function adicionarSimilar() {
    const container = document.getElementById('similares-container');
    const idx = container.querySelectorAll('.similar-row').length;
    const row = document.createElement('div');
    row.className = 'similar-row';
    row.style.cssText = 'display:flex;gap:8px;align-items:center;margin-bottom:8px;';
    row.innerHTML = `
        <input type="text" name="similares[${idx}][codigo_fabricante]" class="form-control" placeholder="Código do fabricante" style="flex:2;">
        <select name="similares[${idx}][marca_id]" class="form-control" style="flex:1;">
            <option value="">Marca</option>
            @foreach($marcas as $m)
                <option value="{{ $m->id }}">{{ $m->nome }}</option>
            @endforeach
        </select>
        <button type="button" class="btn btn--danger btn--icon" onclick="this.closest('.similar-row').remove()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
        </button>`;
    container.appendChild(row);
}

// ── Aplicação: adicionar linha ──────────────────────────────
function adicionarAplicacao() {
    const container = document.getElementById('aplicacoes-container');
    const idx = container.querySelectorAll('.aplicacao-row').length;
    const row = document.createElement('div');
    row.className = 'aplicacao-row';
    row.style.cssText = 'display:grid;grid-template-columns:1fr 1fr 1fr 80px 80px 36px;gap:6px;margin-bottom:6px;align-items:center;';
    row.innerHTML = `
        <input type="text" name="aplicacoes[${idx}][marca]"      class="form-control" placeholder="Marca">
        <input type="text" name="aplicacoes[${idx}][modelo]"     class="form-control" placeholder="Modelo">
        <input type="text" name="aplicacoes[${idx}][motor]"      class="form-control" placeholder="Motor">
        <input type="number" name="aplicacoes[${idx}][ano_inicial]" class="form-control" placeholder="De" min="1900" max="2099">
        <input type="number" name="aplicacoes[${idx}][ano_final]"   class="form-control" placeholder="Até" min="1900" max="2099">
        <button type="button" class="btn btn--danger btn--icon" onclick="this.closest('.aplicacao-row').remove()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
        </button>`;
    container.appendChild(row);
}

// Init Select2 nos selects do modal
document.addEventListener('DOMContentLoaded', () => {
    if (typeof $.fn.select2 !== 'undefined') {
        $('#p-marca-id, #p-tabela-preco-id, #p-categorias, #p-subcategorias').select2({
            language: 'pt-BR', width: '100%', dropdownParent: $('#modal-produto')
        });
    }
});
</script>
@endpush

{{-- Modal WhatsApp --}}
<div id="modal-whatsapp" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:1000;align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:16px;padding:28px;width:440px;max-width:90vw;">
        <h3 style="font-size:1rem;font-weight:600;margin-bottom:20px;">Enviar produto via WhatsApp</h3>
        <input type="hidden" id="wpp-produto-id">

        <div style="display:flex;gap:16px;margin-bottom:16px;">
            <label style="display:flex;align-items:center;gap:6px;cursor:pointer;font-size:.875rem;">
                <input type="radio" name="wpp-tipo" value="cliente" checked onchange="toggleWppDestino(this.value)"> Para um cliente
            </label>
            <label style="display:flex;align-items:center;gap:6px;cursor:pointer;font-size:.875rem;">
                <input type="radio" name="wpp-tipo" value="avulso" onchange="toggleWppDestino(this.value)"> Número avulso
            </label>
        </div>

        <div id="wpp-cliente-div" class="form-group" style="margin-bottom:14px;">
            <label class="form-label">Selecionar cliente</label>
            <select id="wpp-cliente-id" class="form-control select2" style="width:100%;">
                <option value="">Buscar cliente...</option>
            </select>
        </div>
        <div id="wpp-avulso-div" class="form-group" style="display:none;margin-bottom:14px;">
            <label class="form-label">Número do WhatsApp</label>
            <input type="text" id="wpp-numero" class="form-control" placeholder="16999999999" data-mascara="telefone">
        </div>

        <div style="display:flex;gap:8px;justify-content:flex-end;">
            <button class="btn btn--secondary" onclick="document.getElementById('modal-whatsapp').style.display='none'">Cancelar</button>
            <button class="btn btn--primary" onclick="enviarWhatsapp()">Enviar</button>
        </div>
    </div>
</div>

{{-- ── Modal Consulta Rápida ──────────────────────────────────────────────── --}}
<div id="modal-consulta"
     style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:1100;align-items:center;justify-content:center;padding:20px;">
    <div style="background:#fff;border-radius:16px;width:480px;max-width:96vw;box-shadow:0 24px 64px rgba(0,0,0,.22);overflow:hidden;">

        {{-- Header --}}
        <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 20px 14px;border-bottom:1px solid #f1f5f9;">
            <div style="display:flex;align-items:center;gap:10px;">
                <div style="width:34px;height:34px;background:#fef2f2;border-radius:8px;display:flex;align-items:center;justify-content:center;">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="#e63946" stroke-width="2"><rect x="2" y="2" width="8" height="8" rx="1"/><rect x="14" y="2" width="8" height="8" rx="1"/><rect x="2" y="14" width="8" height="8" rx="1"/><path d="M14 14h2v2h-2zM18 14h2v2h-2zM14 18h2v2h-2zM18 18h2v2h-2z"/></svg>
                </div>
                <div>
                    <p style="font-weight:600;font-size:.92rem;color:#111827;">Consulta Rápida</p>
                    <p style="font-size:.72rem;color:#9ca3af;">Escaneie ou digite o código</p>
                </div>
            </div>
            <button onclick="fecharConsulta()"
                    style="padding:6px;border-radius:8px;color:#9ca3af;background:none;border:none;cursor:pointer;"
                    onmouseover="this.style.background='#f3f4f6'" onmouseout="this.style.background='none'">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>

        {{-- Input de busca --}}
        <div style="padding:16px 20px 12px;">
            <div style="display:flex;gap:8px;">
                <input id="consulta-input" type="text"
                       class="form-control"
                       placeholder="EAN, código de barras ou cód. fabricante..."
                       style="flex:1;font-size:.875rem;"
                       onkeydown="if(event.key==='Enter') executarConsulta()"
                       autocomplete="off">
                <button id="consulta-scan-btn"
                        onclick="toggleScanner()"
                        title="Escanear com câmera"
                        style="padding:0 14px;border:1px solid #e5e7eb;border-radius:8px;background:#f9fafb;cursor:pointer;color:#374151;display:flex;align-items:center;gap:6px;font-size:.8rem;white-space:nowrap;transition:all .12s;"
                        onmouseover="this.style.borderColor='#e63946';this.style.color='#e63946'" onmouseout="this.style.borderColor='#e5e7eb';this.style.color='#374151'">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M23 19a2 2 0 01-2 2H3a2 2 0 01-2-2V8a2 2 0 012-2h4l2-3h6l2 3h4a2 2 0 012 2z"/><circle cx="12" cy="13" r="4"/></svg>
                    Câmera
                </button>
                <button onclick="executarConsulta()"
                        style="padding:0 16px;background:#e63946;color:#fff;border:none;border-radius:8px;cursor:pointer;font-size:.82rem;font-weight:500;transition:opacity .12s;"
                        onmouseover="this.style.opacity='.85'" onmouseout="this.style.opacity='1'">Buscar</button>
            </div>

            {{-- Área da câmera --}}
            <div id="consulta-scanner-wrap" style="display:none;margin-top:12px;border-radius:10px;overflow:hidden;background:#000;position:relative;">
                <div id="consulta-scanner-view" style="width:100%;"></div>
                <p style="position:absolute;bottom:6px;left:0;right:0;text-align:center;color:rgba(255,255,255,.7);font-size:.72rem;pointer-events:none;">
                    Aponte a câmera para o código de barras
                </p>
            </div>
        </div>

        {{-- Feedback de carregamento --}}
        <div id="consulta-loading" style="display:none;padding:10px 20px;text-align:center;">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#e63946" stroke-width="2" style="animation:spin 1s linear infinite;display:inline-block;">
                <path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/>
            </svg>
            <p style="font-size:.78rem;color:#9ca3af;margin-top:4px;">Consultando...</p>
        </div>

        {{-- Mensagem de erro/vazio --}}
        <div id="consulta-vazio" style="display:none;padding:16px 20px;text-align:center;color:#6b7280;">
            <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="#d1d5db" stroke-width="1.5" style="display:block;margin:0 auto 8px;">
                <circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35M11 8v3M11 14h.01"/>
            </svg>
            <p id="consulta-vazio-msg" style="font-size:.83rem;font-weight:500;">Produto não encontrado.</p>
        </div>

        {{-- Card de resultado --}}
        <div id="consulta-resultado" style="display:none;padding:0 20px 16px;">
            <div style="display:flex;gap:14px;padding:14px;background:#f9fafb;border-radius:10px;border:1px solid #f1f5f9;">
                {{-- Foto --}}
                <div style="flex-shrink:0;">
                    <div id="consulta-foto-wrap" style="width:72px;height:72px;border-radius:8px;overflow:hidden;background:#f1f5f9;display:flex;align-items:center;justify-content:center;">
                        <img id="consulta-foto" src="" alt="" style="width:100%;height:100%;object-fit:cover;display:none;">
                        <svg id="consulta-foto-placeholder" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#d1d5db" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                    </div>
                </div>
                {{-- Info --}}
                <div style="flex:1;min-width:0;">
                    <p id="consulta-titulo" style="font-weight:600;font-size:.9rem;color:#111827;line-height:1.3;margin-bottom:6px;"></p>
                    <div style="display:flex;flex-wrap:wrap;gap:8px 16px;">
                        <div>
                            <span style="font-size:.67rem;color:#9ca3af;text-transform:uppercase;font-weight:600;display:block;">Marca</span>
                            <span id="consulta-marca" style="font-size:.8rem;color:#374151;font-weight:500;"></span>
                        </div>
                        <div>
                            <span style="font-size:.67rem;color:#9ca3af;text-transform:uppercase;font-weight:600;display:block;">Prateleira</span>
                            <span id="consulta-prateleira" style="font-size:.8rem;color:#374151;font-weight:500;"></span>
                        </div>
                        <div>
                            <span style="font-size:.67rem;color:#9ca3af;text-transform:uppercase;font-weight:600;display:block;">Estoque</span>
                            <span id="consulta-estoque" style="font-size:.8rem;font-weight:600;"></span>
                        </div>
                        <div>
                            <span style="font-size:.67rem;color:#9ca3af;text-transform:uppercase;font-weight:600;display:block;">Preço Venda</span>
                            <span id="consulta-preco" style="font-size:.88rem;font-weight:700;color:#111827;"></span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Ações --}}
            <div style="display:flex;gap:8px;margin-top:12px;">
                <button id="consulta-btn-wpp" onclick="consultaEnviarWpp()"
                        style="flex:1;padding:9px 12px;border:1px solid #e5e7eb;border-radius:8px;background:#fff;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:7px;font-size:.8rem;color:#374151;font-weight:500;transition:all .12s;"
                        onmouseover="this.style.borderColor='#25d366';this.style.color='#25d366'" onmouseout="this.style.borderColor='#e5e7eb';this.style.color='#374151'">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>
                    Enviar no WhatsApp
                </button>
                <button id="consulta-btn-pdv" onclick="consultaAbrirPdv()"
                        style="flex:1;padding:9px 12px;border:1px solid #e5e7eb;border-radius:8px;background:#fff;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:7px;font-size:.8rem;color:#374151;font-weight:500;transition:all .12s;"
                        onmouseover="this.style.borderColor='#e63946';this.style.color='#e63946'" onmouseout="this.style.borderColor='#e5e7eb';this.style.color='#374151'">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 01-8 0"/></svg>
                    Abrir no PDV
                </button>
            </div>
        </div>

    </div>
</div>

@endsection

@push('scripts')
<script>
function toggleWppDestino(tipo) {
    document.getElementById('wpp-cliente-div').style.display = tipo === 'cliente' ? 'block' : 'none';
    document.getElementById('wpp-avulso-div').style.display  = tipo === 'avulso'  ? 'block' : 'none';
}

// Select2 para busca de clientes no modal WhatsApp
$(document).ready(function() {
    if (typeof $.fn.select2 !== 'undefined') {
        $('#wpp-cliente-id').select2({
            language: 'pt-BR',
            width: '100%',
            dropdownParent: $('#modal-whatsapp'),
            ajax: {
                url: '/clientes/buscar',
                dataType: 'json',
                delay: 300,
                data: params => ({ q: params.term }),
                processResults: data => ({ results: data.results }),
                cache: true,
            },
            minimumInputLength: 2,
            placeholder: 'Buscar cliente...',
        });
    }
});

// ── Consulta Rápida ──────────────────────────────────────────────────────────
let _consultaProdutoId  = null;
let _html5QrcodeScanner = null;
let _scannerAtivo       = false;

function abrirConsulta() {
    _consultaProdutoId = null;
    document.getElementById('consulta-input').value = '';
    _esconderPaineis();
    document.getElementById('modal-consulta').style.display = 'flex';
    setTimeout(() => document.getElementById('consulta-input').focus(), 80);
}

function fecharConsulta() {
    _pararScanner();
    document.getElementById('modal-consulta').style.display = 'none';
}

function _esconderPaineis() {
    ['consulta-loading','consulta-vazio','consulta-resultado'].forEach(id => {
        document.getElementById(id).style.display = 'none';
    });
}

async function executarConsulta(codigo) {
    const q = (codigo ?? document.getElementById('consulta-input').value ?? '').trim();
    if (!q) { alerta('warning', 'Informe o código para consulta.'); return; }

    _pararScanner();
    _esconderPaineis();
    document.getElementById('consulta-loading').style.display = 'block';

    try {
        const res  = await fetch(`/produtos/consultar?q=${encodeURIComponent(q)}`, {
            headers: { 'Accept': 'application/json' }
        });
        const json = await res.json();

        document.getElementById('consulta-loading').style.display = 'none';

        if (!json.sucesso) {
            document.getElementById('consulta-vazio-msg').textContent = json.mensagem ?? 'Produto não encontrado.';
            document.getElementById('consulta-vazio').style.display = 'block';
            return;
        }

        _renderizarResultado(json.dados);

    } catch (e) {
        document.getElementById('consulta-loading').style.display = 'none';
        alerta('error', 'Erro ao consultar o produto.');
    }
}

function _renderizarResultado(d) {
    _consultaProdutoId = d.id;

    // Foto
    const foto        = document.getElementById('consulta-foto');
    const placeholder = document.getElementById('consulta-foto-placeholder');
    if (d.imagem) {
        const src = d.imagem.startsWith('http') ? d.imagem : '/' + d.imagem;
        foto.src              = src;
        foto.style.display    = 'block';
        placeholder.style.display = 'none';
    } else {
        foto.style.display    = 'none';
        placeholder.style.display = 'block';
    }

    // Dados
    document.getElementById('consulta-titulo').textContent    = d.titulo;
    document.getElementById('consulta-marca').textContent     = d.marca || '—';
    document.getElementById('consulta-prateleira').textContent = d.prateleira || '—';
    document.getElementById('consulta-preco').textContent =
        'R$ ' + parseFloat(d.preco_venda).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    const estEl = document.getElementById('consulta-estoque');
    const qtd   = parseFloat(d.quantidade);
    estEl.textContent = qtd.toLocaleString('pt-BR', { maximumFractionDigits: 2 });
    estEl.style.color = qtd > 0 ? '#065f46' : (qtd < 0 ? '#92400e' : '#991b1b');

    document.getElementById('consulta-resultado').style.display = 'block';
}

// ── Câmera / Scanner ─────────────────────────────────────────────────────────
function toggleScanner() {
    if (_scannerAtivo) { _pararScanner(); return; }
    _iniciarScanner();
}

function _iniciarScanner() {
    const wrap = document.getElementById('consulta-scanner-wrap');
    const btn  = document.getElementById('consulta-scan-btn');

    // Carrega html5-qrcode se ainda não foi carregado
    if (typeof Html5Qrcode === 'undefined') {
        const script  = document.createElement('script');
        script.src    = 'https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js';
        script.onload = () => _iniciarScanner();
        document.head.appendChild(script);
        return;
    }

    wrap.style.display = 'block';
    btn.innerHTML = `<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg> Parar`;
    btn.style.borderColor = '#e63946';
    btn.style.color       = '#e63946';
    _scannerAtivo = true;

    _html5QrcodeScanner = new Html5Qrcode('consulta-scanner-view');
    _html5QrcodeScanner.start(
        { facingMode: 'environment' },
        { fps: 10, qrbox: { width: 260, height: 120 }, aspectRatio: 2.2 },
        (decodedText) => {
            document.getElementById('consulta-input').value = decodedText;
            executarConsulta(decodedText);
        },
        () => {} // erros de frame são ignorados
    ).catch(() => {
        alerta('warning', 'Não foi possível acessar a câmera. Verifique as permissões.');
        _pararScanner();
    });
}

function _pararScanner() {
    if (_html5QrcodeScanner) {
        _html5QrcodeScanner.stop().catch(() => {}).finally(() => {
            _html5QrcodeScanner = null;
        });
    }
    _scannerAtivo = false;
    document.getElementById('consulta-scanner-wrap').style.display = 'none';
    const btn = document.getElementById('consulta-scan-btn');
    if (btn) {
        btn.innerHTML = `<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M23 19a2 2 0 01-2 2H3a2 2 0 01-2-2V8a2 2 0 012-2h4l2-3h6l2 3h4a2 2 0 012 2z"/><circle cx="12" cy="13" r="4"/></svg> Câmera`;
        btn.style.borderColor = '#e5e7eb';
        btn.style.color       = '#374151';
    }
}

// ── Ações do resultado ───────────────────────────────────────────────────────
function consultaEnviarWpp() {
    if (!_consultaProdutoId) return;
    fecharConsulta();
    abrirWhatsapp(_consultaProdutoId);
}

function consultaAbrirPdv() {
    if (!_consultaProdutoId) return;
    fecharConsulta();
    abrirPdvComProduto(_consultaProdutoId);
}

// Fecha ao clicar no backdrop
document.getElementById('modal-consulta').addEventListener('click', function(e) {
    if (e.target === this) fecharConsulta();
});

// Fecha com Escape
document.addEventListener('keydown', e => {
    if (e.key === 'Escape' && document.getElementById('modal-consulta').style.display === 'flex') {
        fecharConsulta();
    }
});

// Animação de spin para o loading
(function() {
    const style = document.createElement('style');
    style.textContent = '@keyframes spin { to { transform: rotate(360deg); } }';
    document.head.appendChild(style);
})();

// ── Movimentações (standalone modal) ────────────────────────
const MOV_IDX_POR_PAG = 20;
let _movIdxId     = null;
let _movIdxLista  = [];
let _movIdxPagina = 1;

async function abrirMovimentacoesProduto(id, titulo) {
    _movIdxId    = id;
    _movIdxLista = [];
    _movIdxPagina = 1;

    document.getElementById('mov-idx-titulo').textContent    = 'Movimentações';
    document.getElementById('mov-idx-subtitulo').textContent = titulo;
    document.getElementById('mov-idx-loading').style.display = 'block';
    document.getElementById('mov-idx-empty').style.display   = 'none';
    document.getElementById('mov-idx-tabela').style.display  = 'none';
    document.getElementById('modal-mov-idx').style.display   = 'flex';

    try {
        const res  = await fetch(`/produtos/${id}/movimentacoes`, { headers: { 'Accept': 'application/json' } });
        const json = await res.json();

        document.getElementById('mov-idx-loading').style.display = 'none';

        if (json.sucesso && json.dados && json.dados.length > 0) {
            _movIdxLista = json.dados;
            document.getElementById('mov-idx-tabela').style.display = 'block';
            _movIdxRenderizar();
        } else {
            document.getElementById('mov-idx-empty').style.display = 'block';
        }
    } catch {
        document.getElementById('mov-idx-loading').style.display = 'none';
        document.getElementById('mov-idx-empty').style.display   = 'block';
    }
}

function _movIdxRenderizar() {
    const total  = _movIdxLista.length;
    const inicio = (_movIdxPagina - 1) * MOV_IDX_POR_PAG;
    const fim    = Math.min(inicio + MOV_IDX_POR_PAG, total);
    const pagina = _movIdxLista.slice(inicio, fim);

    const tbody = document.getElementById('mov-idx-tbody');
    tbody.innerHTML = pagina.map(m => {
        const isEntrada = m.tipo === 'entrada';
        const badge = isEntrada
            ? `<span style="background:#dcfce7;color:#15803d;font-size:.68rem;font-weight:600;padding:2px 8px;border-radius:20px;white-space:nowrap;">↓ Entrada</span>`
            : `<span style="background:#fef3c7;color:#92400e;font-size:.68rem;font-weight:600;padding:2px 8px;border-radius:20px;white-space:nowrap;">↑ Saída</span>`;
        const data  = m.data ? new Date(m.data).toLocaleString('pt-BR', { day:'2-digit', month:'2-digit', year:'numeric', hour:'2-digit', minute:'2-digit' }) : '—';
        const valor = m.valor != null ? 'R$ ' + parseFloat(m.valor).toLocaleString('pt-BR', { minimumFractionDigits:2, maximumFractionDigits:2 }) : '—';
        const qtd   = m.quantidade != null ? parseFloat(m.quantidade).toLocaleString('pt-BR', { minimumFractionDigits:0, maximumFractionDigits:3 }) : '—';
        return `<tr style="border-bottom:1px solid #f3f4f6;" onmouseenter="this.style.background='#f9fafb'" onmouseleave="this.style.background=''">
            <td style="padding:9px 10px;color:#374151;white-space:nowrap;">${data}</td>
            <td style="padding:9px 10px;font-family:monospace;font-weight:600;color:#1e40af;white-space:nowrap;">${m.referencia ?? '—'}</td>
            <td style="padding:9px 10px;text-align:center;">${badge}</td>
            <td style="padding:9px 10px;color:#374151;max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="${m.pessoa ?? ''}">${m.pessoa ?? '—'}</td>
            <td style="padding:9px 10px;text-align:right;font-weight:600;color:#374151;">${qtd}</td>
            <td style="padding:9px 10px;text-align:right;color:#374151;">${valor}</td>
            <td style="padding:9px 10px;text-align:center;">
                <button type="button" onclick="movIdxVerDetalhe('${m.origem}',${m.origem_id})"
                        style="padding:4px 10px;border:1px solid #e5e7eb;border-radius:6px;background:#fff;color:#374151;font-size:.75rem;cursor:pointer;"
                        onmouseover="this.style.borderColor='#6366f1';this.style.color='#6366f1'"
                        onmouseout="this.style.borderColor='#e5e7eb';this.style.color='#374151'">Ver</button>
            </td>
        </tr>`;
    }).join('');

    // Info
    document.getElementById('mov-idx-info').textContent =
        `Exibindo ${inicio + 1}–${fim} de ${total} movimentações`;

    // Botões de página
    const totalPags = Math.ceil(total / MOV_IDX_POR_PAG);
    const divPags   = document.getElementById('mov-idx-paginas');
    if (totalPags <= 1) { divPags.innerHTML = ''; return; }

    let html = '';
    if (_movIdxPagina > 1) {
        html += `<button onclick="_movIdxIrPagina(${_movIdxPagina - 1})"
                         style="padding:4px 10px;border:1px solid #e5e7eb;border-radius:6px;background:#fff;font-size:.78rem;cursor:pointer;">‹</button>`;
    }
    for (let p = Math.max(1, _movIdxPagina - 2); p <= Math.min(totalPags, _movIdxPagina + 2); p++) {
        const ativo = p === _movIdxPagina;
        html += `<button onclick="_movIdxIrPagina(${p})"
                         style="padding:4px 10px;border:1px solid ${ativo ? '#e63946' : '#e5e7eb'};border-radius:6px;background:${ativo ? '#e63946' : '#fff'};color:${ativo ? '#fff' : '#374151'};font-size:.78rem;cursor:pointer;font-weight:${ativo ? '600' : '400'};">${p}</button>`;
    }
    if (_movIdxPagina < totalPags) {
        html += `<button onclick="_movIdxIrPagina(${_movIdxPagina + 1})"
                         style="padding:4px 10px;border:1px solid #e5e7eb;border-radius:6px;background:#fff;font-size:.78rem;cursor:pointer;">›</button>`;
    }
    divPags.innerHTML = html;
}

function _movIdxIrPagina(p) {
    _movIdxPagina = p;
    _movIdxRenderizar();
    document.getElementById('modal-mov-idx').scrollTop = 0;
}

async function movIdxVerDetalhe(origem, origemId) {
    const modal = document.getElementById('modal-mov-idx-detalhe');
    modal.style.display = 'flex';
    document.getElementById('movd-loading').style.display = 'block';
    document.getElementById('movd-body').style.display    = 'none';

    try {
        const res  = await fetch(`/produtos/${_movIdxId}/movimentacao-detalhe?origem=${origem}&origem_id=${origemId}`, { headers: { 'Accept': 'application/json' } });
        const json = await res.json();
        document.getElementById('movd-loading').style.display = 'none';
        if (!json.sucesso || !json.dados) { alerta('error', 'Não foi possível carregar os detalhes.'); modal.style.display = 'none'; return; }
        const d = json.dados;
        const fv = v => v != null ? 'R$ ' + parseFloat(v).toLocaleString('pt-BR', { minimumFractionDigits:2, maximumFractionDigits:2 }) : '—';
        const fd = v => v ? new Date(v).toLocaleString('pt-BR', { day:'2-digit', month:'2-digit', year:'numeric', hour:'2-digit', minute:'2-digit' }) : '—';
        const fq = v => v != null ? parseFloat(v).toLocaleString('pt-BR', { minimumFractionDigits:0, maximumFractionDigits:3 }) : '—';
        document.getElementById('movd-titulo').textContent      = d.titulo;
        document.getElementById('movd-ref').textContent         = d.referencia;
        document.getElementById('movd-pessoa-label').textContent= d.pessoa_label + ':';
        document.getElementById('movd-pessoa').textContent      = d.pessoa;
        document.getElementById('movd-data').textContent        = fd(d.data);
        document.getElementById('movd-status').textContent      = d.status;
        document.getElementById('movd-qtd').textContent         = fq(d.quantidade);
        document.getElementById('movd-vunit').textContent       = fv(d.valor_unit);
        document.getElementById('movd-subtotal').textContent    = fv(d.subtotal);
        document.getElementById('movd-total').textContent       = fv(d.valor_total);
        document.getElementById('movd-body').style.display = 'block';
    } catch {
        document.getElementById('movd-loading').style.display = 'none';
        modal.style.display = 'none';
        alerta('error', 'Erro ao carregar detalhes.');
    }
}

// Fecha modais ao clicar no overlay
document.addEventListener('click', e => {
    if (e.target === document.getElementById('modal-mov-idx'))        document.getElementById('modal-mov-idx').style.display = 'none';
    if (e.target === document.getElementById('modal-mov-idx-detalhe')) document.getElementById('modal-mov-idx-detalhe').style.display = 'none';
});
</script>
@endpush
