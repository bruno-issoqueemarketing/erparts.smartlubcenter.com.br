@extends('layouts.app')
@section('title', 'PDV — Frente de Caixa')

@pushOnce('styles')
<style>
/* ── Layout PDV ──────────────────────────────────────────────── */
.pdv-layout{display:grid;grid-template-columns:1fr 400px;gap:0;height:calc(100vh - 120px);overflow:hidden;}
.pdv-left{overflow-y:auto;padding:16px;border-right:1px solid #e5e7eb;display:flex;flex-direction:column;gap:12px;}
.pdv-right{display:flex;flex-direction:column;background:#fafafa;}
.pdv-right__top{padding:16px;flex:1;overflow-y:auto;}
.pdv-right__bottom{padding:16px;border-top:2px solid #e5e7eb;background:#fff;}
/* ── Produto na lista ─────────────────────────────────────────── */
.pdv-item{display:grid;grid-template-columns:1fr auto auto auto;gap:10px;align-items:center;padding:10px 12px;border:1px solid #e5e7eb;border-radius:10px;background:#fff;transition:box-shadow .1s;}
.pdv-item:hover{box-shadow:0 2px 8px rgba(0,0,0,.07);}
.pdv-item--avulso{border-color:#f59e0b;background:#fffbeb;}
/* ── Pagamento chip ──────────────────────────────────────────── */
.pag-chip{display:flex;align-items:center;justify-content:space-between;padding:8px 12px;border-radius:8px;border:1px solid #e5e7eb;background:#fff;margin-bottom:6px;font-size:.82rem;}
.pag-type-btn{padding:7px 10px;border-radius:8px;border:2px solid #e5e7eb;background:#fff;cursor:pointer;transition:all .15s;font-size:.78rem;text-align:center;flex:1;}
.pag-type-btn:hover{border-color:#e63946;background:#fff5f5;}
.pag-type-btn.ativo{border-color:#e63946;background:#fff5f5;font-weight:600;color:#e63946;}
/* ── Total ───────────────────────────────────────────────────── */
.total-line{display:flex;justify-content:space-between;font-size:.83rem;color:#6b7280;padding:3px 0;}
.total-line.destaque{font-size:1.4rem;font-weight:800;color:#e63946;padding-top:8px;}
/* ── Camera overlay ──────────────────────────────────────────── */
#camera-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.9);z-index:9999;flex-direction:column;align-items:center;justify-content:center;}
#camera-video{width:min(400px,90vw);border-radius:12px;border:3px solid #e63946;}
.scan-line{position:absolute;width:80%;height:3px;background:#e63946;box-shadow:0 0 10px #e63946;animation:scanMove 2s linear infinite;}
@keyframes scanMove{0%{top:20%;}100%{top:80%;}}
/* ── Desconto toggle ─────────────────────────────────────────── */
.desc-toggle{display:flex;border:1px solid #e5e7eb;border-radius:8px;overflow:hidden;}
.desc-toggle button{flex:1;padding:7px 10px;background:#fff;border:none;cursor:pointer;font-size:.8rem;transition:background .1s;}
.desc-toggle button.ativo{background:#e63946;color:#fff;font-weight:600;}
/* ── Secao header ────────────────────────────────────────────── */
.sec-header{font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#9ca3af;margin-bottom:6px;}
@media(max-width:768px){.pdv-layout{grid-template-columns:1fr;height:auto;}.pdv-left,.pdv-right{height:auto;overflow-y:visible;}}
</style>
@endPushOnce

@section('content')

<div style="display:flex;align-items:center;justify-content:space-between;padding:0 0 12px;">
    <div>
        <h1 style="font-size:1.1rem;font-weight:700;">🛒 PDV — Venda Balcão</h1>
        <span id="pdv-numero" style="font-size:.75rem;color:#9ca3af;font-family:'DM Mono',monospace;">Novo atendimento</span>
    </div>
    <div style="display:flex;gap:8px;">
        <button class="btn btn--secondary btn--sm" onclick="limparPdv()">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/></svg>
            Limpar
        </button>
        <a href="{{ route('os.index') }}" class="btn btn--secondary btn--sm">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z"/></svg>
            Abrir OS
        </a>
    </div>
</div>

<div class="pdv-layout">

    {{-- ── COLUNA ESQUERDA: produtos ───────────────────────────── --}}
    <div class="pdv-left">

        {{-- Cliente --}}
        <div>
            <div class="sec-header">Cliente</div>
            <div style="display:flex;gap:8px;">
                <select id="pdv-cliente" class="form-control" style="flex:1;" onchange="carregarSaldoCashback(this.value)">
                    <option value="">Cliente avulso (sem cadastro)</option>
                </select>
                <button class="btn btn--secondary btn--sm" onclick="abrirModalNovoClientePdv()" title="Novo cliente">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
                </button>
            </div>
            <div id="cashback-saldo" style="display:none;font-size:.75rem;margin-top:4px;color:#10b981;">
                💰 Cashback disponível: <strong id="cashback-valor">R$ 0,00</strong>
            </div>
        </div>

        {{-- Tabela de preços --}}
        <div>
            <div class="sec-header">Tabela de Preços</div>
            <select id="pdv-tabela" class="form-control" onchange="aplicarTabelaPrecos(this.value)">
                <option value="">Padrão (preço de venda)</option>
                @foreach($tabelasPreco as $tp)
                    <option value="{{ $tp->id }}" data-margem="{{ $tp->margem }}">{{ $tp->titulo }} (+{{ $tp->margem }}%)</option>
                @endforeach
            </select>
        </div>

        {{-- Busca de produtos --}}
        <div>
            <div class="sec-header">Adicionar Produto</div>
            <div style="display:flex;gap:8px;">
                <input type="text" id="busca-produto-pdv" class="form-control"
                       placeholder="Nome, código interno, código do fabricante..."
                       oninput="buscarProdutoPdv(this.value)"
                       autocomplete="off">
                {{-- Câmera --}}
                <button class="btn btn--secondary btn--sm" onclick="abrirCamera()" title="Ler código de barras" id="btn-camera">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="2" y="7" width="20" height="15" rx="2"/>
                        <path d="M16 7V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v2"/>
                        <line x1="12" y1="12" x2="12" y2="16"/>
                        <line x1="10" y1="14" x2="14" y2="14"/>
                    </svg>
                </button>
                {{-- Avulso --}}
                <button class="btn btn--secondary btn--sm" onclick="adicionarAvulsoPdv()" title="Item avulso">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#f59e0b" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                </button>
            </div>
            {{-- Resultados busca --}}
            <div id="res-busca-pdv" style="display:none;position:relative;z-index:50;background:#fff;border:1px solid #e5e7eb;border-radius:10px;box-shadow:0 8px 24px rgba(0,0,0,.1);margin-top:4px;max-height:240px;overflow-y:auto;"></div>
        </div>

        {{-- Lista de itens --}}
        <div>
            <div class="sec-header" style="display:flex;justify-content:space-between;">
                <span>Itens <span id="qtd-itens-pdv" style="background:#e63946;color:#fff;border-radius:10px;padding:1px 7px;font-size:.65rem;">0</span></span>
                <span style="font-size:.72rem;color:#9ca3af;" id="pdv-sub-label">Subtotal: R$ 0,00</span>
            </div>
            <div id="lista-pdv" style="display:flex;flex-direction:column;gap:6px;min-height:60px;">
                <div id="pdv-vazio" style="text-align:center;padding:24px;color:#d1d5db;font-size:.83rem;">
                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#e5e7eb" stroke-width="1.5" style="margin:0 auto 8px;display:block;"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 002 1.61h9.72a2 2 0 001.95-1.57L23 6H6"/></svg>
                    Carrinho vazio — busque ou scaneie um produto
                </div>
            </div>
        </div>

        {{-- Campos extras --}}
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
            <div>
                <div class="sec-header">Pedido de Compra (PC)</div>
                <input type="text" id="pdv-pc" class="form-control" placeholder="Nº do pedido do cliente...">
            </div>
            <div>
                <div class="sec-header">Observações</div>
                <input type="text" id="pdv-obs" class="form-control" placeholder="Observação interna...">
            </div>
        </div>

    </div>

    {{-- ── COLUNA DIREITA: pagamento e total ───────────────────── --}}
    <div class="pdv-right">
        <div class="pdv-right__top">

            {{-- Desconto --}}
            <div style="margin-bottom:14px;">
                <div class="sec-header">Desconto</div>
                <div style="display:flex;gap:8px;align-items:center;">
                    <div class="desc-toggle">
                        <button id="btn-desc-reais" class="ativo" onclick="trocarTipoDesconto('reais')">R$</button>
                        <button id="btn-desc-pct"             onclick="trocarTipoDesconto('percentual')">%</button>
                    </div>
                    <input type="text" id="pdv-desconto" class="form-control"
                           placeholder="0,00" style="flex:1;"
                           oninput="mascararMoeda(this);recalcularPdv()">
                </div>
            </div>

            {{-- Forma de Pagamento --}}
            <div style="margin-bottom:12px;">
                <div class="sec-header" style="display:flex;justify-content:space-between;align-items:center;">
                    <span>Formas de Pagamento</span>
                    <button onclick="adicionarFormaPagamento()" style="font-size:.7rem;color:#e63946;background:none;border:none;cursor:pointer;font-weight:600;">+ Adicionar</button>
                </div>

                {{-- Grid de tipos --}}
                <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:5px;margin-bottom:10px;" id="pag-tipos-grid">
                    @foreach([
                        ['dinheiro',       '💵', 'Dinheiro'],
                        ['pix',            '📱', 'Pix'],
                        ['cartao_debito',  '💳', 'Débito'],
                        ['cartao_credito', '💳', 'Crédito'],
                        ['boleto',         '📄', 'Boleto'],
                        ['cashback',       '🎁', 'Cashback'],
                        ['fiado',          '📆', 'Fiado'],
                        ['vale_credito',   '🏷️', 'Vale Créd.'],
                    ] as [$tipo, $emoji, $label])
                    <button class="pag-type-btn" data-tipo="{{ $tipo }}"
                            onclick="selecionarTipoPagamento('{{ $tipo }}')"
                            title="{{ $label }}">
                        <div>{{ $emoji }}</div>
                        <div style="font-size:.66rem;margin-top:2px;">{{ $label }}</div>
                    </button>
                    @endforeach
                </div>

                {{-- Área de configuração do pagamento ativo --}}
                <div id="pag-config" style="background:#f9fafb;border-radius:10px;padding:12px;margin-bottom:8px;display:none;">

                    {{-- Cartão crédito: parcelas + operadora --}}
                    <div id="pag-cartao-cfg" style="display:none;gap:8px;flex-direction:column;">
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                            <div>
                                <label style="font-size:.72rem;color:#9ca3af;font-weight:600;">Operadora</label>
                                <select id="pag-operadora" class="form-control" style="font-size:.82rem;" onchange="carregarTaxas()">
                                    <option value="">Selecione...</option>
                                    @foreach($operadoras as $op)
                                        <option value="{{ $op->id }}">{{ $op->nome }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label style="font-size:.72rem;color:#9ca3af;font-weight:600;">Parcelas</label>
                                <select id="pag-parcelas" class="form-control" style="font-size:.82rem;" onchange="calcularTaxaCartao()">
                                    <option value="1">1x (à vista)</option>
                                    @for($i = 2; $i <= 12; $i++)
                                        <option value="{{ $i }}">{{ $i }}x</option>
                                    @endfor
                                </select>
                            </div>
                        </div>
                        <div id="pag-taxa-info" style="font-size:.72rem;color:#9ca3af;display:none;">
                            Taxa: <strong id="pag-taxa-pct">0%</strong> →
                            <span style="color:#e63946;" id="pag-taxa-val">+ R$ 0,00</span>
                        </div>
                    </div>

                    {{-- Fiado: vencimento --}}
                    <div id="pag-fiado-cfg" style="display:none;">
                        <label style="font-size:.72rem;color:#9ca3af;font-weight:600;">Vencimento</label>
                        <input type="date" id="pag-fiado-venc" class="form-control"
                               min="{{ today()->addDay()->format('Y-m-d') }}"
                               value="{{ today()->addDays(30)->format('Y-m-d') }}">
                        <div style="font-size:.72rem;color:#f59e0b;margin-top:4px;">📆 Gerará contas a receber + lembrete de cobrança</div>
                    </div>

                    {{-- Valor --}}
                    <div style="margin-top:8px;display:flex;gap:8px;align-items:flex-end;">
                        <div style="flex:1;">
                            <label style="font-size:.72rem;color:#9ca3af;font-weight:600;">Valor</label>
                            <input type="text" id="pag-valor-input" class="form-control"
                                   placeholder="0,00" oninput="mascararMoeda(this)">
                        </div>
                        <button onclick="confirmarPagamento()" class="btn btn--primary btn--sm">Adicionar</button>
                    </div>
                </div>

                {{-- Lista de pagamentos adicionados --}}
                <div id="lista-pagamentos" style="display:flex;flex-direction:column;gap:4px;"></div>
            </div>

        </div>

        {{-- ── Totais e finalizar ───────────────────────────── --}}
        <div class="pdv-right__bottom">
            <div class="total-line"><span>Subtotal</span><span id="tot-sub">R$ 0,00</span></div>
            <div class="total-line" id="row-desc" style="display:none;color:#ef4444;"><span>Desconto</span><span id="tot-desc">- R$ 0,00</span></div>
            <div class="total-line" id="row-taxa" style="display:none;color:#f59e0b;"><span>Taxa Operadora</span><span id="tot-taxa">+ R$ 0,00</span></div>
            <div class="total-line destaque"><span>Total</span><span id="tot-total">R$ 0,00</span></div>

            <div id="pag-diferenca" style="display:none;margin-top:6px;padding:6px 10px;border-radius:8px;font-size:.8rem;"></div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:12px;">
                <button class="btn btn--secondary" onclick="finalizarPdv(false)" id="btn-finalizar-sem-romaneio">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
                    Finalizar
                </button>
                <button class="btn btn--primary" onclick="finalizarPdv(true)" id="btn-finalizar-romaneio">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                    Finalizar + Romaneio
                </button>
            </div>
        </div>
    </div>
</div>

{{-- ── Overlay câmera ─────────────────────────────────────────── --}}
<div id="camera-overlay">
    <div style="position:relative;display:inline-block;">
        <video id="camera-video" autoplay playsinline></video>
        <div class="scan-line"></div>
    </div>
    <div style="color:#fff;margin-top:16px;font-size:.9rem;text-align:center;">
        Aponte para o código de barras
        <div style="font-size:.75rem;color:#9ca3af;margin-top:4px;">O produto é inserido automaticamente ao ler</div>
    </div>
    <button onclick="fecharCamera()" class="btn btn--secondary" style="margin-top:14px;background:rgba(255,255,255,.15);color:#fff;border-color:rgba(255,255,255,.3);">✕ Fechar</button>
</div>

{{-- ── Modal novo cliente rápido ──────────────────────────────── --}}
<div id="modal-cliente-pdv" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:900;align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:16px;width:480px;max-width:96vw;box-shadow:0 24px 64px rgba(0,0,0,.2);">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px solid #e5e7eb;">
            <h3 style="font-size:1rem;font-weight:600;">Cadastro Rápido de Cliente</h3>
            <button onclick="document.getElementById('modal-cliente-pdv').style.display='none'" style="padding:4px;border-radius:6px;color:#9ca3af;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>
        <div style="padding:20px;">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div class="form-group" style="grid-column:1/-1;">
                    <label class="form-label required">Nome Completo</label>
                    <input type="text" id="nc-nome" class="form-control" placeholder="Nome do cliente">
                </div>
                <div class="form-group">
                    <label class="form-label">CPF</label>
                    <input type="text" id="nc-cpf" class="form-control" placeholder="000.000.000-00">
                </div>
                <div class="form-group">
                    <label class="form-label">WhatsApp</label>
                    <input type="text" id="nc-whatsapp" class="form-control" placeholder="(16) 99999-9999">
                </div>
            </div>
            <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:12px;">
                <button class="btn btn--secondary" onclick="document.getElementById('modal-cliente-pdv').style.display='none'">Cancelar</button>
                <button class="btn btn--primary" onclick="salvarClienteRapido()">Cadastrar e Selecionar</button>
            </div>
        </div>
    </div>
</div>

@pushOnce('scripts')
{{-- ZXing para leitura de código de barras --}}
<script src="https://cdnjs.cloudflare.com/ajax/libs/zxing-js/0.18.4/zxing.min.js"></script>

<script>
// ── Estado global do PDV ──────────────────────────────────────
let _itensPdv       = [];    // { id, produto_id, nome, qtd, preco, desconto, subtotal, avulso }
let _pagamentosPdv  = [];    // { tipo, valor, parcelas, operadora_id, taxa_pct, taxa_val, vencimento }
let _tipoDesconto   = 'reais';
let _tipoAtualPag   = null;
let _codeReader     = null;
let _cameraSteam    = null;
let _buscaTimer     = null;
let _saldoCashback  = 0;

const _OPERADORAS = @json($operadoras);
const _REPASSAR_TAXA = {{ $configuracoes['repasse_taxa_pdv'] ? 'true' : 'false' }};

// ── Cliente Select2 ───────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    if (typeof $.fn.select2 !== 'undefined') {
        $('#pdv-cliente').select2({
            language: 'pt-BR', width: '100%',
            ajax: {
                url: '/clientes/buscar',
                dataType: 'json', delay: 300,
                data: p => ({ q: p.term }),
                processResults: d => ({ results: d.results }),
                cache: true,
            },
            minimumInputLength: 2,
            placeholder: 'Buscar cliente...',
            allowClear: true,
        }).on('change', function() {
            const clienteId = this.value;
            carregarSaldoCashback(clienteId);

            // Aplica a tabela de preços do cliente selecionado
            const dados = $(this).select2('data')?.[0];
            const tabelaCliente = dados?.tabela_preco_id ?? null;
            aplicarTabelaDoCliente(tabelaCliente);
        });
    }
});

async function carregarSaldoCashback(clienteId) {
    const div = document.getElementById('cashback-saldo');
    if (!clienteId) { div.style.display = 'none'; _saldoCashback = 0; return; }
    const { ok, data } = await ajax(`/pdv/cashback?cliente_id=${clienteId}`, { method: 'GET' });
    if (ok && data.dados?.saldo > 0) {
        _saldoCashback = data.dados.saldo;
        document.getElementById('cashback-valor').textContent = 'R$ ' + _saldoCashback.toFixed(2).replace('.',',');
        div.style.display = 'block';
    } else {
        div.style.display = 'none';
        _saldoCashback = 0;
    }
}

// ── Tabela de preços do cliente ───────────────────────────────
function aplicarTabelaDoCliente(tabelaId) {
    const select = document.getElementById('pdv-tabela');
    if (!select) return;

    if (tabelaId) {
        // Verifica se a opção existe no select
        const opcao = select.querySelector(`option[value="${tabelaId}"]`);
        if (opcao) {
            select.value = tabelaId;
            aplicarTabelaPrecos(tabelaId);
            return;
        }
    }

    // Sem tabela no cliente ou tabela não encontrada → volta ao Padrão
    select.value = '';
    aplicarTabelaPrecos('');
}

// ── Busca de produtos ─────────────────────────────────────────
function buscarProdutoPdv(termo) {
    clearTimeout(_buscaTimer);
    const res = document.getElementById('res-busca-pdv');
    if (!termo || termo.length < 2) { res.style.display = 'none'; return; }
    _buscaTimer = setTimeout(async () => {
        const { ok, data } = await ajax(`/pdv/buscar-produto?q=${encodeURIComponent(termo)}`, { method: 'GET' });
        const lista = data?.dados ?? [];
        if (!lista.length) { res.style.display = 'none'; return; }
        res.innerHTML = lista.map(p => `
            <div onclick="adicionarItemPdv(${p.id},'${p.titulo.replace(/'/g,"\\'")}',${p.preco_venda},${p.preco_custo ?? 0})"
                 style="padding:10px 14px;cursor:pointer;border-bottom:1px solid #f1f5f9;display:flex;justify-content:space-between;gap:10px;"
                 onmouseover="this.style.background='#f9fafb'" onmouseout="this.style.background=''">
                <div>
                    <div style="font-size:.83rem;font-weight:500;">${p.titulo}</div>
                    <div style="font-size:.7rem;color:#9ca3af;">${p.codigo_fabricante ?? ''} ${p.marca ? '· '+p.marca : ''}</div>
                </div>
                <div style="text-align:right;flex-shrink:0;">
                    <div style="font-weight:700;color:#e63946;">R$ ${parseFloat(p.preco_venda).toFixed(2).replace('.',',')}</div>
                    <div style="font-size:.7rem;color:${p.estoque > 0 ? '#10b981' : '#ef4444'};">
                        ${p.estoque > 0 ? `Estoque: ${p.estoque}` : 'Sem estoque'}
                    </div>
                </div>
            </div>`).join('');
        res.style.display = 'block';
    }, 280);
}

function adicionarItemPdv(id, nome, preco_venda, preco_custo) {
    preco_custo = parseFloat(preco_custo) || 0;
    preco_venda = parseFloat(preco_venda) || 0;

    // Calcula preço com base na tabela selecionada:
    // - Com tabela + custo cadastrado: margem sobre o preço de CUSTO
    // - Com tabela + sem custo:        margem sobre o preço de VENDA (fallback)
    // - Padrão (sem tabela):           usa o preço de VENDA cadastrado
    const margem = parseFloat(document.getElementById('pdv-tabela').selectedOptions[0]?.dataset?.margem ?? 0);
    let preco;
    if (margem > 0) {
        const base = preco_custo > 0 ? preco_custo : preco_venda;
        preco = base * (1 + margem / 100);
    } else {
        preco = preco_venda;
    }

    const ex = _itensPdv.findIndex(i => i.produto_id === id && !i.avulso);
    if (ex >= 0) {
        _itensPdv[ex].qtd += 1;
        _itensPdv[ex].subtotal = _itensPdv[ex].qtd * _itensPdv[ex].preco - _itensPdv[ex].desconto;
    } else {
        _itensPdv.push({ produto_id: id, nome, qtd: 1, preco, desconto: 0, subtotal: preco, avulso: false, preco_venda, preco_custo });
    }
    document.getElementById('res-busca-pdv').style.display = 'none';
    document.getElementById('busca-produto-pdv').value = '';
    renderizarItensPdv();
    recalcularPdv();
}

function adicionarAvulsoPdv() {
    _itensPdv.push({ produto_id: null, nome: '', qtd: 1, preco: 0, desconto: 0, subtotal: 0, avulso: true });
    renderizarItensPdv();
    // Foca no nome do último item
    setTimeout(() => {
        const inputs = document.querySelectorAll('.pdv-item--avulso input[data-nome]');
        if (inputs.length) inputs[inputs.length - 1].focus();
    }, 50);
}

function renderizarItensPdv() {
    const lista = document.getElementById('lista-pdv');
    document.getElementById('qtd-itens-pdv').textContent = _itensPdv.length;

    if (!_itensPdv.length) {
        // Reconstrói o estado vazio diretamente via innerHTML para evitar
        // referência a nó destruído (pdv-vazio é removido pelo innerHTML dos itens)
        lista.innerHTML = '<div id="pdv-vazio" style="text-align:center;padding:24px;color:#d1d5db;font-size:.83rem;">'
            + '<svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#e5e7eb" stroke-width="1.5" style="margin:0 auto 8px;display:block;">'
            + '<circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>'
            + '<path d="M1 1h4l2.68 13.39a2 2 0 002 1.61h9.72a2 2 0 001.95-1.57L23 6H6"/>'
            + '</svg>Carrinho vazio — busque ou scaneie um produto</div>';
        return;
    }

    lista.innerHTML = _itensPdv.map((item, i) => {
        if (item.avulso) {
            return `<div class="pdv-item pdv-item--avulso">
                <div>
                    <input type="text" data-nome placeholder="📦 Nome do item avulso..." class="form-control"
                           value="${item.nome}" style="font-size:.82rem;border:none;padding:4px 0;background:transparent;"
                           oninput="_itensPdv[${i}].nome=this.value;">
                </div>
                <input type="number" value="${item.qtd}" min="0.001" step="1" class="form-control"
                       style="width:60px;padding:4px 6px;font-size:.82rem;" title="Quantidade"
                       onchange="_itensPdv[${i}].qtd=parseFloat(this.value)||1;_itensPdv[${i}].subtotal=_itensPdv[${i}].qtd*_itensPdv[${i}].preco;renderizarItensPdv();recalcularPdv();">
                <input type="text" value="${parseFloat(item.preco).toFixed(2).replace('.',',')}" class="form-control"
                       style="width:90px;padding:4px 6px;font-size:.82rem;" placeholder="Preço" title="Preço unitário"
                       oninput="mascararMoeda(this);_itensPdv[${i}].preco=parseFloat(this.value.replace(',','.'))||0;_itensPdv[${i}].subtotal=_itensPdv[${i}].qtd*_itensPdv[${i}].preco;recalcularPdv();">
                <div style="display:flex;flex-direction:column;align-items:flex-end;gap:2px;">
                    <span style="font-weight:700;font-size:.83rem;color:#f59e0b;">R$ ${parseFloat(item.subtotal).toFixed(2).replace('.',',')}</span>
                    <button type="button" onclick="_itensPdv.splice(${i},1);renderizarItensPdv();recalcularPdv();"
                            style="color:#ef4444;background:none;border:none;cursor:pointer;font-size:.7rem;">remover</button>
                </div>
            </div>`;
        }
        return `<div class="pdv-item">
            <div>
                <div style="font-size:.83rem;font-weight:500;">${item.nome}</div>
                <div style="font-size:.7rem;color:#9ca3af;">R$ ${parseFloat(item.preco).toFixed(2).replace('.',',')} / un</div>
            </div>
            <input type="number" value="${item.qtd}" min="0.001" step="1" class="form-control"
                   style="width:60px;padding:4px 6px;font-size:.82rem;" title="Quantidade"
                   onchange="_itensPdv[${i}].qtd=parseFloat(this.value)||1;_itensPdv[${i}].subtotal=_itensPdv[${i}].qtd*_itensPdv[${i}].preco-_itensPdv[${i}].desconto;renderizarItensPdv();recalcularPdv();">
            <input type="text" value="${parseFloat(item.preco).toFixed(2).replace('.',',')}" class="form-control"
                   style="width:90px;padding:4px 6px;font-size:.82rem;" title="Preço unitário"
                   oninput="mascararMoeda(this);_itensPdv[${i}].preco=parseFloat(this.value.replace(',','.'))||0;_itensPdv[${i}].subtotal=_itensPdv[${i}].qtd*_itensPdv[${i}].preco-_itensPdv[${i}].desconto;recalcularPdv();">
            <div style="display:flex;flex-direction:column;align-items:flex-end;gap:2px;">
                <span style="font-weight:700;font-size:.88rem;color:#e63946;">R$ ${parseFloat(item.subtotal).toFixed(2).replace('.',',')}</span>
                <button type="button" onclick="_itensPdv.splice(${i},1);renderizarItensPdv();recalcularPdv();"
                        style="color:#ef4444;background:none;border:none;cursor:pointer;font-size:.7rem;">remover</button>
            </div>
        </div>`;
    }).join('');
}

// ── Tabela de preços ──────────────────────────────────────────
function aplicarTabelaPrecos(tabelaId) {
    const margem = parseFloat(document.getElementById('pdv-tabela').selectedOptions[0]?.dataset?.margem ?? 0);

    // Recalcula o preço de cada item não-avulso com base na nova tabela
    _itensPdv.forEach(item => {
        if (item.avulso) return;
        const custo = parseFloat(item.preco_custo) || 0;
        const venda = parseFloat(item.preco_venda) || 0;
        if (margem > 0) {
            const base = custo > 0 ? custo : venda;
            item.preco = base * (1 + margem / 100);
        } else {
            item.preco = venda;
        }
        item.subtotal = item.qtd * item.preco - (item.desconto || 0);
    });

    renderizarItensPdv();
    recalcularPdv();
}

// ── Desconto ──────────────────────────────────────────────────
function trocarTipoDesconto(tipo) {
    _tipoDesconto = tipo;
    document.getElementById('btn-desc-reais').className = tipo === 'reais' ? 'ativo' : '';
    document.getElementById('btn-desc-pct').className   = tipo === 'percentual' ? 'ativo' : '';
    document.getElementById('pdv-desconto').placeholder = tipo === 'reais' ? '0,00' : '0';
    recalcularPdv();
}

// ── Pagamentos ────────────────────────────────────────────────
function selecionarTipoPagamento(tipo) {
    _tipoAtualPag = tipo;
    document.querySelectorAll('.pag-type-btn').forEach(b => b.classList.remove('ativo'));
    document.querySelector(`[data-tipo="${tipo}"]`)?.classList.add('ativo');

    const cfg     = document.getElementById('pag-config');
    const ccCfg   = document.getElementById('pag-cartao-cfg');
    const fiadoCfg= document.getElementById('pag-fiado-cfg');
    cfg.style.display = 'block';
    ccCfg.style.display   = ['cartao_credito','cartao_debito'].includes(tipo) ? 'flex' : 'none';
    fiadoCfg.style.display= tipo === 'fiado' ? 'block' : 'none';

    // Valor padrão = total restante
    const totalPdv  = calcularTotalPdv();
    const jaPago    = _pagamentosPdv.reduce((s, p) => s + p.valor, 0);
    const restante  = Math.max(0, totalPdv - jaPago);
    document.getElementById('pag-valor-input').value = restante.toFixed(2).replace('.',',');

    // Cashback: limita ao saldo
    if (tipo === 'cashback' && _saldoCashback > 0) {
        const max = Math.min(_saldoCashback, restante);
        document.getElementById('pag-valor-input').value = max.toFixed(2).replace('.',',');
    }
}

async function carregarTaxas() {
    const opId = document.getElementById('pag-operadora').value;
    if (!opId) return;
    const op = _OPERADORAS.find(o => o.id == opId);
    if (op) { calcularTaxaCartao(); }
}

function calcularTaxaCartao() {
    const opId    = document.getElementById('pag-operadora').value;
    const parc    = parseInt(document.getElementById('pag-parcelas').value) || 1;
    const tipo    = _tipoAtualPag;
    if (!opId) return;

    const op     = _OPERADORAS.find(o => o.id == opId);
    const taxas  = op?.taxas ?? [];
    let taxaPct  = 0;

    if (tipo === 'cartao_debito') {
        taxaPct = taxas.find(t => t.tipo === 'debito')?.taxa_percentual ?? 0;
    } else if (parc === 1) {
        taxaPct = taxas.find(t => t.tipo === 'credito_vista')?.taxa_percentual ?? 0;
    } else {
        const t = taxas.find(t => t.tipo === 'credito_parcelado' && t.parcelas == parc);
        taxaPct = t?.taxa_percentual ?? 0;
    }

    const val    = parseFloat((document.getElementById('pag-valor-input').value || '0').replace(',','.')) || 0;
    const taxaVal= _REPASSAR_TAXA ? (val * taxaPct / 100) : 0;

    const info = document.getElementById('pag-taxa-info');
    document.getElementById('pag-taxa-pct').textContent = taxaPct.toFixed(2) + '%';
    document.getElementById('pag-taxa-val').textContent = '+ R$ ' + taxaVal.toFixed(2).replace('.',',');
    info.style.display = taxaPct > 0 ? 'block' : 'none';
}

function confirmarPagamento() {
    if (!_tipoAtualPag) { alerta('warning', 'Selecione o tipo de pagamento.'); return; }

    const valor   = parseFloat((document.getElementById('pag-valor-input').value || '0').replace(',','.')) || 0;
    if (valor <= 0) { alerta('warning', 'Informe o valor do pagamento.'); return; }

    const opId    = document.getElementById('pag-operadora').value || null;
    const parc    = parseInt(document.getElementById('pag-parcelas').value) || 1;
    const venc    = document.getElementById('pag-fiado-venc').value || null;

    // Calcula taxa
    let taxaPct = 0, taxaVal = 0;
    if (['cartao_credito','cartao_debito'].includes(_tipoAtualPag) && opId) {
        const op    = _OPERADORAS.find(o => o.id == opId);
        const taxas = op?.taxas ?? [];
        if (_tipoAtualPag === 'cartao_debito') {
            taxaPct = taxas.find(t => t.tipo === 'debito')?.taxa_percentual ?? 0;
        } else if (parc === 1) {
            taxaPct = taxas.find(t => t.tipo === 'credito_vista')?.taxa_percentual ?? 0;
        } else {
            const t = taxas.find(t => t.tipo === 'credito_parcelado' && t.parcelas == parc);
            taxaPct = t?.taxa_percentual ?? 0;
        }
        taxaVal = _REPASSAR_TAXA ? (valor * taxaPct / 100) : 0;
    }

    _pagamentosPdv.push({
        tipo: _tipoAtualPag,
        valor,
        parcelas: parc,
        operadora_id: opId,
        taxa_percentual: taxaPct,
        taxa_valor: taxaVal,
        vencimento: venc,
    });

    renderizarPagamentos();
    recalcularPdv();
    document.getElementById('pag-config').style.display = 'none';
    _tipoAtualPag = null;
    document.querySelectorAll('.pag-type-btn').forEach(b => b.classList.remove('ativo'));
}

function removerPagamento(idx) {
    _pagamentosPdv.splice(idx, 1);
    renderizarPagamentos();
    recalcularPdv();
}

const LABELS_PAG = {
    dinheiro:'💵 Dinheiro', pix:'📱 Pix', cartao_debito:'💳 Débito',
    cartao_credito:'💳 Crédito', boleto:'📄 Boleto', cashback:'🎁 Cashback',
    fiado:'📆 Fiado', vale_credito:'🏷️ Vale Crédito',
};

function renderizarPagamentos() {
    const lista = document.getElementById('lista-pagamentos');
    lista.innerHTML = _pagamentosPdv.map((p, i) => `
        <div class="pag-chip">
            <div>
                <span>${LABELS_PAG[p.tipo] ?? p.tipo}</span>
                ${p.parcelas > 1 ? `<span style="font-size:.7rem;color:#9ca3af;"> ${p.parcelas}x</span>` : ''}
                ${p.tipo === 'fiado' && p.vencimento ? `<div style="font-size:.7rem;color:#f59e0b;">vence ${p.vencimento}</div>` : ''}
                ${p.taxa_val > 0 ? `<div style="font-size:.7rem;color:#f59e0b;">+ R$ ${p.taxa_val.toFixed(2).replace('.',',')} taxa</div>` : ''}
            </div>
            <div style="display:flex;align-items:center;gap:8px;">
                <span style="font-weight:700;">R$ ${p.valor.toFixed(2).replace('.',',')}</span>
                <button type="button" onclick="removerPagamento(${i})" style="color:#ef4444;background:none;border:none;cursor:pointer;font-size:.8rem;">✕</button>
            </div>
        </div>`).join('');
}

// ── Recalcular totais ─────────────────────────────────────────
function calcularTotalPdv() {
    const sub      = _itensPdv.reduce((s, i) => s + (parseFloat(i.subtotal) || 0), 0);
    const descStr  = (document.getElementById('pdv-desconto').value || '0').replace(',','.');
    const descVal  = _tipoDesconto === 'reais'
        ? parseFloat(descStr) || 0
        : sub * ((parseFloat(descStr) || 0) / 100);
    const taxas    = _pagamentosPdv.reduce((s, p) => s + (p.taxa_valor ?? 0), 0);
    return Math.max(0, sub - descVal + taxas);
}

function recalcularPdv() {
    const sub      = _itensPdv.reduce((s, i) => s + (parseFloat(i.subtotal) || 0), 0);
    const descStr  = (document.getElementById('pdv-desconto').value || '0').replace(',','.');
    const descVal  = _tipoDesconto === 'reais'
        ? parseFloat(descStr) || 0
        : sub * ((parseFloat(descStr) || 0) / 100);
    const taxas    = _pagamentosPdv.reduce((s, p) => s + (p.taxa_valor ?? 0), 0);
    const total    = Math.max(0, sub - descVal + taxas);

    const fmt = v => 'R$ ' + v.toFixed(2).replace('.',',');
    document.getElementById('pdv-sub-label').textContent  = 'Subtotal: ' + fmt(sub);
    document.getElementById('tot-sub').textContent        = fmt(sub);
    document.getElementById('tot-total').textContent      = fmt(total);

    const rowDesc = document.getElementById('row-desc');
    const rowTaxa = document.getElementById('row-taxa');
    rowDesc.style.display = descVal > 0 ? 'flex' : 'none';
    rowTaxa.style.display = taxas  > 0 ? 'flex' : 'none';
    document.getElementById('tot-desc').textContent       = '- ' + fmt(descVal);
    document.getElementById('tot-taxa').textContent       = '+ ' + fmt(taxas);

    // Diferença de pagamento
    const jaPago   = _pagamentosPdv.reduce((s, p) => s + p.valor, 0);
    const dif      = total - jaPago;
    const divDif   = document.getElementById('pag-diferenca');
    if (Math.abs(dif) > 0.01) {
        divDif.style.display = 'block';
        divDif.style.background = dif > 0 ? '#fef3c7' : '#f0fdf4';
        divDif.style.color      = dif > 0 ? '#92400e' : '#065f46';
        divDif.style.border     = dif > 0 ? '1px solid #fcd34d' : '1px solid #86efac';
        divDif.textContent      = dif > 0
            ? `⚠️ Falta informar: ${fmt(dif)}`
            : `✅ Troco: ${fmt(Math.abs(dif))}`;
    } else {
        divDif.style.display = 'none';
    }
}

// ── Câmera ────────────────────────────────────────────────────
async function abrirCamera() {
    const overlay = document.getElementById('camera-overlay');
    overlay.style.display = 'flex';

    try {
        if (typeof ZXing === 'undefined') {
            alerta('error', 'Biblioteca de leitura não carregada. Use o campo de busca.');
            fecharCamera(); return;
        }

        _codeReader = new ZXing.BrowserMultiFormatReader();
        _cameraSteam = await _codeReader.decodeFromConstraints(
            { video: { facingMode: 'environment' } },
            document.getElementById('camera-video'),
            (result, err) => {
                if (result) {
                    fecharCamera();
                    buscarPorEan(result.getText());
                }
            }
        );
    } catch(e) {
        alerta('error', 'Câmera não disponível: ' + e.message);
        fecharCamera();
    }
}

function fecharCamera() {
    try { _codeReader?.reset(); } catch(e) {}
    try { _cameraSteam?.getTracks().forEach(t => t.stop()); } catch(e) {}
    document.getElementById('camera-overlay').style.display = 'none';
}

async function buscarPorEan(ean) {
    const { ok, data } = await ajax(`/pdv/buscar-ean?ean=${encodeURIComponent(ean)}`, { method: 'GET' });
    if (ok && data.dados) {
        const p = data.dados;
        adicionarItemPdv(p.id, p.titulo, p.preco_venda, p.preco_custo ?? 0);
        alerta('success', `✅ ${p.titulo} adicionado!`);
    } else {
        alerta('error', data.mensagem ?? 'Produto não encontrado para o código lido.');
    }
}

// ── Cliente rápido ────────────────────────────────────────────
function abrirModalNovoClientePdv() {
    document.getElementById('modal-cliente-pdv').style.display = 'flex';
    setTimeout(() => document.getElementById('nc-nome').focus(), 100);
}

async function salvarClienteRapido() {
    const nome = document.getElementById('nc-nome').value.trim();
    if (!nome) { alerta('warning', 'Informe o nome.'); return; }

    const { ok, data } = await ajax('/clientes', {
        method: 'POST',
        body: {
            tipo_pessoa: 'F',
            nome_completo: nome,
            cpf: document.getElementById('nc-cpf').value || null,
            whatsapp: document.getElementById('nc-whatsapp').value || null,
            ativo: 1,
        },
    });

    if (ok && data.dados?.id) {
        // Adiciona no Select2
        const opt = new Option(nome, data.dados.id, true, true);
        if (typeof $ !== 'undefined' && $('#pdv-cliente').data('select2')) {
            $('#pdv-cliente').append(opt).trigger('change');
        }
        document.getElementById('modal-cliente-pdv').style.display = 'none';
        alerta('success', 'Cliente cadastrado e selecionado!');
    } else {
        alerta('error', data.mensagem ?? 'Erro ao cadastrar.');
    }
}

// ── Limpar PDV ────────────────────────────────────────────────
async function limparPdv() {
    if (_itensPdv.length > 0) {
        const { isConfirmed } = await Swal.fire({
            icon: 'question',
            title: 'Limpar carrinho?',
            text: 'Todos os itens e pagamentos serão removidos.',
            showCancelButton: true,
            confirmButtonText: 'Limpar',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#e63946',
        });
        if (!isConfirmed) return;
    }
    _itensPdv = [];
    _pagamentosPdv = [];
    if (typeof $ !== 'undefined' && $('#pdv-cliente').data('select2')) {
        $('#pdv-cliente').val(null).trigger('change');
    }
    document.getElementById('pdv-desconto').value = '';
    document.getElementById('pdv-pc').value = '';
    document.getElementById('pdv-obs').value = '';
    document.getElementById('cashback-saldo').style.display = 'none';
    renderizarItensPdv();
    renderizarPagamentos();
    recalcularPdv();
}

// ── Finalizar ─────────────────────────────────────────────────
async function finalizarPdv(comRomaneio) {
    if (!_itensPdv.length) { alerta('warning', 'Adicione ao menos um item.'); return; }
    if (!_pagamentosPdv.length) { alerta('warning', 'Selecione a forma de pagamento.'); return; }

    const total  = calcularTotalPdv();
    const jaPago = _pagamentosPdv.reduce((s, p) => s + p.valor, 0);
    const dif    = total - jaPago;
    if (dif > 0.05) {
        alerta('warning', `Valor pago (R$ ${jaPago.toFixed(2).replace('.',',')}) menor que o total (R$ ${total.toFixed(2).replace('.',',')}). Diferença: R$ ${dif.toFixed(2).replace('.',',')}`);
        return;
    }

    const clienteId = document.getElementById('pdv-cliente').value || null;
    const tabelaId  = document.getElementById('pdv-tabela').value  || null;
    const descStr   = (document.getElementById('pdv-desconto').value || '0').replace(',','.');
    const descVal   = _tipoDesconto === 'reais' ? parseFloat(descStr) || 0 : parseFloat(descStr) || 0;

    // Monta payload
    const body = {
        cliente_id:            clienteId,
        tabela_preco_id:       tabelaId,
        desconto:              descVal,
        desconto_tipo:         _tipoDesconto,
        numero_pedido_compra:  document.getElementById('pdv-pc').value || null,
        observacoes:           document.getElementById('pdv-obs').value || null,
        produtos:              _itensPdv.filter(i => !i.avulso).map(i => ({
            produto_id:    i.produto_id,
            quantidade:    i.qtd,
            preco_unitario:i.preco.toFixed(2),
            desconto:      i.desconto.toFixed(2),
        })),
        avulsos: _itensPdv.filter(i => i.avulso).map(i => ({
            descricao:     i.nome,
            quantidade:    i.qtd,
            preco_unitario:i.preco.toFixed(2),
        })),
        pagamentos: _pagamentosPdv.map(p => ({
            tipo:           p.tipo,
            valor:          p.valor.toFixed(2),
            parcelas:       p.parcelas,
            operadora_id:   p.operadora_id,
            taxa_percentual:p.taxa_percentual,
            taxa_valor:     p.taxa_valor.toFixed(2),
            vencimento:     p.vencimento,
        })),
    };

    const btnFinal = document.getElementById(comRomaneio ? 'btn-finalizar-romaneio' : 'btn-finalizar-sem-romaneio');
    btnFinal.disabled    = true;
    btnFinal.textContent = 'Processando...';

    const { ok, data } = await ajax('{{ route("pdv.store") }}', { method: 'POST', body });

    btnFinal.disabled = false;
    btnFinal.textContent = comRomaneio ? 'Finalizar + Romaneio' : 'Finalizar';

    if (ok) {
        await Swal.fire({
            icon: 'success',
            title: '✅ Venda concluída!',
            html: `<b>PDV #${data.dados.numero}</b><br>Total: <b>R$ ${parseFloat(data.dados.valor_total).toFixed(2).replace('.',',')}</b>`,
            confirmButtonColor: '#e63946',
            confirmButtonText: 'Nova venda',
        });

        if (comRomaneio && data.dados.romaneio_url) {
            window.open(data.dados.romaneio_url, '_blank');
        }

        limparPdv();
    } else {
        alerta('error', data.mensagem ?? 'Erro ao finalizar.');
    }
}

// Fecha busca ao clicar fora
document.addEventListener('click', e => {
    if (!e.target.closest('#res-busca-pdv') && !e.target.closest('#busca-produto-pdv'))
        document.getElementById('res-busca-pdv').style.display = 'none';
});

// Atalho: Enter no campo de busca
document.getElementById('busca-produto-pdv')?.addEventListener('keydown', e => {
    if (e.key === 'Enter') {
        const first = document.querySelector('#res-busca-pdv div');
        if (first) first.click();
    }
});
</script>
@endPushOnce

@endsection
