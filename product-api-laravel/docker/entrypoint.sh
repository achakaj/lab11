#!/bin/sh
# Demarrage du conteneur PHP-FPM : attend MySQL, migre, puis lance FPM
set -e

if [ -z "$APP_KEY" ]; then
  echo "APP_KEY manquante (variable d'environnement)" >&2
  exit 1
fi

# attente de la base (max 60 s)
i=0
# le code PHP est volontairement entre apostrophes (pas d expansion shell)
# shellcheck disable=SC2016
until php -r '
  try {
    new PDO(
      sprintf("mysql:host=%s;port=%s;dbname=%s", getenv("DB_HOST"), getenv("DB_PORT") ?: 3306, getenv("DB_DATABASE")),
      getenv("DB_USERNAME"), getenv("DB_PASSWORD"));
    exit(0);
  } catch (Throwable $e) { exit(1); }'; do
  i=$((i + 1))
  if [ "$i" -ge 30 ]; then
    echo "Base de donnees injoignable" >&2
    exit 1
  fi
  echo "Attente de MySQL ($i/30)..."
  sleep 2
done

php artisan migrate --force
# seeder idempotent (ne fait rien si la table contient deja des produits)
php artisan db:seed --force
# caches de config et de routes (il n'existe pas de commande env:cache)
php artisan config:cache
php artisan route:cache

exec "$@"
