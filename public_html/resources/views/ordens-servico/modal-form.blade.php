{{-- resources/views/ordens-servico/modal-form.blade.php --}}

<div id="modal-os"
     style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:900;align-items:flex-start;justify-content:center;overflow-y:auto;padding:20px;">
    <div style="background:#fff;border-radius:16px;width:980px;max-width:98vw;margin:auto;box-shadow:0 24px 64px rgba(0,0,0,.2);">

        {{-- Header --}}
        <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 24px;border-bottom:1px solid #e5e7eb;position:sticky;top:0;background:#fff;z-index:10;border-radius:16px 16px 0 0;">
            <h2 id="modal-os-titulo" style="font-size:1.05rem;font-weight:600;">Nova Ordem de Serviço</h2>
            <div style="display:flex;align-items:center;gap:10px;">
                <span id="total-os-header" style="font-size:.9rem;font-weight:700;color:#e63946;">R$ 0,00</span>
                <button onclick="document.getElementById('modal-os').style.display='none'"
                        style="padding:6px;border-radius:8px;color:#9ca3af;"
                        onmouseover="this.style.background='#f3f4f6'" onmouseout="this.style.background='none'">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
                </button>
            </div>
        </div>

        {{-- Abas --}}
        <div style="display:flex;padding:0 20px;border-bottom:1px solid #e5e7eb;overflow-x:auto;background:#fff;">
            @foreach([
                ['os-aba-inicial',     'Inicial'],
                ['os-aba-produtos',    'Produtos'],
                ['os-aba-servicos',    'Serviços'],
                ['os-aba-avulsos',     'Avulsos'],
                ['os-aba-adicionais',  'Adicionais'],
                ['os-aba-detalhes',    'Detalhes'],
                ['os-aba-mapeamento',  'Mapeamento'],
            ] as [$id, $label])
            <button class="os-aba {{ $id === 'os-aba-inicial' ? 'os-aba--ativo' : '' }}"
                    data-os-aba="{{ $id }}"
                    onclick="abrirAbaOs('{{ $id }}')"
                    style="padding:11px 14px;border-bottom:2px solid {{ $id === 'os-aba-inicial' ? '#e63946' : 'transparent' }};font-size:.82rem;color:{{ $id === 'os-aba-inicial' ? '#e63946' : '#6b7280' }};font-weight:{{ $id === 'os-aba-inicial' ? '500' : '400' }};background:none;cursor:pointer;white-space:nowrap;border-left:none;border-right:none;border-top:none;transition:all .15s;">
                {{ $label }}
                @if($id === 'os-aba-avulsos')
                    <span id="badge-avulsos" style="display:none;font-size:.65rem;background:#f59e0b;color:#fff;padding:1px 5px;border-radius:8px;margin-left:3px;">0</span>
                @endif
                @if($id === 'os-aba-mapeamento')
                    <span id="badge-mapeamento" style="display:none;font-size:.65rem;background:#6366f1;color:#fff;padding:1px 5px;border-radius:8px;margin-left:3px;">0</span>
                @endif
            </button>
            @endforeach
        </div>

        <form id="form-os" method="POST">
            @csrf
            <input type="hidden" name="_method" id="form-os-method" value="POST">

            <div style="padding:20px 24px;max-height:65vh;overflow-y:auto;">

                {{-- ── ABA INICIAL ── --}}
                <div id="os-aba-inicial" class="os-aba-conteudo">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">

                        <div class="form-group" style="grid-column:1/-1;">
                            <label class="form-label required">Cliente</label>
                            <div style="display:flex;gap:8px;">
                                <select name="cliente_id" id="os-cliente" class="form-control" style="flex:1;"
                                        onchange="carregarVeiculosOs(this.value)">
                                    <option value="">Buscar cliente...</option>
                                </select>
                                <button type="button" class="btn btn--secondary btn--sm" title="Novo cliente"
                                        onclick="abrirModalNovoCliente?.()">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
                                </button>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Veículo</label>
                            <div style="display:flex;gap:8px;">
                                <select name="veiculo_id" id="os-veiculo" class="form-control" style="flex:1;">
                                    <option value="">Sem veículo</option>
                                </select>
                                <button type="button" class="btn btn--secondary btn--sm" title="Novo veículo">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                                </button>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">KM Atual</label>
                            <input type="number" name="km" id="os-km" class="form-control"
                                   placeholder="0" min="0">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Técnico Responsável</label>
                            <select name="tecnico_id" id="os-tecnico" class="form-control">
                                <option value="">Sem técnico</option>
                                @foreach($tecnicos ?? [] as $tec)
                                    <option value="{{ $tec->id }}">{{ $tec->nome_completo }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Empresa</label>
                            <select name="empresa_id" id="os-empresa" class="form-control">
                                @foreach($empresas ?? [] as $emp)
                                    <option value="{{ $emp->id }}" {{ $emp->empresa_padrao ? 'selected' : '' }}>
                                        {{ $emp->nome_fantasia ?? $emp->razao_social }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Previsão de Entrega</label>
                            <input type="datetime-local" name="previsao_entrega" id="os-previsao" class="form-control">
                        </div>

                    </div>

                    <div style="background:rgba(245,158,11,.06);border:1px solid rgba(245,158,11,.2);border-radius:10px;padding:12px 14px;margin-top:8px;">
                        <p style="font-size:.78rem;color:#374151;">
                            ⚡ Ao salvar, o cliente receberá um <strong>link por WhatsApp</strong> para autorizar os serviços com <strong>assinatura digital</strong>. O status inicial será <em>Aguardando Autorização</em>.
                        </p>
                    </div>

                    {{-- ── Tipo de Serviço ── --}}
                    <div style="margin-top:18px;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden;">
                        <div style="background:#f9fafb;border-bottom:1px solid #e5e7eb;padding:10px 16px;display:flex;align-items:center;gap:8px;">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#6366f1" stroke-width="2" style="flex-shrink:0;"><path d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z"/></svg>
                            <span style="font-size:.82rem;font-weight:600;color:#374151;">Tipo de Serviço</span>
                        </div>
                        <div style="padding:14px 16px;">
                            {{-- Checkboxes --}}
                            <div style="display:flex;gap:20px;flex-wrap:wrap;margin-bottom:14px;">
                                <label style="display:flex;align-items:center;gap:7px;cursor:pointer;font-size:.83rem;font-weight:500;color:#374151;">
                                    <input type="checkbox" id="ts-troca-oleo" name="tipos_servico[]" value="troca_oleo"
                                           style="width:15px;height:15px;accent-color:#e63946;cursor:pointer;"
                                           onchange="toggleTipoServico()">
                                    🛢️ Troca de Óleo
                                </label>
                                <label style="display:flex;align-items:center;gap:7px;cursor:pointer;font-size:.83rem;font-weight:500;color:#374151;">
                                    <input type="checkbox" id="ts-revisao" name="tipos_servico[]" value="revisao"
                                           style="width:15px;height:15px;accent-color:#e63946;cursor:pointer;"
                                           onchange="toggleTipoServico()">
                                    🔧 Revisão
                                </label>
                                <label style="display:flex;align-items:center;gap:7px;cursor:pointer;font-size:.83rem;font-weight:500;color:#374151;">
                                    <input type="checkbox" id="ts-correia" name="tipos_servico[]" value="correia_dentada"
                                           style="width:15px;height:15px;accent-color:#e63946;cursor:pointer;"
                                           onchange="toggleTipoServico()">
                                    ⚙️ Troca de Correia Dentada
                                </label>
                            </div>

                            {{-- Painel Troca de Óleo --}}
                            <div id="painel-troca-oleo" style="display:none;background:#fff8f0;border:1px solid #fed7aa;border-radius:10px;padding:14px;margin-bottom:10px;">
                                <div style="font-size:.75rem;font-weight:700;color:#c2410c;text-transform:uppercase;letter-spacing:.05em;margin-bottom:10px;">🛢️ Troca de Óleo</div>
                                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                                    <div class="form-group">
                                        <label class="form-label" style="font-size:.75rem;">Tipo de Troca</label>
                                        <select name="troca_oleo_tipo" id="ts-tipo-troca" class="form-control" style="font-size:.82rem;">
                                            <option value="">Selecionar...</option>
                                            <option value="bujao">Bujão</option>
                                            <option value="succao">Sucção</option>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label" style="font-size:.75rem;">Qtd. no Cárter (litros)</label>
                                        <input type="number" name="troca_oleo_qtd_carter" id="ts-qtd-carter" class="form-control"
                                               style="font-size:.82rem;" placeholder="Ex: 3.5" step="0.1" min="0">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label" style="font-size:.75rem;">Próxima Troca (km)</label>
                                        <input type="number" name="troca_oleo_proxima_km" id="ts-oleo-prox-km" class="form-control"
                                               style="font-size:.82rem;" placeholder="Ex: 85000" min="0">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label" style="font-size:.75rem;">Data Próxima Troca</label>
                                        <input type="date" name="troca_oleo_proxima_data" id="ts-oleo-prox-data" class="form-control"
                                               style="font-size:.82rem;">
                                    </div>
                                    <div class="form-group" style="grid-column:1/-1;">
                                        <label class="form-label" style="font-size:.75rem;">Sobra do Óleo</label>
                                        <select name="troca_oleo_sobra" id="ts-sobra" class="form-control" style="font-size:.82rem;">
                                            <option value="">Selecionar...</option>
                                            <option value="nao_sobrou">Não sobrou</option>
                                            <option value="cliente_levou">Cliente levou</option>
                                            <option value="nao_levou">Não levou</option>
                                        </select>
                                    </div>
                                    <div class="form-group" style="grid-column:1/-1;">
                                        <label class="form-label" style="font-size:.75rem;">Observações</label>
                                        <input type="text" name="troca_oleo_obs" id="ts-oleo-obs" class="form-control"
                                               style="font-size:.82rem;" placeholder="Observações sobre a troca de óleo...">
                                    </div>
                                </div>
                            </div>

                            {{-- Painel Revisão --}}
                            <div id="painel-revisao" style="display:none;background:#f0fdf4;border:1px solid #a7f3d0;border-radius:10px;padding:14px;margin-bottom:10px;">
                                <div style="font-size:.75rem;font-weight:700;color:#065f46;text-transform:uppercase;letter-spacing:.05em;margin-bottom:10px;">🔧 Revisão</div>
                                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                                    <div class="form-group">
                                        <label class="form-label" style="font-size:.75rem;">Próxima Revisão (km)</label>
                                        <input type="number" name="revisao_proxima_km" id="ts-rev-prox-km" class="form-control"
                                               style="font-size:.82rem;" placeholder="Ex: 90000" min="0">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label" style="font-size:.75rem;">Data Próxima Revisão</label>
                                        <input type="date" name="revisao_proxima_data" id="ts-rev-prox-data" class="form-control"
                                               style="font-size:.82rem;">
                                    </div>
                                    <div class="form-group" style="grid-column:1/-1;">
                                        <label class="form-label" style="font-size:.75rem;">Observações</label>
                                        <input type="text" name="revisao_obs" id="ts-rev-obs" class="form-control"
                                               style="font-size:.82rem;" placeholder="Observações sobre a revisão...">
                                    </div>
                                </div>
                            </div>

                            {{-- Painel Correia Dentada --}}
                            <div id="painel-correia" style="display:none;background:#eff6ff;border:1px solid #bfdbfe;border-radius:10px;padding:14px;">
                                <div style="font-size:.75rem;font-weight:700;color:#1e40af;text-transform:uppercase;letter-spacing:.05em;margin-bottom:10px;">⚙️ Troca de Correia Dentada</div>
                                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                                    <div class="form-group">
                                        <label class="form-label" style="font-size:.75rem;">Próxima Troca (km)</label>
                                        <input type="number" name="correia_proxima_km" id="ts-cor-prox-km" class="form-control"
                                               style="font-size:.82rem;" placeholder="Ex: 160000" min="0">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label" style="font-size:.75rem;">Data Próxima Troca</label>
                                        <input type="date" name="correia_proxima_data" id="ts-cor-prox-data" class="form-control"
                                               style="font-size:.82rem;">
                                    </div>
                                    <div class="form-group" style="grid-column:1/-1;">
                                        <label class="form-label" style="font-size:.75rem;">Observações</label>
                                        <input type="text" name="correia_obs" id="ts-cor-obs" class="form-control"
                                               style="font-size:.82rem;" placeholder="Observações sobre a correia dentada...">
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>

                {{-- ── ABA PRODUTOS (cadastrados) ── --}}
                <div id="os-aba-produtos" class="os-aba-conteudo" style="display:none;">
                    {{-- Filtro por aplicação --}}
                    <div style="display:flex;gap:8px;margin-bottom:12px;flex-wrap:wrap;background:#f9fafb;padding:10px 12px;border-radius:8px;">
                        <input type="text" id="filtro-app-marca"   class="form-control filtro-app-os" placeholder="Marca"
                               style="flex:1;min-width:80px;height:32px;font-size:.78rem;"
                               oninput="buscarComFiltroOs()">
                        <input type="text" id="filtro-app-modelo"  class="form-control filtro-app-os" placeholder="Modelo"
                               style="flex:1;min-width:80px;height:32px;font-size:.78rem;"
                               oninput="buscarComFiltroOs()">
                        <input type="text" id="filtro-app-motor"   class="form-control filtro-app-os" placeholder="Motor"
                               style="flex:1;min-width:80px;height:32px;font-size:.78rem;"
                               oninput="buscarComFiltroOs()">
                        <input type="text" id="filtro-app-ano-ini" class="form-control filtro-app-os" placeholder="Ano Ini."
                               style="flex:1;min-width:80px;height:32px;font-size:.78rem;"
                               oninput="buscarComFiltroOs()">
                        <input type="text" id="filtro-app-ano-fim" class="form-control filtro-app-os" placeholder="Ano Fim"
                               style="flex:1;min-width:80px;height:32px;font-size:.78rem;"
                               oninput="buscarComFiltroOs()">
                    </div>

                    <div style="display:flex;gap:8px;margin-bottom:10px;">
                        <input type="text" id="busca-prod-os" class="form-control"
                               placeholder="Buscar produto por nome, código, EAN..."
                               oninput="buscarProdutoOs(this.value)" style="flex:1;">
                        <button type="button" class="btn btn--secondary btn--sm" title="Leitor de código de barras">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                        </button>
                    </div>
                    <div id="res-prod-os" style="display:none;background:#fff;border:1px solid #e5e7eb;border-radius:10px;max-height:180px;overflow-y:auto;margin-bottom:10px;box-shadow:0 4px 12px rgba(0,0,0,.08);"></div>

                    <table class="erp-table">
                        <thead><tr>
                            <th>Produto</th><th style="width:80px;">Qtd</th>
                            <th style="width:110px;">Unitário</th><th style="width:80px;">Desc.</th>
                            <th style="width:120px;">Técnico</th><th style="width:90px;">Subtotal</th>
                            <th style="width:36px;"></th>
                        </tr></thead>
                        <tbody id="tbody-prod-os">
                            <tr id="empty-prod-os"><td colspan="7" style="text-align:center;color:#d1d5db;padding:18px;font-size:.82rem;">Nenhum produto</td></tr>
                        </tbody>
                    </table>
                </div>

                {{-- ── ABA SERVIÇOS (cadastrados) ── --}}
                <div id="os-aba-servicos" class="os-aba-conteudo" style="display:none;">
                    <div style="display:flex;gap:8px;margin-bottom:10px;">
                        <input type="text" id="busca-svc-os" class="form-control"
                               placeholder="Buscar serviço por nome..."
                               oninput="buscarServicoOs(this.value)" style="flex:1;">
                    </div>
                    <div id="res-svc-os" style="display:none;background:#fff;border:1px solid #e5e7eb;border-radius:10px;max-height:180px;overflow-y:auto;margin-bottom:10px;box-shadow:0 4px 12px rgba(0,0,0,.08);"></div>

                    <table class="erp-table">
                        <thead><tr>
                            <th>Serviço</th><th style="width:80px;">Qtd</th>
                            <th style="width:110px;">Unitário</th><th style="width:80px;">Desc.</th>
                            <th style="width:120px;">Técnico</th><th style="width:90px;">Subtotal</th>
                            <th style="width:36px;"></th>
                        </tr></thead>
                        <tbody id="tbody-svc-os">
                            <tr id="empty-svc-os"><td colspan="7" style="text-align:center;color:#d1d5db;padding:18px;font-size:.82rem;">Nenhum serviço</td></tr>
                        </tbody>
                    </table>
                </div>

                {{-- ── ABA AVULSOS ── --}}
                <div id="os-aba-avulsos" class="os-aba-conteudo" style="display:none;">
                    <div style="background:rgba(245,158,11,.06);border:1px solid rgba(245,158,11,.2);border-radius:10px;padding:12px 14px;margin-bottom:14px;">
                        <p style="font-size:.8rem;color:#374151;">
                            📦 <strong>Itens avulsos</strong> são produtos ou serviços que <strong>não possuem cadastro</strong> no sistema. Digite o nome, quantidade e valor. Produtos avulsos geram automaticamente uma requisição no almoxarifado.
                        </p>
                    </div>

                    {{-- Botão adicionar avulso --}}
                    <div style="display:flex;gap:8px;margin-bottom:12px;">
                        <button type="button" class="btn btn--secondary btn--sm" onclick="adicionarAvulso('produto')">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                            + Peça/Produto Avulso
                        </button>
                        <button type="button" class="btn btn--secondary btn--sm" onclick="adicionarAvulso('servico')">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                            + Serviço Avulso
                        </button>
                    </div>

                    <table class="erp-table">
                        <thead><tr>
                            <th style="width:70px;">Tipo</th>
                            <th>Descrição</th>
                            <th style="width:80px;">Qtd</th>
                            <th style="width:110px;">Unitário</th>
                            <th style="width:80px;">Desc.</th>
                            <th style="width:90px;">Subtotal</th>
                            <th style="width:36px;"></th>
                        </tr></thead>
                        <tbody id="tbody-avulsos-os">
                            <tr id="empty-avulso-os"><td colspan="7" style="text-align:center;color:#d1d5db;padding:18px;font-size:.82rem;">
                                Clique em "+ Peça/Produto Avulso" ou "+ Serviço Avulso" para adicionar
                            </td></tr>
                        </tbody>
                    </table>
                </div>

                {{-- ── ABA ADICIONAIS ── --}}
                <div id="os-aba-adicionais" class="os-aba-conteudo" style="display:none;">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;max-width:480px;">
                        <div class="form-group">
                            <label class="form-label">Frete <span style="color:#10b981;">(+)</span></label>
                            <input type="text" name="frete" id="os-frete" class="form-control"
                                   placeholder="0,00" oninput="mascararMoeda(this);recalcularOs()">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Guincho <span style="color:#10b981;">(+)</span></label>
                            <input type="text" name="guincho" id="os-guincho" class="form-control"
                                   placeholder="0,00" oninput="mascararMoeda(this);recalcularOs()">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Desconto <span style="color:#ef4444;">(%)</span></label>
                            <input type="number" name="desconto_percentual" id="os-desconto" class="form-control"
                                   placeholder="0" step="0.01" min="0" max="100" oninput="recalcularOs()">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Juros <span style="color:#10b981;">(+)</span></label>
                            <input type="text" name="juros" id="os-juros" class="form-control"
                                   placeholder="0,00" oninput="mascararMoeda(this);recalcularOs()">
                        </div>
                    </div>

                    {{-- Resumo --}}
                    <div style="background:#f9fafb;border-radius:12px;padding:14px 18px;max-width:400px;margin-top:16px;">
                        <div style="display:flex;justify-content:space-between;font-size:.82rem;color:#6b7280;padding:4px 0;">
                            <span>Subtotal produtos</span><span id="os-res-prod">R$ 0,00</span>
                        </div>
                        <div style="display:flex;justify-content:space-between;font-size:.82rem;color:#6b7280;padding:4px 0;">
                            <span>Subtotal serviços</span><span id="os-res-svc">R$ 0,00</span>
                        </div>
                        <div style="display:flex;justify-content:space-between;font-size:.82rem;color:#6b7280;padding:4px 0;">
                            <span>Subtotal avulsos</span><span id="os-res-avul">R$ 0,00</span>
                        </div>
                        <div style="height:1px;background:#e5e7eb;margin:8px 0;"></div>
                        <div style="display:flex;justify-content:space-between;font-size:1rem;font-weight:700;color:#e63946;">
                            <span>Total</span><span id="os-res-total">R$ 0,00</span>
                        </div>
                    </div>
                </div>

                {{-- ── ABA DETALHES ── --}}
                <div id="os-aba-detalhes" class="os-aba-conteudo" style="display:none;">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                        <div class="form-group" style="grid-column:1/-1;">
                            <label class="form-label">Detalhes da OS (relatório do diagnóstico, problema relatado...)</label>
                            <textarea name="detalhes" id="os-detalhes" class="form-control" rows="5"
                                      placeholder="Descreva o problema relatado pelo cliente, diagnóstico inicial..."></textarea>
                        </div>
                        <div class="form-group" style="grid-column:1/-1;">
                            <label class="form-label">Observações internas</label>
                            <textarea name="observacoes" id="os-observacoes" class="form-control" rows="3"
                                      placeholder="Observações internas da equipe..."></textarea>
                        </div>
                    </div>
                </div>

                {{-- ── ABA MAPEAMENTO ── --}}
                <div id="os-aba-mapeamento" class="os-aba-conteudo" style="display:none;">

                    {{-- Explicação --}}
                    <div style="background:rgba(99,102,241,.06);border:1px solid rgba(99,102,241,.2);border-radius:10px;padding:12px 14px;margin-bottom:14px;">
                        <p style="font-size:.8rem;color:#374151;">
                            📦 <strong>Mapeamento de procedência</strong> — Registre de qual nota fiscal ou pedido de compra cada produto desta OS foi adquirido. Útil para localizar a nota rapidamente em caso de garantia ou troca com o fornecedor. <em>Estas informações são apenas para controle interno.</em>
                        </p>
                    </div>

                    {{-- Produtos da OS como referência --}}
                    <div id="mapa-ref-produtos" style="margin-bottom:14px;display:none;">
                        <p style="font-size:.73rem;font-weight:600;color:#9ca3af;text-transform:uppercase;letter-spacing:.04em;margin-bottom:6px;">Produtos nesta OS (referência)</p>
                        <div id="mapa-ref-lista" style="display:flex;flex-wrap:wrap;gap:6px;"></div>
                    </div>

                    {{-- Botão adicionar --}}
                    <div style="margin-bottom:12px;">
                        <button type="button" class="btn btn--secondary btn--sm" onclick="adicionarMapeamento()">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                            + Adicionar Nota Fiscal / Pedido
                        </button>
                    </div>

                    {{-- Repeater --}}
                    <div id="mapa-lista">
                        <div id="mapa-vazio" style="text-align:center;padding:32px;color:#9ca3af;border:2px dashed #e5e7eb;border-radius:10px;">
                            <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="#d1d5db" stroke-width="1.5" style="margin:0 auto 10px;display:block;">
                                <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/>
                                <polyline points="14 2 14 8 20 8"/>
                                <line x1="16" y1="13" x2="8" y2="13"/>
                            </svg>
                            <p style="font-size:.85rem;">Nenhuma nota fiscal mapeada.</p>
                            <p style="font-size:.75rem;margin-top:4px;">Clique em "+ Adicionar Nota Fiscal / Pedido" para começar.</p>
                        </div>
                    </div>

                </div>

            </div>

            {{-- Footer --}}
            <div style="display:flex;align-items:center;justify-content:space-between;padding:14px 24px;border-top:1px solid #e5e7eb;background:#fff;border-radius:0 0 16px 16px;">
                <div style="font-size:.78rem;color:#9ca3af;">
                    <span id="count-itens-os">0</span> item(ns) adicionado(s)
                </div>
                <div style="display:flex;gap:8px;">
                    <button type="button" class="btn btn--secondary"
                            onclick="document.getElementById('modal-os').style.display='none'">Cancelar</button>
                    <button type="submit" class="btn btn--primary">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                        Salvar OS
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

@pushOnce('scripts')
<script>
let _osId = null;
let _prodOs = [], _svcOs = [], _avulOs = [], _mapOs = [];
let _timerBuscaProd = null, _timerBuscaSvc = null;
const _tecnicos_os = @json($tecnicos ?? []);

// ── Abas ──────────────────────────────────────────────────────
function abrirAbaOs(abaId) {
    document.querySelectorAll('.os-aba').forEach(a => {
        a.style.borderBottomColor = 'transparent';
        a.style.color = '#6b7280';
        a.style.fontWeight = '400';
    });
    document.querySelectorAll('.os-aba-conteudo').forEach(c => c.style.display = 'none');
    const btn = document.querySelector(`[data-os-aba="${abaId}"]`);
    if (btn) { btn.style.borderBottomColor = '#e63946'; btn.style.color = '#e63946'; btn.style.fontWeight = '500'; }
    document.getElementById(abaId).style.display = 'block';
}

function limparFormOs() {
    _prodOs = []; _svcOs = []; _avulOs = []; _mapOs = [];
    document.getElementById('form-os').reset();
    document.getElementById('os-veiculo').innerHTML = '<option value="">Sem veículo</option>';
    renderizarProdOs(); renderizarSvcOs(); renderizarAvulOs(); renderizarMapeamento();
    limparTipoServico();
    recalcularOs();
    if (typeof $ !== 'undefined' && $('#os-cliente').data('select2')) {
        $('#os-cliente').val(null).trigger('change');
    }
}

async function preencherFormOs(o) {
    if (o.cliente_id && o.cliente) {
        const opt = new Option(o.cliente.nome, o.cliente_id, true, true);
        if (typeof $ !== 'undefined' && $('#os-cliente').data('select2')) {
            $('#os-cliente').append(opt).trigger('change');
        }
        await carregarVeiculosOs(o.cliente_id);
    }
    document.getElementById('os-veiculo').value    = o.veiculo_id ?? '';
    document.getElementById('os-tecnico').value    = o.tecnico_id ?? '';
    document.getElementById('os-km').value         = o.km ?? '';
    document.getElementById('os-previsao').value   = o.previsao_entrega ?? '';
    document.getElementById('os-frete').value      = o.frete ? parseFloat(o.frete).toFixed(2).replace('.',',') : '';
    document.getElementById('os-guincho').value    = o.guincho ? parseFloat(o.guincho).toFixed(2).replace('.',',') : '';
    document.getElementById('os-desconto').value   = o.desconto_percentual ?? '';
    document.getElementById('os-juros').value      = o.juros ? parseFloat(o.juros).toFixed(2).replace('.',',') : '';
    document.getElementById('os-detalhes').value   = o.detalhes ?? '';
    document.getElementById('os-observacoes').value= o.observacoes ?? '';

    _prodOs = (o.produtos ?? []).map(p => ({ produto_id: p.produto_id, nome: p.nome, quantidade: p.quantidade, preco_unitario: p.preco_unitario, desconto: p.desconto, subtotal: p.subtotal, tecnico_id: p.tecnico_id }));
    _svcOs  = (o.servicos ?? []).map(s => ({ servico_id: s.servico_id, nome: s.nome, quantidade: s.quantidade, preco_unitario: s.preco_unitario, desconto: s.desconto, subtotal: s.subtotal, tecnico_id: s.tecnico_id }));
    _avulOs = (o.avulsos ?? []).map(a => ({ tipo: a.tipo, descricao: a.descricao, quantidade: a.quantidade, preco_unitario: a.preco_unitario, desconto: a.desconto, subtotal: a.subtotal, tecnico_id: a.tecnico_id }));
    _mapOs  = (o.procedencias ?? []).map(p => ({ numero_nota_fiscal: p.numero_nota_fiscal, data_nota: p.data_nota, fornecedor_id: p.fornecedor_id, fornecedor_nome: p.fornecedor_nome, observacoes: p.observacoes }));

    renderizarProdOs(); renderizarSvcOs(); renderizarAvulOs(); renderizarMapeamento();
    preencherTipoServico(o);
    recalcularOs();
    atualizarRefProdutosMapa();
}

// ── Veículos ──────────────────────────────────────────────────
async function carregarVeiculosOs(clienteId) {
    const sel = document.getElementById('os-veiculo');
    sel.innerHTML = '<option value="">Sem veículo</option>';
    if (!clienteId) return;
    try {
        const res  = await fetch(`/veiculos/por-cliente?cliente_id=${clienteId}`, { headers: { 'Accept': 'application/json' } });
        const json = await res.json();
        (json.results ?? []).forEach(v => sel.innerHTML += `<option value="${v.id}">${v.text}</option>`);
    } catch(e) {}
}

// ── Busca produtos ────────────────────────────────────────────
let _timerFiltroApp = null;

function buscarComFiltroOs() {
    clearTimeout(_timerFiltroApp);
    _timerFiltroApp = setTimeout(() => {
        const termo = document.getElementById('busca-prod-os').value;
        buscarProdutoOs(termo, true);
    }, 300);
}

function buscarProdutoOs(termo, forcarBusca) {
    clearTimeout(_timerBuscaProd);
    const marca  = document.getElementById('filtro-app-marca')?.value   ?? '';
    const modelo = document.getElementById('filtro-app-modelo')?.value  ?? '';
    const motor  = document.getElementById('filtro-app-motor')?.value   ?? '';
    const anoIni = document.getElementById('filtro-app-ano-ini')?.value ?? '';
    const anoFim = document.getElementById('filtro-app-ano-fim')?.value ?? '';
    const temFiltroApp = marca || modelo || motor || anoIni || anoFim;

    if (!forcarBusca && (!termo || termo.length < 2) && !temFiltroApp) {
        document.getElementById('res-prod-os').style.display = 'none'; return;
    }
    if (!forcarBusca && !termo && !temFiltroApp) {
        document.getElementById('res-prod-os').style.display = 'none'; return;
    }

    _timerBuscaProd = setTimeout(async () => {
        const params = new URLSearchParams({ q: termo });
        if (marca)  params.set('veiculo_marca',  marca);
        if (modelo) params.set('veiculo_modelo', modelo);
        if (motor)  params.set('veiculo_motor',  motor);
        if (anoIni) params.set('ano_inicial',    anoIni);
        if (anoFim) params.set('ano_final',      anoFim);

        const res  = await fetch(`/produtos/buscar?${params.toString()}`, { headers: { 'Accept': 'application/json' } });
        const json = await res.json();
        const lista = json.results ?? [];
        const div   = document.getElementById('res-prod-os');
        if (!lista.length) { div.innerHTML = '<div style="padding:10px 14px;font-size:.82rem;color:#9ca3af;">Nenhum produto encontrado.</div>'; div.style.display = 'block'; return; }
        div.innerHTML = lista.map(p => {
            const estoque = parseFloat(p.estoque ?? 0);
            const corEst  = estoque > 0 ? '#10b981' : '#ef4444';
            const lblEst  = estoque > 0 ? `Em estoque: ${estoque}` : 'Sem estoque';
            const codFab  = p.codigo_fab ? `${p.codigo_fab} | ` : '';
            return `
            <div onclick="adicionarProdOs(${p.id},'${p.text.replace(/'/g,"\\'")}',${p.preco_venda ?? 0})"
                 style="padding:9px 14px;cursor:pointer;border-bottom:1px solid #f1f5f9;font-size:.82rem;display:flex;justify-content:space-between;align-items:center;gap:8px;"
                 onmouseover="this.style.background='#f9fafb'" onmouseout="this.style.background=''">
                <div>
                    <div style="font-weight:500;">${p.text}</div>
                    <div style="font-size:.72rem;color:${corEst};margin-top:2px;">${codFab}${lblEst}</div>
                </div>
                <span style="color:#e63946;font-weight:600;white-space:nowrap;">R$ ${parseFloat(p.preco_venda ?? 0).toFixed(2).replace('.',',')}</span>
            </div>`;
        }).join('');
        div.style.display = 'block';
    }, forcarBusca ? 0 : 300);
}

function adicionarProdOs(id, nome, preco) {
    const ex = _prodOs.findIndex(p => p.produto_id === id);
    if (ex >= 0) { _prodOs[ex].quantidade += 1; _prodOs[ex].subtotal = _prodOs[ex].quantidade * _prodOs[ex].preco_unitario; }
    else _prodOs.push({ produto_id: id, nome, quantidade: 1, preco_unitario: preco, desconto: 0, subtotal: preco, tecnico_id: null });
    document.getElementById('res-prod-os').style.display = 'none';
    document.getElementById('busca-prod-os').value = '';
    renderizarProdOs(); recalcularOs();
}

function tecnicoOptions(selecionado) {
    return `<option value="">—</option>` + _tecnicos_os.map(t =>
        `<option value="${t.id}" ${t.id === selecionado ? 'selected' : ''}>${t.nome_completo}</option>`
    ).join('');
}

function renderizarProdOs() {
    atualizarRefProdutosMapa();
    const tbody = document.getElementById('tbody-prod-os');
    if (!_prodOs.length) { tbody.innerHTML = '<tr id="empty-prod-os"><td colspan="7" style="text-align:center;color:#d1d5db;padding:18px;font-size:.82rem;">Nenhum produto</td></tr>'; return; }
    tbody.innerHTML = _prodOs.map((p, i) => `
        <tr>
            <td><div style="font-size:.82rem;font-weight:500;">${p.nome}</div>
                <input type="hidden" name="produtos[${i}][produto_id]" value="${p.produto_id}">
                <input type="hidden" name="produtos[${i}][subtotal]" value="${p.subtotal}"></td>
            <td><input type="number" name="produtos[${i}][quantidade]" value="${p.quantidade}" min="0.001" step="0.001" class="form-control" style="padding:4px 6px;font-size:.78rem;"
                    onchange="_prodOs[${i}].quantidade=parseFloat(this.value)||1;_prodOs[${i}].subtotal=_prodOs[${i}].quantidade*_prodOs[${i}].preco_unitario-_prodOs[${i}].desconto;renderizarProdOs();recalcularOs();"></td>
            <td><input type="text" name="produtos[${i}][preco_unitario]" value="${parseFloat(p.preco_unitario).toFixed(2).replace('.',',')}" class="form-control" style="padding:4px 6px;font-size:.78rem;"
                    oninput="mascararMoeda(this);_prodOs[${i}].preco_unitario=parseFloat(this.value.replace(',','.'))||0;_prodOs[${i}].subtotal=_prodOs[${i}].quantidade*_prodOs[${i}].preco_unitario-_prodOs[${i}].desconto;recalcularOs();"></td>
            <td><input type="text" name="produtos[${i}][desconto]" value="${parseFloat(p.desconto).toFixed(2).replace('.',',')}" class="form-control" style="padding:4px 6px;font-size:.78rem;"
                    oninput="mascararMoeda(this);_prodOs[${i}].desconto=parseFloat(this.value.replace(',','.'))||0;_prodOs[${i}].subtotal=_prodOs[${i}].quantidade*_prodOs[${i}].preco_unitario-_prodOs[${i}].desconto;recalcularOs();"></td>
            <td><select name="produtos[${i}][tecnico_id]" class="form-control" style="padding:4px 6px;font-size:.78rem;">${tecnicoOptions(p.tecnico_id)}</select></td>
            <td><span style="font-weight:600;font-size:.82rem;">R$ ${parseFloat(p.subtotal).toFixed(2).replace('.',',')}</span></td>
            <td><button type="button" onclick="_prodOs.splice(${i},1);renderizarProdOs();recalcularOs();" style="color:#ef4444;background:none;border:none;cursor:pointer;">✕</button></td>
        </tr>`).join('');
}

// ── Busca serviços ────────────────────────────────────────────
function buscarServicoOs(termo) {
    clearTimeout(_timerBuscaSvc);
    if (!termo || termo.length < 2) { document.getElementById('res-svc-os').style.display = 'none'; return; }
    _timerBuscaSvc = setTimeout(async () => {
        const res  = await fetch(`/servicos/buscar?q=${encodeURIComponent(termo)}`, { headers: { 'Accept': 'application/json' } });
        const json = await res.json();
        const lista = json.results ?? [];
        const div   = document.getElementById('res-svc-os');
        if (!lista.length) { div.style.display = 'none'; return; }
        div.innerHTML = lista.map(s => `
            <div onclick="adicionarSvcOs(${s.id},'${s.text.replace(/'/g,"\\'")}',${s.preco_venda ?? 0})"
                 style="padding:9px 14px;cursor:pointer;border-bottom:1px solid #f1f5f9;font-size:.82rem;display:flex;justify-content:space-between;"
                 onmouseover="this.style.background='#f9fafb'" onmouseout="this.style.background=''">
                <span style="font-weight:500;">${s.text}</span>
                <span style="color:#e63946;font-weight:600;">R$ ${parseFloat(s.preco_venda ?? 0).toFixed(2).replace('.',',')}</span>
            </div>`).join('');
        div.style.display = 'block';
    }, 300);
}

function adicionarSvcOs(id, nome, preco) {
    const ex = _svcOs.findIndex(s => s.servico_id === id);
    if (ex >= 0) { _svcOs[ex].quantidade += 1; _svcOs[ex].subtotal = _svcOs[ex].quantidade * _svcOs[ex].preco_unitario; }
    else _svcOs.push({ servico_id: id, nome, quantidade: 1, preco_unitario: preco, desconto: 0, subtotal: preco, tecnico_id: null });
    document.getElementById('res-svc-os').style.display = 'none';
    document.getElementById('busca-svc-os').value = '';
    renderizarSvcOs(); recalcularOs();
}

function renderizarSvcOs() {
    const tbody = document.getElementById('tbody-svc-os');
    if (!_svcOs.length) { tbody.innerHTML = '<tr id="empty-svc-os"><td colspan="7" style="text-align:center;color:#d1d5db;padding:18px;font-size:.82rem;">Nenhum serviço</td></tr>'; return; }
    tbody.innerHTML = _svcOs.map((s, i) => `
        <tr>
            <td><div style="font-size:.82rem;font-weight:500;">${s.nome}</div>
                <input type="hidden" name="servicos[${i}][servico_id]" value="${s.servico_id}">
                <input type="hidden" name="servicos[${i}][subtotal]" value="${s.subtotal}"></td>
            <td><input type="number" name="servicos[${i}][quantidade]" value="${s.quantidade}" min="1" step="1" class="form-control" style="padding:4px 6px;font-size:.78rem;"
                    onchange="_svcOs[${i}].quantidade=parseFloat(this.value)||1;_svcOs[${i}].subtotal=_svcOs[${i}].quantidade*_svcOs[${i}].preco_unitario-_svcOs[${i}].desconto;renderizarSvcOs();recalcularOs();"></td>
            <td><input type="text" name="servicos[${i}][preco_unitario]" value="${parseFloat(s.preco_unitario).toFixed(2).replace('.',',')}" class="form-control" style="padding:4px 6px;font-size:.78rem;"
                    oninput="mascararMoeda(this);_svcOs[${i}].preco_unitario=parseFloat(this.value.replace(',','.'))||0;_svcOs[${i}].subtotal=_svcOs[${i}].quantidade*_svcOs[${i}].preco_unitario-_svcOs[${i}].desconto;recalcularOs();"></td>
            <td><input type="text" name="servicos[${i}][desconto]" value="${parseFloat(s.desconto).toFixed(2).replace('.',',')}" class="form-control" style="padding:4px 6px;font-size:.78rem;"
                    oninput="mascararMoeda(this);_svcOs[${i}].desconto=parseFloat(this.value.replace(',','.'))||0;_svcOs[${i}].subtotal=_svcOs[${i}].quantidade*_svcOs[${i}].preco_unitario-_svcOs[${i}].desconto;recalcularOs();"></td>
            <td><select name="servicos[${i}][tecnico_id]" class="form-control" style="padding:4px 6px;font-size:.78rem;">${tecnicoOptions(s.tecnico_id)}</select></td>
            <td><span style="font-weight:600;font-size:.82rem;">R$ ${parseFloat(s.subtotal).toFixed(2).replace('.',',')}</span></td>
            <td><button type="button" onclick="_svcOs.splice(${i},1);renderizarSvcOs();recalcularOs();" style="color:#ef4444;background:none;border:none;cursor:pointer;">✕</button></td>
        </tr>`).join('');
}

// ── Avulsos ───────────────────────────────────────────────────
function adicionarAvulso(tipo) {
    _avulOs.push({ tipo, descricao: '', quantidade: 1, preco_unitario: 0, desconto: 0, subtotal: 0, tecnico_id: null });
    renderizarAvulOs();
    recalcularOs();
    // Foca no último campo de descrição
    setTimeout(() => {
        const inputs = document.querySelectorAll('#tbody-avulsos-os input[data-desc]');
        if (inputs.length) inputs[inputs.length - 1].focus();
    }, 50);
}

function renderizarAvulOs() {
    const tbody  = document.getElementById('tbody-avulsos-os');
    const badge  = document.getElementById('badge-avulsos');
    const qtd    = _avulOs.length;

    if (badge) { badge.textContent = qtd; badge.style.display = qtd > 0 ? 'inline' : 'none'; }
    document.getElementById('count-itens-os').textContent = _prodOs.length + _svcOs.length + qtd;

    if (!qtd) {
        tbody.innerHTML = '<tr id="empty-avulso-os"><td colspan="7" style="text-align:center;color:#d1d5db;padding:18px;font-size:.82rem;">Clique em "+ Peça/Produto Avulso" ou "+ Serviço Avulso" para adicionar</td></tr>';
        return;
    }

    tbody.innerHTML = _avulOs.map((a, i) => `
        <tr>
            <td>
                <span style="font-size:.7rem;padding:2px 7px;border-radius:10px;font-weight:700;${a.tipo==='produto' ? 'background:rgba(59,130,246,.1);color:#1e3a8a;' : 'background:rgba(16,185,129,.1);color:#065f46;'}">
                    ${a.tipo === 'produto' ? '🔩 Peça' : '🔧 Serv.'}
                </span>
                <input type="hidden" name="avulsos[${i}][tipo]" value="${a.tipo}">
                <input type="hidden" name="avulsos[${i}][subtotal]" value="${a.subtotal}">
            </td>
            <td>
                <input type="text" name="avulsos[${i}][descricao]" data-desc class="form-control"
                       value="${a.descricao}" placeholder="${a.tipo === 'produto' ? 'Nome da peça...' : 'Descrição do serviço...'}"
                       style="font-size:.82rem;"
                       oninput="_avulOs[${i}].descricao=this.value;">
            </td>
            <td><input type="number" name="avulsos[${i}][quantidade]" value="${a.quantidade}" min="0.001" step="0.001" class="form-control" style="padding:4px 6px;font-size:.78rem;"
                    onchange="_avulOs[${i}].quantidade=parseFloat(this.value)||1;_avulOs[${i}].subtotal=_avulOs[${i}].quantidade*_avulOs[${i}].preco_unitario-_avulOs[${i}].desconto;renderizarAvulOs();recalcularOs();"></td>
            <td><input type="text" name="avulsos[${i}][preco_unitario]" value="${parseFloat(a.preco_unitario).toFixed(2).replace('.',',')}" class="form-control" style="padding:4px 6px;font-size:.78rem;"
                    oninput="mascararMoeda(this);_avulOs[${i}].preco_unitario=parseFloat(this.value.replace(',','.'))||0;_avulOs[${i}].subtotal=_avulOs[${i}].quantidade*_avulOs[${i}].preco_unitario-_avulOs[${i}].desconto;recalcularOs();"></td>
            <td><input type="text" name="avulsos[${i}][desconto]" value="${parseFloat(a.desconto).toFixed(2).replace('.',',')}" class="form-control" style="padding:4px 6px;font-size:.78rem;"
                    oninput="mascararMoeda(this);_avulOs[${i}].desconto=parseFloat(this.value.replace(',','.'))||0;_avulOs[${i}].subtotal=_avulOs[${i}].quantidade*_avulOs[${i}].preco_unitario-_avulOs[${i}].desconto;recalcularOs();"></td>
            <td><span style="font-weight:600;font-size:.82rem;">R$ ${parseFloat(a.subtotal).toFixed(2).replace('.',',')}</span></td>
            <td><button type="button" onclick="_avulOs.splice(${i},1);renderizarAvulOs();recalcularOs();" style="color:#ef4444;background:none;border:none;cursor:pointer;">✕</button></td>
        </tr>`).join('');
}

// ── Recalcular ────────────────────────────────────────────────
function recalcularOs() {
    const sp = _prodOs.reduce((s, p) => s + (parseFloat(p.subtotal) || 0), 0);
    const ss = _svcOs.reduce((s, sv) => s + (parseFloat(sv.subtotal) || 0), 0);
    const sa = _avulOs.reduce((s, a) => s + (parseFloat(a.subtotal) || 0), 0);
    const sub= sp + ss + sa;

    const frete   = parseFloat((document.getElementById('os-frete')?.value   || '0').replace(',','.')) || 0;
    const guincho = parseFloat((document.getElementById('os-guincho')?.value || '0').replace(',','.')) || 0;
    const descPct = parseFloat(document.getElementById('os-desconto')?.value || '0') || 0;
    const juros   = parseFloat((document.getElementById('os-juros')?.value   || '0').replace(',','.')) || 0;
    const desc    = sub * (descPct / 100);
    const total   = sub - desc + frete + guincho + juros;

    const fmt = v => 'R$ ' + Math.max(0, v).toFixed(2).replace('.',',');
    ['os-res-prod','os-res-svc','os-res-avul','os-res-total','total-os-header'].forEach((id, i) => {
        const el = document.getElementById(id);
        if (el) el.textContent = fmt([sp, ss, sa, total, total][i]);
    });

    const cnt = _prodOs.length + _svcOs.length + _avulOs.length;
    const countEl = document.getElementById('count-itens-os');
    if (countEl) countEl.textContent = cnt;
}

// ── Mapeamento de Procedência ─────────────────────────────────

function adicionarMapeamento() {
    _mapOs.push({ numero_nota_fiscal: '', data_nota: '', fornecedor_id: null, fornecedor_nome: '', observacoes: '' });
    renderizarMapeamento();
    // Foca no campo NF da linha recém-adicionada
    setTimeout(() => {
        const inputs = document.querySelectorAll('.mapa-nf-input');
        if (inputs.length) inputs[inputs.length - 1].focus();
    }, 80);
}

function renderizarMapeamento() {
    const lista  = document.getElementById('mapa-lista');
    const vazio  = document.getElementById('mapa-vazio');
    const badge  = document.getElementById('badge-mapeamento');
    const qtd    = _mapOs.length;

    if (badge) { badge.textContent = qtd; badge.style.display = qtd > 0 ? 'inline' : 'none'; }

    if (!qtd) {
        lista.innerHTML = '';
        lista.appendChild(vazio);
        vazio.style.display = 'block';
        return;
    }

    vazio.style.display = 'none';

    lista.innerHTML = _mapOs.map((m, i) => `
    <div class="mapa-card" style="border:1px solid #e5e7eb;border-radius:10px;padding:14px 16px;margin-bottom:10px;background:#fafafa;position:relative;">

        {{-- Número do card --}}
        <div style="position:absolute;top:-10px;left:14px;background:#6366f1;color:#fff;font-size:.65rem;font-weight:700;padding:1px 8px;border-radius:10px;">
            NF #${i + 1}
        </div>

        <button type="button" onclick="removerMapeamento(${i})"
                style="position:absolute;top:10px;right:10px;background:none;border:none;cursor:pointer;color:#9ca3af;line-height:1;"
                title="Remover">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
        </button>

        <div style="display:grid;grid-template-columns:1fr 1fr 2fr;gap:10px;margin-bottom:10px;">
            <div>
                <label style="font-size:.72rem;font-weight:600;color:#6b7280;display:block;margin-bottom:4px;">NF / Pedido</label>
                <input type="text" name="procedencias[${i}][numero_nota_fiscal]"
                       class="form-control mapa-nf-input" value="${m.numero_nota_fiscal}"
                       placeholder="Ex: 123456"
                       oninput="_mapOs[${i}].numero_nota_fiscal=this.value;"
                       style="font-size:.82rem;">
            </div>
            <div>
                <label style="font-size:.72rem;font-weight:600;color:#6b7280;display:block;margin-bottom:4px;">Data da Nota</label>
                <input type="date" name="procedencias[${i}][data_nota]"
                       class="form-control" value="${m.data_nota || ''}"
                       onchange="_mapOs[${i}].data_nota=this.value;"
                       style="font-size:.82rem;">
            </div>
            <div>
                <label style="font-size:.72rem;font-weight:600;color:#6b7280;display:block;margin-bottom:4px;">Fornecedor</label>
                <select name="procedencias[${i}][fornecedor_id]"
                        id="mapa-forn-${i}"
                        class="form-control mapa-forn-select"
                        style="font-size:.82rem;width:100%;"
                        data-idx="${i}">
                    ${m.fornecedor_id ? `<option value="${m.fornecedor_id}" selected>${m.fornecedor_nome || 'Fornecedor #' + m.fornecedor_id}</option>` : '<option value="">Selecionar fornecedor...</option>'}
                </select>
            </div>
        </div>

        <div>
            <label style="font-size:.72rem;font-weight:600;color:#6b7280;display:block;margin-bottom:4px;">Observações <span style="font-weight:400;color:#9ca3af;">(opcional)</span></label>
            <input type="text" name="procedencias[${i}][observacoes]"
                   class="form-control" value="${m.observacoes || ''}"
                   placeholder="Ex: produto seminovo, compra parcelada, NF referente ao lote X..."
                   oninput="_mapOs[${i}].observacoes=this.value;"
                   style="font-size:.82rem;">
        </div>
    </div>`).join('');

    lista.appendChild(vazio);

    // Inicializa Select2 em todos os selects de fornecedor novos
    _mapOs.forEach((m, i) => _initFornSelect(i));
}

function removerMapeamento(i) {
    _mapOs.splice(i, 1);
    renderizarMapeamento();
}

function _initFornSelect(i) {
    if (typeof $ === 'undefined' || !$.fn.select2) return;
    const el = $(`#mapa-forn-${i}`);
    if (el.data('select2')) return; // já inicializado
    el.select2({
        language: 'pt-BR',
        width: '100%',
        dropdownParent: $('#modal-os'),
        placeholder: 'Selecionar fornecedor...',
        allowClear: true,
        ajax: {
            url: '/fornecedores/buscar',
            dataType: 'json',
            delay: 300,
            data: p => ({ q: p.term }),
            processResults: d => ({ results: d.results }),
            cache: true,
        },
        minimumInputLength: 1,
    }).on('change', function () {
        const idx  = parseInt(this.dataset.idx);
        const opt  = this.options[this.selectedIndex];
        _mapOs[idx].fornecedor_id   = this.value || null;
        _mapOs[idx].fornecedor_nome = opt?.text ?? '';
    });
}

// Atualiza painel de referência com os produtos da OS
function atualizarRefProdutosMapa() {
    const todosItens = [
        ..._prodOs.map(p => p.nome),
        ..._svcOs.map(s => s.nome),
        ..._avulOs.filter(a => a.tipo === 'produto').map(a => a.descricao),
    ].filter(Boolean);

    const painel = document.getElementById('mapa-ref-produtos');
    const lista  = document.getElementById('mapa-ref-lista');
    if (!painel || !lista) return;

    if (!todosItens.length) { painel.style.display = 'none'; return; }

    painel.style.display = 'block';
    lista.innerHTML = todosItens.map(nome =>
        `<span style="background:#EEF2FF;color:#4338CA;padding:3px 10px;border-radius:20px;font-size:.73rem;font-weight:500;">${nome}</span>`
    ).join('');
}

// ── Tipo de Serviço ───────────────────────────────────────────

function toggleTipoServico() {
    document.getElementById('painel-troca-oleo').style.display =
        document.getElementById('ts-troca-oleo').checked ? 'block' : 'none';
    document.getElementById('painel-revisao').style.display =
        document.getElementById('ts-revisao').checked ? 'block' : 'none';
    document.getElementById('painel-correia').style.display =
        document.getElementById('ts-correia').checked ? 'block' : 'none';
}

function preencherTipoServico(o) {
    const tipos = o.tipos_servico ?? [];
    document.getElementById('ts-troca-oleo').checked = tipos.includes('troca_oleo');
    document.getElementById('ts-revisao').checked    = tipos.includes('revisao');
    document.getElementById('ts-correia').checked    = tipos.includes('correia_dentada');
    toggleTipoServico();

    // Troca de óleo
    document.getElementById('ts-tipo-troca').value   = o.troca_oleo_tipo ?? '';
    document.getElementById('ts-qtd-carter').value   = o.troca_oleo_qtd_carter ?? '';
    document.getElementById('ts-oleo-prox-km').value = o.troca_oleo_proxima_km ?? '';
    document.getElementById('ts-oleo-prox-data').value = o.troca_oleo_proxima_data ?? '';
    document.getElementById('ts-sobra').value         = o.troca_oleo_sobra ?? '';
    document.getElementById('ts-oleo-obs').value      = o.troca_oleo_obs ?? '';

    // Revisão
    document.getElementById('ts-rev-prox-km').value   = o.revisao_proxima_km ?? '';
    document.getElementById('ts-rev-prox-data').value = o.revisao_proxima_data ?? '';
    document.getElementById('ts-rev-obs').value        = o.revisao_obs ?? '';

    // Correia
    document.getElementById('ts-cor-prox-km').value   = o.correia_proxima_km ?? '';
    document.getElementById('ts-cor-prox-data').value = o.correia_proxima_data ?? '';
    document.getElementById('ts-cor-obs').value        = o.correia_obs ?? '';
}

function limparTipoServico() {
    ['ts-troca-oleo','ts-revisao','ts-correia'].forEach(id => {
        document.getElementById(id).checked = false;
    });
    toggleTipoServico();
    ['ts-tipo-troca','ts-qtd-carter','ts-oleo-prox-km','ts-oleo-prox-data',
     'ts-sobra','ts-oleo-obs','ts-rev-prox-km','ts-rev-prox-data','ts-rev-obs',
     'ts-cor-prox-km','ts-cor-prox-data','ts-cor-obs'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.value = '';
    });
}

// ── Select2 cliente ───────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    if (typeof $.fn.select2 !== 'undefined') {
        $('#os-cliente').select2({
            language: 'pt-BR',
            width: '100%',
            dropdownParent: $('#modal-os'),
            ajax: {
                url: '/clientes/buscar',
                dataType: 'json',
                delay: 300,
                data: p => ({ q: p.term }),
                processResults: d => ({ results: d.results }),
                cache: true,
            },
            minimumInputLength: 2,
            placeholder: 'Buscar cliente...',
        }).on('change', function() { carregarVeiculosOs(this.value); });
    }
});

