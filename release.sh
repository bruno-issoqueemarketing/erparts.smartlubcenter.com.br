#!/bin/bash
# =============================================================================
# ERParts — Script de Release
# Uso: ./release.sh "Descrição da versão"
#      ./release.sh "Adiciona Tipo de Serviço na OS" --minor   (bump menor: v1.1.0)
#      ./release.sh "Breaking change"               --major   (bump maior: v2.0.0)
# Padrão: bump de patch (v1.0.0 → v1.0.1)
# =============================================================================
set -e

REPO_DIR="$(cd "$(dirname "$0")" && pwd)"
APP_DIR="$REPO_DIR/public_html"
BACKUP_DIR="$REPO_DIR/backups"
ENV_FILE="$APP_DIR/.env"

# ── Cores ────────────────────────────────────────────────────────────────────
GREEN='\033[0;32m'; YELLOW='\033[1;33m'; RED='\033[0;31m'; RESET='\033[0m'
info()    { echo -e "${GREEN}[✔]${RESET} $1"; }
warn()    { echo -e "${YELLOW}[!]${RESET} $1"; }
error()   { echo -e "${RED}[✗]${RESET} $1"; exit 1; }
divider() { echo -e "\n${YELLOW}──────────────────────────────────────────────${RESET}"; }

# ── Argumentos ───────────────────────────────────────────────────────────────
DESCRICAO="${1:-}"
BUMP_TYPE="patch"
for arg in "$@"; do
    case "$arg" in
        --minor) BUMP_TYPE="minor" ;;
        --major) BUMP_TYPE="major" ;;
    esac
done

if [ -z "$DESCRICAO" ]; then
    error "Informe a descrição da versão.\nUso: ./release.sh \"Descrição\" [--minor|--major]"
fi

divider
echo -e "  ERParts — Release"
divider

# ── Lê credenciais do .env ───────────────────────────────────────────────────
info "Lendo credenciais do .env..."
DB_HOST=$(grep -E "^DB_HOST=" "$ENV_FILE" | cut -d= -f2 | tr -d '"' | tr -d "'")
DB_PORT=$(grep -E "^DB_PORT=" "$ENV_FILE" | cut -d= -f2 | tr -d '"' | tr -d "'")
DB_NAME=$(grep -E "^DB_DATABASE=" "$ENV_FILE" | cut -d= -f2 | tr -d '"' | tr -d "'")
DB_USER=$(grep -E "^DB_USERNAME=" "$ENV_FILE" | cut -d= -f2 | tr -d '"' | tr -d "'")
DB_PASS=$(grep -E "^DB_PASSWORD=" "$ENV_FILE" | cut -d= -f2 | tr -d '"' | tr -d "'")

[ -z "$DB_NAME" ] && error "DB_DATABASE não encontrado no .env"

# ── Calcula próxima versão ────────────────────────────────────────────────────
cd "$REPO_DIR"
ULTIMO_TAG=$(git tag --sort=-v:refname | grep -E "^v[0-9]+\.[0-9]+\.[0-9]+$" | head -1)

if [ -z "$ULTIMO_TAG" ]; then
    NOVA_VERSAO="v1.0.0"
else
    IFS='.' read -r MAJOR MINOR PATCH <<< "${ULTIMO_TAG#v}"
    case "$BUMP_TYPE" in
        major) NOVA_VERSAO="v$((MAJOR+1)).0.0" ;;
        minor) NOVA_VERSAO="v${MAJOR}.$((MINOR+1)).0" ;;
        patch) NOVA_VERSAO="v${MAJOR}.${MINOR}.$((PATCH+1))" ;;
    esac
fi

info "Versão anterior: ${ULTIMO_TAG:-nenhuma}"
info "Nova versão: $NOVA_VERSAO"

# ── Backup do banco ───────────────────────────────────────────────────────────
divider
TIMESTAMP=$(date +%Y%m%d_%H%M%S)
DUMP_FILE="$BACKUP_DIR/${DB_NAME}_${NOVA_VERSAO}_${TIMESTAMP}.sql.gz"

info "Fazendo backup do banco '$DB_NAME'..."
mkdir -p "$BACKUP_DIR"

MYSQL_PWD="$DB_PASS" mysqldump \
    -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" \
    --single-transaction --routines --triggers \
    "$DB_NAME" | gzip > "$DUMP_FILE"

DUMP_SIZE=$(du -sh "$DUMP_FILE" | cut -f1)
info "Backup salvo: $(basename "$DUMP_FILE") ($DUMP_SIZE)"

# Remove dumps antigos — mantém os últimos 10
DUMPS_ANTIGOS=$(ls -t "$BACKUP_DIR"/*.sql.gz 2>/dev/null | tail -n +11)
if [ -n "$DUMPS_ANTIGOS" ]; then
    echo "$DUMPS_ANTIGOS" | xargs rm -f
    warn "Dumps antigos removidos (mantidos os 10 mais recentes)"
fi

# ── Commit ────────────────────────────────────────────────────────────────────
divider
info "Adicionando arquivos ao git..."
git add -A

if git diff --cached --quiet; then
    warn "Nenhuma alteração de código. Prosseguindo apenas com a tag."
else
    git commit -m "$NOVA_VERSAO: $DESCRICAO"
    info "Commit criado."
fi

# ── Tag ───────────────────────────────────────────────────────────────────────
git tag -a "$NOVA_VERSAO" -m "$DESCRICAO (backup: $(basename "$DUMP_FILE"))"
info "Tag $NOVA_VERSAO criada."

# ── Migrations + Cache ────────────────────────────────────────────────────────
divider
info "Rodando migrations..."
cd "$APP_DIR"
php artisan migrate --force

info "Limpando caches..."
php artisan config:clear
php artisan view:clear
php artisan cache:clear
php artisan route:clear

# ── Resumo ────────────────────────────────────────────────────────────────────
divider
echo ""
echo -e "  ${GREEN}✔ Release $NOVA_VERSAO concluída com sucesso!${RESET}"
echo ""
echo "  Versão:  $NOVA_VERSAO"
echo "  Commit:  $(git -C "$REPO_DIR" log -1 --format='%h')"
echo "  Backup:  $(basename "$DUMP_FILE")"
echo ""
echo -e "  Para desfazer: ${YELLOW}./rollback.sh $NOVA_VERSAO${RESET}"
divider
echo ""
