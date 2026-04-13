{{-- resources/views/veiculos/modal-form.blade.php --}}

<div id="modal-veiculo"
     style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:900;align-items:flex-start;justify-content:center;overflow-y:auto;padding:20px;">
    <div style="background:#fff;border-radius:16px;width:720px;max-width:98vw;margin:auto;box-shadow:0 24px 64px rgba(0,0,0,.2);">

        {{-- Header --}}
        <div style="display:flex;align-items:center;justify-content:space-between;padding:20px 24px;border-bottom:1px solid #e5e7eb;border-radius:16px 16px 0 0;">
            <h2 id="modal-vei-titulo" style="font-size:1.1rem;font-weight:600;">Novo Veículo</h2>
            <button onclick="document.getElementById('modal-veiculo').style.display='none'"
                    style="padding:6px;border-radius:8px;color:#9ca3af;"
                    onmouseover="this.style.background='#f3f4f6'" onmouseout="this.style.background='none'">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>

        <form id="form-veiculo" method="POST">
            @csrf
            <input type="hidden" name="_method" id="form-veiculo-method" value="POST">

            <div style="padding:22px 24px;">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">

                    {{-- Proprietário --}}
                    <div class="form-group" style="grid-column:1/-1;">
                        <label class="form-label required">Proprietário (Cliente)</label>
                        <select name="cliente_id" id="vei-cliente-id" class="form-control" style="width:100%;" required>
                            <option value="">Buscar cliente...</option>
                        </select>
                    </div>

                    {{-- Placa --}}
                    <div class="form-group">
                        <label class="form-label required">Placa</label>
                        <input type="text" name="placa" id="vei-placa" class="form-control"
                               placeholder="ABC-1234 ou ABC1D23"
                               maxlength="10" required
                               style="text-transform:uppercase;font-family:'DM Mono',monospace;font-weight:600;letter-spacing:.08em;"
                               oninput="this.value=this.value.toUpperCase()">
                    </div>

                    {{-- Renavam --}}
                    <div class="form-group">
                        <label class="form-label">RENAVAM</label>
                        <input type="text" name="renavam" id="vei-renavam" class="form-control"
                               placeholder="00000000000" maxlength="20"
                               style="font-family:'DM Mono',monospace;">
                    </div>

                    {{-- Chassi --}}
                    <div class="form-group" style="grid-column:1/-1;">
                        <label class="form-label">Chassi (VIN)</label>
                        <input type="text" name="chassi" id="vei-chassi" class="form-control"
                               placeholder="9BWZZZ377VT004251" maxlength="50"
                               style="font-family:'DM Mono',monospace;text-transform:uppercase;"
                               oninput="this.value=this.value.toUpperCase()">
                    </div>

                    {{-- Marca --}}
                    <div class="form-group">
                        <label class="form-label required">Marca</label>
                        <input type="text" name="marca" id="vei-marca" class="form-control"
                               placeholder="Ex: Toyota, Honda, Fiat..." maxlength="80" required
                               list="lista-marcas-vei">
                        <datalist id="lista-marcas-vei">
                            @foreach(['Acura','Aston Martin','Audi','BMW','BYD','Bentley','Buick','Cadillac','Chevrolet','Chrysler','Citroën','Dodge','Ferrari','Fiat','Ford','GWM','Geely','Honda','Hyundai','Infiniti','Jaguar','Jeep','Kia','Lamborghini','Land Rover','Lexus','Maserati','Mazda','Mercedes-Benz','Mitsubishi','Nissan','Peugeot','Porsche','RAM','Renault','Rolls-Royce','SEAT','Subaru','Suzuki','Toyota','Volkswagen','Volvo'] as $m)
                                <option value="{{ $m }}">
                            @endforeach
                        </datalist>
                    </div>

                    {{-- Modelo --}}
                    <div class="form-group">
                        <label class="form-label required">Modelo</label>
                        <input type="text" name="modelo" id="vei-modelo" class="form-control"
                               placeholder="Ex: Corolla, Civic, Uno..." maxlength="100" required>
                    </div>

                    {{-- Versão --}}
                    <div class="form-group" style="grid-column:1/-1;">
                        <label class="form-label">Versão / Motor</label>
                        <input type="text" name="versao" id="vei-versao" class="form-control"
                               placeholder="Ex: XEi 2.0 Flex, EXS 1.5 Turbo..." maxlength="100">
                    </div>

                    {{-- Ano fabricação --}}
                    <div class="form-group">
                        <label class="form-label">Ano Fabricação</label>
                        <input type="number" name="ano_fabricacao" id="vei-ano-fab" class="form-control"
                               placeholder="{{ date('Y') }}" min="1900" max="{{ date('Y') + 1 }}">
                    </div>

                    {{-- Ano modelo --}}
                    <div class="form-group">
                        <label class="form-label">Ano Modelo</label>
                        <input type="number" name="ano_modelo" id="vei-ano-mod" class="form-control"
                               placeholder="{{ date('Y') }}" min="1900" max="{{ date('Y') + 2 }}">
                    </div>

                    {{-- Cor --}}
                    <div class="form-group">
                        <label class="form-label">Cor</label>
                        <input type="text" name="cor" id="vei-cor" class="form-control"
                               placeholder="Ex: Branco, Preto, Prata..." maxlength="50"
                               list="lista-cores-vei">
                        <datalist id="lista-cores-vei">
                            @foreach(['Amarelo','Azul','Bege','Bordô','Branco','Bronze','Cinza','Dourado','Laranja','Marrom','Prata','Preto','Rosa','Roxo','Verde','Vermelho','Vinho'] as $c)
                                <option value="{{ $c }}">
                            @endforeach
                        </datalist>
                    </div>

                    {{-- Combustível --}}
                    <div class="form-group">
                        <label class="form-label">Combustível</label>
                        <select name="combustivel" id="vei-combustivel" class="form-control">
                            <option value="">Não informado</option>
                            <option value="Flex">Flex (Gasolina/Etanol)</option>
                            <option value="Gasolina">Gasolina</option>
                            <option value="Etanol">Etanol</option>
                            <option value="Diesel">Diesel</option>
                            <option value="GNV">GNV</option>
                            <option value="Elétrico">Elétrico</option>
                            <option value="Híbrido">Híbrido</option>
                            <option value="Híbrido Plug-in">Híbrido Plug-in</option>
                        </select>
                    </div>

                    {{-- KM atual --}}
                    <div class="form-group" style="grid-column:1/-1;">
                        <label class="form-label">KM Atual</label>
                        <div style="position:relative;">
                            <input type="number" name="km_atual" id="vei-km" class="form-control"
                                   placeholder="0" min="0" step="1" style="padding-right:40px;">
                            <span style="position:absolute;right:12px;top:50%;transform:translateY(-50%);font-size:.78rem;color:#9ca3af;">km</span>
                        </div>
                    </div>

                    {{-- Observações --}}
                    <div class="form-group" style="grid-column:1/-1;">
                        <label class="form-label">Observações</label>
                        <textarea name="observacoes" id="vei-observacoes" class="form-control" rows="3"
                                  placeholder="Informações adicionais sobre o veículo..."></textarea>
                    </div>

                </div>
            </div>

            {{-- Footer --}}
            <div style="display:flex;align-items:center;justify-content:flex-end;gap:10px;padding:14px 24px;border-top:1px solid #e5e7eb;background:#fff;border-radius:0 0 16px 16px;">
                <button type="button" class="btn btn--secondary"
                        onclick="document.getElementById('modal-veiculo').style.display='none'">Cancelar</button>
                <button type="submit" class="btn btn--primary">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                    Salvar Veículo
                </button>
            </div>
        </form>
    </div>
</div>
