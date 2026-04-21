/* ============================================================
   ERParts — JavaScript Principal
   ============================================================ */

// ── CSRF para todos os requests AJAX ─────────────────────────
const CSRF = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

$.ajaxSetup({ headers: { 'X-CSRF-TOKEN': CSRF } });

// ── Helpers ──────────────────────────────────────────────────

/**
 * Alerta SweetAlert2 padronizado.
 * @param {'success'|'error'|'warning'|'info'} tipo
 * @param {string} mensagem
 * @param {string} [titulo]
 */
function alerta(tipo, mensagem, titulo) {
    const titulos = { success: 'Sucesso!', error: 'Erro!', warning: 'Atenção!', info: 'Informação' };
    return Swal.fire({
        icon: tipo,
        title: titulo ?? titulos[tipo],
        text: mensagem,
        timer: tipo === 'success' ? 2500 : undefined,
        timerProgressBar: tipo === 'success',
        showConfirmButton: tipo !== 'success',
        toast: tipo === 'success',
        position: tipo === 'success' ? 'top-end' : 'center',
    });
}

/**
 * Confirmação de exclusão SweetAlert2.
 * @param {string} [texto]
 * @returns {Promise<boolean>}
 */
async function confirmarExclusao(texto = 'Esta ação não pode ser desfeita.') {
    const result = await Swal.fire({
        icon: 'warning',
        title: 'Tem certeza?',
        text: texto,
        showCancelButton: true,
        confirmButtonText: 'Sim, excluir',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#e63946',
        reverseButtons: true,
    });
    return result.isConfirmed;
}

/**
 * Formata valor em Real Brasileiro.
 */
function formatarMoeda(valor) {
    return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(valor);
}

/**
 * Máscara monetária: converte "2990" → "29,90" ao digitar.
 */
function mascararMoeda(input) {
    let v = input.value.replace(/\D/g, '');
    v = (parseInt(v) / 100).toFixed(2);
    input.value = v === 'NaN' ? '' : v.replace('.', ',');
}

/**
 * Requisição AJAX com tratamento de erro padrão.
 */
async function ajax(url, opcoes = {}) {
    const defaults = {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
    };
    const config = { ...defaults, ...opcoes };
    if (config.body && typeof config.body !== 'string') {
        config.body = JSON.stringify(config.body);
    }
    const res = await fetch(url, config);
    const data = await res.json();
    return { ok: res.ok, data };
}

// ── SIDEBAR ──────────────────────────────────────────────────

const sidebar     = document.getElementById('erp-sidebar');
const overlay     = document.getElementById('sidebar-overlay');
const sidebarToggle = document.getElementById('sidebar-toggle');
const sidebarClose  = document.getElementById('sidebar-close');

function abrirSidebar() {
    sidebar?.classList.add('open');
    overlay?.classList.add('open');
    document.body.style.overflow = 'hidden';
}

function fecharSidebar() {
    sidebar?.classList.remove('open');
    overlay?.classList.remove('open');
    document.body.style.overflow = '';
}

sidebarToggle?.addEventListener('click', abrirSidebar);
sidebarClose?.addEventListener('click', fecharSidebar);
overlay?.addEventListener('click', fecharSidebar);

// Submenus do sidebar
document.querySelectorAll('[data-submenu]').forEach(btn => {
    btn.addEventListener('click', () => {
        const grupo = btn.closest('.nav-group');
        const isAberto = grupo?.classList.contains('nav-group--open');

        // Fecha todos
        document.querySelectorAll('.nav-group--open').forEach(g => g.classList.remove('nav-group--open'));

        // Abre o clicado (toggle)
        if (!isAberto) grupo?.classList.add('nav-group--open');
    });
});

// ── DROPDOWNS DO HEADER ──────────────────────────────────────

document.querySelectorAll('[data-dropdown]').forEach(trigger => {
    const dropdownId = trigger.dataset.dropdown;
    const dropdown   = document.getElementById(dropdownId);

    trigger.addEventListener('click', (e) => {
        e.stopPropagation();
        const isOpen = dropdown?.classList.contains('open');
        // Fecha todos
        document.querySelectorAll('.header-dropdown.open, .header-notif.open, .header-search.open')
            .forEach(el => el.classList.remove('open'));
        // Alterna o atual
        if (!isOpen) dropdown?.classList.add('open');
    });
});

