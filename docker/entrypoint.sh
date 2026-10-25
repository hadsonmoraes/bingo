#!/bin/bash
set -e

# Permissões para desenvolvimento local (volume montado pertence ao usuário do host)
chmod -R a+rwX storage bootstrap/cache 2>/dev/null || true
mkdir -p storage/framework/{cache/data,sessions,testing,views} storage/logs bootstrap/cache

# Link público de storage (logotipos e imagens de prêmios)
[ -e public/storage ] || php artisan storage:link 2>/dev/null || true

exec "$@"
