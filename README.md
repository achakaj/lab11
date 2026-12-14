# Lab 11 : documentation, tests et conteneurisation de trois API REST

Ce depot regroupe trois versions de la meme API de gestion de produits, une en Spring Boot, une en Express et une en Laravel. Pour chacune j'ai ecrit la documentation OpenAPI (Swagger UI), des tests unitaires, une collection Postman executee avec Newman, un Dockerfile commente, puis un `docker-compose.yml` qui lance les trois API avec MySQL.

Le lab demandait de partir des API des labs precedents. J'ai prefere les reconstruire en version minimale ici pour que le depot soit autonome et que les trois respectent exactement le meme contrat.

## Structure

```
lab11/
  product-api-spring/     Spring Boot 3.5, Java 21, Maven wrapper, Springdoc
  product-api-express/    Express 5, Node 22, CommonJS, mysql2, swagger-ui-express
  product-api-laravel/    Laravel 12, PHP 8.3, l5-swagger
  postman/                collections et environnements (dev, docker)
  scripts/run-newman.js   lanceur Newman (injecte la cle API, choisit l'environnement)
  docker/mysql/init/      scripts d'initialisation MySQL (bases et utilisateurs)
  docs/                   copies des trois specs OpenAPI + deployment-metrics.md
  reports/examples/       un exemple de rapport Newman HTML
  docker-compose.yml
  .github/workflows/ci.yml
```

Chaque sous-projet est autonome : il a son Dockerfile, son `.dockerignore`, son `.env.example`, ses tests, un `GET /health` et son propre README. Les labs 13 et 14 pourront donc copier un dossier tel quel.

## Prerequis (etape 1)

Versions verifiees sur ma machine :

