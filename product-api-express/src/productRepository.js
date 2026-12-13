// Acces aux donnees MySQL pour la table products
const { getPool } = require('./db');

const SEED = [
  ['Souris sans fil', 24.9],
  ['Ecran 27 pouces', 229.0],
  ['Casque audio', 59.99],
];

function mysqlRepository() {
  return {
    // creation de la table au demarrage + donnees de depart si vide
    async init() {
      const pool = getPool();
      await pool.query(`CREATE TABLE IF NOT EXISTS products (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        price DECIMAL(10,2) NOT NULL
      )`);
      const [rows] = await pool.query('SELECT COUNT(*) AS n FROM products');
      if (rows[0].n === 0) {
        await pool.query('INSERT INTO products (name, price) VALUES ?', [SEED]);
      }
    },
    async findAll() {
      const [rows] = await getPool().query('SELECT id, name, price FROM products ORDER BY id');
      return rows;
    },
    async findById(id) {
      const [rows] = await getPool().query('SELECT id, name, price FROM products WHERE id = ?', [id]);
      return rows[0] || null;
    },
    async create({ name, price }) {
      const [res] = await getPool().query('INSERT INTO products (name, price) VALUES (?, ?)', [name, price]);
      return this.findById(res.insertId);
    },
    async update(id, { name, price }) {
      const [res] = await getPool().query('UPDATE products SET name = ?, price = ? WHERE id = ?', [name, price, id]);
      return res.affectedRows ? this.findById(id) : null;
    },
    async updatePrice(id, price) {
      const [res] = await getPool().query('UPDATE products SET price = ? WHERE id = ?', [price, id]);
      return res.affectedRows ? this.findById(id) : null;
    },
    async remove(id) {
      const [res] = await getPool().query('DELETE FROM products WHERE id = ?', [id]);
      return res.affectedRows > 0;
    },
  };
}

// Version en memoire, utilisee par les tests (jamais les donnees de dev)
function memoryRepository(initial = []) {
  let items = initial.map((p, i) => ({ id: i + 1, ...p }));
  let nextId = items.length + 1;
  return {
    async init() {},
    async findAll() {
      return items.map((p) => ({ ...p }));
    },
    async findById(id) {
      const p = items.find((x) => x.id === id);
      return p ? { ...p } : null;
    },
    async create({ name, price }) {
      const p = { id: nextId++, name, price };
      items.push(p);
      return { ...p };
    },
    async update(id, data) {
      const p = items.find((x) => x.id === id);
      if (!p) return null;
      Object.assign(p, data);
      return { ...p };
    },
    async updatePrice(id, price) {
      return this.update(id, { price });
    },
    async remove(id) {
      const before = items.length;
      items = items.filter((x) => x.id !== id);
      return items.length < before;
    },
  };
}

module.exports = { mysqlRepository, memoryRepository };
