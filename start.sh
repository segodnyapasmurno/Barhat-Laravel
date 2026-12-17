#!/bin/sh
set -eu
cd /hotel
for f in routes/web.php app/Http/Controllers/*.php database/migrations/*hotel.php check.php; do php -l "$f"; done
php artisan migrate --force
php artisan view:clear
php check.php
exec php artisan serve --host=0.0.0.0 --port=8000 --no-reload