document.addEventListener('click', (e) => {
    if (!e.target.closest('#header-search')) {
        searchPanel?.classList.remove('open');
    }
    document.querySelectorAll('.header-dropdown.open, .header-notif.open')
        .forEach(el => el.classList.remove('open'));
});

// ── BOTÕES data-modal DO HEADER ───────────────────────────────
// Mapeia o id do modal para a função da página e a URL de fallback
const _modalMap = {
    'modal-novo-cliente':     { fn: 'abrirModalNovoCliente',    url: '/clientes?novo=1' },
    'modal-novo-fornecedor':  { fn: 'abrirModalNovoFornecedor', url: '/fornecedores?novo=1' },
    'modal-novo-produto':     { fn: 'abrirModalProduto',        url: '/produtos?novo=1' },
};

document.querySelectorAll('[data-modal]').forEach(btn => {
    btn.addEventListener('click', (e) => {
        e.stopPropagation();
        // Fecha dropdowns abertos
        document.querySelectorAll('.header-dropdown.open').forEach(el => el.classList.remove('open'));

        const cfg = _modalMap[btn.dataset.modal];
        if (!cfg) return;

        if (typeof window[cfg.fn] === 'function') {
            window[cfg.fn]();
        } else {
            window.location.href = cfg.url;
        }
    });
});

// ── NOTIFICAÇÕES ─────────────────────────────────────────────

const notifToggle  = document.getElementById('notif-toggle');
const notifPanel   = document.getElementById('header-notif');
const notifBadge   = document.getElementById('notif-badge');
const notifList    = document.getElementById('notif-list');
let   notifVisible    = false;
let   notifMostrandoLidas = false;
let   notifDadosCache     = null;

const iconesNotif = {
    agendamento: '📅',
    assinatura_os: '✍️',
    assinatura_orcamento: '📋',
    estoque_baixo: '📦',
};

function renderNotifItem(notif) {
    const icone = iconesNotif[notif.tipo] ?? '🔔';
    const tempo = notif.tempo_relativo ?? '';
    return `
        <div class="notif-item ${notif.lida ? '' : 'notif-item--nao-lida'}" data-id="${notif.id}" data-link="${notif.link ?? '#'}">
            <div class="notif-item__icon notif-icon--${notif.tipo.split('_')[0]}">${icone}</div>
            <div class="notif-item__body">
                <div class="notif-item__titulo">${notif.titulo}</div>
                ${notif.mensagem ? `<div class="notif-item__msg">${notif.mensagem}</div>` : ''}
                <div class="notif-item__tempo">${tempo}</div>
            </div>
        </div>`;
}

function renderizarListaNotif(items, vazia) {
    notifList.innerHTML = items.length
        ? items.map(renderNotifItem).join('')
        : `<div class="notif-empty">${vazia}</div>`;

    notifList.querySelectorAll('.notif-item').forEach(item => {
        item.addEventListener('click', async () => {
            const id   = item.dataset.id;
            const link = item.dataset.link;
            if (!item.classList.contains('notif-item--nao-lida') === false || id) {
                await fetch(`/notificacoes/${id}/lida`, { method: 'PATCH', headers: { 'X-CSRF-TOKEN': CSRF } });
            }
            item.classList.remove('notif-item--nao-lida');
            if (link && link !== '#') window.location.href = link;
            else await carregarNotificacoes();
        });
    });
}

