@extends('layouts.app')
@section('title', 'Agendamentos')

@pushOnce('styles')
<style>
.status-ag{display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:20px;font-size:.72rem;font-weight:700;}
.ag-agendado{background:rgba(59,130,246,.12);color:#1e3a8a;}
.ag-concluido{background:rgba(16,185,129,.12);color:#065f46;}
.ag-cancelado{background:#f1f5f9;color:#9ca3af;}
.btn-acao-ag{padding:5px 8px;border-radius:6px;border:1px solid #e5e7eb;background:#fff;cursor:pointer;color:#6b7280;transition:all .12s;display:inline-flex;align-items:center;}
.btn-acao-ag:hover{border-color:#e63946;color:#e63946;}
.stat-card{background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:14px 18px;display:flex;align-items:center;gap:12px;}
.proximo-card{background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:12px 14px;transition:box-shadow .15s;}
.proximo-card:hover{box-shadow:0 4px 14px rgba(0,0,0,.07);}
.proximo-card.hoje{border-left:3px solid #e63946;}
.proximo-card.amanha{border-left:3px solid #f59e0b;}
.hora-badge{font-family:'DM Mono',monospace;font-size:.85rem;font-weight:700;color:#e63946;background:rgba(230,57,70,.08);padding:4px 10px;border-radius:8px;white-space:nowrap;}
.filtro-btn{padding:6px 12px;border-radius:8px;border:1px solid #e5e7eb;background:#fff;font-size:.78rem;cursor:pointer;color:#374151;text-decoration:none;display:inline-flex;align-items:center;gap:4px;transition:all .12s;}
.filtro-btn:hover,.filtro-btn.ativo{border-color:#e63946;color:#e63946;background:#fff5f5;}
.modal-ag-aba{padding:10px 14px;border-bottom:2px solid transparent;font-size:.82rem;color:#6b7280;background:none;cursor:pointer;white-space:nowrap;border-left:none;border-right:none;border-top:none;transition:all .15s;}
.modal-ag-aba.ativo{border-bottom-color:#e63946;color:#e63946;font-weight:500;}
</style>
@endPushOnce

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Agendamentos</h1>
        <p class="page-subtitle">{{ $agendamentos->total() }} agendamento(s) encontrado(s)</p>
    </div>
    <button class="btn btn--primary" onclick="abrirModalNovoAg()">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
        Novo Agendamento
    </button>
</div>

{{-- Stats --}}
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:14px;margin-bottom:20px;">
    @foreach([
        ['agendado','📅','Agendados','rgba(59,130,246,.1)'],
        ['concluido','✅','Concluídos','rgba(16,185,129,.1)'],
        ['cancelado','❌','Cancelados','#f1f5f9'],
    ] as [$st, $emoji, $label, $bg])
    <div class="stat-card">
        <div style="width:38px;height:38px;border-radius:10px;background:{{ $bg }};display:flex;align-items:center;justify-content:center;font-size:1.1rem;flex-shrink:0;">{{ $emoji }}</div>
        <div>
            <div style="font-size:1.3rem;font-weight:700;color:#111827;">{{ $totais[$st] ?? 0 }}</div>
            <div style="font-size:.72rem;color:#9ca3af;">{{ $label }}</div>
        </div>
    </div>
    @endforeach

    {{-- Hoje --}}
    @php $hoje = $agendamentos->getCollection()->where('data_agendada', today()->toDateString())->count(); @endphp
    <div class="stat-card" style="border-color:#e63946;border-width:2px;">
        <div style="width:38px;height:38px;border-radius:10px;background:rgba(230,57,70,.1);display:flex;align-items:center;justify-content:center;font-size:1.1rem;flex-shrink:0;">🔔</div>
        <div>
            <div style="font-size:1.3rem;font-weight:700;color:#e63946;">{{ $proximosDias->where('data_agendada', today()->toDateString())->count() }}</div>
            <div style="font-size:.72rem;color:#9ca3af;">Hoje</div>
        </div>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 300px;gap:20px;align-items:start;">

    {{-- Coluna principal --}}
    <div>
        {{-- Filtros --}}
        <div class="card" style="margin-bottom:16px;">
            <div class="card__body" style="padding:13px 18px;">
                <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                    <div style="display:flex;gap:5px;">
                        <a href="{{ route('agendamentos.index') }}" class="filtro-btn {{ !request('periodo') ? 'ativo' : '' }}">Todos</a>
                        <a href="{{ route('agendamentos.index', ['periodo' => 'hoje']) }}" class="filtro-btn {{ request('periodo') === 'hoje' ? 'ativo' : '' }}">Hoje</a>
                        <a href="{{ route('agendamentos.index', ['periodo' => 'semana']) }}" class="filtro-btn {{ request('periodo') === 'semana' ? 'ativo' : '' }}">Esta semana</a>
                        <a href="{{ route('agendamentos.index', ['periodo' => 'mes']) }}" class="filtro-btn {{ request('periodo') === 'mes' ? 'ativo' : '' }}">Este mês</a>
                    </div>
                    <div style="width:1px;height:22px;background:#e5e7eb;"></div>
                    <select name="status" class="form-control" style="height:34px;font-size:.8rem;min-width:120px;">
                        <option value="">Todos status</option>
                        <option value="agendado"  {{ request('status') === 'agendado'  ? 'selected' : '' }}>Agendados</option>
                        <option value="concluido" {{ request('status') === 'concluido' ? 'selected' : '' }}>Concluídos</option>
                        <option value="cancelado" {{ request('status') === 'cancelado' ? 'selected' : '' }}>Cancelados</option>
                    </select>
                    <select name="tecnico_id" class="form-control" style="height:34px;font-size:.8rem;min-width:130px;">
                        <option value="">Todos técnicos</option>
                        @foreach($tecnicos as $tec)
                            <option value="{{ $tec->id }}" {{ request('tecnico_id') == $tec->id ? 'selected' : '' }}>{{ $tec->nome_completo }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="busca" class="form-control" placeholder="Cliente ou placa..." value="{{ request('busca') }}" style="height:34px;flex:1;min-width:140px;">
                    @foreach(request()->except('busca','page') as $k => $v)
                        <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                    @endforeach
                    <button type="submit" class="btn btn--primary btn--sm">Filtrar</button>
                    <a href="{{ route('agendamentos.index') }}" class="btn btn--secondary btn--sm">Limpar</a>
                </form>
            </div>
        </div>

        {{-- Tabela --}}
        <div class="card">
            <div style="overflow-x:auto;">
                <table class="erp-table">
                    <thead>
                        <tr>
                            <th>Data / Hora</th>
                            <th>Cliente</th>
                            <th>Veículo</th>
                            <th>Técnico</th>
                            <th>Serviço</th>
                            <th>Status</th>
                            <th style="width:50px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($agendamentos as $ag)
                        @php
                            $isHoje   = $ag->data_agendada->isToday();
                            $isAmanha = $ag->data_agendada->isTomorrow();
                            $atrasado = $ag->data_agendada->isPast() && $ag->status === 'agendado';
                        @endphp
                        <tr style="{{ $isHoje ? 'background:rgba(230,57,70,.02);' : '' }}">
                            <td>
                                <div style="font-weight:700;font-family:'DM Mono',monospace;font-size:.85rem;
                                    color:{{ $atrasado ? '#ef4444' : ($isHoje ? '#e63946' : '#111827') }};">
                                    {{ $ag->data_agendada->format('d/m/Y') }}
                                </div>
                                <div style="font-size:.8rem;color:#9ca3af;">
                                    🕐 {{ substr($ag->horario, 0, 5) }}
                                    @if($isHoje) <span style="font-size:.68rem;background:#e63946;color:#fff;padding:1px 5px;border-radius:8px;">HOJE</span>
                                    @elseif($isAmanha) <span style="font-size:.68rem;background:#f59e0b;color:#fff;padding:1px 5px;border-radius:8px;">AMANHÃ</span>
                                    @elseif($atrasado) <span style="font-size:.68rem;background:#ef4444;color:#fff;padding:1px 5px;border-radius:8px;">ATRASADO</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div style="font-weight:500;font-size:.85rem;">
                                    {{ $ag->cliente?->nome_completo ?? $ag->cliente?->razao_social ?? '—' }}
                                </div>
                                @if($ag->cliente?->whatsapp)
                                    <div style="font-size:.72rem;color:#25d366;">{{ $ag->cliente->whatsapp }}</div>
                                @endif
                            </td>
                            <td>
                                @if($ag->veiculo)
                                    <span style="font-family:'DM Mono',monospace;font-size:.8rem;font-weight:700;background:#1e2535;color:#fff;padding:2px 7px;border-radius:5px;">{{ $ag->veiculo->placa }}</span>
                                    <div style="font-size:.72rem;color:#9ca3af;margin-top:2px;">{{ $ag->veiculo->marca }} {{ $ag->veiculo->modelo }}</div>
                                @else
                                    <span style="color:#d1d5db;font-size:.82rem;">—</span>
                                @endif
                            </td>
                            <td style="font-size:.83rem;">{{ $ag->tecnico?->nome_completo ?? '—' }}</td>
                            <td>
                                <div style="font-size:.82rem;color:#374151;max-width:200px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                    {{ $ag->detalhes ?? '—' }}
                                </div>
                            </td>
                            <td>
                                <span class="status-ag ag-{{ $ag->status }}">
                                    @if($ag->status === 'agendado') 📅 Agendado
                                    @elseif($ag->status === 'concluido') ✅ Concluído
                                    @else ❌ Cancelado
                                    @endif
                                </span>
                            </td>
                            <td>
                                <button class="btn-acao-ag"
                                        onclick="abrirMenuAg(event, {{ $ag->id }}, '{{ $ag->status }}', '{{ addslashes($ag->cliente?->nome_completo ?? '') }}', '{{ $ag->cliente?->whatsapp ?? '' }}', '{{ $ag->tecnico?->whatsapp ?? '' }}')"
                                        title="Ações">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <circle cx="12" cy="5" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="12" cy="19" r="1"/>
                                    </svg>
                                </button>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" style="text-align:center;padding:48px;color:#9ca3af;">
                                <svg width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="#d1d5db" stroke-width="1.5" style="margin:0 auto 14px;display:block;">
                                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>
                                </svg>
                                Nenhum agendamento encontrado.
                                <button class="btn btn--primary btn--sm" onclick="abrirModalNovoAg()"
                                        style="margin-top:12px;display:block;margin-inline:auto;">Criar agendamento</button>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($agendamentos->hasPages())
            <div style="padding:13px 18px;border-top:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
                <span style="font-size:.82rem;color:#9ca3af;">{{ $agendamentos->firstItem() }}–{{ $agendamentos->lastItem() }} de {{ $agendamentos->total() }}</span>
                <div style="display:flex;gap:4px;">
                    @if($agendamentos->onFirstPage())
                        <span class="btn btn--secondary btn--sm" style="opacity:.4;cursor:default;">‹</span>
                    @else
                        <a href="{{ $agendamentos->previousPageUrl() }}" class="btn btn--secondary btn--sm">‹</a>
                    @endif
                    @foreach($agendamentos->getUrlRange(max(1,$agendamentos->currentPage()-2),min($agendamentos->lastPage(),$agendamentos->currentPage()+2)) as $page => $url)
                        @if($page == $agendamentos->currentPage())
                            <span class="btn btn--primary btn--sm">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="btn btn--secondary btn--sm">{{ $page }}</a>
                        @endif
                    @endforeach
                    @if($agendamentos->hasMorePages())
                        <a href="{{ $agendamentos->nextPageUrl() }}" class="btn btn--secondary btn--sm">›</a>
                    @else
                        <span class="btn btn--secondary btn--sm" style="opacity:.4;cursor:default;">›</span>
                    @endif
                </div>
            </div>
            @endif
        </div>
    </div>

    {{-- Sidebar: próximos agendamentos --}}
    <div style="position:sticky;top:90px;display:flex;flex-direction:column;gap:12px;">

        <div style="font-size:.78rem;font-weight:700;color:#9ca3af;text-transform:uppercase;letter-spacing:.07em;">
            🔔 Próximos 3 dias
        </div>

        @forelse($proximosDias as $ag)
        @php
            $isHoje   = $ag->data_agendada->isToday();
            $isAmanha = $ag->data_agendada->isTomorrow();
        @endphp
        <div class="proximo-card {{ $isHoje ? 'hoje' : ($isAmanha ? 'amanha' : '') }}">
            <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:8px;margin-bottom:6px;">
                <span class="hora-badge">{{ substr($ag->horario, 0, 5) }}</span>
                <div style="display:flex;gap:4px;">
                    @if($isHoje)
                        <span style="font-size:.65rem;background:#e63946;color:#fff;padding:2px 6px;border-radius:8px;font-weight:700;">HOJE</span>
                    @elseif($isAmanha)
                        <span style="font-size:.65rem;background:#f59e0b;color:#fff;padding:2px 6px;border-radius:8px;font-weight:700;">AMANHÃ</span>
                    @else
                        <span style="font-size:.65rem;color:#9ca3af;">{{ $ag->data_agendada->format('d/m') }}</span>
                    @endif
                </div>
            </div>
            <div style="font-size:.83rem;font-weight:500;color:#111827;margin-bottom:2px;">
                {{ $ag->cliente?->nome_completo ?? 'Sem cliente' }}
            </div>
            @if($ag->veiculo)
                <div style="font-size:.72rem;color:#9ca3af;font-family:'DM Mono',monospace;">{{ $ag->veiculo->placa }} — {{ $ag->veiculo->marca }} {{ $ag->veiculo->modelo }}</div>
            @endif
            @if($ag->detalhes)
                <div style="font-size:.75rem;color:#6b7280;margin-top:4px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $ag->detalhes }}</div>
            @endif
            @if($ag->tecnico)
                <div style="font-size:.72rem;color:#9ca3af;margin-top:4px;">🔧 {{ $ag->tecnico->nome_completo }}</div>
            @endif

            {{-- Ações rápidas --}}
            <div style="display:flex;gap:5px;margin-top:8px;flex-wrap:wrap;">
                <button onclick="lembreteCliente({{ $ag->id }})"
                        style="font-size:.7rem;padding:3px 8px;border-radius:6px;border:1px solid #d1fae5;background:#f0fdf4;color:#065f46;cursor:pointer;"
                        title="Lembrete WhatsApp para o cliente">
                    📱 Cliente
                </button>
                @if($ag->tecnico?->whatsapp)
                <button onclick="lembreteTecnico({{ $ag->id }})"
                        style="font-size:.7rem;padding:3px 8px;border-radius:6px;border:1px solid #dbeafe;background:#eff6ff;color:#1e3a8a;cursor:pointer;"
                        title="Lembrete WhatsApp para o técnico">
                    🔧 Técnico
                </button>
                @endif
                <button onclick="concluirAg({{ $ag->id }})"
                        style="font-size:.7rem;padding:3px 8px;border-radius:6px;border:1px solid #e5e7eb;background:#fff;color:#6b7280;cursor:pointer;">
                    ✅ Concluir
                </button>
            </div>
        </div>
        @empty
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:20px;text-align:center;color:#9ca3af;">
            <div style="font-size:1.5rem;margin-bottom:8px;">📅</div>
            <p style="font-size:.82rem;">Nenhum agendamento para os próximos 3 dias.</p>
        </div>
        @endforelse

        {{-- Info sobre lembretes automáticos --}}
        <div style="background:rgba(59,130,246,.05);border:1px solid rgba(59,130,246,.15);border-radius:10px;padding:12px 14px;margin-top:4px;">
            <p style="font-size:.75rem;font-weight:600;color:#1e3a8a;margin-bottom:4px;">🤖 Lembretes automáticos</p>
            <p style="font-size:.72rem;color:#374151;line-height:1.6;">
                O sistema notifica automaticamente no sino 🔔 quando um agendamento está próximo (amanhã e 1h antes).
            </p>
            <p style="font-size:.72rem;color:#6b7280;margin-top:6px;">Configure o cron job para ativar.</p>
        </div>
    </div>
</div>

{{-- Menu global de ações --}}
<div id="menu-ag-global" style="display:none;position:fixed;z-index:9999;background:#fff;border:1px solid #e5e7eb;border-radius:10px;box-shadow:0 8px 28px rgba(0,0,0,.13);padding:4px;min-width:200px;"></div>

{{-- Modal Novo/Editar --}}
<div id="modal-agendamento"
     style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:900;align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:16px;width:600px;max-width:96vw;box-shadow:0 24px 64px rgba(0,0,0,.2);">

        {{-- Header --}}
        <div style="display:flex;align-items:center;justify-content:space-between;padding:20px 24px;border-bottom:1px solid #e5e7eb;border-radius:16px 16px 0 0;">
            <h2 id="modal-ag-titulo" style="font-size:1.05rem;font-weight:600;">Novo Agendamento</h2>
            <button onclick="fecharModalAg()" style="padding:6px;border-radius:8px;color:#9ca3af;"
                    onmouseover="this.style.background='#f3f4f6'" onmouseout="this.style.background='none'">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>

        <form id="form-agendamento" method="POST">
            @csrf
            <input type="hidden" name="_method" id="form-ag-method" value="POST">

            <div style="padding:22px 24px;display:grid;grid-template-columns:1fr 1fr;gap:16px;">

                {{-- Cliente --}}
                <div class="form-group" style="grid-column:1/-1;">
                    <label class="form-label required">Cliente</label>
                    <select name="cliente_id" id="ag-cliente" class="form-control" style="width:100%;" required onchange="carregarVeiculosAg(this.value)">
                        <option value="">Buscar cliente...</option>
                    </select>
                </div>

                {{-- Veículo --}}
                <div class="form-group" style="grid-column:1/-1;">
                    <label class="form-label">Veículo</label>
                    <select name="veiculo_id" id="ag-veiculo" class="form-control">
                        <option value="">Sem veículo</option>
                    </select>
                </div>

                {{-- Data --}}
                <div class="form-group">
                    <label class="form-label required">Data</label>
                    <input type="date" name="data_agendada" id="ag-data" class="form-control"
                           min="{{ today()->format('Y-m-d') }}" required>
                </div>

                {{-- Horário --}}
                <div class="form-group">
                    <label class="form-label required">Horário</label>
                    <input type="time" name="horario" id="ag-horario" class="form-control" required>
                </div>

                {{-- Técnico --}}
                <div class="form-group" style="grid-column:1/-1;">
                    <label class="form-label">Técnico</label>
                    <select name="tecnico_id" id="ag-tecnico" class="form-control">
                        <option value="">Sem técnico</option>
                        @foreach($tecnicos as $tec)
                            <option value="{{ $tec->id }}">{{ $tec->nome_completo }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Detalhes --}}
                <div class="form-group" style="grid-column:1/-1;">
                    <label class="form-label">Serviço / Detalhes</label>
                    <textarea name="detalhes" id="ag-detalhes" class="form-control" rows="3"
                              placeholder="Ex: Revisão de 20.000 km, Troca de óleo e filtros..."></textarea>
                </div>

                {{-- Info lembretes --}}
                <div style="grid-column:1/-1;background:rgba(59,130,246,.05);border:1px solid rgba(59,130,246,.15);border-radius:10px;padding:10px 14px;">
                    <p style="font-size:.78rem;color:#374151;">
                        🔔 Uma <strong>notificação</strong> será criada automaticamente para todos os usuários da empresa ao salvar este agendamento.
                    </p>
                </div>

            </div>

            {{-- Footer --}}
            <div style="display:flex;align-items:center;justify-content:flex-end;gap:10px;padding:14px 24px;border-top:1px solid #e5e7eb;">
                <button type="button" class="btn btn--secondary" onclick="fecharModalAg()">Cancelar</button>
                <button type="submit" class="btn btn--primary">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                    Salvar Agendamento
                </button>
            </div>
        </form>
    </div>
</div>

@pushOnce('scripts')
<script>
// ── Menu de ações ─────────────────────────────────────────────
function abrirMenuAg(event, id, status, cliente, wppCliente, wppTecnico) {
    event.stopPropagation();
    const agendado = status === 'agendado';
    const menu = document.getElementById('menu-ag-global');

    menu.innerHTML = `
        <button class="mnu-item" onclick="editarAg(${id});fecharMenuAg()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
            Editar
        </button>
        ${agendado ? `
        <button class="mnu-item" onclick="lembreteCliente(${id});fecharMenuAg()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="#25d366"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
            Lembrete → Cliente
        </button>
        <button class="mnu-item" onclick="lembreteTecnico(${id});fecharMenuAg()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z"/></svg>
            Lembrete → Técnico
        </button>
        <button class="mnu-item" style="color:#10b981;" onclick="concluirAg(${id});fecharMenuAg()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
            Marcar como Concluído
        </button>
        <div style="height:1px;background:#f1f5f9;margin:4px 0;"></div>
        <button class="mnu-item mnu-item--danger" onclick="cancelarAg(${id});fecharMenuAg()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
            Cancelar
        </button>` : ''}`;

    const btn  = event.currentTarget;
    const rect = btn.getBoundingClientRect();
    const menuW = 210;
    let top  = rect.bottom + 6;
    let left = rect.right - menuW;
    if (left < 8) left = 8;
    if (top + 220 > window.innerHeight - 8) top = rect.top - 220 - 6;
    menu.style.top           = top + 'px';
    menu.style.left          = left + 'px';
    menu.style.display       = 'flex';
    menu.style.flexDirection = 'column';
}

function fecharMenuAg() { document.getElementById('menu-ag-global').style.display = 'none'; }
document.addEventListener('click', e => {
    if (!e.target.closest('#menu-ag-global') && !e.target.closest('.btn-acao-ag')) fecharMenuAg();
});
document.addEventListener('scroll', fecharMenuAg, true);

// ── Modal ─────────────────────────────────────────────────────
function abrirModalNovoAg(clienteId = null, veiculoId = null) {
    document.getElementById('modal-ag-titulo').textContent = 'Novo Agendamento';
    document.getElementById('form-agendamento').reset();
    document.getElementById('form-agendamento').action = '{{ route("agendamentos.store") }}';
    document.getElementById('form-ag-method').value = 'POST';
    document.getElementById('ag-veiculo').innerHTML = '<option value="">Sem veículo</option>';
    // Data padrão = hoje
    document.getElementById('ag-data').value = '{{ today()->format("Y-m-d") }}';
    if (typeof $ !== 'undefined' && $('#ag-cliente').data('select2')) {
        $('#ag-cliente').val(null).trigger('change');
    }
    document.getElementById('modal-agendamento').style.display = 'flex';
    setTimeout(() => document.getElementById('ag-data').focus(), 100);
}

function fecharModalAg() {
    document.getElementById('modal-agendamento').style.display = 'none';
}

async function editarAg(id) {
    document.getElementById('modal-ag-titulo').textContent = 'Editar Agendamento';
    document.getElementById('form-agendamento').action = `/agendamentos/${id}`;
    document.getElementById('form-ag-method').value = 'PUT';
    document.getElementById('modal-agendamento').style.display = 'flex';

    try {
        const res  = await fetch(`/agendamentos/${id}`, { headers: { 'Accept': 'application/json' } });
        const json = await res.json();
        const a    = json.dados ?? {};

        // Preenche cliente
        if (a.cliente_id && a.cliente) {
            const opt = new Option(a.cliente.nome, a.cliente_id, true, true);
            if (typeof $ !== 'undefined' && $('#ag-cliente').data('select2')) {
                $('#ag-cliente').append(opt).trigger('change');
            }
            await carregarVeiculosAg(a.cliente_id);
        }

        document.getElementById('ag-veiculo').value  = a.veiculo_id  ?? '';
        document.getElementById('ag-tecnico').value  = a.tecnico_id  ?? '';
        document.getElementById('ag-data').value     = a.data_agendada ?? '';
        document.getElementById('ag-horario').value  = a.horario ?? '';
        document.getElementById('ag-detalhes').value = a.detalhes ?? '';
    } catch(e) {
        alerta('error', 'Erro ao carregar agendamento.');
        fecharModalAg();
    }
}

// ── Veículos por cliente ──────────────────────────────────────
async function carregarVeiculosAg(clienteId) {
    const sel = document.getElementById('ag-veiculo');
    sel.innerHTML = '<option value="">Sem veículo</option>';
    if (!clienteId) return;
    try {
        const res  = await fetch(`/veiculos/por-cliente?cliente_id=${clienteId}`, { headers: { 'Accept': 'application/json' } });
        const json = await res.json();
        (json.results ?? []).forEach(v => sel.innerHTML += `<option value="${v.id}">${v.text}</option>`);
    } catch(e) {}
}

// ── Ações ─────────────────────────────────────────────────────
async function concluirAg(id) {
    const { isConfirmed } = await Swal.fire({
        icon: 'question',
        title: 'Marcar como concluído?',
        showCancelButton: true,
        confirmButtonText: '✅ Concluir',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#10b981',
    });
    if (!isConfirmed) return;
    const { ok, data } = await ajax(`/agendamentos/${id}/concluir`, { method: 'POST' });
    if (ok) { alerta('success', data.mensagem); setTimeout(() => location.reload(), 1200); }
    else    { alerta('error', data.mensagem); }
}

async function cancelarAg(id) {
    const { value: motivo, isConfirmed } = await Swal.fire({
        icon: 'warning',
        title: 'Cancelar agendamento?',
        input: 'text',
        inputLabel: 'Motivo (opcional)',
        inputPlaceholder: 'Ex: Cliente desmarcou...',
        showCancelButton: true,
        confirmButtonText: 'Cancelar Agendamento',
        cancelButtonText: 'Voltar',
        confirmButtonColor: '#ef4444',
    });
    if (!isConfirmed) return;
    const { ok, data } = await ajax(`/agendamentos/${id}/cancelar`, { method: 'POST', body: { motivo: motivo || '' } });
    if (ok) { alerta('success', data.mensagem); setTimeout(() => location.reload(), 1200); }
    else    { alerta('error', data.mensagem); }
}

async function lembreteCliente(id) {
    const { ok, data } = await ajax(`/agendamentos/${id}/lembrete-cliente`, { method: 'POST' });
    ok ? alerta('success', data.mensagem) : alerta('error', data.mensagem);
}

async function lembreteTecnico(id) {
    const { ok, data } = await ajax(`/agendamentos/${id}/lembrete-tecnico`, { method: 'POST' });
    ok ? alerta('success', data.mensagem) : alerta('error', data.mensagem);
}

// ── Select2 cliente ───────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    if (typeof $.fn.select2 !== 'undefined') {
        $('#ag-cliente').select2({
            language: 'pt-BR',
            width: '100%',
            dropdownParent: $('#modal-agendamento'),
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
        }).on('change', function() { carregarVeiculosAg(this.value); });
    }
});

// ── Submit ────────────────────────────────────────────────────
document.getElementById('form-agendamento')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    if (!document.getElementById('ag-cliente').value) {
        alerta('warning', 'Selecione um cliente.');
        return;
    }
    const formData = new FormData(this);
    try {
        const res  = await fetch(this.action, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
            body: formData,
        });
        const data = await res.json();
        if (res.ok) {
            alerta('success', data.mensagem ?? 'Agendamento salvo!');
            fecharModalAg();
            setTimeout(() => location.reload(), 1500);
        } else {
            const erros = data.erros ?? data.errors ?? {};
            alerta('error', Object.values(erros).flat().join('\n') || data.mensagem || 'Erro ao salvar.');
        }
    } catch { alerta('error', 'Erro de conexão.'); }
});
</script>
@endPushOnce

@endsection
