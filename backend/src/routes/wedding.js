const express = require('express');
const router = express.Router();
const multer = require('multer');
const path = require('path');
const fs = require('fs');
const QRCode = require('qrcode');
const { pool, getTemplateById } = require('../lib/db');
const { renderWeddingCertificate, weddingCertificateStyle } = require('../lib/weddingCertificate');

const CERT_CSS = fs.readFileSync(path.join(__dirname, '../../public/certificate.css'), 'utf8');
const WEDDING_CSS = fs.readFileSync(path.join(__dirname, '../../public/wedding.css'), 'utf8');

function generateId() {
  const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
  let id = 'W231-';
  for (let i = 0; i < 10; i++) id += chars[Math.floor(Math.random() * chars.length)];
  return id;
}

function fileToDataUri(filePath, mimetype) {
  if (!filePath || !fs.existsSync(filePath)) return null;
  const data = fs.readFileSync(filePath);
  return `data:${mimetype};base64,${data.toString('base64')}`;
}

function mimeFromPath(p) {
  if (!p) return 'image/jpeg';
  if (p.endsWith('.png')) return 'image/png';
  if (p.endsWith('.webp')) return 'image/webp';
  return 'image/jpeg';
}

const upload = multer({
  dest: path.join(__dirname, '../../uploads/tmp'),
  limits: { fileSize: 5 * 1024 * 1024 },
  fileFilter(req, file, cb) {
    cb(null, ['image/png','image/jpeg','image/jpg','image/webp'].includes(file.mimetype));
  },
});

const uploadFields = upload.fields([
  { name: 'bride_photo', maxCount: 1 },
  { name: 'groom_photo', maxCount: 1 },
  { name: 'background_image', maxCount: 1 },
  { name: 'signature', maxCount: 1 },
]);

// GET /api/wedding/templates — return only wedding templates
router.get('/templates', async (req, res) => {
  try {
    const { getTemplates } = require('../lib/db');
    const all = getTemplates();
    const wedding = all.filter(t => t.isWedding === true);
    // Check active status
    const { rows } = await pool.query('SELECT template_code, is_active FROM templates');
    const activeMap = Object.fromEntries(rows.map(r => [r.template_code, r.is_active]));
    const result = wedding.map(t => ({ ...t, is_active: activeMap[t.code] !== false }));
    res.json(result);
  } catch (e) {
    console.error(e);
    res.status(500).json({ error: 'Failed to load wedding templates' });
  }
});

