const express = require('express');
const express = require('express');
const router = express.Router();
const multer = require('multer');
const path = require('path');
const fs = require('fs');
const htmlPdf = require('html-pdf-node');
const QRCode = require('qrcode');
const { pool, getTemplateById, getTemplateByCode } = require('../lib/db');
const { renderCertificate, certificateStyle } = require('../lib/certificate');

// ---------------------------------------------------------------------------
// Shared Chrome launcher — works on Render (system Chromium) and locally
// ---------------------------------------------------------------------------
async function getBrowser() {
  // Candidate executable paths in priority order
  const candidates = [
    process.env.PUPPETEER_EXECUTABLE_PATH,
    '/usr/bin/chromium',
    '/usr/bin/chromium-browser',
    '/usr/bin/google-chrome-stable',
    '/usr/bin/google-chrome',
    '/snap/bin/chromium',
  ].filter(Boolean);

  let executablePath = null;
  for (const c of candidates) {
    if (fs.existsSync(c)) { executablePath = c; break; }
  }

  // If no system Chrome found, fall back to html-pdf-node's bundled puppeteer
  let puppeteer;
  if (!executablePath) {
    try {
      const hpnDir = path.dirname(require.resolve('html-pdf-node/package.json'));
      puppeteer = require(path.join(hpnDir, 'node_modules', 'puppeteer'));
      executablePath = puppeteer.executablePath();
    } catch (_) {
      try {
        puppeteer = require('puppeteer');
        executablePath = puppeteer.executablePath();
      } catch (__) { /* will throw below */ }
    }
  } else {
    // Use puppeteer-core if available, otherwise html-pdf-node's puppeteer
    try {
      const hpnDir = path.dirname(require.resolve('html-pdf-node/package.json'));
      puppeteer = require(path.join(hpnDir, 'node_modules', 'puppeteer'));
    } catch (_) {
      try { puppeteer = require('puppeteer'); } catch (__) { /* fall through */ }
    }
  }

  if (!executablePath || !puppeteer) {
    throw new Error(
      'No Chromium/Chrome binary found. Set PUPPETEER_EXECUTABLE_PATH or install chromium.'
    );
  }

  return puppeteer.launch({
    executablePath,
    args: [
      '--no-sandbox',
      '--disable-setuid-sandbox',
      '--disable-dev-shm-usage',
      '--disable-gpu',
      '--single-process',
    ],
    headless: true,
  });
}

const upload = multer({
  dest: path.join(__dirname, '../../uploads/tmp'),
  limits: { fileSize: 2 * 1024 * 1024 },
  fileFilter(req, file, cb) {
    cb(null, ['image/png','image/jpeg'].includes(file.mimetype));
  },
});

const CERT_CSS = fs.readFileSync(path.join(__dirname, '../../public/certificate.css'), 'utf8');

function generateId() {
  const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
  let id = 'B231-';
  for (let i = 0; i < 10; i++) id += chars[Math.floor(Math.random() * chars.length)];
  return id;
}

function fileToDataUri(filePath, mimetype) {
  const data = fs.readFileSync(filePath);
  return `data:${mimetype};base64,${data.toString('base64')}`;
}

