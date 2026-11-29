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
  const ts = new Date(fields.issue_date + 'T00:00:00');
  const formattedDate = isNaN(ts) ? fields.issue_date : ts.toLocaleDateString('en-US',{year:'numeric',month:'long',day:'numeric'});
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
          {logo && <img className={`certificate-logo logo-position-${namePos}`} alt="Organization logo" src={logo} />}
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
            {signature && <img className="certificate-signature" alt="Authorized signature" src={signature} />}
            <span className="signature-line" />
            <span className="certificate-director" data-cert-director>{fields.director_name}</span>
            <span className="certificate-detail-label">DIRECTOR / INSTRUCTOR</span>
          </div>
          <div className="certificate-id-block">
            <span className="certificate-detail-label">CERTIFICATE ID</span>
            <span data-cert-id>{fields.certificate_id}</span>
          </div>
        </footer>
      </div>
      {qrCode && (
        <img
          src={qrCode}
          alt="Scan to verify"
          style={{ position:'absolute', bottom:'3%', right:'3%', width:'8%', minWidth:40, maxWidth:80, zIndex:10 }}
        />
      )}
    </article>
  );
}
