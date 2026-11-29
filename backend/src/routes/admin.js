const express = require('express');
const router = express.Router();
const { pool, getTemplates } = require('../lib/db');

function requireAdmin(req, res, next) {
  if (!req.session.admin_id) return res.status(401).json({ error: 'Not authenticated' });
  next();
}

router.use(requireAdmin);

router.get('/stats', async (req, res) => {
  try {
    const { rows: [counts] } = await pool.query(
      `SELECT COUNT(*) AS certificates, SUM(CASE WHEN verification_status='verified' THEN 1 ELSE 0 END) AS verified FROM certificates`
    );
    const { rows: [{ total }] } = await pool.query(`SELECT COUNT(*) AS total FROM templates WHERE is_active=TRUE`);
    res.json({ certificates: parseInt(counts.certificates), verified: parseInt(counts.verified), active_templates: parseInt(total) });
  } catch (e) {
    res.status(500).json({ error: 'Failed to load stats' });
  }
});

router.get('/certificates', async (req, res) => {
  const q = (req.query.q || '').trim();
  try {
    let rows;
    if (q) {
      ({ rows } = await pool.query(
        `SELECT c.id,c.certificate_id,c.recipient_name,c.certificate_title,c.organization_name,c.issue_date,c.verification_status,t.template_name
         FROM certificates c INNER JOIN templates t ON t.id=c.template_id
         WHERE c.certificate_id ILIKE $1 OR c.recipient_name ILIKE $1 OR c.organization_name ILIKE $1
         ORDER BY c.created_at DESC LIMIT 100`,
        [`%${q}%`]
      ));
    } else {
      ({ rows } = await pool.query(
        `SELECT c.id,c.certificate_id,c.recipient_name,c.certificate_title,c.organization_name,c.issue_date,c.verification_status,t.template_name
         FROM certificates c INNER JOIN templates t ON t.id=c.template_id ORDER BY c.created_at DESC LIMIT 100`
      ));
    }
    res.json(rows);
  } catch (e) {
    res.status(500).json({ error: 'Failed to load certificates' });
  }
});

router.patch('/certificates/:id/status', async (req, res) => {
  const { status } = req.body;
  if (!['verified','revoked'].includes(status)) return res.status(400).json({ error: 'Invalid status' });
  try {
    await pool.query('UPDATE certificates SET verification_status=$1 WHERE id=$2', [status, req.params.id]);
    res.json({ ok: true });
  } catch (e) {
    res.status(500).json({ error: 'Update failed' });
  }
});

router.get('/templates', async (req, res) => {
  try {
    const { rows } = await pool.query('SELECT id,template_code,template_name,category,orientation,is_active FROM templates ORDER BY id');
    res.json(rows);
  } catch (e) {
    res.status(500).json({ error: 'Failed to load templates' });
  }
});

router.patch('/templates/:id/status', async (req, res) => {
  const { is_active } = req.body;
  if (typeof is_active !== 'boolean') return res.status(400).json({ error: 'Invalid value' });
  try {
    await pool.query('UPDATE templates SET is_active=$1 WHERE id=$2', [is_active, req.params.id]);
    res.json({ ok: true });
  } catch (e) {
    res.status(500).json({ error: 'Update failed' });
  }
});

router.get('/users', async (req, res) => {
  try {
    const { rows } = await pool.query('SELECT id,name,email,role,created_at FROM users ORDER BY id');
    res.json(rows);
  } catch (e) {
    res.status(500).json({ error: 'Failed to load users' });
  }
});

router.patch('/users/:id/role', async (req, res) => {
  const { role } = req.body;
  if (!['admin','user'].includes(role)) return res.status(400).json({ error: 'Invalid role' });
  if (parseInt(req.params.id) === req.session.admin_id) return res.status(400).json({ error: 'Cannot change your own role' });
  try {
    await pool.query('UPDATE users SET role=$1 WHERE id=$2', [role, req.params.id]);
    res.json({ ok: true });
  } catch (e) {
    res.status(500).json({ error: 'Update failed' });
  }
});

module.exports = router;
