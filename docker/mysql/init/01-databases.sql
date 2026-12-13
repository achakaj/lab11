-- Une base par API : chaque ORM cree sa propre table products
-- (colonnes differentes selon Hibernate, mysql2 et Eloquent)
CREATE DATABASE IF NOT EXISTS products_spring CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS products_express CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS products_laravel CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
