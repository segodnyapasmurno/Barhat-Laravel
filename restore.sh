#!/bin/sh
set -eu
cd "$(dirname "$0")"
file=${1:?Укажите путь к резервной копии}
test -s "$file" && grep -q 'CREATE TABLE `users`' "$file" || exit 1
echo 'Текущая база будет заменена. Для продолжения введите ВОССТАНОВИТЬ'
read -r answer
test "$answer" = ВОССТАНОВИТЬ || exit 1
sudo docker compose up -d --wait mysql
sudo docker compose stop hotel
sh backup.sh
if ! grep -q 'CREATE TABLE `booking_extras`' "$file"; then
    sudo docker compose exec -T mysql sh -ec 'MYSQL_PWD="$MYSQL_PASSWORD" exec mysql -uhotel barhat -e "DROP TABLE IF EXISTS reviews,callbacks,booking_extras,extras;"'
fi
sudo docker compose exec -T mysql sh -ec 'MYSQL_PWD="$MYSQL_PASSWORD" exec mysql -uhotel barhat' < "$file"
sudo docker compose exec -T mysql sh -ec 'MYSQL_PWD="$MYSQL_PASSWORD" exec mysql -uhotel barhat -e "DELETE FROM sessions; DELETE FROM cache; DELETE FROM cache_locks;"'
sudo docker compose up -d --wait hotel
