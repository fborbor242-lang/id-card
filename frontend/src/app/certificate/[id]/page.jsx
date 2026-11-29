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

  useEffect(() => {
    async function load() {
      try {
        const res = await fetch(`${API}/api/certificates/verify/${id}`, { credentials: 'include' });
        const cert = await res.json();
        if (!res.ok) throw new Error(cert.error);
        setRecord(cert);
        const templates = await getTemplates();
        const t = templates.find(t => t.name === cert.template_name);
        setTemplate(t || null);
      } catch (e) {
        setError(e.message);
      }
    }
    load();
  }, [id]);

  if (error) return <><Nav /><main><div style={{padding:'60px',textAlign:'center'}}>{error}</div></main><Footer /></>;
  if (!record) return <><Nav /><main><div style={{padding:'60px',textAlign:'center'}}>Loading…</div></main><Footer /></>;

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
              <button className="button button-outline" onClick={() => window.print()}>Print certificate</button>
              <a className="button button-primary" href={downloadUrl(id)} target="_blank" rel="noreferrer">Download PDF →</a>
            </div>
          </div>
          <div className="issued-certificate-canvas">
            <div className={`certificate-stage${template?.orientation === 'portrait' ? ' portrait-stage' : ''}`}>
              {template ? <Certificate template={template} data={record} /> : <div style={{padding:'40px',textAlign:'center'}}>Loading preview…</div>}
            </div>
          </div>
          <p className="issued-certificate-back">
            <Link href="/templates">← Create another certificate</Link> · <Link href={`/verify?id=${id}`}>Verify this certificate</Link>
          </p>
        </div>
      </main>
      <Footer />
    </>
  );
}
