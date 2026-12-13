// Pool MySQL (mysql2) configure par variables d'environnement
const mysql = require('mysql2/promise');

let pool;

function getPool() {
  if (!pool) {
    pool = mysql.createPool({
      host: process.env.DB_HOST || 'localhost',
      port: Number(process.env.DB_PORT || 3306),
      user: process.env.DB_USER || 'root',
      password: process.env.DB_PASSWORD || '',
      database: process.env.DB_NAME || 'products_express',
      waitForConnections: true,
      connectionLimit: 10,
      // DECIMAL renvoye en nombre et pas en chaine
      decimalNumbers: true,
      // meme option que allowPublicKeyRetrieval=true cote JDBC (MySQL 8, sans SSL, reseau local)
      allowPublicKeyRetrieval: true,
    });
  }
  return pool;
}

async function closePool() {
  if (pool) {
    await pool.end();
    pool = undefined;
  }
}

module.exports = { getPool, closePool };
