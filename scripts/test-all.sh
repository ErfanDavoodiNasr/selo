#!/usr/bin/env bash
# Unified test runner (expanded across QA phases).
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"

export PATH="/opt/homebrew/opt/php@8.2/bin:${PATH:-}"

echo "==> PHP $(php -r 'echo PHP_VERSION;')"
if [[ "$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')" != "8.2" ]]; then
  echo "ERROR: SELO tests require PHP 8.2.x" >&2
  exit 1
fi

echo "==> PHPUnit"
./vendor/bin/phpunit

echo "==> PHPStan"
./vendor/bin/phpstan analyse --configuration=phpstan.neon --memory-limit=512M

echo "==> ESLint"
npm run lint

echo "==> Vitest"
npm run test:unit

echo "==> Production build"
npm run build

echo "==> Audits (informational exit captured)"
set +e
composer audit
COMPOSER_AUDIT_EC=$?
npm audit
NPM_AUDIT_EC=$?
set -e

echo "Done. composer audit exit=${COMPOSER_AUDIT_EC} npm audit exit=${NPM_AUDIT_EC}"
echo "Playwright E2E: not gated here until Phase 4 (npx playwright test)."
