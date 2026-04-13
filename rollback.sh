#!/bin/bash
# =============================================================================
# ERParts — Script de Rollback
# Uso: ./rollback.sh v1.0.0
#      ./rollback.sh              (lista versões disponíveis)
# =============================================================================
set -e

REPO_DIR="$(cd "$(dirname "$0")" && pwd)"
APP_DIR="$REPO_DIR/public_html"
BACKUP_DIR="$REPO_DIR/backups"
ENV_FILE="$APP_DIR/.env"

# ── Cores ────────────────────────────────────────────────────────────────────
GREEN='\033[0;32m'; YELLOW='\033[1;33m'; RED='\033[0;31m'; CYAN='\033[0;36m'; RESET='\033[0m'
info()    { echo -e "${GREEN}[✔]${RESET} $1"; }
warn()    { echo -e "${YELLOW}[!]${RESET} $1"; }
error()   { echo -e "${RED}[✗]${RESET} $1"; exit 1; }
divider() { echo -e "\n${YELLOW}──────────────────────────────────────────────${RESET}"; }

cd "$REPO_DIR"

# ── Sem argumento: lista versões ──────────────────────────────────────────────
if [ -z "$1" ]; then
    divider
    echo -e "  ${CYAN}Versões disponíveis:${RESET}"
    divider
    echo ""
    git tag --sort=-v:refname | grep -E "^v[0-9]+\.[0-9]+\.[0-9]+$" | while read -r tag; do
        DATA=$(git log -1 --format="%ai" "$tag" | cut -d' ' -f1)
        MSG=$(git tag -l -n1 "$tag" | sed "s/^$tag *//")
        echo -e "  ${GREEN}$tag${RESET}  ${YELLOW}$DATA${RESET}  $MSG"
    done
    echo ""
    echo -e "  ${CYAN}Backups de banco:${RESET}"
    ls -lh "$BACKUP_DIR"/*.sql.gz 2>/dev/null | awk '{print "  " $9 " (" $5 ")"}' | sed "s|$BACKUP_DIR/||" || echo "  (nenhum)"
    echo ""
    echo -e "  Uso: ${YELLOW}./rollback.sh v1.0.0${RESET}"
    divider
    echo ""
    exit 0
fi

VERSAO="$1"

# ── Valida tag ────────────────────────────────────────────────────────────────
git rev-parse "$VERSAO" >/dev/null 2>&1 || error "Versão '$VERSAO' não encontrada. Execute ./rollback.sh para ver as opções."

divider
echo -e "  ${RED}ERParts — Rollback para $VERSAO${RESET}"
divider
echo ""
warn "Esta operação irá:"
echo "  1. Restaurar o código para a versão $VERSAO"
echo "  2. Restaurar o banco de dados do backup correspondente"
echo ""
read -rp "  Confirma? (sim/não): " CONFIRM
[ "$CONFIRM" != "sim" ] && error "Rollback cancelado."

# ── Lê credenciais do .env ───────────────────────────────────────────────────
info "Lendo credenciais do .env..."
DB_HOST=$(grep -E "^DB_HOST=" "$ENV_FILE" | cut -d= -f2 | tr -d '"' | tr -d "'")
DB_PORT=$(grep -E "^DB_PORT=" "$ENV_FILE" | cut -d= -f2 | tr -d '"' | tr -d "'")
DB_NAME=$(grep -E "^DB_DATABASE=" "$ENV_FILE" | cut -d= -f2 | tr -d '"' | tr -d "'")
DB_USER=$(grep -E "^DB_USERNAME=" "$ENV_FILE" | cut -d= -f2 | tr -d '"' | tr -d "'")
DB_PASS=$(grep -E "^DB_PASSWORD=" "$ENV_FILE" | cut -d= -f2 | tr -d '"' | tr -d "'")

# ── Encontra o dump correspondente ────────────────────────────────────────────
VERSAO_LIMPA="${VERSAO//v/}"
VERSAO_ESCAPADA="${VERSAO//./\\.}"
DUMP_FILE=$(ls -t "$BACKUP_DIR"/*_${VERSAO}_*.sql.gz 2>/dev/null | head -1)

if [ -z "$DUMP_FILE" ]; then
    warn "Nenhum dump encontrado especificamente para $VERSAO."
    warn "Dumps disponíveis:"
    ls -lh "$BACKUP_DIR"/*.sql.gz 2>/dev/null | awk '{print "  " $9}' | sed "s|$BACKUP_DIR/||" || echo "  (nenhum)"
    echo ""
    read -rp "  Informe o nome exato do dump (ou Enter para pular restauração do banco): " DUMP_MANUAL
    if [ -n "$DUMP_MANUAL" ]; then
        DUMP_FILE="$BACKUP_DIR/$DUMP_MANUAL"
        [ ! -f "$DUMP_FILE" ] && error "Arquivo não encontrado: $DUMP_FILE"
    fi
fi

# ── Restaura banco ────────────────────────────────────────────────────────────
if [ -n "$DUMP_FILE" ]; then
    divider
    info "Restaurando banco do arquivo: $(basename "$DUMP_FILE")..."

    # Backup de segurança do estado atual antes de restaurar
    SAFETY_DUMP="$BACKUP_DIR/${DB_NAME}_pre_rollback_$(date +%Y%m%d_%H%M%S).sql.gz"
    MYSQL_PWD="$DB_PASS" mysqldump \
        -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" \
        --single-transaction "$DB_NAME" | gzip > "$SAFETY_DUMP"
    info "Backup de segurança salvo: $(basename "$SAFETY_DUMP")"

    # Restaura
    zcat "$DUMP_FILE" | MYSQL_PWD="$DB_PASS" mysql \
        -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" "$DB_NAME"
    info "Banco restaurado."
fi

# ── Restaura código ───────────────────────────────────────────────────────────
divider
info "Restaurando código para $VERSAO..."
git checkout "$VERSAO" -- public_html

info "Limpando caches..."
cd "$APP_DIR"
php artisan config:clear
php artisan view:clear
php artisan cache:clear
php artisan route:clear 2>/dev/null || true

# ── Resumo ────────────────────────────────────────────────────────────────────
divider
echo ""
echo -e "  ${GREEN}✔ Rollback para $VERSAO concluído!${RESET}"
echo ""
[ -n "$DUMP_FILE" ] && echo "  Banco restaurado de: $(basename "$DUMP_FILE")"
echo "  Backup pré-rollback: $(basename "$SAFETY_DUMP")"
echo ""
divider
echo ""
