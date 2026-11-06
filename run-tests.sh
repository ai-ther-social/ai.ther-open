#!/usr/bin/env bash
# Runs the Pest suite for this worktree.
#
# Two local gaps this works around, neither of them related to the code under
# test: the `sockets` and `pdo_pgsql` extensions ship with PHP here but are
# not enabled in /etc/php/php.ini, and the project expects a database on
# 5432 where another project's container lives. The ai.ther test database is
# the `aither-test-pg` container on 55433.
set -euo pipefail

export PHP_INI_SCAN_DIR="/etc/php/conf.d:/tmp/opencode/php-conf"
export DB_CONNECTION="${DB_CONNECTION:-pgsql}"
export DB_HOST="${DB_HOST:-127.0.0.1}"
export DB_PORT="${DB_PORT:-55433}"
export DB_DATABASE="${DB_DATABASE:-trypost_test}"
export DB_USERNAME="${DB_USERNAME:-postgres}"
export DB_PASSWORD="${DB_PASSWORD:-password}"

cd "$(dirname "$0")"
exec php -d memory_limit=1G artisan test --compact "$@"
