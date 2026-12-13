#!/bin/sh
# Un utilisateur MySQL dedie par API, mots de passe lus dans l'environnement (.env)
# (un fichier .sql ne peut pas lire les variables, d'ou ce script)
set -eu

mysql -uroot -p"$MYSQL_ROOT_PASSWORD" <<SQL
CREATE USER IF NOT EXISTS 'spring_user'@'%' IDENTIFIED BY '${SPRING_DB_PASSWORD}';
GRANT ALL PRIVILEGES ON products_spring.* TO 'spring_user'@'%';
CREATE USER IF NOT EXISTS 'express_user'@'%' IDENTIFIED BY '${EXPRESS_DB_PASSWORD}';
GRANT ALL PRIVILEGES ON products_express.* TO 'express_user'@'%';
CREATE USER IF NOT EXISTS 'laravel_user'@'%' IDENTIFIED BY '${LARAVEL_DB_PASSWORD}';
GRANT ALL PRIVILEGES ON products_laravel.* TO 'laravel_user'@'%';
FLUSH PRIVILEGES;
SQL
