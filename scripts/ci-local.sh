#!/usr/bin/env bash
#
# ci-local.sh — roda o mesmo portão do Actions na sua máquina, sem gastar
# minutos do GitHub.
#
# O CI do `.github/workflows/tests.yml` inteiro vive num único job numa runner
# ARM e leva ~16 min por push (PostgreSQL 4 min, MySQL 3,5 min, browser 2 min,
# build da imagem 3,8 min). Este script reproduz os passos de *teste* — que são
# 9 dos 16 min e são os que você repete enquanto trabalha — usando o alvo `dev`
# do nosso Dockerfile, que já tem todas as extensões PHP e o Pest.
#
# Uso:
#   scripts/ci-local.sh              # pgsql + mysql + browser (como o CI)
#   scripts/ci-local.sh --pg         # só PostgreSQL (o ciclo rápido)
#   scripts/ci-local.sh --mysql      # só MySQL
#   scripts/ci-local.sh --browser    # só browser
#   scripts/ci-local.sh --guard      # só a varredura de segredos
#   scripts/ci-local.sh --down       # derruba os serviços e o volume de vendor
#
# O que ele NÃO faz: buildar/promover a imagem arm64 nem deployar. Isso é o
# trabalho de release e continua no Actions.
#
# Requisitos: docker (compose opcional), bash. A imagem `dev` é construída uma
# vez e fica em cache; o `vendor/` e o `node_modules/` ficam em volumes Docker
# nomeados, então o segundo run começa em segundos.

set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

IMAGE=trypost-ci:dev
NET=trypost-ci
PG=trypost-ci-pg
MY=trypost-ci-mysql
RD=trypost-ci-redis
VENDOR_VOL=trypost-ci-vendor

# Portas fixas no host só para o Playwright (que roda dentro do container mas
# aponta para os serviços por nome); evita colisão com um Postgres local.
say() { printf '\n\033[1m== %s\033[0m\n' "$*"; }

dc() { docker "$@"; }

down() {
    say "derrubando os serviços"
    dc rm -f "$PG" "$MY" "$RD" >/dev/null 2>&1 || true
    dc network rm "$NET" >/dev/null 2>&1 || true
    dc volume rm "$VENDOR_VOL" >/dev/null 2>&1 || true
    echo "ok"
}

ensure_image() {
    if ! dc image inspect "$IMAGE" >/dev/null 2>&1; then
        say "construindo $IMAGE (só na primeira vez, alvo docker/Dockerfile:dev)"
        dc build --target dev -t "$IMAGE" -f docker/Dockerfile .
    fi
}

start_service() {
    local name="$1" image="$2"
    shift 2
    if dc inspect "$name" >/dev/null 2>&1; then
        dc start "$name" >/dev/null
    else
        dc run -d --name "$name" --network "$NET" "$@" "$image" >/dev/null
    fi
}

ensure_services() {
    dc network inspect "$NET" >/dev/null 2>&1 || dc network create "$NET" >/dev/null
    dc volume inspect "$VENDOR_VOL" >/dev/null 2>&1 || dc volume create "$VENDOR_VOL" >/dev/null

    start_service "$PG" postgres:16 \
        -e POSTGRES_USER=postgres -e POSTGRES_PASSWORD=password -e POSTGRES_DB=trypost_test
    start_service "$MY" mysql:8.4 \
        -e MYSQL_ROOT_PASSWORD=password -e MYSQL_DATABASE=trypost_test
    start_service "$RD" redis:7

    say "aguardando os bancos"
    for i in $(seq 1 60); do
        pg_ok=0; my_ok=0
        dc exec "$PG" pg_isready -U postgres >/dev/null 2>&1 && pg_ok=1
        dc exec "$MY" mysqladmin ping -h 127.0.0.1 -u root -ppassword >/dev/null 2>&1 && my_ok=1
        if [ "$pg_ok" = 1 ] && [ "$my_ok" = 1 ]; then echo "  prontos"; break; fi
        [ "$i" = 60 ] && { echo "  timeout esperando os bancos"; exit 1; }
        sleep 2
    done
}

# Monta o diretório git quando estamos num worktree. Ali `.git` é um ARQUIVO
# apontando para `<repo-principal>/.git/worktrees/<nome>`, um caminho do host
# que não existe dentro do container — então `git status` falha, e o TIA (que
# `tests/Pest.php` liga via `pest()->tia()->locally()`) aborta com
# `The feature "Tia mode" requires "git"`. Montar o `.git` principal no mesmo
# caminho absoluto resolve, e como o git funciona o TIA roda de verdade — o que
# deixa o ciclo local mais rápido, não mais lento.
git_mounts() {
    local gitfile="$ROOT/.git"
    [ -f "$gitfile" ] || return 0

    local gitdir main
    gitdir="$(sed -n 's/^gitdir: //p' "$gitfile")"
    [ -n "$gitdir" ] || return 0

    # <repo>/.git/worktrees/<nome> -> <repo>/.git
    main="$(cd "$gitdir/../.." 2>/dev/null && pwd)" || return 0
    [ -d "$main" ] || return 0

    printf -- '-v\n%s:%s\n' "$main" "$main"
}

