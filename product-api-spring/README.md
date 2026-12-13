# product-api-spring

API produits en Spring Boot 3.5 (Java 21), partie du Lab 11. Contrat commun avec les versions Express et Laravel : voir le README a la racine du depot.

## Lancer en local

```bash
# MySQL de dev sur localhost:3312 (voir README racine), cle API obligatoire
export DB_PASSWORD=... API_KEY=...
./mvnw spring-boot:run          # profil dev par defaut, port 8080
```

Variables : `PORT`, `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`, `API_KEY` (voir `.env.example`). La base `products_spring` est creee si besoin (`createDatabaseIfNotExist=true`) et trois produits sont inseres si la table est vide.

## Tests

```bash
./mvnw test     # @SpringBootTest + MockMvc sur H2 (profil test), aucune base externe
```

## Documentation

- Swagger UI : http://localhost:8080/swagger-ui.html (redirige vers /swagger-ui/index.html)
- Spec : http://localhost:8080/v3/api-docs (JSON) et /v3/api-docs.yaml, exportee dans `openapi.yaml` (copie `spring-openapi.yaml`)

## Docker

```bash
docker build -t lab11/product-api-spring:1.0 .                 # image Temurin 21 JRE alpine
docker build --target jlink -t lab11/product-api-spring:1.0-jlink .   # variante JRE jlink
```

L'image tourne avec le profil `prod` : la datasource vient de `SPRING_DATASOURCE_URL`, `SPRING_DATASOURCE_USERNAME`, `SPRING_DATASOURCE_PASSWORD`. Utilisateur non root, HEALTHCHECK sur `/health` avec wget.