async function carregarNotificacoes() {
    try {
        const res  = await fetch('/notificacoes', { headers: { 'Accept': 'application/json' } });
        const data = await res.json();
        notifDadosCache = data;

        // Badge
        if (data.total > 0) {
            notifBadge.textContent = data.total > 99 ? '99+' : data.total;
            notifBadge.style.display = 'flex';
        } else {
            notifBadge.style.display = 'none';
        }

        // Botão Ver lidas / Ver não lidas
        const btnVerLidas = document.getElementById('notif-ver-lidas');
        if (btnVerLidas) {
            const temLidas = (data.lidas ?? []).length > 0;
            btnVerLidas.style.display = temLidas || notifMostrandoLidas ? '' : 'none';
            btnVerLidas.textContent = notifMostrandoLidas ? 'Ver não lidas' : 'Ver lidas';
        }

        // Lista
        if (notifMostrandoLidas) {
            renderizarListaNotif(data.lidas ?? [], 'Nenhuma notificação lida');
        } else {
            renderizarListaNotif(data.nao_lidas ?? [], 'Nenhuma notificação não lida');
        }
    } catch (e) {
        // silencioso
    }
}

notifToggle?.addEventListener('click', (e) => {
    e.stopPropagation();
    const isOpen = notifPanel?.classList.contains('open');
    document.querySelectorAll('.header-dropdown.open, .header-search.open').forEach(el => el.classList.remove('open'));
    if (!isOpen) {
        notifPanel?.classList.add('open');
        carregarNotificacoes();
    } else {
        notifPanel?.classList.remove('open');
    }
});

document.getElementById('notif-todas-lidas')?.addEventListener('click', async () => {
    await fetch('/notificacoes/todas-lidas', { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF } });
    notifMostrandoLidas = false;
    await carregarNotificacoes();
    alerta('success', 'Todas as notificações foram marcadas como lidas.');
});

document.getElementById('notif-ver-lidas')?.addEventListener('click', () => {
    notifMostrandoLidas = !notifMostrandoLidas;
    const data = notifDadosCache;
    if (!data) return;
    const btnVerLidas = document.getElementById('notif-ver-lidas');
    if (btnVerLidas) btnVerLidas.textContent = notifMostrandoLidas ? 'Ver não lidas' : 'Ver lidas';
    if (notifMostrandoLidas) {
        renderizarListaNotif(data.lidas ?? [], 'Nenhuma notificação lida');
    } else {
        renderizarListaNotif(data.nao_lidas ?? [], 'Nenhuma notificação não lida');
    }
});

// Polling de notificações a cada 60 segundos
async function pollingNotificacoes() {
    try {
        const res  = await fetch('/notificacoes/contagem', { headers: { 'Accept': 'application/json' } });
        const data = await res.json();
        if (data.total > 0) {
            notifBadge.textContent = data.total > 99 ? '99+' : data.total;
            notifBadge.style.display = 'flex';
        } else {
            notifBadge.style.display = 'none';
        }
    } catch (e) { /* silencioso */ }
}
carregarNotificacoes();
setInterval(pollingNotificacoes, 60_000);

// ── BUSCA RÁPIDA DE PRODUTOS ─────────────────────────────────

const searchToggle = document.getElementById('search-toggle');
const searchPanel  = document.getElementById('header-search');
const searchInput  = document.getElementById('search-produto-input');
const searchResults= document.getElementById('search-results');
let   searchTimer  = null;

searchToggle?.addEventListener('click', (e) => {
    e.stopPropagation();
    const isOpen = searchPanel?.classList.contains('open');
    document.querySelectorAll('.header-dropdown.open, .header-notif.open').forEach(el => el.classList.remove('open'));
    if (!isOpen) {
        searchPanel?.classList.add('open');
        searchInput?.focus();
    } else {
        searchPanel?.classList.remove('open');
    }
});

// Impede que cliques/mousedown dentro do painel de busca fechem o dropdown
document.getElementById('search-panel')?.addEventListener('click',     (e) => e.stopPropagation());
document.getElementById('search-panel')?.addEventListener('mousedown', (e) => e.stopPropagation());

searchInput?.addEventListener('input', () => {
    clearTimeout(searchTimer);
    const termo = searchInput.value.trim();
    if (termo.length < 2) {
        searchResults.innerHTML = '<div class="search-empty">Digite ao menos 2 caracteres</div>';
        return;
    }
    searchResults.innerHTML = '<div class="search-empty">Buscando...</div>';
    searchTimer = setTimeout(() => buscarProdutos(termo), 300);
});

