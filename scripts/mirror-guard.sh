#!/usr/bin/env bash
#
# Guardrail do espelho AGPL (ai-ther-social/ai.ther-open).
#
# Roda sobre a árvore que será publicada e ABORTA (exit 1) se encontrar
# qualquer coisa sensível. É a última linha de defesa antes do push: o push
# só acontece se este script passar.
#
# Uso:
#   scripts/mirror-guard.sh [diretório]              # checagem completa (espelho)
#   scripts/mirror-guard.sh --patterns-only [dir]    # só padrões (repo privado)
#
# Regras:
#   1. caminhos proibidos (segredos, chaves, dumps, docs internas, CI, agentes)
#   2. padrões de segredo no conteúdo (Stripe, Resend, AWS, GitHub, Telegram,
#      chaves privadas PEM, JWT, credenciais em URL)
#   3. auto-teste: planta um segredo falso e confirma que o scanner o pega
#
# Exceções documentadas: arquivos de exemplo/teste que carregam valores não
# produtivos por natureza (chave de CI, texto de exemplo). Qualquer outro
# arquivo com o mesmo padrão continua bloqueando.
EXAMPLE_FILES_RE='^(\./)?(\.env\.(ci|testing|example)|docker/(Dockerfile|entrypoint\.sh)):'
ENV_VALUE_PATTERNS='APP_KEY=base64:|(PASSPORT_PRIVATE_KEY|PASSPORT_PUBLIC_KEY)='
set -uo pipefail

PATTERNS_ONLY=0
ROOT="."
for arg in "$@"; do
    case "$arg" in
        --patterns-only) PATTERNS_ONLY=1 ;;
        *) ROOT="$arg" ;;
    esac
done
cd "$ROOT" || exit 2

ALLOW_FILE=".mirror-guard-allow"
FAILED=0

note() { printf 'GUARD: %s\n' "$*"; }
fail() { printf 'GUARD: ✗ %s\n' "$*"; FAILED=1; }

# ---------------------------------------------------------------------------
# 1. Caminhos que nunca podem existir no espelho
# ---------------------------------------------------------------------------
# --patterns-only: roda num repo que legitimamente tem docs/ e configs de
# agente (o repo privado), então só a varredura de conteúdo importa.
if [ "$PATTERNS_ONLY" -eq 0 ]; then
    FORBIDDEN_PATHS=(
        '.agents' '.claude' '.codex' '.cursor' '.opencode'
        '.playwright-mcp' '.impeccable' 'docs'
        '.github'
        'AGENTS.md' 'CLAUDE.md' 'GEMINI.md' '.mcp.json'
        '.env' '.env.local' '.env.production' '.env.staging'
        'node_modules' 'vendor'
        # Ferramenta de operação do Acer: cita o Coolify e caminhos desta
        # máquina, então o strip do mirror-open.yml tem de removê-la. Se a
        # linha do strip sumir, o guard acusa em vez de publicar.
        'scripts/ai-ther-uptime.sh'
        'routes/admin.php'
        'app/Http/Controllers/Admin'
        'app/Http/Requests/Admin'
        'resources/js/pages/admin'
        'app/Support/Billing/FounderOffer.php'
        'app/Models/FounderOfferClaim.php'
        'app/Http/Middleware/EnsureUserIsAiTherAdmin.php'
        'app/Http/Middleware/EnsureAdminMfaVerified.php'
        'app/Support/Security/Totp.php'
        'app/Support/Security/TotpGuard.php'
        'app/Support/Security/TotpQrCode.php'
        'app/Support/MarketingLocale.php'
        'app/Support/Seo/MarketingSeo.php'
        'app/Support/Billing/AnnualUpsell.php'
        'app/Support/Billing/UpdateAnnualDiscount.php'
        'app/Http/Controllers/FeedbackController.php'
        'app/Models/FeedbackMessage.php'
        'resources/js/components/marketing'
        'resources/js/pages/marketing'
        'tests/Unit/Security/TotpTest.php'
        'tests/Unit/Security/TotpQrCodeTest.php'
    )

    for path in "${FORBIDDEN_PATHS[@]}"; do
        [ -e "$path" ] && fail "caminho proibido presente: $path"
    done

    # Arquivos por extensão (segredos, chaves, bancos, dumps).
    while IFS= read -r file; do
        fail "arquivo sensível: $file"
    done < <(
        find . -type f \
            \( -name '*.pem' -o -name '*.key' -o -name '*.p12' -o -name '*.pfx' \
               -o -name 'id_rsa*' -o -name 'id_ed25519*' -o -name '*.kdbx' \
               -o -name '*.sqlite' -o -name '*.sqlite3' -o -name '*.sql' \
               -o -name '*.sql.gz' -o -name '*.dump' -o -name '*.bak' \) \
            -not -path './.git/*' -not -path './node_modules/*' -not -path './vendor/*' \
            2>/dev/null | sort
    )

    # storage/ precisa existir (o Laravel versiona só .gitignore), mas conteúdo
    # real (sessões, logs, uploads de cliente) nunca pode ir para o espelho.
    while IFS= read -r file; do
        [ -n "$file" ] && fail "conteúdo de storage: $file"
    done < <(find storage -type f -not -name '.gitignore' 2>/dev/null | head -5)
