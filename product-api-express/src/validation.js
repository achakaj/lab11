// Validation manuelle, meme format d'erreur que Spring et Laravel
function isValidPrice(v) {
  return typeof v === 'number' && Number.isFinite(v) && v >= 0;
}

function validateProduct(body) {
  const errors = {};
  if (!body || typeof body.name !== 'string' || body.name.trim() === '') {
    errors.name = 'name is required';
  }
  if (!body || body.price === undefined || body.price === null) {
    errors.price = 'price is required';
  } else if (!isValidPrice(body.price)) {
    errors.price = 'price must be a number >= 0';
  }
  return errors;
}

function validatePrice(body) {
  const errors = {};
  if (!body || body.price === undefined || body.price === null) {
    errors.price = 'price is required';
  } else if (!isValidPrice(body.price)) {
    errors.price = 'price must be a number >= 0';
  }
  return errors;
}

function round2(n) {
  return Math.round(n * 100) / 100;
}

module.exports = { validateProduct, validatePrice, round2 };
