# Metriques de deploiement (Lab 11)

Toutes les valeurs ci-dessous ont ete mesurees sur ma machine le 13 et 14 decembre 2026. Aucune n'est estimee.

## Contexte de mesure

- Windows 11, Docker Desktop (moteur 29.2.0, Compose v2), VM Docker : 8 CPU et 7,63 Gio de RAM.
- La machine n'etait pas au repos : une vingtaine d'autres conteneurs tournaient en meme temps (autres projets et autres labs). Les temps de demarrage sont donc plus longs que sur une machine dediee, mais ce sont les vrais chiffres.
- Ports hote utilises pour ces mesures : 18081, 18082, 18083 (voir README, 8081 a 8083 etant deja pris).

## 1. Taille des images

Docker 29 utilise le stockage d'images containerd : `docker image ls` affiche deux colonnes, `DISK USAGE` (image decompressee + couches compressees stockees) et `CONTENT SIZE` (taille compressee, c'est ce qui est telecharge lors d'un pull). Pour retrouver l'ancienne colonne `SIZE` (taille decompressee), j'ai additionne les couches de `docker history --human=false`.

Commandes :

```bash
docker image ls "lab11/*"
docker history --human=false --format '{{.Size}}' lab11/product-api-spring:1.0 | awk '{t+=$1} END {print t/1000000 " MB"}'
docker image inspect -f '{{.Size}}' lab11/product-api-spring:1.0
```

Sortie de `docker image ls "lab11/*"` (dernier build) :

```
IMAGE                                 ID             DISK USAGE   CONTENT SIZE
lab11/product-api-express:1.0         79f09d25c332        273MB         67.7MB
lab11/product-api-laravel-nginx:1.0   a446cc8989de       92.6MB           26MB
lab11/product-api-laravel:1.0         5c7b8cff6d0a        188MB         40.5MB
lab11/product-api-laravel:before      252e378af6c4        288MB           72MB
lab11/product-api-spring:1.0          a5622e0299cd        412MB          132MB
lab11/product-api-spring:1.0-jlink    82c437864b79        233MB         98.5MB
```

| Image | Base | Decompressee (somme des couches) | Compressee (CONTENT SIZE) |
|---|---|---|---|
| lab11/product-api-spring:1.0 | eclipse-temurin:21-jre-alpine | 280,6 MB | 131,7 MB |
| lab11/product-api-spring:1.0-jlink (variante) | alpine:3.22 + JRE jlink | 134,1 MB | 98,5 MB |
| lab11/product-api-express:1.0 | node:22-alpine | 205,8 MB | 67,7 MB |
| lab11/product-api-laravel:1.0 (PHP-FPM) | php:8.3-fpm-alpine | 147,1 MB | 40,5 MB |
| lab11/product-api-laravel-nginx:1.0 | nginx:1.29-alpine | 66,6 MB | 26,0 MB |
| lab11/product-api-laravel:before (exercice 3) | php:8.3-fpm-alpine | 215,7 MB | 72,0 MB |

### "Image Spring sous 100 MB" : verification

