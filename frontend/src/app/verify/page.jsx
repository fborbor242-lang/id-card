'use client';
export const dynamic = 'force-dynamic';
import { Suspense, useState, useEffect } from 'react';
import { useSearchParams, useRouter } from 'next/navigation';
import { Nav, Footer } from '../../components/Layout';
import { verifyCertificate, downloadUrl } from '../../lib/api';

function VerifyContent() {
  const searchParams = useSearchParams();
  const router = useRouter();
  const [query, setQuery] = useState(searchParams.get('id') || '');
  const [result, setResult] = useState(null);
  const [error, setError] = useState('');
  const [loading, setLoading] = useState(false);

  useEffect(() => {
    const id = searchParams.get('id');
    if (id) { setQuery(id); doVerify(id); }
  }, []);

  async function doVerify(id) {
    setLoading(true); setResult(null); setError('');
    try {
      const data = await verifyCertificate(id);
      setResult(data);
    } catch (e) {
      setError(e.message === 'Certificate not found' ? 'not_found' : 'error');
    } finally { setLoading(false); }
  }

  function handleSubmit(e) {
    e.preventDefault();
    if (!query.trim()) return;
    router.push(`/verify?id=${encodeURIComponent(query.trim())}`);
    doVerify(query.trim());
  }

  const isVerified = result?.verification_status === 'verified';

  return (
    <section className="verify-wrap">
      <div className="verify-card">
        <span className="eyebrow">Blaze231 verification</span>
        <h1>Verify a certificate.</h1>
        <p>Enter the unique certificate ID to confirm an issued certificate record.</p>
        <form className="verify-form" onSubmit={handleSubmit}>
          <input maxLength={24} required placeholder="e.g. B231-AB12CD34EF" value={query} onChange={e => setQuery(e.target.value.toUpperCase())} aria-label="Certificate ID" />
          <button className="button button-primary" type="submit" disabled={loading}>{loading ? 'Checking…' : 'Verify ID'}</button>
        </form>
        {error === 'not_found' && <div className="verify-result invalid"><h2>Certificate not found</h2><p>No certificate with this ID exists in the official records.</p></div>}
        {error === 'error' && <div className="verify-result invalid"><h2>Unable to verify right now</h2><p>Verification is temporarily unavailable. Please try again later.</p></div>}
        {result && (
          <div className={`verify-result${isVerified ? '' : ' invalid'}`}>
            <h2>{isVerified ? 'Certificate verified' : 'Certificate revoked'}</h2>
            <dl>
              <dt>Status</dt><dd>{isVerified ? 'Valid and verified' : 'Revoked — this certificate is not valid'}</dd>
              <dt>Recipient</dt><dd>{result.recipient_name}</dd>
              <dt>Certificate title</dt><dd>{result.certificate_title}</dd>
              <dt>Organization</dt><dd>{result.organization_name}</dd>
              <dt>Date of issue</dt><dd>{new Date(result.issue_date).toLocaleDateString('en-US',{year:'numeric',month:'long',day:'numeric'})}</dd>
              <dt>Certificate ID</dt><dd>{result.certificate_id}</dd>
            </dl>
            {result.qr_code && (
              <div style={{textAlign:'center',marginTop:16}}>
                <img src={result.qr_code} alt="Verification QR code" style={{width:120,height:120,border:'1px solid #e5e8ec',borderRadius:8,padding:6}} />
                <p style={{fontSize:11,color:'#778191',marginTop:6}}>Scan to verify this certificate</p>
              </div>
            )}
            {isVerified && <div className="download-row"><a href={downloadUrl(result.certificate_id)} target="_blank" rel="noreferrer">Download certificate PDF</a></div>}
          </div>
        )}
      </div>
    </section>
  );
}

export default function Verify() {
  return (
    <>
      <Nav />
      <main>
        <Suspense fallback={<section className="verify-wrap"><div className="verify-card"><p>Loading…</p></div></section>}>
          <VerifyContent />
        </Suspense>
      </main>
      <Footer />
    </>
  );
}