// Fecha dropdowns
document.addEventListener('click', e => {
    if (!e.target.closest('#res-prod-os') && !e.target.closest('#busca-prod-os'))
        document.getElementById('res-prod-os').style.display = 'none';
    if (!e.target.closest('#res-svc-os') && !e.target.closest('#busca-svc-os'))
        document.getElementById('res-svc-os').style.display = 'none';
});

// ── Submit ────────────────────────────────────────────────────
document.getElementById('form-os')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    if (!document.getElementById('os-cliente').value) {
        alerta('warning', 'Selecione um cliente para abrir a OS.');
        abrirAbaOs('os-aba-inicial');
        return;
    }
    const formData = new FormData(this);
    ['frete','guincho','juros'].forEach(f => { const v = formData.get(f); if (v) formData.set(f, v.replace(',','.')); });
    try {
        const res  = await fetch(this.action, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
            body: formData,
        });
        const data = await res.json();
        if (res.ok) {
            alerta('success', data.mensagem ?? 'OS salva com sucesso!');
            document.getElementById('modal-os').style.display = 'none';
            setTimeout(() => window.location.href = `/ordens-servico/${data.dados?.id ?? ''}`, 1500);
        } else {
            const erros = data.erros ?? data.errors ?? {};
            alerta('error', Object.values(erros).flat().join('\n') || data.mensagem || 'Erro ao salvar.');
        }
    } catch { alerta('error', 'Erro de conexão.'); }
});
</script>
@endPushOnce