router.post('/generate', upload.fields([{ name: 'logo', maxCount: 1 }, { name: 'signature', maxCount: 1 }]), async (req, res) => {
  const savedFiles = [];
  try {
    const templateId = parseInt(req.body.template_id);
    const template = getTemplateById(templateId);
    if (!template) return res.status(400).json({ error: 'Invalid template' });

    const required = ['recipient_name','certificate_title','course_name','organization_name','director_name'];
    for (const f of required) {
      if (!req.body[f]?.trim()) return res.status(400).json({ error: `${f} is required` });
    }

    const data = {};
    for (const f of required) {
      const val = req.body[f].trim();
      if (val.length > 180) return res.status(400).json({ error: `${f} is too long` });
      data[f] = val;
    }
    data.description = (req.body.description || '').trim().slice(0, 1000);

    const issueDate = req.body.issue_date;
    if (!/^\d{4}-\d{2}-\d{2}$/.test(issueDate)) return res.status(400).json({ error: 'Invalid issue date' });
    data.issue_date = issueDate;

    let custom = {};
    if (req.body.mode === 'custom') {
      const colors = ['background','border','heading','name','text','accent'];
      for (const c of colors) {
        const val = req.body[`custom_${c}`] || '';
        if (!/^#[0-9a-fA-F]{6}$/.test(val)) return res.status(400).json({ error: `Invalid color for ${c}` });
        custom[c] = val;
      }
      custom.font = req.body.custom_font || 'Georgia';
      custom.font_size = parseInt(req.body.custom_font_size) || 15;
      custom.logo_size = parseInt(req.body.custom_logo_size) || 92;
      custom.logo_position = req.body.custom_logo_position || 'center';
      custom.signature_position = req.body.custom_signature_position || 'center';
    }

    let certId = (req.body.certificate_id || '').trim().toUpperCase();
    if (certId && !/^[A-Z0-9-]{4,24}$/.test(certId)) return res.status(400).json({ error: 'Invalid certificate ID format' });
    if (!certId) certId = generateId();

    const { rows: tRows } = await pool.query('SELECT id FROM templates WHERE template_code=$1 AND is_active=TRUE', [template.code]);
    if (!tRows[0]) return res.status(400).json({ error: 'Template unavailable' });

    const uploadsDir = path.join(__dirname, '../../uploads');
    const logosDir = path.join(uploadsDir, 'logos');
    const sigsDir = path.join(uploadsDir, 'signatures');
    fs.mkdirSync(logosDir, { recursive: true });
    fs.mkdirSync(sigsDir, { recursive: true });

    if (req.files?.logo?.[0]) {
      const f = req.files.logo[0];
      const ext = f.mimetype === 'image/png' ? 'png' : 'jpg';
      const dest = path.join(logosDir, `${f.filename}.${ext}`);
      fs.renameSync(f.path, dest);
      data.logo_path = `uploads/logos/${f.filename}.${ext}`;
      savedFiles.push(dest);
    }
    if (req.files?.signature?.[0]) {
      const f = req.files.signature[0];
      const ext = f.mimetype === 'image/png' ? 'png' : 'jpg';
      const dest = path.join(sigsDir, `${f.filename}.${ext}`);
      fs.renameSync(f.path, dest);
      data.signature_path = `uploads/signatures/${f.filename}.${ext}`;
      savedFiles.push(dest);
    }

    const verifyUrl = `${process.env.FRONTEND_URL || 'http://localhost:3000'}/verify?id=${certId}`;
    const qrDataUrl = await QRCode.toDataURL(verifyUrl, { width: 120, margin: 1 });

    await pool.query(
      `INSERT INTO certificates (certificate_id,recipient_name,certificate_title,course_name,organization_name,description,issue_date,director_name,template_id,logo_path,signature_path,customization_data,qr_code)
       VALUES ($1,$2,$3,$4,$5,$6,$7,$8,$9,$10,$11,$12,$13)`,
      [certId, data.recipient_name, data.certificate_title, data.course_name, data.organization_name,
       data.description, data.issue_date, data.director_name, tRows[0].id,
       data.logo_path || null, data.signature_path || null,
       Object.keys(custom).length ? JSON.stringify(custom) : null,
       qrDataUrl]
    );

    res.json({ certificate_id: certId });
  } catch (e) {
    savedFiles.forEach(f => { try { fs.unlinkSync(f); } catch {} });
    if (e.code === '23505') return res.status(409).json({ error: 'Certificate ID already in use' });
    console.error(e);
    res.status(500).json({ error: 'Failed to generate certificate' });
  }
});

router.get('/verify/:id', async (req, res) => {
  try {
    const { rows } = await pool.query(
      `SELECT c.certificate_id, c.recipient_name, c.certificate_title, c.organization_name,
              c.course_name, c.description, c.issue_date, c.director_name,
              c.verification_status, c.qr_code, c.logo_path, c.signature_path,
              c.customization_data, t.template_name, t.template_code, t.orientation
       FROM certificates c INNER JOIN templates t ON t.id = c.template_id
       WHERE c.certificate_id = $1 LIMIT 1`,
      [req.params.id.toUpperCase()]
    );
    if (!rows[0]) return res.status(404).json({ error: 'Certificate not found' });

    const cert = rows[0];

    // Format date as YYYY-MM-DD regardless of how Postgres returns it
    if (cert.issue_date) {
      const d = new Date(cert.issue_date);
      if (!isNaN(d)) {
        cert.issue_date = d.toISOString().slice(0, 10);
      }
    }

    // Convert logo/signature to data URIs so the browser can render them
    if (cert.logo_path) {
      const p = path.join(__dirname, '../../', cert.logo_path);
      if (fs.existsSync(p)) {
        const mime = cert.logo_path.endsWith('.png') ? 'image/png' : 'image/jpeg';
        cert.logo_data = fileToDataUri(p, mime);
      }
      delete cert.logo_path;
    }
    if (cert.signature_path) {
      const p = path.join(__dirname, '../../', cert.signature_path);
      if (fs.existsSync(p)) {
        const mime = cert.signature_path.endsWith('.png') ? 'image/png' : 'image/jpeg';
        cert.signature_data = fileToDataUri(p, mime);
      }
      delete cert.signature_path;
    }

    res.json(cert);
  } catch (e) {
    console.error(e);
    res.status(500).json({ error: 'Verification unavailable' });
  }
});

router.get('/download/:id', async (req, res) => {
  try {
    const { rows } = await pool.query(
      `SELECT c.certificate_id, c.recipient_name, c.certificate_title, c.course_name,
              c.organization_name, c.description, c.issue_date, c.director_name,
              c.template_id, c.logo_path, c.signature_path, c.customization_data,
              c.qr_code, c.verification_status,
              t.template_code, t.orientation
       FROM certificates c
       INNER JOIN templates t ON t.id = c.template_id
       WHERE c.certificate_id = $1 AND c.verification_status = 'verified'
       LIMIT 1`,
      [req.params.id.toUpperCase()]
    );
    if (!rows[0]) return res.status(404).json({ error: 'Certificate not found' });
    const record = rows[0];
    const templateNum = parseInt(record.template_code.replace('template-', ''));
    const template = getTemplateById(templateNum);
    if (!template) return res.status(500).json({ error: 'Template unavailable' });

    const custom = record.customization_data
      ? (typeof record.customization_data === 'string' ? JSON.parse(record.customization_data) : record.customization_data)
      : {};
    const renderOptions = {};
    if (record.logo_path) {
      const p = path.join(__dirname, '../../', record.logo_path);
      if (fs.existsSync(p)) renderOptions.logo_data = fileToDataUri(p, record.logo_path.endsWith('.png') ? 'image/png' : 'image/jpeg');
    }
    if (record.signature_path) {
      const p = path.join(__dirname, '../../', record.signature_path);
      if (fs.existsSync(p)) renderOptions.signature_data = fileToDataUri(p, record.signature_path.endsWith('.png') ? 'image/png' : 'image/jpeg');
    }

    const markup = renderCertificate(template, record, custom, renderOptions);
    const isPortrait = record.orientation === 'portrait';
    const W = isPortrait ? '210mm' : '297mm';
    const H = isPortrait ? '297mm' : '210mm';

    // Resolve the actual border/accent colors for this certificate
    const colors = { ...template.colors };
    for (const key of ['background','border','heading','name','text','accent']) {
      if (custom[key] && /^#[0-9a-fA-F]{6}$/.test(custom[key])) colors[key] = custom[key];
    }
    // Helper: hex -> rgba string at given opacity
    function hexAlpha(hex, alpha) {
      const r = parseInt(hex.slice(1,3),16);
      const g = parseInt(hex.slice(3,5),16);
      const b = parseInt(hex.slice(5,7),16);
      return `rgba(${r},${g},${b},${alpha})`;
    }

    const qrSize = isPortrait ? '20mm' : '18mm';
    const qrBottom = isPortrait ? '14mm' : '8mm';
    const qrRight  = isPortrait ? '12mm' : '8mm';
    const qrHtml = record.qr_code
      ? `<img src="${record.qr_code}" style="position:absolute;bottom:${qrBottom};right:${qrRight};width:${qrSize};height:${qrSize};z-index:10" alt="Verify QR">`
      : '';
    const qrNudge = record.qr_code
      ? `.pdf-document .certificate-id-block{padding-right:${isPortrait ? '24mm' : '22mm'}}` : '';

    const html = `<!doctype html><html><head><meta charset="utf-8"><style>
${CERT_CSS}
/* PDF overrides — replace color-mix() with static rgba for Chromium compatibility */
.pdf-document .certificate::before{inset:2.4%;border:1px solid ${colors.border};z-index:-1}
.pdf-document .certificate::after{inset:3%;border:1px solid ${hexAlpha(colors.border,0.35)};z-index:-1}
.pdf-document .certificate-frame::before{inset:5.2%;border:1px solid ${hexAlpha(colors.border,0.42)}}
.pdf-document .certificate-frame::after{inset:0;background:
  radial-gradient(circle at 0 0,${colors.accent} 0 2px,transparent 3px),
  radial-gradient(circle at 100% 0,${colors.accent} 0 2px,transparent 3px),
  radial-gradient(circle at 0 100%,${colors.accent} 0 2px,transparent 3px),
  radial-gradient(circle at 100% 100%,${colors.accent} 0 2px,transparent 3px)}
.pdf-document .style-family-luxury .certificate-header{border-bottom:3px double ${colors.border}}
.pdf-document .style-family-modern .certificate-footer{border-top:1px solid ${hexAlpha(colors.border,0.45)}}
.pdf-document .style-family-recognition .certificate-main{border:1px dashed ${hexAlpha(colors.border,0.65)}}
.pdf-document .style-family-wedding .certificate::before{border-style:double;border-width:3px}
.pdf-document .layout-corners .certificate-inner{border-top:2px solid ${hexAlpha(colors.border,0.4)};border-bottom:2px solid ${hexAlpha(colors.border,0.4)}}
.pdf-document .layout-arch{background-image:radial-gradient(ellipse at 50% -40%,${hexAlpha(colors.accent,0.22)} 0 60%,transparent 61%)}
${qrNudge}
/* Page and certificate sizing */
*{box-sizing:border-box}
html,body{margin:0;padding:0;width:${W};height:${H};overflow:hidden;background:#fff;-webkit-print-color-adjust:exact;print-color-adjust:exact}
@page{size:A4 ${isPortrait ? 'portrait' : 'landscape'};margin:0}
.pdf-document .certificate{
  position:absolute;top:0;left:0;width:${W};height:${H};
  margin:0;padding:${isPortrait ? '14mm 12mm' : '10mm 12mm'};
  aspect-ratio:auto;overflow:hidden;page-break-inside:avoid;break-inside:avoid
}
.pdf-document .certificate-organization{font-size:14pt}
.pdf-document .certificate-title{font-size:${isPortrait ? '28pt' : '26pt'}}
.pdf-document .certificate-recipient{font-size:${isPortrait ? '36pt' : '34pt'}}
.pdf-document .certificate-course{font-size:${isPortrait ? '20pt' : '18pt'}}
.pdf-document .certificate-description{font-size:var(--body-size)}
.pdf-document .certificate-footer{font-size:9pt;min-height:${isPortrait ? '18%' : '15%'}}
.pdf-document .certificate-eyebrow,.pdf-document .certificate-award,.pdf-document .certificate-detail-label{font-size:7.5pt}
.pdf-document .certificate-spark{font-size:28pt}
.pdf-document .certificate-logo{width:var(--logo-size);height:var(--logo-size);object-fit:contain}
.pdf-document .certificate-signature{width:min(100%,150px);height:42px;object-fit:contain}
</style></head>
<body class="pdf-document" style="position:relative">${markup}${qrHtml}</body></html>`;

    const file = { content: html };
    const pdfOptions = {
      format: 'A4',
      landscape: !isPortrait,
      printBackground: true,
      margin: { top: 0, right: 0, bottom: 0, left: 0 },
      args: ['--no-sandbox', '--disable-setuid-sandbox', '--disable-dev-shm-usage', '--disable-gpu', '--single-process'],
    };
    const pdfBuffer = await htmlPdf.generatePdf(file, pdfOptions);

    res.setHeader('Content-Type', 'application/pdf');
    res.setHeader('Content-Disposition', `attachment; filename="blaze231-certificate-${record.certificate_id}.pdf"`);
    res.send(pdfBuffer);
  } catch (e) {
    console.error('PDF generation error:', e.message, e.stack);
    res.status(500).json({ error: 'PDF generation failed', detail: e.message });
  }
});

router.get('/png/:id', async (req, res) => {
  try {
    const { rows } = await pool.query(
      `SELECT c.certificate_id, c.recipient_name, c.certificate_title, c.course_name,
              c.organization_name, c.description, c.issue_date, c.director_name,
              c.logo_path, c.signature_path, c.customization_data, c.qr_code,
              t.template_code, t.orientation
       FROM certificates c
       INNER JOIN templates t ON t.id = c.template_id
       WHERE c.certificate_id = $1 AND c.verification_status = 'verified'
       LIMIT 1`,
      [req.params.id.toUpperCase()]
    );
    if (!rows[0]) return res.status(404).json({ error: 'Certificate not found' });
    const record = rows[0];
    const templateNum = parseInt(record.template_code.replace('template-', ''));
    const template = getTemplateById(templateNum);
    if (!template) return res.status(500).json({ error: 'Template unavailable' });

    const custom = record.customization_data
      ? (typeof record.customization_data === 'string' ? JSON.parse(record.customization_data) : record.customization_data)
      : {};
    const renderOptions = {};
    if (record.logo_path) {
      const p = path.join(__dirname, '../../', record.logo_path);
      if (fs.existsSync(p)) renderOptions.logo_data = fileToDataUri(p, record.logo_path.endsWith('.png') ? 'image/png' : 'image/jpeg');
    }
    if (record.signature_path) {
      const p = path.join(__dirname, '../../', record.signature_path);
      if (fs.existsSync(p)) renderOptions.signature_data = fileToDataUri(p, record.signature_path.endsWith('.png') ? 'image/png' : 'image/jpeg');
    }

    const markup = renderCertificate(template, record, custom, renderOptions);
    const isPortrait = record.orientation === 'portrait';
    // A4 at 150 dpi: landscape=1754×1240, portrait=1240×1754
    const PW = isPortrait ? 1240 : 1754;
    const PH = isPortrait ? 1754 : 1240;

    const colors = { ...template.colors };
    for (const key of ['background','border','heading','name','text','accent']) {
      if (custom[key] && /^#[0-9a-fA-F]{6}$/.test(custom[key])) colors[key] = custom[key];
    }
    function hexAlpha(hex, alpha) {
      const r = parseInt(hex.slice(1,3),16), g = parseInt(hex.slice(3,5),16), b = parseInt(hex.slice(5,7),16);
      return `rgba(${r},${g},${b},${alpha})`;
    }

    const qrSz  = Math.round(PW * 0.075);
    const qrPos = Math.round(PH * 0.025);
    const qrHtml = record.qr_code
      ? `<img src="${record.qr_code}" style="position:absolute;bottom:${qrPos}px;right:${qrPos}px;width:${qrSz}px;height:${qrSz}px;z-index:10" alt="Verify QR">`
      : '';
    const qrNudge = record.qr_code
      ? `.pdf-document .certificate-id-block{padding-right:${Math.round(PW * 0.09)}px}` : '';

    const PAD_Y = Math.round(PH * 0.05);
    const PAD_X = Math.round(PW * 0.045);

    const html = `<!doctype html><html><head><meta charset="utf-8"><style>
${CERT_CSS}
.pdf-document .certificate::before{inset:2.4%;border:1px solid ${colors.border};z-index:-1}
.pdf-document .certificate::after{inset:3%;border:1px solid ${hexAlpha(colors.border,0.35)};z-index:-1}
.pdf-document .certificate-frame::before{inset:5.2%;border:1px solid ${hexAlpha(colors.border,0.42)}}
.pdf-document .certificate-frame::after{inset:0;background:
  radial-gradient(circle at 0 0,${colors.accent} 0 2px,transparent 3px),
  radial-gradient(circle at 100% 0,${colors.accent} 0 2px,transparent 3px),
  radial-gradient(circle at 0 100%,${colors.accent} 0 2px,transparent 3px),
  radial-gradient(circle at 100% 100%,${colors.accent} 0 2px,transparent 3px)}
.pdf-document .style-family-luxury .certificate-header{border-bottom:3px double ${colors.border}}
.pdf-document .style-family-modern .certificate-footer{border-top:1px solid ${hexAlpha(colors.border,0.45)}}
.pdf-document .style-family-recognition .certificate-main{border:1px dashed ${hexAlpha(colors.border,0.65)}}
.pdf-document .layout-corners .certificate-inner{border-top:2px solid ${hexAlpha(colors.border,0.4)};border-bottom:2px solid ${hexAlpha(colors.border,0.4)}}
.pdf-document .layout-arch{background-image:radial-gradient(ellipse at 50% -40%,${hexAlpha(colors.accent,0.22)} 0 60%,transparent 61%)}
${qrNudge}
*{box-sizing:border-box}
html,body{margin:0;padding:0;width:${PW}px;height:${PH}px;overflow:hidden;background:#fff;-webkit-print-color-adjust:exact;print-color-adjust:exact}
.pdf-document .certificate{position:absolute;top:0;left:0;width:${PW}px;height:${PH}px;margin:0;padding:${PAD_Y}px ${PAD_X}px;aspect-ratio:auto;overflow:hidden}
.pdf-document .certificate-organization{font-size:${Math.round(PW*0.015)}px}
.pdf-document .certificate-title{font-size:${Math.round(PW*0.034)}px}
.pdf-document .certificate-recipient{font-size:${Math.round(PW*0.045)}px}
.pdf-document .certificate-course{font-size:${Math.round(PW*0.024)}px}
.pdf-document .certificate-description{font-size:${Math.round(PW*0.012)}px}
.pdf-document .certificate-footer{font-size:${Math.round(PW*0.011)}px;min-height:15%}
.pdf-document .certificate-eyebrow,.pdf-document .certificate-award,.pdf-document .certificate-detail-label{font-size:${Math.round(PW*0.009)}px}
.pdf-document .certificate-spark{font-size:${Math.round(PW*0.028)}px}
.pdf-document .certificate-logo{width:var(--logo-size);height:var(--logo-size);object-fit:contain}
.pdf-document .certificate-signature{width:min(100%,${Math.round(PW*0.09)}px);height:${Math.round(PH*0.038)}px;object-fit:contain}
</style></head>
<body class="pdf-document" style="position:relative">${markup}${qrHtml}</body></html>`;

    // Use shared browser launcher that finds system Chrome or html-pdf-node's bundled Chrome
    const browser = await getBrowser();
    const pg = await browser.newPage();
    await pg.setViewport({ width: PW, height: PH, deviceScaleFactor: 1 });
    await pg.setContent(html, { waitUntil: 'networkidle0' });
    const screenshot = await pg.screenshot({
      type: 'png',
      clip: { x: 0, y: 0, width: PW, height: PH },
      omitBackground: false,
    });
    await browser.close();

    res.setHeader('Content-Type', 'image/png');
    res.setHeader('Content-Disposition', `attachment; filename="blaze231-certificate-${record.certificate_id}.png"`);
    res.send(screenshot);
  } catch (e) {
    console.error('PNG generation error:', e.message, e.stack);
    res.status(500).json({ error: 'PNG generation failed', detail: e.message });
  }
});

module.exports = router;
