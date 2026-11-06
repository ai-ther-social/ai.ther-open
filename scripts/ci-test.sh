#!/usr/bin/env bash
#
# ci-test.sh — roda uma suíte de testes no Actions com um teto de tempo e sem
# deixar o passo pendurado.
#
# Dois problemas motivaram este script:
#
# 1. Teto. O Actions mata o job no limite de 6 h, mas antes disso a run inteira
#    fica presa: um teste que trava não "falha", ele nunca termina. Aqui a
#    suíte é abortada no prazo combinado, com um `::error::` legível.
#
# 2. Pipe preso. O passo do Actions captura a saída por um pipe. Os testes de
#    browser deixam um `playwright run-server` (node) vivo depois do PHP sair;
#    esse processo herda o pipe e o runner nunca vê o EOF — o passo "roda" para
#    sempre mesmo com a suíte já terminada. Escrever num arquivo e imprimir no
#    fim desarma isso: o pipe do passo só recebe o `cat`.
#
# Uso:
#   scripts/ci-test.sh <segundos> <comando> [args...]
#
# Exit: o do comando; 124 quando o prazo estoura (mesma convenção do `timeout`).

set -uo pipefail

limit="${1:?uso: ci-test.sh <segundos> <comando> [args...]}"
shift

out="$(mktemp)"
trap 'rm -f "$out"' EXIT

# SIGINT primeiro para o PHPUnit conseguir imprimir o resumo do que já rodou;
# SIGKILL só se ele ignorar o pedido por mais de um minuto.
timeout --signal=INT --kill-after=60 "${limit}" "$@" >"$out" 2>&1
status=$?

cat "$out"

if [ "$status" -eq 124 ] || [ "$status" -eq 137 ]; then
    echo "::error::A suíte passou de ${limit}s e foi abortada (exit ${status}). Rode o mesmo comando localmente com scripts/ci-local.sh."
fi

exit "$status"