fi

# ---------------------------------------------------------------------------
# 2. Padrões de segredo no conteúdo
# ---------------------------------------------------------------------------
# Caminhos que podem conter valores de exemplo/fake por natureza.
SCAN_EXCLUDES=(
    ':!tests/**' ':!lang/**' ':!node_modules/**' ':!vendor/**'
    ':!package-lock.json' ':!composer.lock'
)

# O próprio guard carrega os literais que procura: ele fica fora de todos os
# padrões literais (segue sendo varrido pelos padrões de alta entropia).
SELF=':!scripts/mirror-guard.sh'
ENV_SCAN_EXCLUDES=(
    "${SCAN_EXCLUDES[@]}" "$SELF"
    ':!.env.ci' ':!.env.testing' ':!.env.example'
    ':!docker/Dockerfile' ':!docker/entrypoint.sh'
)
# .github/, docs/, as pastas de agente e o monitor do Acer não existem no
# espelho (são removidos no strip) e legitimamente citam operação, outros
# projetos e o remoto. Os padrões de segredo continuam varrendo o monitor
# normalmente.
INTERNAL_SCAN_EXCLUDES=(
    "${SCAN_EXCLUDES[@]}" "$SELF"
    ':!.github/**' ':!docs/**'
    ':!.agents/**' ':!.claude/**' ':!.codex/**' ':!.cursor/**' ':!.opencode/**'
    ':!scripts/ai-ther-uptime.sh'
)

PATTERNS=(
    'sk_live_[A-Za-z0-9]{10,}'                  # Stripe secret (live)
    'rk_live_[A-Za-z0-9]{10,}'                  # Stripe restricted (live)
    'sk_test_[A-Za-z0-9]{10,}'                  # Stripe secret (test)
    'whsec_[A-Za-z0-9]{10,}'                    # Stripe webhook secret
    're_[A-Za-z0-9]{16,}'                       # Resend API key
    'AKIA[0-9A-Z]{16}'                          # AWS access key id
    'gh[pousr]_[A-Za-z0-9]{30,}'                # GitHub tokens
    'github_pat_[A-Za-z0-9_]{30,}'              # GitHub fine-grained PAT
    '-----BEGIN [A-Z ]*PRIVATE KEY-----'        # chaves privadas (PEM)
    'xox[baprs]-[A-Za-z0-9-]{10,}'              # Slack
    '[0-9]{8,10}:AA[A-Za-z0-9_-]{30,}'          # Telegram bot token
    'eyJ[A-Za-z0-9_-]{20,}\.eyJ[A-Za-z0-9_-]{20,}'  # JWT
    '(postgres|postgresql|mysql|redis|mongodb)://[^[:space:]:]+:[^[:space:]@]+@'  # credencial em URL
)

