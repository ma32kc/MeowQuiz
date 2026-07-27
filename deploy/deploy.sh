#!/usr/bin/env bash
set -euo pipefail

# Deploy КотоКвиз to SSH host "vpn" → /opt/kotokviz
HOST="${DEPLOY_HOST:-vpn}"
REMOTE_DIR="${DEPLOY_DIR:-/opt/kotokviz}"
ROOT="$(cd "$(dirname "$0")/.." && pwd)"

echo "==> Build frontend (production reverb host)"
cd "$ROOT"
# Env must be set inside the sail container: host exports don't reach it,
# and Vite would otherwise bake the dev key from local .env into the bundle.
./vendor/bin/sail exec -T -u sail laravel.test bash -c \
  "VITE_REVERB_APP_KEY=kotokvizkeypub VITE_REVERB_HOST=quiz.kalksmart.ru VITE_REVERB_PORT=443 VITE_REVERB_SCHEME=https npm run build"

echo "==> Ensure remote dir"
ssh "$HOST" "mkdir -p '$REMOTE_DIR'"

echo "==> Rsync code"
rsync -az --delete \
  --exclude '.git' \
  --exclude 'node_modules' \
  --exclude 'vendor' \
  --exclude '.env' \
  --exclude 'compose.yaml' \
  --exclude 'public/hot' \
  --exclude 'storage/logs/*' \
  --exclude 'storage/framework/cache/*' \
  --exclude 'storage/framework/sessions/*' \
  --exclude 'storage/framework/views/*' \
  --exclude 'database/database.sqlite' \
  --exclude 'docs/mockup/screens' \
  -e ssh \
  "$ROOT/" "$HOST:$REMOTE_DIR/"

echo "==> Production .env (keep existing APP_KEY if present)"
ssh "$HOST" bash -s <<'REMOTE'
set -euo pipefail
cd /opt/kotokviz
if [ ! -f .env ]; then
  cp deploy/.env.production .env
fi
# Refresh non-secret deploy settings without wiping APP_KEY / VK keys
python3 - <<'PY'
from pathlib import Path
env = Path('.env')
text = env.read_text()
pairs = {
  'APP_ENV': 'production',
  'APP_DEBUG': 'false',
  'APP_URL': 'https://quiz.kalksmart.ru',
  'DB_CONNECTION': 'sqlite',
  'BROADCAST_CONNECTION': 'reverb',
  'QUEUE_CONNECTION': 'sync',
  'CACHE_STORE': 'file',
  'SESSION_DRIVER': 'file',
  'SESSION_SECURE_COOKIE': 'true',
  'REVERB_APP_ID': 'kotokviz',
  'REVERB_APP_KEY': 'kotokvizkeypub',
  'REVERB_APP_SECRET': 'kotokvizsecretkey',
  'REVERB_HOST': '127.0.0.1',
  'REVERB_PORT': '9080',
  'REVERB_SCHEME': 'http',
  'REVERB_SERVER_HOST': '0.0.0.0',
  'REVERB_SERVER_PORT': '9080',
  'VITE_REVERB_APP_KEY': 'kotokvizkeypub',
  'VITE_REVERB_HOST': 'quiz.kalksmart.ru',
  'VITE_REVERB_PORT': '443',
  'VITE_REVERB_SCHEME': 'https',
  'VKONTAKTE_REDIRECT_URI': 'https://quiz.kalksmart.ru/auth/vkontakte/callback',
  'APP_HTTP_PORT': '8091',
}
# Optional: inject VK keys from env if provided
import os
if os.environ.get('VKONTAKTE_CLIENT_ID'):
  pairs['VKONTAKTE_CLIENT_ID'] = os.environ['VKONTAKTE_CLIENT_ID']
if os.environ.get('VKONTAKTE_CLIENT_SECRET'):
  pairs['VKONTAKTE_CLIENT_SECRET'] = os.environ['VKONTAKTE_CLIENT_SECRET']

lines = text.splitlines()
keys = set()
out = []
for line in lines:
  if not line or line.startswith('#') or '=' not in line:
    out.append(line); continue
  k = line.split('=',1)[0]
  keys.add(k)
  if k in pairs:
    out.append(f'{k}={pairs[k]}')
  else:
    out.append(line)
for k,v in pairs.items():
  if k not in keys:
    out.append(f'{k}={v}')
env.write_text('\n'.join(out) + '\n')
PY
REMOTE

echo "==> Docker build & up"
ssh "$HOST" bash -s <<'REMOTE'
set -euo pipefail
cd /opt/kotokviz
rm -f compose.yaml
COMPOSE="docker compose -f deploy/docker-compose.yml"
$COMPOSE build app
$COMPOSE up -d
# generate key if empty
if grep -q '^APP_KEY=$' .env || ! grep -q '^APP_KEY=base64:' .env; then
  $COMPOSE exec -T app php artisan key:generate --force
  $COMPOSE up -d --force-recreate
  sleep 3
fi
$COMPOSE exec -T app php artisan migrate --force --seed
$COMPOSE exec -T app php artisan storage:link --force || true
$COMPOSE exec -T app php artisan config:cache
$COMPOSE exec -T app php artisan route:cache
$COMPOSE exec -T app php artisan view:cache || true
# restart so php-fpm opcache picks up new config.php
$COMPOSE restart app
sleep 2
$COMPOSE ps
curl -s -o /dev/null -w "health:%{http_code}\n" http://127.0.0.1:8091/ || true
REMOTE

echo "==> Caddy route"
ssh "$HOST" bash -s <<'REMOTE'
set -euo pipefail
MARKER='# kotokviz'
if ! grep -q "$MARKER" /etc/caddy/Caddyfile; then
  cat >> /etc/caddy/Caddyfile <<'EOF'

# kotokviz
quiz.kalksmart.ru {
    encode zstd gzip
    reverse_proxy 127.0.0.1:8091
    log {
        output file /var/log/caddy/kotokviz.log
        format json
    }
}
EOF
  caddy validate --config /etc/caddy/Caddyfile
  systemctl reload caddy
  echo "Caddy updated"
else
  echo "Caddy already has kotokviz block"
fi
REMOTE

echo ""
echo "Deploy done."
echo "  Direct:  http://82.22.187.219:8091"
echo "  Domain:  https://quiz.kalksmart.ru  (нужна DNS A → 82.22.187.219)"
