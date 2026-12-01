'use client';
import { useEffect, useState, useRef } from 'react';
import { useRouter } from 'next/navigation';
import Link from 'next/link';
import { Nav, Footer, Flash } from '../../components/Layout';
import WeddingCertificate from '../../components/WeddingCertificate';
import { getWeddingTemplates } from '../../lib/api';
import { jsPDF } from 'jspdf';
import html2canvas from 'html2canvas';

const API = process.env.NEXT_PUBLIC_API_URL || 'http://localhost:4000';
const today = new Date().toISOString().slice(0,10);

const STEPS = ['Design','Details','Photos','Preview & Download'];

export default function WeddingStudio() {
  const router = useRouter();
  const [step, setStep] = useState(0);
  const [templates, setTemplates] = useState([]);
  const [selectedTemplate, setSelectedTemplate] = useState(null);
  const [error, setError] = useState('');
  const [submitting, setSubmitting] = useState(false);
  const [downloading, setDownloading] = useState(false);
  const [generatedId, setGeneratedId] = useState(null);
  const certRef = useRef(null);

  // Form state
  const [form, setForm] = useState({
    bride_name: '', groom_name: '', wedding_date: today, wedding_time: '',
    venue: '', officiant: '', witness_names: '', wedding_message: 'United in love, joined in life — forever and always.',
    certificate_number: '', issue_date: today,
  });

  // Photo state
  const [bridePreview, setBridePreview] = useState(null);
  const [groomPreview, setGroomPreview] = useState(null);
  const [bgPreview, setBgPreview] = useState(null);
  const [sigPreview, setSigPreview] = useState(null);
  const [brideFile, setBrideFile] = useState(null);
  const [groomFile, setGroomFile] = useState(null);
  const [bgFile, setBgFile] = useState(null);
  const [sigFile, setSigFile] = useState(null);

  useEffect(() => {
    getWeddingTemplates()
      .then(ts => { setTemplates(ts); if (ts.length > 0) setSelectedTemplate(ts[0]); })
      .catch(() => setError('Failed to load wedding designs'));
  }, []);

  const setF = (k, v) => setForm(f => ({ ...f, [k]: v }));

  function handlePhotoChange(e, setter, fileSetter) {
    const file = e.target.files?.[0];
    if (!file) return;
    fileSetter(file);
    setter(URL.createObjectURL(file));
  }

  function removePhoto(setter, fileSetter) {
    setter(null); fileSetter(null);
  }

  async function captureCanvas() {
    const el = certRef.current?.querySelector('[data-certificate]');
    if (!el) throw new Error('Certificate element not found');
    const override = document.createElement('style');
    override.textContent = `
      .certificate::after { border-color: transparent !important; }
      .certificate-frame::before { border-color: transparent !important; }
      .frame-inset::after { border-color: transparent !important; }
      .ornament-rays .certificate-spark { text-shadow: none !important; }
      .layout-sidebar .certificate-inner,
      .layout-arch .certificate-inner,
      .layout-diagonal .certificate-inner { background-image: none !important; }
      .layout-corners .certificate-inner { border-top-color: transparent !important; border-bottom-color: transparent !important; }
      .style-family-modern .certificate-footer { border-top-color: transparent !important; }
      .style-family-recognition .certificate-main { border-color: transparent !important; }
    `;
    document.head.appendChild(override);
    let canvas;
    try {
      canvas = await html2canvas(el, { scale: 3, useCORS: true, allowTaint: true, backgroundColor: '#ffffff', logging: false });
    } finally {
      document.head.removeChild(override);
    }
    return canvas;
  }

  async function downloadPng() {
    setDownloading(true);
    try {
      const canvas = await captureCanvas();
      const link = document.createElement('a');
      link.download = `borbor-wedding-${form.bride_name || 'certificate'}.png`;
      link.href = canvas.toDataURL('image/png');
      link.click();
    } catch (e) { alert(`PNG download failed: ${e.message}`); }
    finally { setDownloading(false); }
  }

  async function downloadPdf() {
    setDownloading(true);
    try {
      const canvas = await captureCanvas();
      const imgData = canvas.toDataURL('image/png');
      const isPortrait = selectedTemplate?.orientation === 'portrait';
      const pdf = new jsPDF({ orientation: isPortrait ? 'portrait' : 'landscape', unit: 'mm', format: 'a4' });
      const pageW = pdf.internal.pageSize.getWidth();
      const pageH = pdf.internal.pageSize.getHeight();
      pdf.addImage(imgData, 'PNG', 0, 0, pageW, pageH);
      pdf.save(`borbor-wedding-${form.bride_name || 'certificate'}.pdf`);
    } catch (e) { alert(`PDF download failed: ${e.message}`); }
    finally { setDownloading(false); }
  }

  async function handleGenerate() {
    if (!selectedTemplate) return setError('Please select a design');
    if (!form.bride_name.trim()) return setError('Bride name is required');
    if (!form.groom_name.trim()) return setError('Groom name is required');
    if (!form.wedding_date) return setError('Wedding date is required');

    setSubmitting(true); setError('');
    try {
      const fd = new FormData();
      fd.append('template_id', selectedTemplate.id);
      Object.entries(form).forEach(([k, v]) => fd.append(k, v));
      if (brideFile) fd.append('bride_photo', brideFile);
      if (groomFile) fd.append('groom_photo', groomFile);
      if (bgFile)    fd.append('background_image', bgFile);
      if (sigFile)   fd.append('signature', sigFile);

      const res = await fetch(`${API}/api/wedding/generate`, { method: 'POST', credentials: 'include', body: fd });
      const json = await res.json();
      if (!res.ok) throw new Error(json.error || json.detail || 'Generation failed');
      setGeneratedId(json.certificate_id);
      setStep(3);
    } catch (e) { setError(e.message); }
    finally { setSubmitting(false); }
  }

  const previewData = { ...form, certificate_id: generatedId || 'W231-PREVIEW', wedding_data: form };

  return (
    <>
      <Nav active="gallery" />
      <main>
        <div className="wedding-studio-hero">
          <span className="eyebrow">Wedding Certificate Studio</span>
          <h1>Create your wedding certificate.</h1>
          <p>Choose from {templates.length} exclusive wedding designs. Upload photos, personalize every detail, and download a print-ready A4 certificate.</p>
        </div>

        <div className="wedding-studio">
          {error && <Flash type="error" message={error} />}

          {/* Step indicator */}
          <div className="wedding-steps">
            {STEPS.map((s, i) => (
              <button key={s} className={`wedding-step${step === i ? ' active' : ''}`}
                onClick={() => i < step || i === 0 ? setStep(i) : null}
                style={{ cursor: i <= step ? 'pointer' : 'default' }}>
                {i + 1}. {s}
              </button>
            ))}
          </div>

          {/* STEP 0: Choose design */}
          {step === 0 && (
            <div>
              <div className="wedding-gallery-heading">
                <h2>Choose your wedding design ({templates.length} designs)</h2>
              </div>
              <div className="wedding-design-grid">
                {templates.map(t => (
                  <div key={t.id} className={`wedding-design-card${selectedTemplate?.id === t.id ? ' selected' : ''}`}
                    onClick={() => setSelectedTemplate(t)}>
                    <div className="wedding-design-preview">
                      <WeddingCertificate template={t} data={{ bride_name: 'Bride', groom_name: 'Groom', wedding_date: today, wedding_message: 'United in love' }} />
                    </div>
                    <div className="wedding-design-info">
                      <h3>{t.name}</h3>
                      <p className="wedding-design-meta">{t.orientation} · {t.layout}</p>
                    </div>
                  </div>
                ))}
              </div>
              <div style={{ marginTop: 24, display: 'flex', justifyContent: 'flex-end' }}>
                <button className="button button-wedding" disabled={!selectedTemplate} onClick={() => setStep(1)}>
                  Continue with "{selectedTemplate?.name}" →
                </button>
              </div>
            </div>
          )}

          {/* STEP 1: Details */}
          {step === 1 && (
            <div className="wedding-studio-layout">
              <div className="wedding-form-panel">
                <div className="wedding-form-section">
                  <h3><span className="section-icon">👰</span> Bride &amp; Groom</h3>
                  <div className="wedding-field-row">
                    <div className="wedding-field">
                      <label>Bride's full name *</label>
                      <input value={form.bride_name} onChange={e => setF('bride_name', e.target.value)} placeholder="e.g. Sarah Johnson" maxLength={180} />
                    </div>
                    <div className="wedding-field">
                      <label>Groom's full name *</label>
                      <input value={form.groom_name} onChange={e => setF('groom_name', e.target.value)} placeholder="e.g. Michael Borbor" maxLength={180} />
                    </div>
                  </div>
                </div>
                <div className="wedding-form-section">
                  <h3><span className="section-icon">💒</span> Wedding Details</h3>
                  <div className="wedding-field-row">
                    <div className="wedding-field">
                      <label>Wedding date *</label>
                      <input type="date" value={form.wedding_date} onChange={e => setF('wedding_date', e.target.value)} />
                    </div>
                    <div className="wedding-field">
                      <label>Wedding time <span className="wedding-field-optional">(optional)</span></label>
                      <input type="time" value={form.wedding_time} onChange={e => setF('wedding_time', e.target.value)} />
                    </div>
                  </div>
                  <div className="wedding-field">
                    <label>Venue <span className="wedding-field-optional">(optional)</span></label>
                    <input value={form.venue} onChange={e => setF('venue', e.target.value)} placeholder="e.g. St. Mary's Church, Accra" maxLength={300} />
                  </div>
                  <div className="wedding-field">
                    <label>Officiant's name <span className="wedding-field-optional">(optional)</span></label>
                    <input value={form.officiant} onChange={e => setF('officiant', e.target.value)} placeholder="e.g. Rev. Dr. Joseph Mensah" maxLength={180} />
                  </div>
                  <div className="wedding-field">
                    <label>Witness names <span className="wedding-field-optional">(optional)</span></label>
                    <input value={form.witness_names} onChange={e => setF('witness_names', e.target.value)} placeholder="e.g. Ama Asante, Kofi Boateng" maxLength={300} />
                  </div>
                </div>
                <div className="wedding-form-section">
                  <h3><span className="section-icon">📜</span> Certificate Details</h3>
                  <div className="wedding-field">
                    <label>Wedding message</label>
                    <textarea value={form.wedding_message} onChange={e => setF('wedding_message', e.target.value)} maxLength={1000} />
                  </div>
                  <div className="wedding-field-row">
                    <div className="wedding-field">
                      <label>Certificate number <span className="wedding-field-optional">(optional)</span></label>
                      <input value={form.certificate_number} onChange={e => setF('certificate_number', e.target.value)} placeholder="Generated automatically" maxLength={24} />
                    </div>
                    <div className="wedding-field">
                      <label>Issue date</label>
                      <input type="date" value={form.issue_date} onChange={e => setF('issue_date', e.target.value)} />
                    </div>
                  </div>
                </div>
                <div className="wedding-form-section">
                  <div style={{ display: 'flex', gap: 10, justifyContent: 'flex-end' }}>
                    <button className="button button-wedding-outline" onClick={() => setStep(0)}>← Back</button>
                    <button className="button button-wedding" onClick={() => setStep(2)}>Continue to Photos →</button>
                  </div>
                </div>
              </div>

              <aside className="wedding-preview-panel">
                <div className="wedding-preview-head"><h2>Live preview</h2><span style={{color:'#9a7080',fontSize:13}}>{selectedTemplate?.name}</span></div>
                <div className="wedding-preview-canvas" ref={certRef}>
                  <div className={`certificate-stage${selectedTemplate?.orientation === 'portrait' ? ' portrait-stage' : ''}`}>
                    {selectedTemplate && <WeddingCertificate template={selectedTemplate} data={previewData} bgImage={bgPreview} bridePhoto={bridePreview} groomPhoto={groomPreview} signature={sigPreview} />}
                  </div>
                </div>
              </aside>
            </div>
          )}

          {/* STEP 2: Photos */}
          {step === 2 && (
            <div className="wedding-studio-layout">
              <div className="wedding-form-panel">
                <div className="wedding-form-section">
                  <h3><span className="section-icon">📷</span> Bride &amp; Groom Photographs</h3>
                  <div className="wedding-photo-preview-row">
                    {/* Bride photo */}
                    <div className="wedding-photo-upload-box" style={{flex:1}} onClick={() => document.getElementById('bride-upload').click()}>
                      {bridePreview
                        ? <img src={bridePreview} alt="Bride" />
                        : <div style={{fontSize:28,opacity:.4}}>👰</div>
                      }
                      <span className="upload-label">Bride photo</span>
                      <span className="upload-name">{brideFile ? brideFile.name.slice(0,18) : 'Click to upload'}</span>
                      <input id="bride-upload" type="file" accept="image/png,image/jpeg,image/webp" style={{display:'none'}}
                        onChange={e => handlePhotoChange(e, setBridePreview, setBrideFile)} />
                    </div>
                    {/* Groom photo */}
                    <div className="wedding-photo-upload-box" style={{flex:1}} onClick={() => document.getElementById('groom-upload').click()}>
                      {groomPreview
                        ? <img src={groomPreview} alt="Groom" />
                        : <div style={{fontSize:28,opacity:.4}}>🤵</div>
                      }
                      <span className="upload-label">Groom photo</span>
                      <span className="upload-name">{groomFile ? groomFile.name.slice(0,18) : 'Click to upload'}</span>
                      <input id="groom-upload" type="file" accept="image/png,image/jpeg,image/webp" style={{display:'none'}}
                        onChange={e => handlePhotoChange(e, setGroomPreview, setGroomFile)} />
                    </div>
                  </div>
                  <div style={{display:'flex',gap:8,marginTop:8}}>
                    {bridePreview && <button className="wedding-photo-remove" onClick={() => removePhoto(setBridePreview, setBrideFile)}>✕ Remove bride photo</button>}
                    {groomPreview && <button className="wedding-photo-remove" onClick={() => removePhoto(setGroomPreview, setGroomFile)}>✕ Remove groom photo</button>}
                  </div>
                </div>

                <div className="wedding-form-section">
                  <h3><span className="section-icon">🖼️</span> Background Image <span className="wedding-field-optional">(optional)</span></h3>
                  <p style={{fontSize:12,color:'#9a7080',marginBottom:10}}>Upload a wedding flyer or image to use as the certificate background. It will fill the full A4 page.</p>
                  <div className={`wedding-bg-upload${bgPreview ? ' has-image' : ''}`} onClick={() => document.getElementById('bg-upload').click()}>
                    {bgPreview && <img className="wedding-bg-preview" src={bgPreview} alt="Background preview" />}
                    <span className="wedding-bg-label">{bgFile ? bgFile.name.slice(0,30) : '+ Upload background image (PNG, JPG, WebP)'}</span>
                    <input id="bg-upload" type="file" accept="image/png,image/jpeg,image/webp" style={{display:'none'}}
                      onChange={e => handlePhotoChange(e, setBgPreview, setBgFile)} />
                  </div>
                  {bgPreview && <button className="wedding-photo-remove" onClick={() => removePhoto(setBgPreview, setBgFile)}>✕ Remove background</button>}
                </div>

                <div className="wedding-form-section">
                  <h3><span className="section-icon">✍️</span> Signature <span className="wedding-field-optional">(optional)</span></h3>
                  <div className={`wedding-bg-upload${sigPreview ? ' has-image' : ''}`} onClick={() => document.getElementById('sig-upload').click()}>
                    {sigPreview && <img src={sigPreview} alt="Signature" style={{height:40,objectFit:'contain',marginBottom:4}} />}
                    <span className="wedding-bg-label">{sigFile ? sigFile.name.slice(0,30) : '+ Upload signature image (PNG, JPG)'}</span>
                    <input id="sig-upload" type="file" accept="image/png,image/jpeg" style={{display:'none'}}
                      onChange={e => handlePhotoChange(e, setSigPreview, setSigFile)} />
                  </div>
                  {sigPreview && <button className="wedding-photo-remove" onClick={() => removePhoto(setSigPreview, setSigFile)}>✕ Remove signature</button>}
                </div>

                <div className="wedding-form-section">
                  <div style={{ display: 'flex', gap: 10, justifyContent: 'flex-end' }}>
                    <button className="button button-wedding-outline" onClick={() => setStep(1)}>← Back</button>
                    <button className="button button-wedding" onClick={handleGenerate} disabled={submitting}>
                      {submitting ? 'Generating…' : 'Generate Certificate →'}
                    </button>
                  </div>
                </div>
              </div>

              <aside className="wedding-preview-panel">
                <div className="wedding-preview-head"><h2>Live preview</h2><span style={{color:'#9a7080',fontSize:13}}>{selectedTemplate?.name}</span></div>
                <div className="wedding-preview-canvas" ref={certRef}>
                  <div className={`certificate-stage${selectedTemplate?.orientation === 'portrait' ? ' portrait-stage' : ''}`}>
                    {selectedTemplate && <WeddingCertificate template={selectedTemplate} data={previewData} bgImage={bgPreview} bridePhoto={bridePreview} groomPhoto={groomPreview} signature={sigPreview} />}
                  </div>
                </div>
              </aside>
            </div>
          )}

          {/* STEP 3: Preview & Download */}
          {step === 3 && (
            <div className="wedding-result-wrap">
              <div className="wedding-result-heading">
                <span className="eyebrow">Certificate ready</span>
                <h1>🎉 {form.bride_name} &amp; {form.groom_name}</h1>
                <p style={{color:'#6e5560',marginTop:6}}>Your wedding certificate has been generated.{generatedId ? ` Certificate ID: ${generatedId}` : ''}</p>
                <div className="wedding-result-actions">
                  <button className="button button-outline" onClick={() => window.print()}>Print</button>
                  <button className="button button-outline button-wedding-outline" onClick={downloadPng} disabled={downloading}>
                    {downloading ? 'Saving…' : 'Download PNG'}
                  </button>
                  <button className="button button-wedding" onClick={downloadPdf} disabled={downloading}>
                    {downloading ? 'Saving…' : 'Download PDF →'}
                  </button>
                  <button className="button button-outline" onClick={() => { setStep(0); setGeneratedId(null); }}>Create another</button>
                </div>
              </div>
              <div className="wedding-result-canvas" ref={certRef}>
                <div className={`certificate-stage${selectedTemplate?.orientation === 'portrait' ? ' portrait-stage' : ''}`}>
                  {selectedTemplate && <WeddingCertificate template={selectedTemplate} data={{ ...previewData, certificate_id: generatedId || 'W231-PREVIEW' }} bgImage={bgPreview} bridePhoto={bridePreview} groomPhoto={groomPreview} signature={sigPreview} />}
                </div>
              </div>
              {generatedId && (
                <p style={{marginTop:16,textAlign:'center',color:'#9a7080',fontSize:13}}>
                  <Link href={`/verify?id=${generatedId}`} style={{color:'#b76e79'}}>Verify this certificate</Link>
                  {' · '}
                  <Link href="/wedding" style={{color:'#b76e79'}}>Create another</Link>
                </p>
              )}
            </div>
          )}
        </div>
      </main>
      <Footer />
    </>
  );
}
