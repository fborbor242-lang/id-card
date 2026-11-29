const express = require('express');
const router = express.Router();
const bcrypt = require('bcryptjs');
const { pool } = require('../lib/db');

router.post('/login', async (req, res) => {
  const { email, password } = req.body;
  if (!email || !password) return res.status(400).json({ error: 'Email and password required' });
  try {
    const { rows } = await pool.query('SELECT id,name,email,password FROM users WHERE email=$1 AND role=$2 LIMIT 1', [email.toLowerCase().trim(), 'admin']);
    if (!rows[0] || !await bcrypt.compare(password, rows[0].password)) {
      return res.status(401).json({ error: 'Invalid email or password' });
    }
    req.session.admin_id = rows[0].id;
    req.session.admin_name = rows[0].name;
    res.json({ id: rows[0].id, name: rows[0].name, email: rows[0].email });
  } catch (e) {
    res.status(500).json({ error: 'Login failed' });
  }
});

router.post('/logout', (req, res) => {
  req.session.destroy(() => res.json({ ok: true }));
});

router.get('/me', async (req, res) => {
  if (!req.session.admin_id) return res.status(401).json({ error: 'Not authenticated' });
  try {
    const { rows } = await pool.query('SELECT id,name,email,role FROM users WHERE id=$1 LIMIT 1', [req.session.admin_id]);
    if (!rows[0] || rows[0].role !== 'admin') {
      req.session.destroy(() => {});
      return res.status(401).json({ error: 'Not authenticated' });
    }
    res.json(rows[0]);
  } catch (e) {
    res.status(500).json({ error: 'Auth check failed' });
  }
});

router.post('/reset-password', async (req, res) => {
  if (!req.session.admin_id) return res.status(401).json({ error: 'Not authenticated' });
  const { current_password, new_password } = req.body;
  if (!current_password || !new_password || new_password.length < 12) {
    return res.status(400).json({ error: 'New password must be at least 12 characters' });
  }
  try {
    const { rows } = await pool.query('SELECT password FROM users WHERE id=$1', [req.session.admin_id]);
    if (!rows[0] || !await bcrypt.compare(current_password, rows[0].password)) {
      return res.status(401).json({ error: 'Current password is incorrect' });
    }
    const hash = await bcrypt.hash(new_password, 12);
    await pool.query('UPDATE users SET password=$1 WHERE id=$2', [hash, req.session.admin_id]);
    res.json({ ok: true });
  } catch (e) {
    res.status(500).json({ error: 'Password reset failed' });
  }
});

module.exports = router;
