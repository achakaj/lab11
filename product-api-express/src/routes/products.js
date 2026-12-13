// Routes /api/products
const express = require('express');
const { validateProduct, validatePrice, round2 } = require('../validation');

function notFound(res, id) {
  return res.status(404).json({ status: 404, message: `Product ${id} not found` });
}

function badRequest(res, errors) {
  return res.status(400).json({ status: 400, message: 'Validation failed', errors });
}

// id entier strictement positif, sinon 400
function parseId(req, res) {
  const id = Number(req.params.id);
  if (!Number.isInteger(id) || id < 1) {
    res.status(400).json({ status: 400, message: 'Invalid parameter: id' });
    return null;
  }
  return id;
}

function productRouter(repo) {
  const router = express.Router();

  router.get('/', async (req, res) => {
    res.json(await repo.findAll());
  });

  router.get('/:id', async (req, res) => {
    const id = parseId(req, res);
    if (id === null) return undefined;
    const p = await repo.findById(id);
    return p ? res.json(p) : notFound(res, id);
  });

  router.post('/', async (req, res) => {
    const errors = validateProduct(req.body);
    if (Object.keys(errors).length) return badRequest(res, errors);
    const p = await repo.create({ name: req.body.name.trim(), price: round2(req.body.price) });
    return res.status(201).json(p);
  });

  router.put('/:id', async (req, res) => {
    const id = parseId(req, res);
    if (id === null) return undefined;
    const errors = validateProduct(req.body);
    if (Object.keys(errors).length) return badRequest(res, errors);
    const p = await repo.update(id, { name: req.body.name.trim(), price: round2(req.body.price) });
    return p ? res.json(p) : notFound(res, id);
  });

  // exercice 1
  router.patch('/:id/price', async (req, res) => {
    const id = parseId(req, res);
    if (id === null) return undefined;
    const errors = validatePrice(req.body);
    if (Object.keys(errors).length) return badRequest(res, errors);
    const p = await repo.updatePrice(id, round2(req.body.price));
    return p ? res.json(p) : notFound(res, id);
  });

  router.delete('/:id', async (req, res) => {
    const id = parseId(req, res);
    if (id === null) return undefined;
    const ok = await repo.remove(id);
    return ok ? res.status(204).end() : notFound(res, id);
  });

  return router;
}

module.exports = { productRouter };
