// Lance les collections Postman avec Newman.
// usage : node scripts/run-newman.js <spring|express|laravel|all> <dev|docker>
// La cle API n'est jamais dans les environnements versionnes : elle vient de
// la variable API_KEY ou du fichier .env a la racine.
const fs = require('fs');
const path = require('path');
const newman = require('newman');

const root = path.join(__dirname, '..');
const [target = 'all', envName = 'dev'] = process.argv.slice(2);

const files = {
  spring: 'Product_API_Spring.postman_collection.json',
  express: 'Product_API_Express.postman_collection.json',
  laravel: 'Product_API_Laravel.postman_collection.json',
};

// lecture simple du .env racine (sans dependance)
function readDotEnv() {
  const file = path.join(root, '.env');
  const vars = {};
  if (!fs.existsSync(file)) return vars;
  for (const line of fs.readFileSync(file, 'utf8').split(/\r?\n/)) {
    const m = line.match(/^\s*([A-Z0-9_]+)\s*=\s*(.*)\s*$/);
    if (m) vars[m[1]] = m[2];
  }
  return vars;
}

const dotEnv = readDotEnv();
const apiKey = process.env.API_KEY || dotEnv.API_KEY;
if (!apiKey) {
  console.error('API_KEY absente (variable d\'environnement ou .env racine)');
  process.exit(1);
}

// pour docker, si les ports de l'hote sont differents (SPRING_HOST_PORT...),
// on ecrit une copie locale non versionnee : postman/docker-local.postman_environment.json
function environmentFile() {
  const base = path.join(root, 'postman', `${envName}.postman_environment.json`);
  if (envName !== 'docker') return base;
  const ports = {
    spring_url: process.env.SPRING_HOST_PORT || dotEnv.SPRING_HOST_PORT,
    express_url: process.env.EXPRESS_HOST_PORT || dotEnv.EXPRESS_HOST_PORT,
    laravel_url: process.env.LARAVEL_HOST_PORT || dotEnv.LARAVEL_HOST_PORT,
  };
  if (!Object.values(ports).some(Boolean)) return base;
  const env = JSON.parse(fs.readFileSync(base, 'utf8'));
  env.name = 'docker-local';
  for (const v of env.values) {
    if (ports[v.key]) v.value = `http://localhost:${ports[v.key]}`;
  }
  const local = path.join(root, 'postman', 'docker-local.postman_environment.json');
  fs.writeFileSync(local, JSON.stringify(env, null, 2) + '\n');
  return local;
}

function run(name, envFile) {
  return new Promise((resolve) => {
    newman.run({
      collection: path.join(root, 'postman', files[name]),
      environment: envFile,
      envVar: [{ key: 'API_KEY', value: apiKey }],
      reporters: ['cli', 'htmlextra'],
      reporter: {
        htmlextra: {
          export: path.join(root, 'reports', `${name}-${envName}-report.html`),
          title: `Product API - ${name} (${envName})`,
          // la cle ne doit pas apparaitre dans le rapport
          skipEnvironmentVars: ['API_KEY'],
          skipHeaders: 'Authorization',
        },
      },
    }, (err, summary) => {
      if (err) {
        console.error(err.message);
        resolve(false);
        return;
      }
      resolve(summary.run.failures.length === 0);
    });
  });
}

(async () => {
  const names = target === 'all' ? Object.keys(files) : [target];
  const envFile = environmentFile();
  let ok = true;
  for (const n of names) {
    if (!files[n]) {
      console.error(`Backend inconnu : ${n}`);
      process.exit(1);
    }
    ok = (await run(n, envFile)) && ok;
  }
  process.exit(ok ? 0 : 1);
})();
