#!/bin/sh
set -eu
cd "$(dirname "$0")"
umask 077
mkdir -p backups
file="backups/barhat-$(date +%Y%m%d-%H%M%S)-$$.sql"
trap 'rm -f "$file.part"' EXIT
sudo docker compose exec -T mysql sh -ec 'MYSQL_PWD="$MYSQL_PASSWORD" exec mysqldump --no-tablespaces --single-transaction --skip-lock-tables --set-gtid-purged=OFF --ignore-table=barhat.sessions --ignore-table=barhat.cache --ignore-table=barhat.cache_locks -uhotel barhat' > "$file.part"
grep -q 'CREATE TABLE `users`' "$file.part"
mv "$file.part" "$file"
echo "Резервная копия сохранена в $file"