Le lab affirme que l'image Spring finale fait moins de 100 MB. C'est faux avec `eclipse-temurin:21-jre-alpine` : 280,6 MB decompressee (le JRE seul en represente l'essentiel, le jar en couches fait environ 62 MB). J'ai essaye une variante avec un JRE reduit par `jlink` (cible `jlink` du Dockerfile) : 134,1 MB decompressee, 98,5 MB compressee. Donc "moins de 100 MB" n'est vrai qu'en taille compressee et seulement avec jlink. Cette variante a ete testee : conteneur healthy en 80 s, `GET /api/products` correct. J'ai garde l'image Temurin par defaut parce qu'elle est plus simple a maintenir (pas de liste de modules a tenir a jour).

### Exercice 3 : image Laravel avant / apres

- Avant (`docker/Dockerfile.before`) : un seul etage, `COPY . .` presque sans `.dockerignore`, `composer install` avec les dependances de dev, git et unzip installes, Composer et son cache dans l'image, tests et fichiers de dev inclus.
- Apres (`Dockerfile`, cible `app`) : multi-stage, `composer install --no-dev --no-scripts --no-autoloader` puis `dump-autoload --optimize --classmap-authoritative`, Composer seulement dans l'etage de build, `.dockerignore` strict (tests, .git, node_modules, vendor local, .env, logs), suppression des sources de swagger-ui (seul `dist/` est servi), des source maps et des `.md` de vendor, opcache active.

| | Avant | Apres | Gain |
|---|---|---|---|
| Taille decompressee | 215,7 MB | 147,1 MB | -68,6 MB (-31,8 %) |
| Taille compressee | 72,0 MB | 40,5 MB | -31,5 MB (-43,8 %) |

Le lab annoncait environ 200 MB puis 120 MB. Mon "avant" est proche (215,7 MB). Je n'atteins pas 120 MB decompresse : les couches de l'image de base `php:8.3-fpm-alpine` pesent deja 89,9 MB et la couche du code (essentiellement `vendor/` de production : laravel/framework, symfony, swagger-ui pour l'interface /docs) fait 55,8 MB. Une premiere version de l'image "apres", sans le nettoyage de swagger-ui et des source maps, faisait 154,4 MB.

## 2. Temps de demarrage (jusqu'a l'etat healthy)

Methode : un petit script lance `docker compose up -d` puis interroge toutes les 0,5 s `docker inspect -f '{{.State.Health.Status}}'` pour chaque conteneur et note le moment ou il devient `healthy`. Les APIs attendent MySQL (`depends_on: condition: service_healthy`), donc j'indique aussi le temps "propre" de chaque service, c'est-a-dire depuis le demarrage de son conteneur. Le temps propre est calcule a partir du `StartedAt` de chaque conteneur (`docker inspect`), en prenant comme origine le moment ou MySQL devient healthy (c'est la que Compose demarre les APIs), donc a 1 s pres. La precision est surtout limitee par l'intervalle des healthchecks (5 s pour MySQL, 10 s pour les APIs) : un service peut etre pret jusqu'a 10 s avant d'etre declare healthy.

| Service | Demarrage a froid (volume MySQL vide), depuis `up` | dont temps propre du service | Redemarrage (volume deja initialise), depuis `up` | dont temps propre du service |
|---|---|---|---|---|
| mysql | 92,1 s | 79 s environ (initialisation + scripts init) | 23,7 s | 13 s environ |
| spring-api | 156,7 s | 64,6 s | 83,0 s | 59,3 s |
| express-api | 100,9 s | 8,7 s | 27,2 s | 3,5 s |
| laravel-fpm | 119,3 s | 27,3 s (attente MySQL, migrations, seed, caches) | 31,8 s | 8,1 s |
| laravel-api (nginx) | 126,8 s | 14,0 s (demarre quand laravel-fpm est healthy) | 43,0 s | 5,4 s |

Le log Spring confirme l'ordre de grandeur : `Started ProductApiSpringApplication in 52.593 seconds (process running for 60.151)` au redemarrage. Spring est de loin le plus lent a demarrer (JVM, Hibernate, Springdoc) ; Express est quasi instantane.

## 3. Memoire par conteneur (docker stats)

Commande : `docker stats --no-stream $(docker compose ps -q)`, prise juste apres une execution complete des trois collections Newman.

| Conteneur | Mesure 1 (demarrage a froid) | Mesure 2 (redemarrage) |
|---|---|---|
| lab11-spring-api-1 | 274,1 MiB | 312,5 MiB |
| lab11-express-api-1 | 22,6 MiB | 25,2 MiB |
| lab11-laravel-fpm-1 | 31,4 MiB | 32,0 MiB |
| lab11-laravel-api-1 (nginx) | 8,2 MiB | 8,8 MiB |
| lab11-mysql-1 | 465,6 MiB | 439,9 MiB |

La variante Spring jlink mesurait 318,4 MiB juste apres son demarrage : le JRE reduit diminue la taille de l'image, pas la memoire consommee (c'est le tas Java qui domine).

## 4. Resultats Newman sur l'environnement docker

`npm run test:api:docker` (trois collections, 12 requetes et 25 assertions chacune) : 75 assertions, 0 echec, lors des deux demarrages ci-dessus.
