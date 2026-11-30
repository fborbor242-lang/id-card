'use client';
export const dynamic = 'force-dynamic';
import { Suspense, useEffect, useState } from 'react';
import { useParams, useSearchParams, useRouter } from 'next/navigation';
import Link from 'next/link';
import { Nav, Footer, Flash } from '../../../components/Layout';
import Certificate from '../../../components/Certificate';
import { getTemplate } from '../../../lib/api';

const API = process.env.NEXT_PUBLIC_API_URL || 'http://localhost:4000';
const FONTS = ['Georgia','Arial','Times New Roman','Trebuchet MS','Palatino Linotype'];
const today = new Date().toISOString().slice(0,10);

function CreateContent() {
  const { id } = useParams();
  const searchParams = useSearchParams();
  const router = useRouter();
  const mode = searchParams.get('mode') === 'custom' ? 'custom' : 'quick';

  const [template, setTemplate] = useState(null);
  const [error, setError] = useState('');
  const [submitting, setSubmitting] = useState(false);
  const [logoPreview, setLogoPreview] = useState(null);
  const [sigPreview, setSigPreview] = useState(null);

  const [data, setData] = useState({
    recipient_name: '', certificate_title: 'Certificate of Achievement',
    course_name: '', organization_name: '', description: '',
    issue_date: today, director_name: '', certificate_id: '',
  });
  const [custom, setCustom] = useState({});

  useEffect(() => {
    getTemplate(id).then(t => {
      setTemplate(t);
      setCustom({ ...t.colors, font: t.font, font_size: 15, logo_size: 92, logo_position: 'center', signature_position: 'center' });
    }).catch(() => setError('Template not found'));
  }, [id]);

  const set = (field, val) => setData(d => ({ ...d, [field]: val }));
  const setC = (field, val) => setCustom(c => ({ ...c, [field]: val }));

  async function handleSubmit(e) {
    e.preventDefault();
    setSubmitting(true);
    setError('');
    try {
      const form = new FormData(e.target);
      form.append('template_id', id);
      form.append('mode', mode);
      const res = await fetch(`${API}/api/certificates/generate`, { method: 'POST', credentials: 'include', body: form });
      const json = await res.json();
      if (!res.ok) throw new Error(json.error);
      router.push(`/certificate/${json.certificate_id}`);
    } catch (e) {
      setError(e.message);
      setSubmitting(false);
    }
  }

  if (!template && !error) return <><Nav /><main><div style={{padding:'60px',textAlign:'center'}}>Loading…</div></main><Footer /></>;
  if (error && !template) return <><Nav /><main><div style={{padding:'60px',textAlign:'center'}}>{error}</div></main><Footer /></>;

  return (
    <>
      <Nav active="gallery" />
      <main>
        <div className="workspace">
          <div className="workspace-heading">
            <div>
              <span className="eyebrow">{template.category} · {template.orientation}</span>
              <h1>{template.name}</h1>
              <p>Add the certificate details below. Your preview updates as you work.</p>
            </div>
            <nav className="mode-switch">
              <Link className={mode === 'quick' ? 'active' : ''} href={`/create/${id}?mode=quick`}>Quick generate</Link>
              <Link className={mode === 'custom' ? 'active' : ''} href={`/create/${id}?mode=custom`}>Customize design</Link>
            </nav>
          </div>
          {error && <Flash type="error" message={error} />}
          <div className="create-grid">
            <section className="form-panel">
              <div className="panel-heading"><h2>Certificate information</h2><small>Required fields are marked *</small></div>
              <form onSubmit={handleSubmit} encType="multipart/form-data">
                <input type="hidden" name="mode" value={mode} />
                <div className="form-grid">
                  <div className="field field-full"><label>Recipient's full name *</label><input name="recipient_name" maxLength={180} required placeholder="e.g. Alex Morgan" value={data.recipient_name} onChange={e => set('recipient_name', e.target.value)} /></div>
                  <div className="field"><label>Certificate title *</label><input name="certificate_title" maxLength={180} required value={data.certificate_title} onChange={e => set('certificate_title', e.target.value)} /></div>
                  <div className="field"><label>Course or achievement *</label><input name="course_name" maxLength={180} required placeholder="e.g. Leadership & Innovation" value={data.course_name} onChange={e => set('course_name', e.target.value)} /></div>
                  <div className="field field-full"><label>Organization or institution *</label><input name="organization_name" maxLength={180} required placeholder="Your organization" value={data.organization_name} onChange={e => set('organization_name', e.target.value)} /></div>
                  <div className="field field-full"><label>Certificate description <span className="optional">(optional)</span></label><textarea name="description" maxLength={1000} placeholder="A short message recognizing this achievement" value={data.description} onChange={e => set('description', e.target.value)} /></div>
                  <div className="field"><label>Date of issue *</label><input name="issue_date" type="date" required value={data.issue_date} onChange={e => set('issue_date', e.target.value)} /></div>
                  <div className="field"><label>Director's or instructor's name *</label><input name="director_name" maxLength={180} required placeholder="Authorized signatory" value={data.director_name} onChange={e => set('director_name', e.target.value)} /></div>
                  <div className="field field-full"><label>Certificate ID <span className="optional">(optional)</span></label><input name="certificate_id" maxLength={24} pattern="[A-Za-z0-9\-]{4,24}" placeholder="Generated automatically" value={data.certificate_id} onChange={e => set('certificate_id', e.target.value)} /></div>
                  <div className="field"><label>Organization logo <span className="optional">(optional)</span></label><input name="logo" type="file" accept="image/png,image/jpeg" onChange={e => { const f = e.target.files[0]; setLogoPreview(f ? URL.createObjectURL(f) : null); }} /><span className="field-help">PNG or JPEG, up to 2 MB.</span></div>
                  <div className="field"><label>Signature image <span className="optional">(optional)</span></label><input name="signature" type="file" accept="image/png,image/jpeg" onChange={e => { const f = e.target.files[0]; setSigPreview(f ? URL.createObjectURL(f) : null); }} /><span className="field-help">PNG or JPEG, up to 2 MB.</span></div>
                </div>

                {mode === 'custom' && (
                  <section className="customization-panel">
                    <div className="panel-heading"><h2>Personalize your design</h2><button type="button" className="button button-outline button-small" onClick={() => setCustom({ ...template.colors, font: template.font, font_size: 15, logo_size: 92, logo_position: 'center', signature_position: 'center' })}>Reset design</button></div>
                    <div className="color-grid">
                      {[['background','Background'],['border','Border'],['heading','Headings'],['name','Recipient name'],['text','Body text'],['accent','Accent']].map(([k,l]) => (
                        <div key={k} className="field field-color"><label>{l} color</label><input name={`custom_${k}`} type="color" value={custom[k] || '#000000'} onChange={e => setC(k, e.target.value)} /></div>
                      ))}
                      <div className="field"><label>Font family</label><select name="custom_font" value={custom.font || 'Georgia'} onChange={e => setC('font', e.target.value)}>{FONTS.map(f => <option key={f} value={f}>{f}</option>)}</select></div>
                      <div className="field"><label>Body text size</label><select name="custom_font_size" value={custom.font_size || 15} onChange={e => setC('font_size', parseInt(e.target.value))}>{[12,13,14,15,16,17,18,19,20,21,22].map(s => <option key={s} value={s}>{s} px</option>)}</select></div>
                      <div className="field"><label>Logo size</label><select name="custom_logo_size" value={custom.logo_size || 92} onChange={e => setC('logo_size', parseInt(e.target.value))}>{[48,64,80,92,110,130,150].map(s => <option key={s} value={s}>{s} px</option>)}</select></div>
                      <div className="field"><label>Logo alignment</label><select name="custom_logo_position" value={custom.logo_position || 'center'} onChange={e => setC('logo_position', e.target.value)}><option value="center">Center</option><option value="left">Left</option><option value="right">Right</option></select></div>
                      <div className="field"><label>Signature alignment</label><select name="custom_signature_position" value={custom.signature_position || 'center'} onChange={e => setC('signature_position', e.target.value)}><option value="center">Center</option><option value="left">Left</option><option value="right">Right</option></select></div>
                    </div>
                  </section>
                )}

                <button className="button button-primary form-submit" type="submit" disabled={submitting}>
                  {submitting ? 'Generating…' : 'Generate and download PDF →'}
                </button>
                <p className="helper-copy">By generating a certificate, you agree that the information will be stored for verification.</p>
              </form>
            </section>
            <aside className="preview-panel">
              <div className="preview-head"><h2>Live certificate preview</h2><span>A4 · {template.orientation.toUpperCase()}</span></div>
              <div className="preview-canvas">
                <div className={`certificate-stage${template.orientation === 'portrait' ? ' portrait-stage' : ''}`}>
                  <Certificate template={template} data={data} custom={mode === 'custom' ? custom : {}} logo={logoPreview} signature={sigPreview} />
                </div>
              </div>
              <div className="preview-note">The final PDF includes a unique certificate ID for verification.</div>
            </aside>
          </div>
        </div>
      </main>
      <Footer />
    </>
  );
}

export default function Create() {
  return (
    <Suspense fallback={<><Nav /><main><div style={{padding:'60px',textAlign:'center'}}>Loading…</div></main><Footer /></>}>
      <CreateContent />
    </Suspense>
  );
}
