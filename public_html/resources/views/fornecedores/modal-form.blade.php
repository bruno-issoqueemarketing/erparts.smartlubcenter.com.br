{{-- resources/views/fornecedores/modal-form.blade.php --}}

<div id="modal-fornecedor"
     style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:900;align-items:flex-start;justify-content:center;overflow-y:auto;padding:20px;">
    <div style="background:#fff;border-radius:16px;width:860px;max-width:98vw;margin:auto;box-shadow:0 24px 64px rgba(0,0,0,.2);">

        {{-- Header --}}
        <div style="display:flex;align-items:center;justify-content:space-between;padding:20px 24px;border-bottom:1px solid #e5e7eb;position:sticky;top:0;background:#fff;z-index:10;border-radius:16px 16px 0 0;">
            <h2 id="modal-for-titulo" style="font-size:1.1rem;font-weight:600;">Novo Fornecedor</h2>
            <button onclick="document.getElementById('modal-fornecedor').style.display='none'"
                    style="padding:6px;border-radius:8px;color:#9ca3af;"
                    onmouseover="this.style.background='#f3f4f6'" onmouseout="this.style.background='none'">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>

        {{-- Abas --}}
        <div style="display:flex;gap:0;padding:0 20px;border-bottom:1px solid #e5e7eb;overflow-x:auto;background:#fff;">
            @foreach([
                ['for-aba-dados',        'Dados do Fornecedor'],
                ['for-aba-contato',      'Contato'],
                ['for-aba-negociacoes',  'Negociações'],
                ['for-aba-financeiro',   'Financeiro'],
                ['for-aba-obs',          'Observações'],
            ] as [$id, $label])
            <button class="for-aba"
                    data-for-aba="{{ $id }}"
                    onclick="abrirAbaFor('{{ $id }}')"
                    style="padding:11px 14px;border-bottom:2px solid transparent;font-size:.82rem;color:#6b7280;background:none;cursor:pointer;white-space:nowrap;transition:all .15s;{{ $id === 'for-aba-dados' ? 'border-bottom-color:#e63946;color:#e63946;font-weight:500;' : '' }}">
                {{ $label }}
            </button>
            @endforeach
        </div>

        {{-- Form --}}
        <form id="form-fornecedor" method="POST">
            @csrf
            <input type="hidden" name="_method" id="form-fornecedor-method" value="POST">

            <div style="padding:22px 24px;max-height:72vh;overflow-y:auto;">

                {{-- ── ABA: DADOS DO FORNECEDOR ── --}}
                <div id="for-aba-dados" class="for-aba-conteudo">

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:18px;padding:14px 16px;background:#f9fafb;border-radius:10px;">
                        <div class="form-group" style="margin:0;">
                            <label class="form-label">Status</label>
                            <select name="status" id="for-status" class="form-control">
                                <option value="ativo">✅ Ativo</option>
                                <option value="inativo">⏸ Inativo</option>
                            </select>
                        </div>
                        <div class="form-group" style="margin:0;">
                            <label class="form-label required">Tipo de Pessoa</label>
                            <select name="tipo_pessoa" id="for-tipo-pessoa" class="form-control" onchange="toggleTipoPessoaFor()">
                                <option value="juridica">Pessoa Jurídica</option>
                                <option value="fisica">Pessoa Física</option>
                            </select>
                        </div>
                    </div>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">

                        {{-- PJ --}}
                        <div class="form-group" data-for-tipo="pj">
                            <label class="form-label required">Razão Social</label>
                            <input type="text" name="razao_social" id="for-razao-social" class="form-control" maxlength="200">
                        </div>
                        <div class="form-group" data-for-tipo="pj">
                            <label class="form-label">Nome Fantasia</label>
                            <input type="text" name="nome_fantasia" id="for-nome-fantasia" class="form-control" maxlength="200">
                        </div>
                        <div class="form-group" data-for-tipo="pj">
                            <label class="form-label">CNPJ</label>
                            <div style="display:flex;gap:8px;">
                                <input type="text" name="cnpj" id="for-cnpj" class="form-control" data-mascara="cnpj"
                                       placeholder="00.000.000/0000-00" maxlength="18" style="flex:1;"
                                       onblur="consultarCnpjFor()">
                                <button type="button" class="btn btn--secondary btn--sm" onclick="consultarCnpjFor()" title="Consultar CNPJ">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
                                </button>
                            </div>
                        </div>
                        <div class="form-group" data-for-tipo="pj">
                            <label class="form-label">Inscrição Estadual</label>
                            <input type="text" name="inscricao_estadual" id="for-inscricao-estadual" class="form-control" maxlength="30">
                        </div>

                        {{-- PF --}}
                        <div class="form-group" data-for-tipo="pf" style="display:none;">
                            <label class="form-label required">Nome Completo</label>
                            <input type="text" name="nome_completo" id="for-nome-completo" class="form-control" maxlength="200">
                        </div>
                        <div class="form-group" data-for-tipo="pf" style="display:none;">
                            <label class="form-label">CPF</label>
                            <input type="text" name="cpf" id="for-cpf" class="form-control" data-mascara="cpf" placeholder="000.000.000-00" maxlength="14">
                        </div>
                        <div class="form-group" data-for-tipo="pf" style="display:none;">
                            <label class="form-label">RG</label>
                            <input type="text" name="rg" id="for-rg" class="form-control" maxlength="20">
                        </div>
                        <div class="form-group" data-for-tipo="pf" style="display:none;">
                            <label class="form-label">Sexo</label>
                            <select name="sexo" id="for-sexo" class="form-control">
                                <option value="">Não informado</option>
                                <option value="M">Masculino</option>
                                <option value="F">Feminino</option>
                            </select>
                        </div>

                        {{-- Comum --}}
                        <div class="form-group">
                            <label class="form-label">Apelido</label>
                            <input type="text" name="apelido" id="for-apelido" class="form-control" maxlength="100">
                        </div>

                    </div>
                </div>

                {{-- ── ABA: CONTATO ── --}}
                <div id="for-aba-contato" class="for-aba-conteudo" style="display:none;">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">

                        <div class="form-group">
                            <label class="form-label">Telefone Fixo</label>
                            <input type="text" name="telefone" id="for-telefone" class="form-control" data-mascara="telefone" placeholder="(16) 3333-4444">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Celular</label>
                            <input type="text" name="celular" id="for-celular" class="form-control" data-mascara="telefone" placeholder="(16) 99999-9999">
                        </div>
                        <div class="form-group">
                            <label class="form-label">WhatsApp</label>
                            <input type="text" name="whatsapp" id="for-whatsapp" class="form-control" data-mascara="telefone" placeholder="(16) 99999-9999">
                        </div>
                        <div class="form-group">
                            <label class="form-label">E-mail</label>
                            <input type="email" name="email" id="for-email" class="form-control" placeholder="email@fornecedor.com">
                        </div>
                        <div class="form-group">
                            <label class="form-label">E-mail Fiscal (NF-e)</label>
                            <input type="email" name="email_fiscal" id="for-email-fiscal" class="form-control">
                        </div>

                        {{-- Endereço --}}
                        <div class="form-group">
                            <label class="form-label">CEP</label>
                            <div style="display:flex;gap:8px;">
                                <input type="text" name="cep" id="for-cep" class="form-control" data-mascara="cep"
                                       placeholder="00000-000" style="flex:1;" onblur="consultarCepFor()">
                                <button type="button" class="btn btn--secondary btn--sm" onclick="consultarCepFor()">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
                                </button>
                            </div>
                        </div>

                        <div class="form-group" style="grid-column:1/-1;">
                            <label class="form-label">Endereço</label>
                            <input type="text" name="endereco" id="for-endereco" class="form-control" maxlength="200">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Número</label>
                            <input type="text" name="numero" id="for-numero" class="form-control" maxlength="10">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Bairro</label>
                            <input type="text" name="bairro" id="for-bairro" class="form-control" maxlength="100">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Cidade</label>
                            <input type="text" name="cidade" id="for-cidade" class="form-control" maxlength="100">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Estado</label>
                            <select name="estado" id="for-estado" class="form-control">
                                <option value="">Selecione...</option>
                                @foreach(['AC','AL','AP','AM','BA','CE','DF','ES','GO','MA','MT','MS','MG','PA','PB','PR','PE','PI','RJ','RN','RS','RO','RR','SC','SP','SE','TO'] as $uf)
                                    <option value="{{ $uf }}">{{ $uf }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Complemento</label>
                            <input type="text" name="complemento" id="for-complemento" class="form-control" maxlength="100">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Ponto de Referência</label>
                            <input type="text" name="ponto_referencia" id="for-ponto-ref" class="form-control" maxlength="200">
                        </div>
                    </div>
                </div>

                {{-- ── ABA: NEGOCIAÇÕES ── --}}
                <div id="for-aba-negociacoes" class="for-aba-conteudo" style="display:none;">
                    <div style="text-align:center;padding:40px;color:#9ca3af;">
                        <p style="font-size:.9rem;">Histórico de negociações disponível após salvar o fornecedor.</p>
                    </div>
                </div>

                {{-- ── ABA: EXTRATO FINANCEIRO ── --}}
                <div id="for-aba-financeiro" class="for-aba-conteudo" style="display:none;">
                    <div style="text-align:center;padding:40px;color:#9ca3af;">
                        <p style="font-size:.9rem;">Extrato financeiro disponível após salvar o fornecedor.</p>
                    </div>
                </div>

                {{-- ── ABA: OBSERVAÇÕES ── --}}
                <div id="for-aba-obs" class="for-aba-conteudo" style="display:none;">
                    <div class="form-group">
                        <label class="form-label">Observações internas</label>
                        <textarea name="observacoes" id="for-observacoes" class="form-control" rows="10"
                                  placeholder="Informações internas sobre este fornecedor..."></textarea>
                    </div>
                </div>

            </div>

            {{-- Footer --}}
            <div style="display:flex;align-items:center;justify-content:flex-end;gap:10px;padding:14px 24px;border-top:1px solid #e5e7eb;background:#fff;border-radius:0 0 16px 16px;">
                <button type="button" class="btn btn--secondary"
                        onclick="document.getElementById('modal-fornecedor').style.display='none'">Cancelar</button>
                <button type="submit" class="btn btn--primary">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                    Salvar Fornecedor
                </button>
            </div>
        </form>
    </div>
</div>
