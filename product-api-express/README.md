# product-api-express

API produits en Express 5 (Node 22, CommonJS), partie du Lab 11. Contrat commun avec les versions Spring et Laravel : voir le README a la racine du depot.

## Lancer en local

```bash
cp .env.example .env     # puis renseigner DB_PASSWORD et API_KEY
npm install
npm start                # ou npm run dev (node --watch), port 3000
```

Au demarrage, `server.js` cree la table `products` si elle n'existe pas et insere trois produits si elle est vide. `app.js` exporte l'application sans `listen()` pour Supertest.

## Tests

```bash
npm test         # Mocha + Supertest, depot en memoire (jamais la base de dev)
npm run test:api # Newman sur l'environnement dev (collection dans ../postman)
```

## Documentation

- Swagger UI : http://localhost:3000/api-docs
- Spec brute : http://localhost:3000/api-docs.json
- Source unique : `openapi.yaml` (chargee avec js-yaml, copie dans `../docs/express-openapi.yaml`)

## Docker

```bash
docker build -t lab11/product-api-express:1.0 .
```

`npm ci --omit=dev`, utilisateur `node`, HEALTHCHECK sur `/health` avec wget, `CMD ["node", "server.js"]`.
