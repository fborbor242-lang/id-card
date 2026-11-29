'use client';
import { useEffect, useState } from 'react';
import { useParams } from 'next/navigation';
import Link from 'next/link';
import { Nav, Footer } from '../../../components/Layout';
import Certificate from '../../../components/Certificate';
import { getTemplates, downloadUrl } from '../../../lib/api';

const API = process.env.NEXT_PUBLIC_API_URL || 'http://localhost:4000';

export default function CertificatePage() {
  const { id } = useParams();
  const [record, setRecord] = useState(null);
  const [template, setTemplate] = useState(null);
  const [error, setError] = useState('');
  const [downloading, setDownloading] = useState(false);

  useEffect(() => {
    async function load() {
      try {
        const res = await fetch(`${API}/api/certificates/verify/${id}`, { credentials: 'include' });
        const cert = await res.json();
        if (!res.ok) throw new Error(cert.error);
        setRecord(cert);
        const templates = await getTemplates();
        const t = templates.find(t => t.code === cert.template_code) || templates.find(t => t.name === cert.template_name);
        setTemplate(t || null);
      } catch (e) {
        setError(e.message);
      }
    }
    load();
  }, [id]);

  async function downloadPng() {
    setDownloading(true);
    try {
      // Server-side PNG via backend route — avoids html2canvas CSS/CORS limitations
      const url = `${API}/api/certificates/png/${id}`;
      const res = await fetch(url, { credentials: 'include' });
      if (!res.ok) {
        const err = await res.json().catch(() => ({}));
        throw new Error(err.error || 'Server PNG generation failed');
      }
      const blob = await res.blob();
      const link = document.createElement('a');
      link.download = `blaze231-certificate-${id}.png`;
      link.href = URL.createObjectURL(blob);
      link.click();
      URL.revokeObjectURL(link.href);
    } catch (e) {
      alert(`PNG download failed: ${e.message}`);
    } finally {
      setDownloading(false);
    }
  }

  if (error) return <><Nav /><main><div className="verify-wrap"><div className="verify-card"><h2>Not found</h2><p>{error}</p><Link className="button button-primary" href="/templates">Browse templates</Link></div></div></main><Footer /></>;
  if (!record) return <><Nav /><main><div style={{padding:'80px',textAlign:'center',color:'#647184'}}>Loading certificate…</div></main><Footer /></>;

  return (
    <>
      <Nav />
      <main>
        <div className="issued-certificate">
          <div className="issued-certificate-heading">
            <div>
              <span className="eyebrow">Certificate issued</span>
              <h1>{record.certificate_title}</h1>
              <p>Awarded to <strong>{record.recipient_name}</strong> by {record.organization_name}.</p>
            </div>
            <div className="issued-certificate-actions">
              <button className="button button-outline" onClick={() => window.print()}>Print</button>
              <button className="button button-outline" onClick={downloadPng} disabled={downloading}>
                {downloading ? 'Saving…' : 'Download PNG'}
              </button>
              <a className="button button-primary" href={downloadUrl(id)} target="_blank" rel="noreferrer">Download PDF →</a>
            </div>
          </div>
          <div className="issued-certificate-canvas">
            <div className={`certificate-stage${template?.orientation === 'portrait' ? ' portrait-stage' : ''}`}>
              {template
                ? <Certificate
                    template={template}
                    data={record}
                    custom={record.customization_data ? (typeof record.customization_data === 'string' ? JSON.parse(record.customization_data) : record.customization_data) : {}}
                  />
                : <div style={{padding:'40px',textAlign:'center',color:'#647184'}}>Loading preview…</div>
              }
            </div>
          </div>
          <p className="issued-certificate-back">
            <Link href="/templates">← Create another certificate</Link>
            {' · '}
            <Link href={`/verify?id=${id}`}>Verify this certificate</Link>
          </p>
        </div>
      </main>
      <Footer />
    </>
  );
}
