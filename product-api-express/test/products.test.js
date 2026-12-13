// Tests Mocha + Supertest : depot en memoire, jamais la base de dev
const assert = require('assert');
const request = require('supertest');
const { createApp } = require('../app');
const { memoryRepository } = require('../src/productRepository');

const KEY = 'test-key';
const auth = { Authorization: `Bearer ${KEY}` };

describe('Product API Express', () => {
  let app;

  // donnees recreees avant chaque test
  beforeEach(() => {
    app = createApp({
      apiKey: KEY,
      repo: memoryRepository([
        { name: 'Clavier', price: 49.9 },
        { name: 'Souris', price: 19.9 },
      ]),
    });
  });

  it('GET /health est public', async () => {
    const res = await request(app).get('/health').expect(200);
    assert.deepStrictEqual(res.body, { status: 'UP' });
  });

  it('GET /api/products renvoie un tableau simple', async () => {
    const res = await request(app).get('/api/products').set(auth).expect(200);
    assert.ok(Array.isArray(res.body));
    assert.strictEqual(res.body.length, 2);
    assert.deepStrictEqual(Object.keys(res.body[0]).sort(), ['id', 'name', 'price']);
  });

  it('POST /api/products cree un produit (201)', async () => {
    const res = await request(app).post('/api/products').set(auth)
      .send({ name: 'Clavier mécanique', price: 79.99 }).expect(201);
    assert.ok(res.body.id);
    assert.strictEqual(res.body.name, 'Clavier mécanique');
    assert.strictEqual(res.body.price, 79.99);
  });

  it('POST invalide renvoie 400 avec message et erreurs', async () => {
    const res = await request(app).post('/api/products').set(auth)
      .send({ name: '  ', price: -1 }).expect(400);
    assert.strictEqual(res.body.message, 'Validation failed');
    assert.ok(res.body.errors.name);
    assert.ok(res.body.errors.price);
  });

  it('JSON mal forme renvoie 400', async () => {
    await request(app).post('/api/products').set(auth)
      .set('Content-Type', 'application/json').send('{"name":').expect(400);
  });

  it('GET id inconnu renvoie 404 JSON', async () => {
    const res = await request(app).get('/api/products/999').set(auth).expect(404);
    assert.ok(res.body.message);
  });

  it('PUT puis PATCH price', async () => {
    let res = await request(app).put('/api/products/1').set(auth)
      .send({ name: 'Clavier RGB', price: 59.9 }).expect(200);
    assert.strictEqual(res.body.name, 'Clavier RGB');
    res = await request(app).patch('/api/products/1/price').set(auth)
      .send({ price: 39.5 }).expect(200);
    assert.strictEqual(res.body.price, 39.5);
    await request(app).patch('/api/products/1/price').set(auth).send({}).expect(400);
  });

  it('DELETE renvoie 204 puis 404', async () => {
    await request(app).delete('/api/products/1').set(auth).expect(204);
    await request(app).get('/api/products/1').set(auth).expect(404);
  });

  it('cle absente ou fausse renvoie 401', async () => {
    await request(app).get('/api/products').expect(401);
    const res = await request(app).get('/api/products')
      .set('Authorization', 'Bearer mauvaise-cle').expect(401);
    assert.strictEqual(res.body.status, 401);
  });

  it('la spec OpenAPI est servie et sa version est une chaine', async () => {
    const res = await request(app).get('/api-docs.json').expect(200);
    assert.strictEqual(res.body.info.version, '1.0');
    await request(app).get('/api-docs/').expect(200);
  });
});
