'use client';

function getCertStyle(template, custom = {}) {
  const colors = { ...template.colors };
  for (const key of ['background','border','heading','name','text','accent']) {
    if (custom[key] && /^#[0-9a-fA-F]{6}$/.test(custom[key])) colors[key] = custom[key];
  }
  const validFonts = ['Georgia','Arial','Times New Roman','Trebuchet MS','Palatino Linotype'];
  const font = validFonts.includes(custom.font) ? custom.font : template.font;
  const fontSize = Math.max(12, Math.min(22, parseInt(custom.font_size) || 15));
  const logoSize = Math.max(48, Math.min(150, parseInt(custom.logo_size) || 92));
  return {
    '--paper': colors.background,
    '--border': colors.border,
    '--heading': colors.heading,
    '--recipient': colors.name,
    '--ink': colors.text,
    '--accent': colors.accent,
    '--certificate-font': `'${font}'`,
    '--body-size': `${fontSize}px`,
    '--logo-size': `${logoSize}px`,
  };
}

export default function Certificate({ template, data = {}, custom = {}, logo = null, signature = null, qrCode = null }) {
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

  // Normalize date — handle both YYYY-MM-DD and full ISO strings from the API
  const rawDate = fields.issue_date;
  const dateStr = rawDate && rawDate.length > 10 ? rawDate.slice(0, 10) : rawDate;
  const ts = new Date(dateStr + 'T00:00:00');
  const formattedDate = !isNaN(ts) ? ts.toLocaleDateString('en-US',{year:'numeric',month:'long',day:'numeric'}) : rawDate;

  // Use data URIs from API if direct props not provided
  const resolvedLogo = logo || data.logo_data || null;
  const resolvedSignature = signature || data.signature_data || null;
  const resolvedQr = qrCode || data.qr_code || null;

  const namePos = ['left','center','right'].includes(custom.logo_position) ? custom.logo_position : 'center';
  const sigPos = ['left','center','right'].includes(custom.signature_position) ? custom.signature_position : 'center';

  return (
    <article
      className={`certificate orientation-${template.orientation} layout-${template.layout} style-family-${template.style_family} frame-${template.frame} ornament-${template.ornament}`}
      style={getCertStyle(template, custom)}
      data-certificate
    >
      <div className="certificate-frame" aria-hidden="true" />
      <div className="certificate-spark" aria-hidden="true">✦</div>
      <div className="certificate-inner">
        <header className="certificate-header">
          {resolvedLogo && <img className={`certificate-logo logo-position-${namePos}`} alt="Organization logo" src={resolvedLogo} />}
          <p className="certificate-organization" data-cert-organization>{fields.organization_name}</p>
          <p className="certificate-eyebrow">PROUDLY PRESENTS</p>
        </header>
        <section className="certificate-main">
          <p className="certificate-title" data-cert-title>{fields.certificate_title}</p>
          <p className="certificate-award">THIS CERTIFICATE IS AWARDED TO</p>
          <h1 className="certificate-recipient" data-cert-recipient>{fields.recipient_name}</h1>
          <span className="recipient-rule" aria-hidden="true" />
          <p className="certificate-course" data-cert-course>{fields.course_name}</p>
          <p className="certificate-description" data-cert-description>{fields.description}</p>
        </section>
        <footer className="certificate-footer">
          <div className="certificate-date-block">
            <span className="certificate-detail-label">DATE OF ISSUE</span>
            <span data-cert-date>{formattedDate}</span>
          </div>
          <div className={`certificate-signature-block signature-position-${sigPos}`}>
            {resolvedSignature && <img className="certificate-signature" alt="Authorized signature" src={resolvedSignature} />}
            <span className="signature-line" />
            <span className="certificate-director" data-cert-director>{fields.director_name}</span>
            <span className="certificate-detail-label">DIRECTOR / INSTRUCTOR</span>
          </div>
          <div className="certificate-id-block" style={resolvedQr ? { paddingRight: '10%' } : {}}>
            <span className="certificate-detail-label">CERTIFICATE ID</span>
            <span data-cert-id>{fields.certificate_id}</span>
            {resolvedQr && (
              <img
                src={resolvedQr}
                alt="Scan to verify"
                style={{ width: '28%', maxWidth: 56, minWidth: 32, marginTop: '0.4em' }}
              />
            )}
          </div>
        </footer>
      </div>
    </article>
  );
}