async function buscarProdutos(termo) {
    try {
        const res  = await fetch(`/produtos/buscar?q=${encodeURIComponent(termo)}`, { headers: { 'Accept': 'application/json' } });
        const data = await res.json();
        const items = data.results ?? [];

        if (!items.length) {
            searchResults.innerHTML = '<div class="search-empty">Nenhum produto encontrado</div>';
            return;
        }

        searchResults.innerHTML = items.map(p => `
            <div class="search-result-item" onclick="window.location.href='/produtos?editar=${p.id}'">
                ${p.imagem ? `<img src="${p.imagem}" alt="${p.text}" class="search-result-item__img">` : '<div class="search-result-item__img"></div>'}
                <div class="search-result-item__info">
                    <div class="search-result-item__titulo">${p.text}</div>
                    <div class="search-result-item__meta">${p.codigo_interno ?? ''} ${p.marca ? '· ' + p.marca : ''} · Estoque: ${p.estoque ?? 0}</div>
                </div>
                <span class="search-result-item__preco">${formatarMoeda(p.preco_venda ?? 0)}</span>
            </div>`
        ).join('');
    } catch (e) {
        searchResults.innerHTML = '<div class="search-empty">Erro ao buscar produtos</div>';
    }
}

// Fechar busca com ESC
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        searchPanel?.classList.remove('open');
        document.querySelectorAll('.header-dropdown.open, .header-notif.open').forEach(el => el.classList.remove('open'));
        fecharSidebar();
    }
});

// ── TROCA DE EMPRESA ─────────────────────────────────────────

async function trocarEmpresa(empresaId) {
    const { ok, data } = await ajax('/empresa/trocar', { body: { empresa_id: empresaId } });
    if (ok) {
        alerta('success', data.mensagem ?? 'Empresa alterada!');
        setTimeout(() => window.location.reload(), 1000);
    } else {
        alerta('error', data.mensagem ?? 'Erro ao trocar empresa.');
    }
}

// ── MÁSCARAS DE CAMPO ────────────────────────────────────────

document.addEventListener('DOMContentLoaded', () => {

    // Máscara monetária
    document.querySelectorAll('[data-mascara="moeda"]').forEach(el => {
        el.addEventListener('input', () => mascararMoeda(el));
    });

    // Máscara CPF
    document.querySelectorAll('[data-mascara="cpf"]').forEach(el => {
        el.addEventListener('input', () => {
            let v = el.value.replace(/\D/g, '').slice(0, 11);
            v = v.replace(/(\d{3})(\d)/, '$1.$2')
                 .replace(/(\d{3})(\d)/, '$1.$2')
                 .replace(/(\d{3})(\d{1,2})$/, '$1-$2');
            el.value = v;
        });
    });

    // Máscara CNPJ
    document.querySelectorAll('[data-mascara="cnpj"]').forEach(el => {
        el.addEventListener('input', () => {
            let v = el.value.replace(/\D/g, '').slice(0, 14);
            v = v.replace(/(\d{2})(\d)/, '$1.$2')
                 .replace(/(\d{3})(\d)/, '$1.$2')
                 .replace(/(\d{3})(\d)/, '$1/$2')
                 .replace(/(\d{4})(\d{1,2})$/, '$1-$2');
            el.value = v;
        });
    });

    // Máscara CEP
    document.querySelectorAll('[data-mascara="cep"]').forEach(el => {
        el.addEventListener('input', () => {
            let v = el.value.replace(/\D/g, '').slice(0, 8);
            el.value = v.replace(/(\d{5})(\d)/, '$1-$2');
        });
    });

    // Máscara telefone
    document.querySelectorAll('[data-mascara="telefone"]').forEach(el => {
        el.addEventListener('input', () => {
            let v = el.value.replace(/\D/g, '').slice(0, 11);
            if (v.length <= 10) {
                v = v.replace(/(\d{2})(\d{4})(\d)/, '($1) $2-$3');
            } else {
                v = v.replace(/(\d{2})(\d{5})(\d)/, '($1) $2-$3');
            }
            el.value = v;
        });
    });

    // Select2 global
    if (typeof $.fn.select2 !== 'undefined') {
        $('.select2').select2({ language: 'pt-BR', width: '100%' });
    }

    // Consulta CEP automática
    document.querySelectorAll('[data-cep-input]').forEach(el => {
        el.addEventListener('blur', async () => {
            const cep = el.value.replace(/\D/g, '');
            if (cep.length !== 8) return;
            const res  = await fetch(`/clientes/consultar-cep?cep=${cep}`, { headers: { 'Accept': 'application/json' } });
            const data = await res.json();
            if (data.sucesso) {
                const prefix = el.dataset.cepInput; // ex: "cliente"
                document.querySelector(`[data-field="${prefix}_endereco"]`).value   = data.dados.endereco ?? '';
                document.querySelector(`[data-field="${prefix}_bairro"]`).value     = data.dados.bairro ?? '';
                document.querySelector(`[data-field="${prefix}_cidade"]`).value     = data.dados.cidade ?? '';
                document.querySelector(`[data-field="${prefix}_estado"]`).value     = data.dados.estado ?? '';
            }
        });
    });

});

