#!/bin/sh
set -eu
cd "$(dirname "$0")"
sudo docker compose up -d --wait --wait-timeout 240 mysql
tables=$(sudo docker compose exec -T mysql sh -ec 'MYSQL_PWD="$MYSQL_PASSWORD" exec mysql -N -B -uhotel barhat -e "SHOW TABLES"')
if printf '%s\n' "$tables" | grep -qx users; then
    sh backup.sh
fi
if ! sudo docker compose up --build -d --wait --wait-timeout 240; then
    sudo docker compose logs --tail 40 hotel
    exit 1
fi
echo 'Сайт запущен. Откройте http://localhost:3001/'
if command -v xdg-open >/dev/null 2>&1; then
    xdg-open http://localhost:3001/ >/dev/null 2>&1 || true
fi
