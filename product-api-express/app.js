// Application Express sans listen(), importable par Supertest
const fs = require('fs');
const path = require('path');
const express = require('express');
const yaml = require('js-yaml');
const swaggerUi = require('swagger-ui-express');
const { productRouter } = require('./src/routes/products');
const { apiKeyAuth } = require('./src/middleware/apiKey');
const { mysqlRepository } = require('./src/productRepository');

// une seule source de verite pour la doc : openapi.yaml
const spec = yaml.load(fs.readFileSync(path.join(__dirname, 'openapi.yaml'), 'utf8'));

function createApp({ repo = mysqlRepository(), apiKey } = {}) {
  const app = express();
  app.disable('x-powered-by');
  app.use(express.json());

  // routes publiques
  app.get('/health', (req, res) => res.json({ status: 'UP' }));
  app.get('/api-docs.json', (req, res) => res.json(spec));
  app.use('/api-docs', swaggerUi.serve, swaggerUi.setup(spec));

  // tout /api/** est protege par la cle API
  const getKey = apiKey !== undefined ? () => apiKey : undefined;
  app.use('/api', apiKeyAuth(getKey));
  app.use('/api/products', productRouter(repo));

  app.use('/api', (req, res) => res.status(404).json({ status: 404, message: 'Not found' }));

  // JSON mal forme -> 400, le reste -> 500 sans details internes
  // eslint-disable-next-line no-unused-vars
  app.use((err, req, res, next) => {
    if (err.type === 'entity.parse.failed') {
      return res.status(400).json({ status: 400, message: 'Malformed JSON body' });
    }
    console.error(err.message);
    return res.status(500).json({ status: 500, message: 'Internal server error' });
  });

  app.locals.repo = repo;
  return app;
}

module.exports = { createApp, spec };
