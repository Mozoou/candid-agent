#!/bin/sh
set -e

# Only the web container installs dependencies (dev) and migrates the database.
if [ "$1" = "frankenphp" ]; then
	if [ "$APP_ENV" != "prod" ] && [ ! -f vendor/autoload_runtime.php ]; then
		composer install --no-interaction --prefer-dist
	fi
	php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration
fi

exec "$@"
