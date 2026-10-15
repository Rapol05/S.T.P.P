set -e
cd /work
if [ ! -f api/artisan ]; then
  composer create-project "laravel/laravel:^12.0" api --no-interaction
  (cd api && php artisan install:api --no-interaction || true)
fi
cp -R overlay/. api/
cd api
 
# Fresh git clone: .env and vendor/ are not committed, so create/install them.
[ -f .env ] || cp .env.example .env
[ -d vendor ] || composer install --no-interaction
 
# `artisan serve` reads .env (not Docker env vars), so write the MySQL settings there.
sed -i '/^#\? \?DB_\(CONNECTION\|HOST\|PORT\|DATABASE\|USERNAME\|PASSWORD\)=/d' .env
cat >> .env <<'ENVEOF'
DB_CONNECTION=mysql
DB_HOST=db
DB_PORT=3306
DB_DATABASE=musicstream
DB_USERNAME=musicstream
DB_PASSWORD=secret
ENVEOF
 
grep -q '^APP_KEY=base64' .env || php artisan key:generate --force
php artisan config:clear
php artisan migrate:fresh --seed --force
php artisan storage:link --force || true
exec php artisan serve --host=0.0.0.0 --port=8000