#!/usr/bin/env bash
# Tests run with the packages this one is installed with, not with the ones they replace
set -euo pipefail

composer require --no-update --no-interaction \
    "se7enxweb/exponential-platform-dxp-core:${CORE_VERSION:-dev-services-on-mongodb}" \
    "se7enxweb/doctrine-schema:${DOCTRINE_SCHEMA_VERSION:-6.x-dev}" \
    "se7enxweb/doctrine-migrations:${DOCTRINE_MIGRATIONS_VERSION:-6.x-dev}"
composer require --dev --no-update --no-interaction \
    "se7enxweb/test-core:${TEST_CORE_VERSION:-6.0.x-dev}"
