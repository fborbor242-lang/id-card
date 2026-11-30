const express = require('express');
const router = express.Router();
const { pool, getTemplates, getTemplateById } = require('../lib/db');

router.get('/', async (req, res) => {
  try {
    const { rows } = await pool.query('SELECT template_code, is_active FROM templates');
    const activeMap = Object.fromEntries(rows.map(r => [r.template_code, r.is_active]));
    const templates = getTemplates().map(t => ({ ...t, is_active: activeMap[t.code] !== false }));
    res.json(templates);
  } catch (e) {
    res.status(500).json({ error: 'Failed to load templates' });
  }
});

router.get('/:id', async (req, res) => {
  const id = parseInt(req.params.id);
  const template = getTemplateById(id);
  if (!template) return res.status(404).json({ error: 'Template not found' });
  try {
    const { rows } = await pool.query('SELECT is_active FROM templates WHERE template_code=$1', [template.code]);
    if (rows[0] && !rows[0].is_active) return res.status(404).json({ error: 'Template unavailable' });
    res.json(template);
  } catch (e) {
    res.status(500).json({ error: 'Failed to load template' });
  }
});

module.exports = router;
