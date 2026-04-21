{{-- resources/views/clientes/modal-form.blade.php --}}

<div id="modal-cliente"
     style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:900;align-items:flex-start;justify-content:center;overflow-y:auto;padding:20px;">
    <div style="background:#fff;border-radius:16px;width:860px;max-width:98vw;margin:auto;box-shadow:0 24px 64px rgba(0,0,0,.2);">

        {{-- Header --}}
        <div style="display:flex;align-items:center;justify-content:space-between;padding:20px 24px;border-bottom:1px solid #e5e7eb;position:sticky;top:0;background:#fff;z-index:10;border-radius:16px 16px 0 0;">
            <h2 id="modal-cli-titulo" style="font-size:1.1rem;font-weight:600;">Novo Cliente</h2>
            <button onclick="document.getElementById('modal-cliente').style.display='none'"
                    style="padding:6px;border-radius:8px;color:#9ca3af;"
                    onmouseover="this.style.background='#f3f4f6'" onmouseout="this.style.background='none'">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>

        {{-- Abas --}}
        <div style="display:flex;gap:0;padding:0 20px;border-bottom:1px solid #e5e7eb;overflow-x:auto;background:#fff;">
            @foreach([
                ['cli-aba-dados',     'Dados do Cliente'],
                ['cli-aba-contato',   'Contato'],
                ['cli-aba-fiscal',    'Informações Fiscais'],
                ['cli-aba-cashback',  'Cashback'],
                ['cli-aba-negociacoes','Negociações'],
                ['cli-aba-financeiro','Financeiro'],
                ['cli-aba-agendamentos','Agendamentos'],
                ['cli-aba-obs',       'Observações'],
            ] as [$id, $label])
            <button class="cli-aba"
                    data-cli-aba="{{ $id }}"
                    onclick="abrirAbaCliente('{{ $id }}')"
                    style="padding:11px 14px;border-bottom:2px solid transparent;font-size:.82rem;color:#6b7280;background:none;cursor:pointer;white-space:nowrap;transition:all .15s;{{ $id === 'cli-aba-dados' ? 'border-bottom-color:#e63946;color:#e63946;font-weight:500;' : '' }}">
                {{ $label }}
            </button>
            @endforeach
        </div>

        {{-- Form --}}
        <form id="form-cliente" method="POST">
            @csrf
            <input type="hidden" name="_method" id="form-cliente-method" value="POST">

            <div style="padding:22px 24px;max-height:72vh;overflow-y:auto;" id="modal-cli-scroll">

                {{-- ── ABA: DADOS DO CLIENTE ── --}}
                <div id="cli-aba-dados" class="cli-aba-conteudo">

                    {{-- Status + Tipo --}}
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:18px;padding:14px 16px;background:#f9fafb;border-radius:10px;">
                        <div class="form-group" style="margin:0;">
                            <label class="form-label">Status</label>
                            <select name="status" id="cli-status" class="form-control">
                                <option value="ativo">✅ Ativo</option>
                                <option value="inativo">⏸ Inativo</option>
                            </select>
                        </div>
                        <div class="form-group" style="margin:0;">
                            <label class="form-label required">Tipo de Pessoa</label>
                            <select name="tipo_pessoa" id="cli-tipo-pessoa" class="form-control" onchange="toggleTipoPessoa()">
                                <option value="fisica">Pessoa Física</option>
                                <option value="juridica">Pessoa Jurídica</option>
                            </select>
                        </div>
                    </div>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">

                        {{-- PF --}}
                        <div class="form-group" data-tipo="pf">
                            <label class="form-label required">Nome Completo</label>
                            <input type="text" name="nome_completo" id="cli-nome-completo" class="form-control" maxlength="200" placeholder="Nome completo">
                        </div>

                        {{-- PJ --}}
                        <div class="form-group" data-tipo="pj" style="display:none;">
                            <label class="form-label required">Razão Social</label>
                            <input type="text" name="razao_social" id="cli-razao-social" class="form-control" maxlength="200">
                        </div>
                        <div class="form-group" data-tipo="pj" style="display:none;">
                            <label class="form-label">Nome Fantasia</label>
                            <input type="text" name="nome_fantasia" id="cli-nome-fantasia" class="form-control" maxlength="200">
                        </div>

                        {{-- Comum --}}
                        <div class="form-group" data-tipo="pf-pj">
                            <label class="form-label">Apelido</label>
                            <input type="text" name="apelido" id="cli-apelido" class="form-control" maxlength="100">
                        </div>

                        {{-- CPF --}}
                        <div class="form-group" data-tipo="pf">
                            <label class="form-label">CPF</label>
                            <input type="text" name="cpf" id="cli-cpf" class="form-control" data-mascara="cpf" placeholder="000.000.000-00" maxlength="14">
                        </div>
                        <div class="form-group" data-tipo="pf">
                            <label class="form-label">RG</label>
                            <input type="text" name="rg" id="cli-rg" class="form-control" maxlength="20">
                        </div>

                        {{-- CNPJ --}}
                        <div class="form-group" data-tipo="pj" style="display:none;">
                            <label class="form-label">CNPJ</label>
                            <div style="display:flex;gap:8px;">
                                <input type="text" name="cnpj" id="cli-cnpj" class="form-control" data-mascara="cnpj" placeholder="00.000.000/0000-00" maxlength="18" style="flex:1;">
                                <button type="button" class="btn btn--secondary btn--sm" onclick="consultarCnpj()" title="Consultar CNPJ">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
                                </button>
                            </div>
                        </div>
                        <div class="form-group" data-tipo="pj" style="display:none;">
                            <label class="form-label">Inscrição Estadual</label>
                            <input type="text" name="inscricao_estadual" id="cli-inscricao-estadual" class="form-control" maxlength="30">
                        </div>

                        {{-- PF --}}
                        <div class="form-group" data-tipo="pf">
                            <label class="form-label">Sexo</label>
                            <select name="sexo" id="cli-sexo" class="form-control">
                                <option value="">Não informado</option>
                                <option value="masculino">Masculino</option>
                                <option value="feminino">Feminino</option>
                                <option value="outro">Outro</option>
                            </select>
                        </div>
                        <div class="form-group" data-tipo="pf">
                            <label class="form-label">Data de Nascimento</label>
                            <input type="date" name="data_nascimento" id="cli-data-nasc" class="form-control">
                        </div>

                        <div class="form-group" data-tipo="pf-pj">
                            <label class="form-label">Tabela de Preço Padrão</label>
                            <select name="tabela_preco_id" id="cli-tabela-preco" class="form-control">
                                <option value="">Padrão do sistema</option>
                                @foreach(\App\Models\TabelaPreco::orderBy('titulo')->get() as $tab)
                                    <option value="{{ $tab->id }}">{{ $tab->titulo }} ({{ $tab->margem }}%)</option>
                                @endforeach
                            </select>
                        </div>

                    </div>
                </div>

                {{-- ── ABA: CONTATO ── --}}
                <div id="cli-aba-contato" class="cli-aba-conteudo" style="display:none;">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">

                        <div class="form-group">
                            <label class="form-label">Telefone Fixo</label>
                            <input type="text" name="telefone" id="cli-telefone" class="form-control" data-mascara="telefone" placeholder="(16) 3333-4444">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Celular</label>
                            <input type="text" name="celular" id="cli-celular" class="form-control" data-mascara="telefone" placeholder="(16) 99999-9999">
                        </div>
                        <div class="form-group">
                            <label class="form-label">WhatsApp</label>
                            <input type="text" name="whatsapp" id="cli-whatsapp" class="form-control" data-mascara="telefone" placeholder="(16) 99999-9999">
                        </div>
                        <div class="form-group">
                            <label class="form-label">E-mail</label>
                            <input type="email" name="email" id="cli-email" class="form-control" placeholder="email@exemplo.com">
                        </div>
                        <div class="form-group">
                            <label class="form-label">E-mail Fiscal</label>
                            <input type="email" name="email_fiscal" id="cli-email-fiscal" class="form-control">
                        </div>

                        {{-- Endereço --}}
                        <div class="form-group">
                            <label class="form-label">CEP</label>
                            <div style="display:flex;gap:8px;">
                                <input type="text" name="cep" id="cli-cep" class="form-control" data-mascara="cep" placeholder="00000-000" style="flex:1;" onblur="consultarCep()">
                                <button type="button" class="btn btn--secondary btn--sm" onclick="consultarCep()">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
                                </button>
                            </div>
                        </div>

                        <div class="form-group" style="grid-column:1/-1;">
                            <label class="form-label">Endereço</label>
                            <input type="text" name="endereco" id="cli-endereco" class="form-control" maxlength="200">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Número</label>
                            <input type="text" name="numero" id="cli-numero" class="form-control" maxlength="10">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Bairro</label>
                            <input type="text" name="bairro" id="cli-bairro" class="form-control" maxlength="100">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Cidade</label>
                            <input type="text" name="cidade" id="cli-cidade" class="form-control" maxlength="100">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Estado</label>
                            <select name="estado" id="cli-estado" class="form-control">
                                <option value="">Selecione...</option>
                                @foreach(['AC','AL','AP','AM','BA','CE','DF','ES','GO','MA','MT','MS','MG','PA','PB','PR','PE','PI','RJ','RN','RS','RO','RR','SC','SP','SE','TO'] as $uf)
                                    <option value="{{ $uf }}">{{ $uf }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Complemento</label>
                            <input type="text" name="complemento" id="cli-complemento" class="form-control" maxlength="100">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Ponto de Referência</label>
                            <input type="text" name="ponto_referencia" id="cli-ponto-ref" class="form-control" maxlength="200">
                        </div>
                    </div>
                </div>

                {{-- ── ABA: INFORMAÇÕES FISCAIS ── --}}
                <div id="cli-aba-fiscal" class="cli-aba-conteudo" style="display:none;">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                        <div class="form-group">
                            <label class="form-label">Restrição</label>
                            <select name="restricao" id="cli-restricao" class="form-control">
                                <option value="sem_restricao">Sem Restrição</option>
                                <option value="com_restricao">Com Restrição</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Emissão de Nota Automática?</label>
                            <select name="emissao_nota_automatica" id="cli-emissao-nf" class="form-control">
                                <option value="0">Não</option>
                                <option value="1">Sim</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">ISS Retido na Fonte?</label>
                            <select name="iss_retido" id="cli-iss-retido" class="form-control">
                                <option value="0">Não</option>
                                <option value="1">Sim</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Consumidor Final</label>
                            <select name="consumidor_final" id="cli-consumidor-final" class="form-control">
                                <option value="0">Não</option>
                                <option value="1">Sim</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">É um Produtor Rural?</label>
                            <select name="produtor_rural" id="cli-produtor-rural" class="form-control">
                                <option value="0">Não</option>
                                <option value="1">Sim</option>
                            </select>
                        </div>
                    </div>
                </div>

                {{-- ── ABA: CASHBACK ── --}}
                <div id="cli-aba-cashback" class="cli-aba-conteudo" style="display:none;">
                    <div id="cli-cb-totais" style="display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-bottom:16px;"></div>
                    <div id="cli-cb-conteudo">
                        <div style="text-align:center;padding:40px;color:#9ca3af;font-size:.85rem;">Carregando...</div>
                    </div>
                    <div id="cli-cb-paginacao" style="display:flex;gap:6px;justify-content:center;margin-top:12px;flex-wrap:wrap;"></div>
                </div>

                {{-- ── ABA: NEGOCIAÇÕES ── --}}
                <div id="cli-aba-negociacoes" class="cli-aba-conteudo" style="display:none;">
                    <div id="cli-neg-conteudo">
                        <div style="text-align:center;padding:40px;color:#9ca3af;font-size:.85rem;">Carregando...</div>
                    </div>
                    <div id="cli-neg-paginacao" style="display:flex;gap:6px;justify-content:center;margin-top:12px;flex-wrap:wrap;"></div>
                </div>

                {{-- ── ABA: EXTRATO FINANCEIRO ── --}}
                <div id="cli-aba-financeiro" class="cli-aba-conteudo" style="display:none;">
                    {{-- Totalizadores --}}
                    <div id="cli-fin-totais" style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:16px;"></div>
                    {{-- Lista --}}
                    <div id="cli-fin-conteudo">
                        <div style="text-align:center;padding:40px;color:#9ca3af;font-size:.85rem;">Carregando...</div>
                    </div>
                    <div id="cli-fin-paginacao" style="display:flex;gap:6px;justify-content:center;margin-top:12px;flex-wrap:wrap;"></div>
                </div>

                {{-- ── ABA: AGENDAMENTOS ── --}}
                <div id="cli-aba-agendamentos" class="cli-aba-conteudo" style="display:none;">
                    <div id="cli-agendamentos-conteudo">
                        <div style="text-align:center;padding:40px;color:#9ca3af;font-size:.85rem;">Carregando...</div>
                    </div>
                    <div id="cli-agendamentos-paginacao" style="display:flex;gap:6px;justify-content:center;margin-top:12px;flex-wrap:wrap;"></div>
                </div>

                {{-- ── ABA: OBSERVAÇÕES ── --}}
                <div id="cli-aba-obs" class="cli-aba-conteudo" style="display:none;">
                    <div class="form-group">
                        <label class="form-label">Observações internas</label>
                        <textarea name="observacoes" id="cli-observacoes" class="form-control" rows="10"
                                  placeholder="Informações internas sobre este cliente..."></textarea>
                    </div>
                </div>

            </div>

            {{-- Footer --}}
            <div style="display:flex;align-items:center;justify-content:flex-end;gap:10px;padding:14px 24px;border-top:1px solid #e5e7eb;background:#fff;border-radius:0 0 16px 16px;">
                <button type="button" class="btn btn--secondary"
                        onclick="document.getElementById('modal-cliente').style.display='none'">Cancelar</button>
                <button type="submit" class="btn btn--primary">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                    Salvar Cliente
                </button>
            </div>
        </form>
    </div>
</div>