# Padrões de valor literal de env: aparecem em arquivos de exemplo/CI por
# natureza, então esses arquivos saem do escopo SÓ para eles.
ENV_VALUE_PATTERNS=(
    'APP_KEY=base64:'
    '(PASSPORT_PRIVATE_KEY|PASSPORT_PUBLIC_KEY)='
)

# Referências internas: não são segredos, mas não têm por que ir para o
# espelho (dados de operação, outros projetos, caminhos desta máquina).
INTERNAL_PATTERNS=(
    'luotasss@'                                 # e-mail do owner
    'afroretratos'                              # outro projeto, não relacionado
    'wired\.rs'                                 # domínio do outro projeto
    '100\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}'         # faixa Tailscale
    'coolify\.'                                 # painel interno
    '/home/luis'                                # caminho desta máquina
    'secret-tool'                               # comandos do keyring
    'github\.com:ai-ther-social'                 # remoto do espelho
    'FounderOffer|founder_offer|founder_offer_claim|stripe_founder_coupon_id' # private launch pricing
    'ADMIN_DOMAIN|COOLIFY_URL|admin\.mfa'            # private admin surface
    'MarketingSeo|MarketingLocale|FeedbackMessage|marketing\.home|marketing\.pricing'
)

scan_pattern() {
    local pattern="$1"
    shift
    local hits
    hits=$(git grep -nIE "$pattern" -- "$@" 2>/dev/null | head -5)

    [ -z "$hits" ] && return 0

    if [ -f "$ALLOW_FILE" ] && grep -qF -- "$pattern" "$ALLOW_FILE" 2>/dev/null; then
        note "padrão liberado por $ALLOW_FILE: $pattern"
        return 0
    fi

    fail "padrão /$pattern/ encontrado:"
    printf '%s\n' "$hits" | sed 's/^/      /'
}

for pattern in "${PATTERNS[@]}"; do
    scan_pattern "$pattern" "${SCAN_EXCLUDES[@]}"
done

for pattern in "${ENV_VALUE_PATTERNS[@]}"; do
    scan_pattern "$pattern" "${ENV_SCAN_EXCLUDES[@]}"
done

if [ "$PATTERNS_ONLY" -eq 0 ]; then
    for pattern in "${INTERNAL_PATTERNS[@]}"; do
        scan_pattern "$pattern" "${INTERNAL_SCAN_EXCLUDES[@]}"
    done
fi

# ---------------------------------------------------------------------------
# 3. Auto-teste: o scanner precisa pegar um segredo plantado
# ---------------------------------------------------------------------------
SELF_TEST_FILE="guard-self-test.tmp"
printf 'stripe=%s\n' 'sk_live_'"$(printf 'A%.0s' {1..24})" > "$SELF_TEST_FILE"
git add -f "$SELF_TEST_FILE" >/dev/null 2>&1
if git grep -qIE 'sk_live_[A-Za-z0-9]{10,}' -- "$SELF_TEST_FILE" 2>/dev/null; then
    note 'auto-teste ok (segredo plantado é detectado)'
else
    fail 'auto-teste FALHOU: o scanner não detectou um segredo plantado'
fi
git rm -q --cached "$SELF_TEST_FILE" >/dev/null 2>&1
rm -f "$SELF_TEST_FILE"

# ---------------------------------------------------------------------------
echo
if [ "$FAILED" -ne 0 ]; then
    note 'RESULTADO: espelho BLOQUEADO — nada foi publicado.'
    exit 1
fi

note "RESULTADO: limpo — $(git ls-files | wc -l | tr -d ' ') arquivos prontos para publicar."
