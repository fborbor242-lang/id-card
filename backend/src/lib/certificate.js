const { getTemplateById } = require('./db');

function certificateStyle(template, custom = {}) {
  const colors = { ...template.colors };
  for (const key of ['background','border','heading','name','text','accent']) {
    if (custom[key] && /^#[0-9a-fA-F]{6}$/.test(custom[key])) colors[key] = custom[key];
  }
  const validFonts = ['Georgia','Arial','Times New Roman','Trebuchet MS','Palatino Linotype'];
  const font = validFonts.includes(custom.font) ? custom.font : template.font;
  const fontSize = Math.max(12, Math.min(22, parseInt(custom.font_size) || 15));
  const logoSize = Math.max(48, Math.min(150, parseInt(custom.logo_size) || 92));
  return `--paper:${colors.background};--border:${colors.border};--heading:${colors.heading};--recipient:${colors.name};--ink:${colors.text};--accent:${colors.accent};--certificate-font:'${font}';--body-size:${fontSize}px;--logo-size:${logoSize}px`;
}

function renderCertificate(template, data, custom = {}, options = {}) {
  const logo = options.logo_data || null;
  const signature = options.signature_data || null;
  const fields = {
    organization_name: data.organization_name || 'Organization Name',
    certificate_title: data.certificate_title || 'Certificate of Achievement',
    recipient_name: data.recipient_name || 'Recipient Name',
    course_name: data.course_name || 'Course or Achievement',
    description: data.description || 'In recognition of dedication, achievement, and excellence.',
    issue_date: data.issue_date || new Date().toISOString().slice(0,10),
    director_name: data.director_name || 'Director or Instructor',
    certificate_id: data.certificate_id || 'B231-XXXXXXXXXX',
  };
  const ts = new Date(fields.issue_date);
  const formattedDate = isNaN(ts) ? fields.issue_date : ts.toLocaleDateString('en-US',{year:'numeric',month:'long',day:'numeric'});
  const namePosition = ['left','center','right'].includes(custom.logo_position) ? custom.logo_position : 'center';
  const sigPosition = ['left','center','right'].includes(custom.signature_position) ? custom.signature_position : 'center';
  const style = certificateStyle(template, custom);
  const esc = s => String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');

  return `<article class="certificate orientation-${template.orientation} layout-${template.layout} style-family-${template.style_family} frame-${template.frame} ornament-${template.ornament}" style="${esc(style)}" data-certificate>
    <div class="certificate-frame" aria-hidden="true"></div>
    <div class="certificate-spark" aria-hidden="true">✦</div>
    <div class="certificate-inner">
      <header class="certificate-header">
        ${logo ? `<img class="certificate-logo logo-position-${esc(namePosition)}" alt="Organization logo" src="${esc(logo)}">` : ''}
        <p class="certificate-organization">${esc(fields.organization_name)}</p>
        <p class="certificate-eyebrow">PROUDLY PRESENTS</p>
      </header>
      <section class="certificate-main">
        <p class="certificate-title">${esc(fields.certificate_title)}</p>
        <p class="certificate-award">THIS CERTIFICATE IS AWARDED TO</p>
        <h1 class="certificate-recipient">${esc(fields.recipient_name)}</h1>
        <span class="recipient-rule" aria-hidden="true"></span>
        <p class="certificate-course">${esc(fields.course_name)}</p>
        <p class="certificate-description">${esc(fields.description).replace(/\n/g,'<br>')}</p>
      </section>
      <footer class="certificate-footer">
        <div class="certificate-date-block">
          <span class="certificate-detail-label">DATE OF ISSUE</span>
          <span>${esc(formattedDate)}</span>
        </div>
        <div class="certificate-signature-block signature-position-${esc(sigPosition)}">
          ${signature ? `<img class="certificate-signature" alt="Authorized signature" src="${esc(signature)}">` : ''}
          <span class="signature-line"></span>
          <span class="certificate-director">${esc(fields.director_name)}</span>
          <span class="certificate-detail-label">DIRECTOR / INSTRUCTOR</span>
        </div>
        <div class="certificate-id-block">
          <span class="certificate-detail-label">CERTIFICATE ID</span>
          <span>${esc(fields.certificate_id)}</span>
        </div>
      </footer>
    </div>
  </article>`;
}

module.exports = { renderCertificate, certificateStyle };