// ── PWA INSTALL PROMPT ───────────────────────────────────────

let pwaInstallEvent = null;

window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    pwaInstallEvent = e;

    // Só exibe se o usuário não fechou antes (localStorage não disponível no ERP, usa cookie)
    if (!document.cookie.includes('pwa_dismissed=1')) {
        const prompt = document.getElementById('pwa-prompt');
        if (prompt) setTimeout(() => (prompt.style.display = 'flex'), 3000);
    }
});

document.getElementById('pwa-install-btn')?.addEventListener('click', async () => {
    if (!pwaInstallEvent) return;
    pwaInstallEvent.prompt();
    const { outcome } = await pwaInstallEvent.userChoice;
    document.getElementById('pwa-prompt').style.display = 'none';
    if (outcome === 'accepted') alerta('success', 'ERParts instalado com sucesso!');
});

document.getElementById('pwa-dismiss-btn')?.addEventListener('click', () => {
    document.getElementById('pwa-prompt').style.display = 'none';
    document.cookie = 'pwa_dismissed=1; max-age=604800; path=/'; // 7 dias
});

// ── SERVICE WORKER + PUSH NOTIFICATIONS ──────────────────────

const VAPID_PUBLIC_KEY = 'BB-yqmtr6Zy6B4YiTDlre7HhV0lquEtQKh_FU565PMhE43ODaPhvtu4CrnygC5rJZgfqGPy95XMhjA6c0a1DVy0';

function urlBase64ToUint8Array(base64String) {
    const padding = '='.repeat((4 - base64String.length % 4) % 4);
    const base64  = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
    const raw     = atob(base64);
    return Uint8Array.from([...raw].map(c => c.charCodeAt(0)));
}

async function registrarPushSubscription(swReg) {
    try {
        // Verifica se já tem subscription ativa
        let sub = await swReg.pushManager.getSubscription();
        if (sub) return; // já inscrito

        // Pede permissão se ainda não foi concedida
        if (Notification.permission === 'denied') return;

        const permission = Notification.permission === 'granted'
            ? 'granted'
            : await Notification.requestPermission();

        if (permission !== 'granted') return;

        // Cria nova subscription
        sub = await swReg.pushManager.subscribe({
            userVisibleOnly:      true,
            applicationServerKey: urlBase64ToUint8Array(VAPID_PUBLIC_KEY),
        });

        const json = sub.toJSON();
        await fetch('/push/subscribe', {
            method:  'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content ?? '',
            },
            body: JSON.stringify({
                endpoint: json.endpoint,
                p256dh:   json.keys.p256dh,
                auth:     json.keys.auth,
            }),
        });
    } catch(e) {}
}

if ('serviceWorker' in navigator && 'PushManager' in window) {
    navigator.serviceWorker.register('/sw.js')
        .then(reg => {
            // Aguarda SW estar ativo antes de pedir subscription
            if (reg.active) {
                registrarPushSubscription(reg);
            } else {
                reg.addEventListener('updatefound', () => {
                    const sw = reg.installing;
                    sw.addEventListener('statechange', () => {
                        if (sw.state === 'activated') registrarPushSubscription(reg);
                    });
                });
            }
        })
        .catch(() => {});
} else if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('/sw.js').catch(() => {});
}
