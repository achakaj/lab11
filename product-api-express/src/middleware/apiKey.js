// Exercice 2 : cle API dans Authorization: Bearer <API_KEY>
const crypto = require('crypto');

function apiKeyAuth(getExpectedKey = () => process.env.API_KEY || '') {
  return (req, res, next) => {
    const expected = Buffer.from(getExpectedKey(), 'utf8');
    const header = req.get('Authorization') || '';
    const provided = Buffer.from(header.startsWith('Bearer ') ? header.slice(7).trim() : '', 'utf8');
    // timingSafeEqual exige deux buffers de meme longueur
    const ok = expected.length > 0
      && provided.length === expected.length
      && crypto.timingSafeEqual(provided, expected);
    if (!ok) {
      return res.status(401).json({ status: 401, message: 'Missing or invalid API key' });
    }
    return next();
  };
}

module.exports = { apiKeyAuth };
