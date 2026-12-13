# product-api-laravel

API produits en Laravel 12 (PHP 8.3), partie du Lab 11. Contrat commun avec les versions Spring et Express : voir le README a la racine du depot.

## Lancer en local

```bash
cp .env.example .env          # renseigner DB_PASSWORD et API_KEY
composer install
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve --port=8000
```

## Tests

```bash
php artisan test     # PHPUnit, RefreshDatabase sur SQLite en memoire (phpunit.xml)
```

## Documentation (l5-swagger)

- Swagger UI : http://localhost:8000/docs (configure dans `config/l5-swagger.php`, le defaut du paquet est /api/documentation)
- Spec JSON : http://localhost:8000/docs-spec, fichier genere dans `storage/api-docs/api-docs.json` (et `.yaml`)
- `composer openapi:export` regenere la doc et copie le YAML dans `openapi.yaml`

Les annotations sont ecrites en attributs PHP 8 (`#[OA\Get(...)]`) : swagger-php 7 ne lit plus les docblocks `@OA\...` sans le paquet doctrine/annotations.

## Docker

Un seul `Dockerfile` avec deux cibles :

```bash
docker build --target app   -t lab11/product-api-laravel:1.0 .        # PHP-FPM
docker build --target nginx -t lab11/product-api-laravel-nginx:1.0 .  # Nginx (fastcgi_pass)
docker build -f docker/Dockerfile.before -t lab11/product-api-laravel:before .  # version naive (exercice 3)
```

L'entrypoint attend MySQL, lance `php artisan migrate --force`, le seeder, `config:cache`, `route:cache`, puis `php-fpm`. `APP_KEY` vient de l'environnement. Nginx lit `PHP_FPM_HOST` (nom du service PHP-FPM).