# Roda um comando dentro do container de app, com o repo montado e as envs que
# o phpunit.xml e o workflow esperam.
run_app() {
    local extra_env="$1"; shift

    local -a gm=()
    while IFS= read -r line; do
        [ -n "$line" ] && gm+=("$line")
    done < <(git_mounts)

    dc run --rm \
        --network "$NET" \
        --entrypoint bash \
        -v "$ROOT:/var/www/html" \
        -v "$VENDOR_VOL:/var/www/html/vendor" \
        "${gm[@]}" \
        -w /var/www/html \
        -e GIT_CONFIG_COUNT=1 \
        -e GIT_CONFIG_KEY_0=safe.directory \
        -e GIT_CONFIG_VALUE_0='*' \
        -e APP_ENV=testing \
        -e APP_KEY="${CI_LOCAL_APP_KEY:-base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=}" \
        -e DB_HOST="$PG" \
        -e DB_PORT=5432 \
        -e DB_DATABASE=trypost_test \
        -e DB_USERNAME=postgres \
        -e DB_PASSWORD=password \
        -e REDIS_HOST="$RD" \
        -e REDIS_PORT=6379 \
        -e CACHE_STORE=array \
        -e SESSION_DRIVER=array \
        -e QUEUE_CONNECTION=sync \
        -e BROADCAST_CONNECTION=null \
        -e MAIL_MAILER=array \
        -e SECURITY_BOT_GUARD=false \
        $extra_env \
        "$IMAGE" -lc "$*"
}

ensure_vendor() {
    if [ ! -f vendor/autoload.php ]; then
        say "composer install (uma vez; fica no volume $VENDOR_VOL)"
        run_app "" 'composer install --no-interaction --prefer-dist --no-progress'
    fi
}

# Espelha o que a action `.github/actions/setup-laravel` faz antes dos testes:
# chave de app, schema migrado e as chaves do Passport. Sem isso o CI passa e
# aqui falham ~261 testes em bloco — quase todos de OAuth/MCP, que precisam das
# chaves.
#
# A `APP_KEY` vem por variável de ambiente em vez de `key:generate` de
# propósito: `key:generate` escreveria no `.env` do repositório montado, e o
# `.env` deste lado é seu, não um checkout descartável como no runner.
prepare_database() {
    say "preparando o banco de teste e as chaves"
    run_app "" 'php artisan migrate --force >/dev/null && echo "  schema ok"'
    run_app "" '[ -f storage/oauth-private.key ] || php artisan passport:keys --force >/dev/null; echo "  passport ok"'
}

MODE="${1:---all}"

case "$MODE" in
    --down) down; exit 0 ;;
    --guard)
        say "varredura de segredos (mesmo script do CI)"
        bash scripts/mirror-guard.sh --patterns-only .
        echo "ok"
        exit 0
        ;;
    --all|--pg|--mysql|--browser) ;;
    *) echo "modo desconhecido: $MODE (veja o cabeçalho)"; exit 1 ;;
esac

ensure_image
ensure_services
ensure_vendor
prepare_database

if [ "$MODE" = "--all" ] || [ "$MODE" = "--pg" ]; then
    say "PostgreSQL: php artisan test --compact --parallel"
    run_app "" 'php artisan test --compact --parallel'
fi

if [ "$MODE" = "--all" ] || [ "$MODE" = "--mysql" ]; then
    say "MySQL: migrate + php artisan test --compact --parallel"
    # `DB_HOST` tem de vir junto: o run_app fixa `DB_HOST="$PG"` e o MySQL ouviria
    # em 3306 no container do Postgres — ou seja, "Connection refused" e o modo
    # MySQL nunca chegava a rodar. `DB_CONNECTION=mysql` sozinho não redireciona
    # o host.
    run_app "-e DB_CONNECTION=mysql -e DB_HOST=$MY -e DB_USERNAME=root -e DB_PORT=3306" 'php artisan migrate --force && php artisan test --compact --parallel'
fi

if [ "$MODE" = "--all" ] || [ "$MODE" = "--browser" ]; then
    say "browser: build + playwright + php artisan test tests/Browser"
    run_app '-e DB_CONNECTION=pgsql -e DB_PORT=5432' \
        'npm ci --no-audit --no-fund && npm run build && npx playwright install --with-deps chromium && php artisan test tests/Browser --compact'
fi

say "concluído"
