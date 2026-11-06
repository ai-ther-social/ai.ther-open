#!/usr/bin/env bash
#
# Smoke de pós-deploy do ai.ther — roda NA VPS, não no runner.
#
# Uso (da estação ou do CI):
#   ssh ai-ether-prod 'bash -s -- <app-uuid> <sha> <base-url>' < scripts/ai-ther-smoke.sh
#
# Por que na VPS: o Cloudflare já devolveu 403 para os IPs dos runners (issue
# #14, ver GUIA-CLOUDFLARE.md). Rodando na VPS a checagem usa o mesmo caminho
# que o monitor `ai-ther-uptime.sh` usa, e o `docker exec` enxerga o container
# de verdade em vez de adivinhar por log.
#
# O que ele prova, na ordem:
#   1. o container da aplicação já está rodando a imagem :<sha> do GHCR
#   2. a imagem está healthy
#   3. a superfície pública responde 200 (/up, /, /pricing, /login)
#   4. Horizon está running e tem supervisor (não é só o comando respondendo)
#   5. nenhuma migration pendente (o entrypoint roda `migrate --force`)
#
# Sai 0 só se tudo passar. Não altera nada: é leitura e curl.
#
# Variáveis: SMOKE_TIMEOUT (default 600 s) — quanto esperar o container trocar.

set -uo pipefail

APP=${1:?uso: ai-ther-smoke.sh <app-uuid> <sha> <base-url>}
SHA=${2:?sha de 40 caracteres}
BASE=${3:?base-url, ex.: https://staging.ther.social}

TIMEOUT=${SMOKE_TIMEOUT:-600}
DEADLINE=$((SECONDS + TIMEOUT))
fail=0

ok() { printf 'OK   %-14s %s\n' "$1" "$2"; }
bad() { printf 'FAIL %-14s %s\n' "$1" "$2"; fail=1; }

# O usuário de deploy pode não estar no grupo docker; `sudo -n` cobre o caso
# root sem senha. Se nenhum dos dois funcionar, o smoke falha alto — nunca
# passa por omissão.
DOCKER_MODE=docker
if ! docker info >/dev/null 2>&1; then
    if sudo -n docker info >/dev/null 2>&1; then
        DOCKER_MODE=sudo
    else
        bad docker "sem acesso ao daemon (nem docker nem sudo -n docker) — o smoke precisa dele"
    fi
fi

dk() {
    if [ "$DOCKER_MODE" = sudo ]; then
        sudo -n docker "$@"
    else
        docker "$@"
    fi
}

if [ "$fail" -ne 0 ]; then
    echo "Smoke abortado: sem docker no host." >&2
    exit 1
fi

container=$(dk ps --format '{{.Names}}' | grep -E "^${APP}-" | head -1 || true)
if [ -z "$container" ]; then
    bad container "nenhum container rodando com prefixo ${APP}-"
    echo "Smoke falhou." >&2
    exit 1
fi

echo "container: $container (aguardando :${SHA:0:12}, limite ${TIMEOUT}s)"

# 1. O container vivo precisa ser o da imagem deste SHA. É a única prova de que
#    o Coolify puxou o que devia; log de deploy não serve.
while :; do
    image=$(dk inspect --format '{{.Config.Image}}' "$container" 2>/dev/null || true)
    case "$image" in
        *":$SHA") break ;;
    esac
    if [ "$SECONDS" -ge "$DEADLINE" ]; then
        bad image "container segue em ${image:-?} (esperado :$SHA) após ${TIMEOUT}s"
        echo "Smoke falhou." >&2
        exit 1
    fi
    sleep 5
done
ok image "$image"

# 2. Healthcheck do Docker. "none" (sem healthcheck definido) não é falha.
health=$(dk inspect --format '{{if .State.Health}}{{.State.Health.Status}}{{else}}none{{end}}' "$container" 2>/dev/null || true)
case "$health" in
    healthy|none) ok health "$health" ;;
    *) bad health "$health" ;;
esac

# 3. Superfície pública, com 3 tentativas por rota (um blip de edge não reprova).
expect_code() {
    local path="$1" expected="$2" attempt code
    for attempt in 1 2 3; do
        code=$(curl -sS -o /dev/null -w '%{http_code}' --max-time 15 "${BASE}${path}" 2>/dev/null || true)
        if [ "$code" = "$expected" ]; then
            ok "http ${path}" "$code (tentativa ${attempt})"
            return 0
        fi
        [ "$attempt" -lt 3 ] && sleep 5
    done
    bad "http ${path}" "${code:-sem resposta} (esperado ${expected})"
}

expect_code /up 200
expect_code / 200
expect_code /pricing 200
expect_code /login 200

# 4. Horizon: `horizon:status` sozinho mente (responde "running" mesmo sem
#    supervisor — ver GUIA-COOLIFY.md). Confere o status E o processo.
horizon=$(dk exec "$container" php artisan horizon:status 2>&1 || true)
if printf '%s' "$horizon" | grep -qi 'running'; then
    ok horizon "$(printf '%s' "$horizon" | tail -1)"
else
    bad horizon "$(printf '%s' "$horizon" | tail -1)"
fi

supervisors=$(dk exec "$container" sh -c "ps aux | grep -c '[h]orizon'" 2>/dev/null | tr -dc '0-9' || true)
supervisors=${supervisors:-0}
if [ "$supervisors" -ge 1 ]; then
    ok horizon-proc "$supervisors processo(s)"
else
    bad horizon-proc "nenhum processo horizon — fila não anda mesmo com status running"
fi

# 5. Migration pendente = o entrypoint não rodou `migrate` ou o banco recusou.
if ! migrations=$(dk exec "$container" php artisan migrate:status --no-ansi 2>&1); then
    bad migrations "$(printf '%s' "$migrations" | tail -1)"
else
    pending=$(printf '%s\n' "$migrations" | grep -c 'Pending' || true)
    if [ "${pending:-0}" -eq 0 ]; then
        ok migrations "nenhuma pendente"
    else
        bad migrations "${pending} pendente(s)"
    fi
fi

if [ "$fail" -ne 0 ]; then
    echo "Smoke falhou: ver linhas FAIL acima." >&2
    exit 1
fi

echo "Smoke ok: ${BASE} serve ${SHA:0:12}."
