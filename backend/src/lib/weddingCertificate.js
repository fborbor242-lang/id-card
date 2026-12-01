function weddingCertificateStyle(template, custom = {}) {
  const colors = { ...template.colors };
  for (const key of ['background','border','heading','name','text','accent']) {
    if (custom[key] && /^#[0-9a-fA-F]{6}$/.test(custom[key])) colors[key] = custom[key];
  }
  return `--paper:${colors.background};--border:${colors.border};--heading:${colors.heading};--recipient:${colors.name};--ink:${colors.text};--accent:${colors.accent};--certificate-font:'Palatino Linotype';--body-size:14px;--logo-size:80px`;
}

function renderWeddingCertificate(template, data, options = {}) {
  const esc = s => String(s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');

  const weddingData = data.wedding_data || {};
  const brideName   = esc(weddingData.bride_name   || data.bride_name   || 'Bride Name');
  const groomName   = esc(weddingData.groom_name   || data.groom_name   || 'Groom Name');
  const venue       = esc(weddingData.venue        || data.venue        || '');
  const officiant   = esc(weddingData.officiant    || data.officiant    || '');
  const witnesses   = esc(weddingData.witness_names|| data.witness_names|| '');
  const message     = esc(weddingData.wedding_message || data.wedding_message || 'United in love, joined in life.');
  const certId      = esc(data.certificate_id || 'W231-XXXXXXXXXX');

  const rawDate = weddingData.wedding_date || data.wedding_date || data.issue_date || '';
  const dateStr = rawDate.length > 10 ? rawDate.slice(0, 10) : rawDate;
  const ts = new Date(dateStr + 'T00:00:00');
  const formattedDate = !isNaN(ts) ? ts.toLocaleDateString('en-US',{year:'numeric',month:'long',day:'numeric'}) : rawDate;

  const weddingTime = esc(weddingData.wedding_time || '');

  const bridePhoto = options.bride_photo_data || null;
  const groomPhoto = options.groom_photo_data || null;
  const bgImage    = options.background_image_data || null;
  const signature  = options.signature_data || null;

  const style = weddingCertificateStyle(template, {});

  const bgStyle = bgImage
    ? `background-image:url('${bgImage}');background-size:cover;background-position:center;background-repeat:no-repeat;`
    : '';

  const photoHtml = (photo, name, side) => photo
    ? `<div class="wedding-photo wedding-photo-${side}">
        <img src="${photo}" alt="${name} photograph" class="wedding-photo-img" />
        <span class="wedding-photo-label">${name}</span>
       </div>`
    : `<div class="wedding-photo wedding-photo-${side} wedding-photo-empty">
        <div class="wedding-photo-placeholder">${name.charAt(0)}</div>
        <span class="wedding-photo-label">${name}</span>
       </div>`;

  return `<article class="certificate wedding-certificate orientation-${template.orientation} layout-${template.layout} style-family-${template.style_family} frame-${template.frame} ornament-${template.ornament}" style="${esc(style)};${bgStyle}" data-certificate data-wedding>
  <div class="certificate-frame" aria-hidden="true"></div>
  <div class="wedding-overlay"></div>
  <div class="certificate-inner wedding-inner">
    <header class="certificate-header wedding-header">
      <div class="wedding-spark-row" aria-hidden="true"><span class="wedding-spark">❀</span><span class="wedding-line"></span><span class="wedding-spark">❀</span></div>
      <p class="certificate-eyebrow wedding-eyebrow">MARRIAGE CERTIFICATE</p>
      <p class="wedding-subhead">This certifies the union of</p>
    </header>

    <section class="certificate-main wedding-main">
      <div class="wedding-couple">
        ${photoHtml(bridePhoto, brideName, 'bride')}
        <div class="wedding-ampersand">❦</div>
        ${photoHtml(groomPhoto, groomName, 'groom')}
      </div>
      <p class="wedding-message">${message}</p>
    </section>

    <footer class="certificate-footer wedding-footer">
      <div class="wedding-detail-block">
        <span class="certificate-detail-label">DATE</span>
        <span class="wedding-detail-value">${formattedDate}${weddingTime ? ' · ' + weddingTime : ''}</span>
      </div>
      <div class="wedding-detail-block wedding-detail-center">
        ${venue ? `<span class="certificate-detail-label">VENUE</span><span class="wedding-detail-value">${venue}</span>` : ''}
        ${officiant ? `<span class="certificate-detail-label" style="margin-top:.4em">OFFICIANT</span><span class="wedding-detail-value">${officiant}</span>` : ''}
        ${witnesses ? `<span class="certificate-detail-label" style="margin-top:.4em">WITNESSES</span><span class="wedding-detail-value">${witnesses}</span>` : ''}
      </div>
      <div class="wedding-detail-block wedding-detail-right">
        ${signature ? `<img class="certificate-signature" alt="Signature" src="${signature}">` : '<span class="signature-line"></span>'}
        <span class="certificate-detail-label">CERTIFICATE NO.</span>
        <span class="wedding-detail-value">${certId}</span>
      </div>
    </footer>
    <div class="wedding-footer-rule" aria-hidden="true"><span>❀</span></div>
  </div>
</article>`;
}

module.exports = { renderWeddingCertificate, weddingCertificateStyle };
