// Point d'entree : charge .env, prepare la table puis ecoute
require('dotenv').config({ quiet: true });
const { createApp } = require('./app');

const PORT = Number(process.env.PORT || 3000);

async function start() {
  const app = createApp();
  // la base peut mettre quelques secondes a etre prete (Docker)
  for (let attempt = 1; ; attempt += 1) {
    try {
      await app.locals.repo.init();
      break;
    } catch (err) {
      if (attempt >= 30) throw err;
      console.log(`Base non disponible (${err.code || err.message}), nouvel essai ${attempt}/30`);
      await new Promise((r) => setTimeout(r, 2000));
    }
  }
  if (!process.env.API_KEY) {
    console.warn('API_KEY non definie : toutes les routes /api renverront 401');
  }
  app.listen(PORT, () => console.log(`product-api-express sur le port ${PORT}`));
}

start().catch((err) => {
  console.error('Demarrage impossible :', err.message);
  process.exit(1);
});