| Outil | Commande | Version |
|---|---|---|
| JDK | `java -version` | Temurin 21.0.13 |
| Maven | `./mvnw -v` (wrapper, pas de Maven installe) | 3.10.3 telecharge par le wrapper |
| Node / npm | `node -v`, `npm -v` | 22.15.1 / 10.9.2 |
| PHP | `php -v` | 8.4.28 en local (8.3 dans l'image Docker) |
| Composer | `composer --version` | 2.11.3 |
| MySQL | conteneur `mysql:8.0` en dev, `mysql:8.4` dans le compose | |
| Docker | `docker --version`, `docker compose version` | 29.2.0, Compose v2 (5.0.2) |
| Newman | `newman --version` | 6.2.3 (aussi installe en devDependency a la racine) |

Postman desktop n'est pas necessaire : les collections sont lancees avec Newman.

## Contrat commun des trois API

Ressource `Product` : `{ "id": integer, "name": string, "price": number }` (prix a 2 decimales).

| Methode | Chemin | Succes | Erreurs |
|---|---|---|---|
| GET | `/health` | 200 `{"status":"UP"}` (public) | |
| GET | `/api/products` | 200, tableau JSON simple (pas d'enveloppe, pas de pagination) | 401 |
| GET | `/api/products/{id}` | 200 | 401, 404 |
| POST | `/api/products` | 201 | 400, 401 |
| PUT | `/api/products/{id}` | 200 | 400, 401, 404 |
| PATCH | `/api/products/{id}/price` (exercice 1) | 200 | 400, 401, 404 |
| DELETE | `/api/products/{id}` | 204 | 401, 404 |

- Validation : `name` obligatoire et non vide, `price` obligatoire, numerique et >= 0. J'ai choisi **400 partout** (Laravel renvoie 422 par defaut, j'ai change le gestionnaire d'exceptions).
- Format d'erreur identique : `{"status":400,"message":"Validation failed","errors":{"name":"...","price":"..."}}`, `{"status":404,"message":"Product 99 not found"}`, `{"status":401,"message":"Missing or invalid API key"}`.
- Chaque API insere 3 produits au demarrage si la table est vide, pour que la liste ne soit jamais vide.
- Toutes les routes `/api/**` demandent `Authorization: Bearer <API_KEY>` (exercice 2). `/health`, Swagger UI et les specs restent publics.

## Ports et environnements

| | Spring | Express | Laravel | MySQL |
|---|---|---|---|---|
| dev (lancement local, sans Docker) | 8080 | 3000 | 8000 | conteneur `lab11-mysql-dev` sur 3312 |
| docker (valeurs du lab) | 8081 | 8082 | 8083 (nginx) | non publie |
| docker sur ma machine | 18081 | 18082 | 18083 | non publie |

Sur mon poste, les ports 8081, 8082 et 8083 sont deja occupes par d'autres projets. Plutot que de changer les valeurs du lab, j'ai rendu les ports configurables dans `docker-compose.yml` :

```yaml
ports:
  - "${SPRING_HOST_PORT:-8081}:8080"
```

Les valeurs par defaut (et celles de `.env.example` et de l'environnement Postman `docker`) restent 8081, 8082 et 8083. Dans mon `.env` local (non versionne) j'ai mis `SPRING_HOST_PORT=18081`, `EXPRESS_HOST_PORT=18082`, `LARAVEL_HOST_PORT=18083`. Pour Newman, `scripts/run-newman.js` lit ces variables et ecrit une copie locale `postman/docker-local.postman_environment.json` avec les bons ports ; ce fichier est dans `.gitignore`, seul l'environnement `docker` du lab est versionne.

MySQL n'est publie sur aucun port de l'hote dans le compose (pas de conflit avec un MySQL local) : on y accede avec `docker compose exec mysql ...`.

## Installation et lancement en local (sans Docker)

### 1. MySQL de dev

```bash
docker run -d --name lab11-mysql-dev -e MYSQL_ROOT_PASSWORD=<mot-de-passe> -p 3312:3306 mysql:8.0
docker exec lab11-mysql-dev mysql -uroot -p<mot-de-passe> \
  -e "CREATE DATABASE products_spring; CREATE DATABASE products_express; CREATE DATABASE products_laravel;"
```

### 2. Fichiers d'environnement

```bash
cp .env.example .env                                  # racine : compose + cle API pour Newman
cp product-api-express/.env.example product-api-express/.env
cp product-api-laravel/.env.example product-api-laravel/.env
```

Puis remplacer les `change-me`. La meme valeur de `API_KEY` doit etre utilisee partout (les trois API et Newman). Aucun vrai secret n'est versionne : seuls les `.env.example` avec des valeurs `change-me` sont dans Git.

### 3. Lancer les trois API

```bash
# Spring (profil dev par defaut, variables lues dans l'environnement)
cd product-api-spring
DB_PASSWORD=<mdp> API_KEY=<cle> ./mvnw spring-boot:run

# Express
cd product-api-express && npm install && npm start

# Laravel (migrations et seeders)
cd product-api-laravel
composer install
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve --port=8000
```

Verification rapide (sortie reelle) :

```bash
$ curl -s http://localhost:8080/health
{"status":"UP"}
$ curl -s -H "Accept: application/json" -H "Authorization: Bearer $API_KEY" http://localhost:8080/api/products
[{"id":1,"name":"Souris sans fil","price":24.90},{"id":2,"name":"Ecran 27 pouces","price":229.00},{"id":3,"name":"Casque audio","price":59.99}]
$ curl -s -w " %{http_code}\n" http://localhost:8080/api/products
{"status":401,"message":"Missing or invalid API key"} 401
$ curl -s -w " %{http_code}\n" -X POST http://localhost:8080/api/products -H "Accept: application/json" \
    -H "Content-Type: application/json" -H "Authorization: Bearer $API_KEY" -d '{"name":"","price":-2}'
{"status":400,"message":"Validation failed","errors":{"price":"price must be >= 0","name":"name is required"}} 400
$ curl -s -w " %{http_code}\n" -H "Authorization: Bearer $API_KEY" http://localhost:8000/api/products/9999
{"status":404,"message":"Product 9999 not found"} 404
```

Remarque : sous Git Bash, curl peut abimer les caracteres accentues dans `-d`. J'utilise `é` dans le JSON (`{"name":"Clavier mécanique","price":79.99}`) ou `--data-binary @fichier.json`.

## Documentation OpenAPI (etapes 3 a 11)

| API | Swagger UI | Spec servie | Fichier livre |
|---|---|---|---|
| Spring | `/swagger-ui.html` (redirige vers `/swagger-ui/index.html`) | `/v3/api-docs`, `/v3/api-docs.yaml` | `product-api-spring/openapi.yaml` (+ copie `spring-openapi.yaml`) |
| Express | `/api-docs` | `/api-docs.json` | `product-api-express/openapi.yaml` (source unique) |
| Laravel | `/docs` | `/docs-spec` | `product-api-laravel/openapi.yaml` (+ copie `laravel-openapi.yaml`) |

Les trois specs sont aussi copiees dans `docs/` (`spring-openapi.yaml`, `express-openapi.yaml`, `laravel-openapi.yaml`).

- **Spring** : Springdoc 2.10.2 (la 2.5.0 du lab vise Boot 3.2 ; la 2.10.x est compilee contre Boot 3.5.16, la version que j'utilise). `OpenApiConfig` definit le titre "Product API - Spring Boot", la version "1.0", la description, les serveurs dev et docker et le schema `bearerAuth` (`@SecurityScheme`). Chaque methode du controleur a `@Operation`, `@ApiResponses` (200/201/204/400/404 et 401), `@Parameter`, et les DTO ont des `@Schema` avec exemples. Export : `curl http://localhost:8080/v3/api-docs.yaml > product-api-spring/openapi.yaml`.
- **Express** : une seule source de verite, `openapi.yaml` ecrit a la main, charge avec `js-yaml` et servi par `swagger-ui-express` sur `/api-docs` (pas de swagger-jsdoc, donc pas de deuxieme montage). `info.version` est la chaine `"1.0"`. Tous les endpoints sont documentes avec `requestBody`, les reponses 400/401/404 et les schemas `Product`, `ProductInput`, `PriceInput`, `Error`.
- **Laravel** : `darkaonline/l5-swagger` 12 (swagger-php 7). Les metadonnees `OA\Info`, `OA\Server`, `OA\SecurityScheme`, les schemas `Product`, `ProductInput`, `PriceInput`, `Error` et une operation par methode (`OA\Get`, `OA\Post`, `OA\Put`, `OA\Patch`, `OA\Delete`) sont ecrits en attributs PHP 8 (`#[OA\Get(...)]`) : swagger-php 7 ne lit plus les docblocks `@OA\...` sans le paquet `doctrine/annotations`, qui est abandonne. Generation : `php artisan l5-swagger:generate`. Export YAML : `composer openapi:export`. J'ai configure `config/l5-swagger.php` pour avoir l'UI sur `/docs` comme dans le texte du lab (le defaut du paquet est `/api/documentation`) ; le JSON genere reste dans `storage/api-docs/api-docs.json` (le lab parlait de `public/docs`).

J'ai valide les trois fichiers avec Redocly CLI (`npx @redocly/cli lint <fichier> --extends=minimal`) : les trois sont valides, il ne reste que des avertissements "serveur localhost" (normal pour un lab) et, cote Spring, `/health` sans `security` (c'est voulu, la route est publique).

J'ai verifie que chaque page Swagger UI se charge (HTTP 200, ressources CSS/JS comprises) et que la spec referencee est servie, en local et dans Docker. Je n'ai pas fait de captures d'ecran ; pour "Try it out" il faut cliquer sur "Authorize" et saisir la cle API.

## Postman et Newman (etapes 12 a 14)

Fichiers dans `postman/` :

- `Product_API_Spring.postman_collection.json` ("Product API - Spring"), `Product_API_Express...` ("Product API - Express"), `Product_API_Laravel...` ("Product API - Laravel"), format Collection v2.1, ecrites a la main.
- `dev.postman_environment.json` (8080, 3000, 8000) et `docker.postman_environment.json` (8081, 8082, 8083), avec les variables `spring_url`, `express_url`, `laravel_url` et `API_KEY` (valeur `change-me`, la vraie cle est injectee au lancement). Chaque collection definit `baseUrl` a partir de la bonne variable (`{{spring_url}}` par exemple).

Ordre des requetes (12 requetes, 25 assertions par collection) : Health (200, status UP), liste sans cle (401), liste avec mauvaise cle (401), Create Product `{"name":"Clavier mécanique","price":79.99}` (201, id sauvegarde dans la variable de collection `productId`), liste (200, tableau non vide), GET par id (200), PUT (200), PATCH price (200), POST invalide (400 avec message et erreurs par champ), PATCH invalide (400), DELETE (204), GET de l'id supprime (404). La creation est au debut et la suppression a la fin, et les donnees de depart restent, donc le test "Array not empty" passe toujours.

Newman 6 n'embarque plus le reporter HTML : j'utilise `newman-reporter-htmlextra`. Pour ne jamais ecrire la cle dans un fichier versionne, je passe par `scripts/run-newman.js` (API Newman en Node) qui lit `API_KEY` dans l'environnement ou le `.env` racine, la passe avec `envVar`, et masque la cle et l'en-tete Authorization dans le rapport HTML.

```bash
npm install                    # a la racine : newman + newman-reporter-htmlextra
npm run test:api:all           # les trois collections sur l'environnement dev
npm run test:api:docker        # les trois collections sur docker (ou docker-local)
npm run test:api:spring        # une seule collection
cd product-api-express && npm run test:api
```

Equivalent en ligne de commande pure :

```bash
newman run postman/Product_API_Express.postman_collection.json -e postman/dev.postman_environment.json \
  --env-var "API_KEY=$API_KEY" --reporters cli,htmlextra --reporter-htmlextra-export reports/express-dev-report.html
```

Resultats obtenus : 3 x 25 assertions, 0 echec, sur l'environnement dev et sur l'environnement docker (deux fois, apres un demarrage a froid et apres un redemarrage). Les rapports sont ecrits dans `reports/` (ignores par Git) ; j'ai versionne un exemple : `reports/examples/express-docker-report.html`.

## Tests unitaires (etape 15)

| API | Commande | Outils | Base utilisee | Resultat |
|---|---|---|---|---|
| Spring | `./mvnw test` | `@SpringBootTest` + `@AutoConfigureMockMvc` | H2 en memoire (profil `test`) | 8 tests, 0 echec |
| Express | `npm test` | Mocha + Supertest, `app.js` importe sans `listen()` | depot en memoire injecte dans `createApp()` | 10 tests, 0 echec |
| Laravel | `php artisan test` | PHPUnit, `RefreshDatabase` | SQLite en memoire (`phpunit.xml`) | 8 tests, 42 assertions, 0 echec |

Aucun test ne suppose que des donnees existent deja : chaque test cree ses produits (`@BeforeEach` en Spring, `beforeEach` en Mocha, seeder appele dans `setUp()` en Laravel). Les cas couverts : liste en tableau simple, creation 201, validation 400, 404 JSON, PUT et PATCH price, DELETE 204 puis 404, 401 sans cle ou avec une mauvaise cle, `/health` public. Le test Laravel `assertJsonStructure(['*' => ['id','name','price']])` fonctionne parce que la reponse est un tableau simple (pas de `data`).

## Docker (etapes 16 a 20)

### Dockerfiles

- **Spring** (`product-api-spring/Dockerfile`) : build multi-stage. Etage `build` sur `eclipse-temurin:21-jdk-alpine` avec le wrapper (`sed` pour retirer d'eventuels CRLF et `chmod +x mvnw`), `./mvnw package -DskipTests` avec un cache BuildKit pour `~/.m2`, copie de `target/*.jar` (le nom exact du jar n'est plus code en dur, et la version du pom est de toute facon `1.0`), puis extraction en couches (`-Djarmode=tools extract --layers`). Etage final `eclipse-temurin:21-jre-alpine`, utilisateur `app` non root, `EXPOSE 8080`, `HEALTHCHECK` avec `wget` sur `/health`. Une cible optionnelle `jlink` construit un JRE reduit pour comparer les tailles.
- **Express** (`product-api-express/Dockerfile`) : `node:22-alpine`, `npm ci --omit=dev`, pas de `npm run build` (il n'y a pas d'etape de build), `USER node`, `EXPOSE 3000`, `HEALTHCHECK` avec `wget`, `CMD ["node", "server.js"]`.
- **Laravel** (`product-api-laravel/Dockerfile`) : un seul fichier avec deux cibles. Etage `vendor` : `composer.json` et `composer.lock` d'abord, `composer install --no-dev --no-scripts --no-autoloader`, puis `COPY . .`, puis `composer dump-autoload --optimize`, `package:discover` et `l5-swagger:generate`. Cible `app` (PHP-FPM, `php:8.3-fpm-alpine` avec `pdo_mysql` et opcache), utilisateur `www-data`, droits sur `storage` et `bootstrap/cache`, entrypoint qui attend MySQL, lance `php artisan migrate --force`, le seeder, `config:cache` et `route:cache`, puis `php-fpm`. Cible `nginx` (`nginx:1.29-alpine`) qui copie `public/` et utilise `docker/nginx/default.conf.template` avec `fastcgi_pass ${PHP_FPM_HOST}:9000`. `APP_KEY` vient de l'environnement.

Les trois `.dockerignore` excluent `.env`, `.git`, `node_modules`/`vendor`/`target`, les tests et les rapports. Les Dockerfiles passent hadolint (il ne reste que l'info DL3066 sur les noms d'utilisateur non numeriques).

### docker-compose.yml

Services : `mysql`, `spring-api`, `express-api`, `laravel-fpm`, `laravel-api` (nginx, c'est lui qui est expose). Points importants :

- pas de cle `version:` (obsolete) ;
- trois bases `products_spring`, `products_express`, `products_laravel` creees par `docker/mysql/init/01-databases.sql`, et un utilisateur MySQL dedie par API cree par `02-users.sh` (un `.sql` ne peut pas lire les variables d'environnement, d'ou le script shell) ;
- tous les mots de passe, `API_KEY` et `LARAVEL_APP_KEY` viennent du `.env` (syntaxe `${VAR:?message}` pour echouer clairement si une variable manque) ;
- MySQL n'est pas publie sur l'hote ;
- healthcheck MySQL : `mysql -h 127.0.0.1 -uroot -p$$MYSQL_ROOT_PASSWORD -e 'SELECT 1'`. Pendant l'initialisation, MySQL n'ecoute pas en TCP, donc le service ne peut pas etre declare healthy trop tot (contrairement a `mysqladmin ping` sans identifiants) ;
- healthchecks sur les trois API et `depends_on: condition: service_healthy` ;
- Spring : `SPRING_JPA_HIBERNATE_DDL_AUTO=update` et URL JDBC avec `useSSL=false&allowPublicKeyRetrieval=true` ;
- volume nomme `mysql-data`, reseau `products-net`, `restart: unless-stopped`, commentaires sur chaque service.

### Lancer et diagnostiquer (etape 20)

```bash
cp .env.example .env        # puis remplacer les change-me (et les ports si besoin)
docker compose up -d --build
docker compose ps
docker compose logs spring-api
docker compose exec mysql sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" -e "SHOW DATABASES;"'
npm run test:api:docker
docker compose down          # ajouter -v pour repartir d'une base vide
```

Sorties obtenues sur ma machine :

```
$ docker compose ps --format "table {{.Service}}\t{{.Status}}\t{{.Ports}}"
SERVICE       STATUS                        PORTS
express-api   Up About a minute (healthy)   0.0.0.0:18082->3000/tcp, [::]:18082->3000/tcp
laravel-api   Up 50 seconds (healthy)       0.0.0.0:18083->80/tcp, [::]:18083->80/tcp
laravel-fpm   Up About a minute (healthy)   9000/tcp
mysql         Up 2 minutes (healthy)        3306/tcp, 33060/tcp
spring-api    Up About a minute (healthy)   0.0.0.0:18081->8080/tcp, [::]:18081->8080/tcp

$ docker compose exec mysql sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" -e "SHOW DATABASES;"'
Database
information_schema
mysql
performance_schema
products_express
products_laravel
products_spring
sys

$ docker compose logs laravel-fpm   (extrait)
laravel-fpm-1  |    INFO  Routes cached successfully.
laravel-fpm-1  | [14-Dec-2026 00:01:46] NOTICE: fpm is running, pid 1
laravel-fpm-1  | [14-Dec-2026 00:01:46] NOTICE: ready to handle connections
laravel-fpm-1  | 172.23.0.6 -  14/Dec/2026:00:01:56 +0000 "GET /index.php" 200

$ docker compose logs spring-api | grep Started
spring-api-1  | 2026-12-14T00:02:37.832Z  INFO 1 --- [product-api-spring] [           main] c.e.product.ProductApiSpringApplication  : Started ProductApiSpringApplication in 52.593 seconds (process running for 60.151)
```

Apres les tests Newman, chaque base contient toujours ses 3 produits de depart (le produit cree par la collection est supprime a la fin). La structure des tables confirme qu'une base commune aurait pose probleme : Hibernate cree `id bigint`, mysql2 `id int`, Eloquent `id bigint unsigned` avec `created_at` et `updated_at`.

Les conteneurs tournent bien en non root : `id` renvoie `app` (Spring), `node` (Express) et `www-data` (Laravel). `GET /.env` sur nginx renvoie 403.

Les tailles d'image, les temps de demarrage et la memoire sont dans [docs/deployment-metrics.md](docs/deployment-metrics.md). En resume : Spring 280,6 MB (134,1 MB avec jlink), Express 205,8 MB, Laravel PHP-FPM 147,1 MB (215,7 MB avant optimisation), nginx 66,6 MB ; Spring met environ 60 s a demarrer et consomme environ 275 a 310 MiB, Express environ 25 MiB.

## Exercices (etape 21)

1. **PATCH du prix** : `PATCH /api/products/{id}/price` avec `{"price": 19.99}` sur les trois API, documente dans les trois specs, et teste dans Postman (200, prix modifie, nom inchange ; 400 avec un prix invalide) et dans les tests unitaires.
2. **Cle API** : filtre `ApiKeyFilter` (Spring, `MessageDigest.isEqual`), middleware `apiKeyAuth` (Express, `crypto.timingSafeEqual`), middleware `ApiKeyMiddleware` (Laravel, `hash_equals`). La cle vient de la variable `API_KEY` et n'est jamais journalisee ; si elle n'est pas definie, toutes les routes `/api` repondent 401 (on refuse par defaut). Reponse 401 en JSON. Documente avec `securitySchemes.bearerAuth` et `security` sur les operations. Tests Postman 401 sans cle, 401 avec une mauvaise cle, 200 avec la cle.
3. **Image Laravel plus legere** : version "avant" dans `docker/Dockerfile.before` (215,7 MB), version optimisee dans `Dockerfile` cible `app` (147,1 MB, -31,8 % ; 72,0 MB contre 40,5 MB compresse). Le detail et les limites sont dans `docs/deployment-metrics.md`.

## Etat des 22 etapes

| Etape | Contenu | Etat |
|---|---|---|
| 1 | Prerequis | OK (versions verifiees, Docker disponible) |
| 2 | Projet Spring Boot | OK, corrige : injection par constructeur, DTO, `@RestControllerAdvice` ; Boot 3.5.16 (Initializr ne propose plus que la 4.x, pom ramene en 3.x) |
| 3-4 | Springdoc, OpenApiConfig, export | OK, version de springdoc adaptee (2.10.2) |
| 5-6 | Annotations Swagger sur le controleur et les DTO | OK |
| 7 | Projet Express | OK, `app.js` / `server.js` separes, table creee au demarrage |
| 8-9 | OpenAPI Express | Corrige : une seule source YAML, `version: "1.0"`, tous les endpoints |
| 10-11 | Projet Laravel + l5-swagger | OK, Laravel 12 au lieu de 11 (voir problemes), attributs PHP 8, UI sur `/docs` |
| 12 | Collections et environnements Postman | OK |
| 13 | Tests Postman | OK, ordre garanti (creation au debut, suppression a la fin) |
| 14 | Newman + rapports HTML | Corrige : htmlextra, script `test:api:all` |
| 15 | Tests unitaires | OK, 8 + 10 + 8 tests |
| 16 | Dockerfile Spring | Corrige : `target/*.jar`, non root, healthcheck wget, taille mesuree |
| 17 | Dockerfile Express | Corrige : pas de build, `node server.js`, `npm ci --omit=dev` |
| 18 | Dockerfile Laravel | Corrige : PHP-FPM + nginx en deux cibles, composer apres la copie des sources |
| 19 | docker-compose.yml | Corrige (les 9 points du lab) + ports configurables |
| 20 | Lancement et diagnostic | OK, tout healthy, Newman docker 75/75 |
| 21 | Exercices 1 a 3 + livrables | OK, `docs/deployment-metrics.md` avec des mesures reelles |
| 22 | README et suite | OK, workflow CI ajoute |

## Grille de notation (20 points)

| Critere | Points | Ou c'est fait |
|---|---|---|
| OpenAPI | 5 | `product-api-spring/openapi.yaml` (Springdoc, annotations dans `ProductController`, `dto/`, `OpenApiConfig`), `product-api-express/openapi.yaml` (servi par `app.js`), `product-api-laravel/openapi.yaml` (attributs dans `ProductController` et `app/OpenApi/`, config `config/l5-swagger.php`), copies dans `docs/`, Swagger UI sur les trois API, schema bearerAuth |
| Postman + Newman | 4 | `postman/` (3 collections, environnements dev et docker), `scripts/run-newman.js`, scripts npm `test:api:*`, exemple `reports/examples/express-docker-report.html`, 75/75 assertions en dev et en docker |
| Tests unitaires | 3 | `product-api-spring/src/test/...`, `product-api-express/test/products.test.js`, `product-api-laravel/tests/Feature/ProductApiTest.php` |
| Dockerfile | 4 | `product-api-spring/Dockerfile`, `product-api-express/Dockerfile`, `product-api-laravel/Dockerfile` (+ `docker/nginx/default.conf.template`, `docker/entrypoint.sh`, `docker/Dockerfile.before`), `.dockerignore` x3 |
| Compose | 2 | `docker-compose.yml`, `docker/mysql/init/`, `.env.example` |
| README | 2 | ce fichier, les README des sous-projets, `docs/deployment-metrics.md` |

## Problemes connus du lab et corrections

| # | Probleme dans l'enonce | Correction |
|---|---|---|
| 1 | YAML Express avec `info.version: 1.0` (nombre) | `version: "1.0"` en chaine, verifie par un test Mocha et par Redocly |
| 2 | Deux documentations montees sur `/api-docs` (swagger-jsdoc puis js-yaml) | Une seule source (`openapi.yaml` + js-yaml + swagger-ui-express), spec brute sur `/api-docs.json` |
| 3 | Newman 6 n'a plus de reporter html integre | `newman-reporter-htmlextra` installe et utilise |
| 4 | Dockerfile Laravel : nginx en dernier etage (PHP ne tourne jamais) et composer avant la copie des sources | Deux cibles `app` (PHP-FPM) et `nginx` ; `composer install --no-scripts --no-autoloader` puis `COPY . .` puis `dump-autoload` |
| 5 | nginx avec `proxy_pass` vers PHP-FPM | `fastcgi_pass ${PHP_FPM_HOST}:9000` avec les `fastcgi_param` |
| 6 | Dockerfile Express : `npm run build` inexistant et `src/index.js` | Ligne supprimee, `CMD ["node", "server.js"]` |
| 7 | Pas de curl dans les images alpine pour HEALTHCHECK | `wget` de busybox (Spring, Express, nginx), `php -r fsockopen` pour PHP-FPM |
| 8 | Nom du jar Spring code en dur | `cp target/*.jar app.jar` (et version du pom a 1.0) |
| 9 | "Image sous 100 MB" non verifie | Mesure : 280,6 MB (Temurin JRE), 134,1 MB avec jlink, 98,5 MB compresse avec jlink |
| 10 | Une seule base `products` pour trois ORM | Trois bases et trois utilisateurs MySQL |
| 11 | Mot de passe root "secret" en dur et cle `version` obsolete | Variables du `.env` (non versionne), `version` supprimee |
| 12 | Chemins l5-swagger differents du texte (UI `/docs`, fichier dans `public/docs`) | UI configuree sur `/docs`, JSON sur `/docs-spec`, fichier dans `storage/api-docs/` (defaut du paquet), documente |
| 13 | L'enveloppe `data` des Resources Laravel casse le contrat et `assertJsonStructure` | Le controleur renvoie directement les modeles (tableau simple) |
| 14 | Tests qui supposent des donnees existantes | Chaque test cree ses donnees ; seed au demarrage pour Postman |
| 15 | Liste des livrables avec un element mal forme ("<liCode source") | Livrables listes proprement dans ce README |

Problemes supplementaires rencontres pendant le lab :

| Probleme | Ce que j'ai fait |
|---|---|
| Spring Initializr ne propose plus Spring Boot 3.x | Projet genere avec Initializr (wrapper Maven compris), puis parent ramene a 3.5.16 |
| springdoc 2.5.0 vise Boot 3.2 | springdoc 2.10.2, compilee contre Boot 3.5.16 |
| Laravel 11 bloque par Composer (avis de securite non corriges, version en fin de vie) | Laravel 12 ; PHP 8.3 dans l'image car le lock contient des paquets de dev qui demandent PHP 8.3 |
| swagger-php 7 ne lit plus les docblocks `@OA` sans doctrine/annotations | Attributs PHP 8 `#[OA\...]` |
| swagger-php fusionne les attributs places sur une meme classe (un `OA\Parameter` recuperait les `OA\Schema` voisins) | Une classe par composant dans `app/OpenApi/` |
| Route l5-swagger "docs" et UI sur le meme chemin `/docs` | Spec JSON deplacee sur `/docs-spec` |
| mysql2 refuse l'authentification `caching_sha2_password` sans SSL (`PUBLIC_KEY_RETRIEVAL_NOT_ALLOWED`) | `allowPublicKeyRetrieval: true`, comme cote JDBC |
| `price` en `decimal:2` dans Eloquent sort en chaine JSON | cast `float` pour renvoyer un nombre |
| Ports 8081 a 8083 deja pris sur ma machine | Ports configurables par variables, 18081 a 18083 dans mon `.env` |
| `mysqladmin ping` renvoie 0 meme sans identifiants valides | Healthcheck avec une vraie requete `SELECT 1` en TCP |

## Checklist securite

- Aucun secret versionne : `.env` dans `.gitignore`, seulement des `.env.example` avec `change-me`.
- Cle API comparee en temps constant, jamais journalisee, absente des environnements Postman versionnes et masquee dans les rapports HTML.
- Refus par defaut si `API_KEY` n'est pas configuree.
- Un utilisateur MySQL par API avec des droits limites a sa base ; MySQL non publie sur l'hote.
- Conteneurs en utilisateur non root ; `APP_DEBUG=false` dans Docker ; nginx refuse les fichiers caches (`/.env` renvoie 403).

## Ce qui n'a pas ete fait ou pas pu etre verifie

- Pas de captures d'ecran de Swagger UI (non demandees) ; j'ai verifie le chargement des pages et des specs par HTTP, pas en cliquant sur "Try it out" dans un navigateur.
- Postman desktop n'a pas ete utilise : les collections sont ecrites au format v2.1 et executees avec Newman.
- Le workflow `.github/workflows/ci.yml` a ete valide avec actionlint mais n'a jamais tourne sur GitHub (rien n'est pousse).

## Suite (etape 22)

- **CI/CD (Lab 13)** : le fichier `.github/workflows/ci.yml` est pret. Il lance `./mvnw test`, `npm test` et `php artisan test`, construit les images avec `docker compose build`, demarre la stack avec un `.env` genere (`docker compose up -d --wait`), lance Newman sur l'environnement docker puis arrete tout. Il ne pousse aucune image ; l'etape suivante serait de publier les images sur un registre et de deployer.
- **Monitoring (Lab 14)** : Spring a deja l'actuator (`/actuator/health`) ; il faudra ajouter Micrometer Prometheus, `prom-client` pour Express et un exporteur pour Laravel, puis Prometheus et Grafana dans le compose. Les `/health` existants servent deja aux healthchecks.
- **Lab 12** : les trois API respectent le meme contrat et tournent dans les memes conditions, ce qui permet une comparaison de performances honnete (JMeter). Les premieres mesures de `deployment-metrics.md` montrent deja l'ecart de demarrage et de memoire entre la JVM et Node/PHP.
- Autres pistes : migrations Flyway pour Spring au lieu de `ddl-auto=update`, authentification JWT ou OAuth2 a la place de la cle API partagee, pagination de la liste.
