'use client';

function getWeddingStyle(template, bgImage) {
  const c = template.colors;
  const base = {
    '--paper': c.background,
    '--border': c.border,
    '--heading': c.heading,
    '--recipient': c.name,
    '--ink': c.text,
    '--accent': c.accent,
    '--certificate-font': "'Palatino Linotype'",
    '--body-size': '14px',
    '--logo-size': '80px',
  };
  if (bgImage) {
    base.backgroundImage = `url('${bgImage}')`;
    base.backgroundSize = 'cover';
    base.backgroundPosition = 'center';
    base.backgroundRepeat = 'no-repeat';
  }
  return base;
}

export default function WeddingCertificate({ template, data = {}, bgImage = null, bridePhoto = null, groomPhoto = null, signature = null }) {
  const wd = data.wedding_data || data;

  const brideName = wd.bride_name || data.bride_name || 'Bride Name';
  const groomName = wd.groom_name || data.groom_name || 'Groom Name';
  const venue     = wd.venue || data.venue || '';
  const officiant = wd.officiant || data.officiant || '';
  const witnesses = wd.witness_names || data.witness_names || '';
  const message   = wd.wedding_message || data.wedding_message || 'United in love, joined in life.';
  const certId    = data.certificate_id || 'W231-XXXXXXXXXX';
  const weddingTime = wd.wedding_time || '';

  const rawDate = wd.wedding_date || data.wedding_date || data.issue_date || new Date().toISOString().slice(0,10);
  const dateStr = rawDate.length > 10 ? rawDate.slice(0,10) : rawDate;
  const ts = new Date(dateStr + 'T00:00:00');
  const formattedDate = !isNaN(ts) ? ts.toLocaleDateString('en-US',{year:'numeric',month:'long',day:'numeric'}) : rawDate;

  const resolvedBride = bridePhoto || data.bride_photo_data || null;
  const resolvedGroom = groomPhoto || data.groom_photo_data || null;
  const resolvedBg    = bgImage    || data.background_image_data || null;
  const resolvedSig   = signature  || data.signature_data || null;

  const PhotoSlot = ({ photo, name, side }) => (
    <div className={`wedding-photo wedding-photo-${side}`}>
      {photo
        ? <img src={photo} alt={`${name} photograph`} className="wedding-photo-img" />
        : <div className="wedding-photo-placeholder">{name.charAt(0)}</div>
      }
      <span className="wedding-photo-label">{name}</span>
    </div>
  );

  return (
    <article
      className={`certificate wedding-certificate orientation-${template.orientation} layout-${template.layout} style-family-${template.style_family} frame-${template.frame} ornament-${template.ornament}`}
      style={getWeddingStyle(template, resolvedBg)}
      data-certificate
      data-wedding
    >
      <div className="certificate-frame" aria-hidden="true" />
      <div className="wedding-overlay" />
      <div className="certificate-inner wedding-inner">
        <header className="certificate-header wedding-header">
          <div className="wedding-spark-row" aria-hidden="true">
            <span className="wedding-spark">❀</span>
            <span className="wedding-line" />
            <span className="wedding-spark">❀</span>
          </div>
          <p className="certificate-eyebrow wedding-eyebrow">MARRIAGE CERTIFICATE</p>
          <p className="wedding-subhead">This certifies the union of</p>
        </header>

        <section className="certificate-main wedding-main">
          <div className="wedding-couple">
            <PhotoSlot photo={resolvedBride} name={brideName} side="bride" />
            <div className="wedding-ampersand">❦</div>
            <PhotoSlot photo={resolvedGroom} name={groomName} side="groom" />
          </div>
          <p className="wedding-message">{message}</p>
        </section>

        <footer className="certificate-footer wedding-footer">
          <div className="wedding-detail-block">
            <span className="certificate-detail-label">DATE</span>
            <span className="wedding-detail-value">{formattedDate}{weddingTime ? ` · ${weddingTime}` : ''}</span>
          </div>
          <div className="wedding-detail-block wedding-detail-center">
            {venue && <><span className="certificate-detail-label">VENUE</span><span className="wedding-detail-value">{venue}</span></>}
            {officiant && <><span className="certificate-detail-label" style={{marginTop:'.4em'}}>OFFICIANT</span><span className="wedding-detail-value">{officiant}</span></>}
            {witnesses && <><span className="certificate-detail-label" style={{marginTop:'.4em'}}>WITNESSES</span><span className="wedding-detail-value">{witnesses}</span></>}
          </div>
          <div className="wedding-detail-block wedding-detail-right">
            {resolvedSig
              ? <img className="certificate-signature" alt="Signature" src={resolvedSig} />
              : <span className="signature-line" />
            }
            <span className="certificate-detail-label">CERTIFICATE NO.</span>
            <span className="wedding-detail-value">{certId}</span>
          </div>
        </footer>
        <div className="wedding-footer-rule" aria-hidden="true"><span>❀</span></div>
      </div>
    </article>
  );
}
