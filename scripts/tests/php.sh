#!/usr/bin/env bash
# Runs the PHP unit tests in tests/php. Uses local php if present, else a
# php:8.3-cli container (php-cli is not installed on gen8).
# Run: bash scripts/tests/php.sh
set -euo pipefail
root="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"

if command -v php >/dev/null 2>&1; then
    run() { php "$@"; }
else
    engine="$(command -v podman || command -v docker)" || { echo "need php, podman or docker" >&2; exit 2; }
    run() { "$engine" run --rm -v "$root:/app:ro,Z" -w /app docker.io/library/php:8.3-cli php "$@"; }
fi

status=0
for t in "$root"/tests/php/*.test.php; do
    echo "== ${t#"$root"/}"
    run "${t#"$root"/}" || status=1
done
exit $status
