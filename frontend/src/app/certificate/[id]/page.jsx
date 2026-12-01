'use client';
import { useEffect, useState, useRef } from 'react';
import { useParams } from 'next/navigation';
import Link from 'next/link';
import { Nav, Footer } from '../../../components/Layout';
import Certificate from '../../../components/Certificate';
import { getTemplates } from '../../../lib/api';

const API = process.env.NEXT_PUBLIC_API_URL || 'http://localhost:4000';

export default function CertificatePage() {
  const { id } = useParams();
  const [record, setRecord] = useState(null);
  const [template, setTemplate] = useState(null);
  const [error, setError] = useState('');
  const [downloading, setDownloading] = useState(false);
  const certRef = useRef(null);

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

  async function captureCanvas() {
    const el = certRef.current?.querySelector('[data-certificate]');
    if (!el) throw new Error('Certificate element not found');

    // html2canvas cannot parse color-mix() — inject a style that overrides
    // all properties using it with safe fallbacks before capture
    const override = document.createElement('style');
    override.id = 'html2canvas-compat';
    override.textContent = `
      .certificate::after { border-color: transparent !important; }
      .certificate-frame::before { border-color: transparent !important; }
      .frame-inset::after { border-color: transparent !important; }
      .ornament-rays .certificate-spark { text-shadow: none !important; }
      .layout-sidebar .certificate-inner { background-image: none !important; }
      .layout-arch .certificate-inner { background-image: none !important; }
      .layout-corners .certificate-inner { border-top-color: transparent !important; border-bottom-color: transparent !important; }
      .layout-diagonal .certificate-inner { background-image: none !important; }
      .style-family-modern .certificate-footer { border-top-color: transparent !important; }
      .style-family-recognition .certificate-main { border-color: transparent !important; }
    `;
    document.head.appendChild(override);

    const html2canvas = (await import('html2canvas')).default;
    let canvas;
    try {
      canvas = await html2canvas(el, {
        scale: 3,
        useCORS: true,
        allowTaint: true,
        backgroundColor: null,
        logging: false,
      });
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
      link.download = `borbor-certificate-${id}.png`;
      link.href = canvas.toDataURL('image/png');
      link.click();
    } catch (e) {
      alert(`PNG download failed: ${e.message}`);
    } finally {
      setDownloading(false);
    }
  }

  async function downloadPdf() {
    setDownloading(true);
    try {
      const canvas = await captureCanvas();
      const { jsPDF } = await import('jspdf');
      const imgData = canvas.toDataURL('image/png');
      const isPortrait = template?.orientation === 'portrait';
      const pdf = new jsPDF({
        orientation: isPortrait ? 'portrait' : 'landscape',
        unit: 'mm',
        format: 'a4',
      });
      const pageW = pdf.internal.pageSize.getWidth();
      const pageH = pdf.internal.pageSize.getHeight();
      pdf.addImage(imgData, 'PNG', 0, 0, pageW, pageH);
      pdf.save(`borbor-certificate-${id}.pdf`);
    } catch (e) {
      alert(`PDF download failed: ${e.message}`);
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
              <button className="button button-primary" onClick={downloadPdf} disabled={downloading}>
                {downloading ? 'Saving…' : 'Download PDF →'}
              </button>
            </div>
          </div>
          <div className="issued-certificate-canvas" ref={certRef}>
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
