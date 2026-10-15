set -e
cd /work
if [ ! -f api/artisan ]; then
  composer create-project "laravel/laravel:^12.0" api --no-interaction
  (cd api && php artisan install:api --no-interaction || true)
fi
cp -R overlay/. api/
cd api
grep -q '^APP_KEY=base64' .env || php artisan key:generate --force
php artisan migrate:fresh --seed --force
php artisan storage:link || true
exec php artisan serve --host=0.0.0.0 --port=8000