// POST /api/wedding/generate — create a wedding certificate
router.post('/generate', uploadFields, async (req, res) => {
  const savedFiles = [];
  try {
    const templateId = parseInt(req.body.template_id);
    const template = getTemplateById(templateId);
    if (!template || !template.isWedding) return res.status(400).json({ error: 'Invalid wedding template' });

    // Required fields
    const brideName = (req.body.bride_name || '').trim();
    const groomName = (req.body.groom_name || '').trim();
    const weddingDate = req.body.wedding_date || '';
    const venue = (req.body.venue || '').trim();
    const officiant = (req.body.officiant || '').trim();

    if (!brideName) return res.status(400).json({ error: 'Bride name is required' });
    if (!groomName) return res.status(400).json({ error: 'Groom name is required' });
    if (!/^\d{4}-\d{2}-\d{2}$/.test(weddingDate)) return res.status(400).json({ error: 'Valid wedding date is required' });

    const weddingData = {
      bride_name: brideName.slice(0, 180),
      groom_name: groomName.slice(0, 180),
      wedding_date: weddingDate,
      wedding_time: (req.body.wedding_time || '').trim().slice(0, 20),
      venue: venue.slice(0, 300),
      officiant: officiant.slice(0, 180),
      witness_names: (req.body.witness_names || '').trim().slice(0, 300),
      wedding_message: (req.body.wedding_message || '').trim().slice(0, 1000),
      certificate_number: (req.body.certificate_number || '').trim().slice(0, 24),
      issue_date: req.body.issue_date || weddingDate,
    };

    let certId = (req.body.certificate_id || weddingData.certificate_number || '').trim().toUpperCase();
    if (certId && !/^[A-Z0-9-]{4,24}$/.test(certId)) return res.status(400).json({ error: 'Invalid certificate ID format' });
    if (!certId) certId = generateId();

    const { rows: tRows } = await pool.query('SELECT id FROM templates WHERE template_code=$1 AND is_active=TRUE', [template.code]);
    if (!tRows[0]) return res.status(400).json({ error: 'Template unavailable' });

    // Handle file uploads
    const uploadsDir = path.join(__dirname, '../../uploads');
    const dirs = ['wedding/bride', 'wedding/groom', 'wedding/backgrounds', 'signatures'];
    dirs.forEach(d => fs.mkdirSync(path.join(uploadsDir, d), { recursive: true }));

    let bridePath = null, groomPath = null, bgPath = null, sigPath = null;

    if (req.files?.bride_photo?.[0]) {
      const f = req.files.bride_photo[0];
      const ext = f.mimetype === 'image/png' ? 'png' : f.mimetype === 'image/webp' ? 'webp' : 'jpg';
      const dest = path.join(uploadsDir, `wedding/bride/${f.filename}.${ext}`);
      fs.renameSync(f.path, dest);
      bridePath = `uploads/wedding/bride/${f.filename}.${ext}`;
      savedFiles.push(dest);
    }
    if (req.files?.groom_photo?.[0]) {
      const f = req.files.groom_photo[0];
      const ext = f.mimetype === 'image/png' ? 'png' : f.mimetype === 'image/webp' ? 'webp' : 'jpg';
      const dest = path.join(uploadsDir, `wedding/groom/${f.filename}.${ext}`);
      fs.renameSync(f.path, dest);
      groomPath = `uploads/wedding/groom/${f.filename}.${ext}`;
      savedFiles.push(dest);
    }
    if (req.files?.background_image?.[0]) {
      const f = req.files.background_image[0];
      const ext = f.mimetype === 'image/png' ? 'png' : f.mimetype === 'image/webp' ? 'webp' : 'jpg';
      const dest = path.join(uploadsDir, `wedding/backgrounds/${f.filename}.${ext}`);
      fs.renameSync(f.path, dest);
      bgPath = `uploads/wedding/backgrounds/${f.filename}.${ext}`;
      savedFiles.push(dest);
    }
    if (req.files?.signature?.[0]) {
      const f = req.files.signature[0];
      const ext = f.mimetype === 'image/png' ? 'png' : 'jpg';
      const dest = path.join(uploadsDir, `signatures/${f.filename}.${ext}`);
      fs.renameSync(f.path, dest);
      sigPath = `uploads/signatures/${f.filename}.${ext}`;
      savedFiles.push(dest);
    }

    const verifyUrl = `${process.env.FRONTEND_URL || 'http://localhost:3000'}/verify?id=${certId}`;
    const qrDataUrl = await QRCode.toDataURL(verifyUrl, { width: 120, margin: 1 });

    // Store as a certificate record — use bride+groom as recipient, 'Wedding Certificate' as title
    await pool.query(
      `INSERT INTO certificates
        (certificate_id, recipient_name, certificate_title, course_name, organization_name,
         description, issue_date, director_name, template_id,
         logo_path, signature_path, customization_data, qr_code,
         certificate_type, wedding_data, bride_photo_path, groom_photo_path, background_image_path)
       VALUES ($1,$2,$3,$4,$5,$6,$7,$8,$9,$10,$11,$12,$13,$14,$15,$16,$17,$18)`,
      [
        certId,
        `${brideName} & ${groomName}`,
        'Wedding Certificate',
        weddingData.venue || 'Wedding Ceremony',
        weddingData.officiant || 'Officiant',
        weddingData.wedding_message || '',
        weddingData.issue_date || weddingDate,
        weddingData.officiant || 'Officiant',
        tRows[0].id,
        null, sigPath || null,
        JSON.stringify(weddingData),
        qrDataUrl,
        'wedding',
        JSON.stringify(weddingData),
        bridePath || null,
        groomPath || null,
        bgPath || null,
      ]
    );

    res.json({ certificate_id: certId });
  } catch (e) {
    savedFiles.forEach(f => { try { fs.unlinkSync(f); } catch {} });
    if (e.code === '23505') return res.status(409).json({ error: 'Certificate ID already in use' });
    console.error(e);
    res.status(500).json({ error: 'Failed to generate wedding certificate', detail: e.message });
  }
});

// GET /api/wedding/certificate/:id — get a wedding certificate for display/download
router.get('/certificate/:id', async (req, res) => {
  try {
    const { rows } = await pool.query(
      `SELECT c.*, t.template_name, t.template_code, t.orientation
       FROM certificates c INNER JOIN templates t ON t.id = c.template_id
       WHERE c.certificate_id = $1 LIMIT 1`,
      [req.params.id.toUpperCase()]
    );
    if (!rows[0]) return res.status(404).json({ error: 'Certificate not found' });
    const cert = { ...rows[0] };

    if (cert.issue_date) {
      const d = new Date(cert.issue_date);
      if (!isNaN(d)) cert.issue_date = d.toISOString().slice(0, 10);
    }

    // Convert file paths to data URIs
    ['bride_photo_path','groom_photo_path','background_image_path','signature_path'].forEach(field => {
      if (cert[field]) {
        const p = path.join(__dirname, '../../', cert[field]);
        if (fs.existsSync(p)) {
          cert[field.replace('_path','_data')] = fileToDataUri(p, mimeFromPath(cert[field]));
        }
        delete cert[field];
      }
    });

    if (typeof cert.wedding_data === 'string') {
      try { cert.wedding_data = JSON.parse(cert.wedding_data); } catch {}
    }
    res.json(cert);
  } catch (e) {
    console.error(e);
    res.status(500).json({ error: 'Failed to retrieve certificate' });
  }
});

module.exports = router;
