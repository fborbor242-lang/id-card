'use client';
import { useEffect, useState } from 'react';
import { useRouter } from 'next/navigation';
import { Nav, Footer, Flash } from '../../components/Layout';
import { getMe, logout, getAdminStats, getAdminCertificates, updateCertificateStatus, getAdminTemplates, updateTemplateStatus, getAdminUsers, updateUserRole } from '../../lib/api';

export default function Admin() {
  const router = useRouter();
  const [admin, setAdmin] = useState(null);
  const [stats, setStats] = useState(null);
  const [certificates, setCertificates] = useState([]);
  const [templates, setTemplates] = useState([]);
  const [users, setUsers] = useState([]);
  const [search, setSearch] = useState('');
  const [flash, setFlash] = useState(null);

  useEffect(() => {
    getMe().then(setAdmin).catch(() => router.push('/login'));
  }, []);

  useEffect(() => {
    if (!admin) return;
    getAdminStats().then(setStats).catch(() => {});
    getAdminCertificates().then(setCertificates).catch(() => {});
    getAdminTemplates().then(setTemplates).catch(() => {});
    getAdminUsers().then(setUsers).catch(() => {});
  }, [admin]);

  async function handleSearch(e) {
    e.preventDefault();
    try { setCertificates(await getAdminCertificates(search)); } catch {}
  }

  async function toggleCert(cert) {
    const status = cert.verification_status === 'verified' ? 'revoked' : 'verified';
    try {
      await updateCertificateStatus(cert.id, status);
      setCertificates(cs => cs.map(c => c.id === cert.id ? { ...c, verification_status: status } : c));
      setFlash({ type: 'success', message: 'Certificate status updated.' });
    } catch (e) { setFlash({ type: 'error', message: e.message }); }
  }

  async function toggleTemplate(t) {
    try {
      await updateTemplateStatus(t.id, !t.is_active);
      setTemplates(ts => ts.map(x => x.id === t.id ? { ...x, is_active: !x.is_active } : x));
      setFlash({ type: 'success', message: 'Template availability updated.' });
    } catch (e) { setFlash({ type: 'error', message: e.message }); }
  }

  async function toggleRole(user) {
    const role = user.role === 'admin' ? 'user' : 'admin';
    try {
      await updateUserRole(user.id, role);
      setUsers(us => us.map(u => u.id === user.id ? { ...u, role } : u));
      setFlash({ type: 'success', message: 'User role updated.' });
    } catch (e) { setFlash({ type: 'error', message: e.message }); }
  }

  async function handleLogout() {
    await logout().catch(() => {});
    router.push('/login');
  }

  if (!admin) return <><Nav /><main><div style={{padding:'60px',textAlign:'center'}}>Loading…</div></main><Footer /></>;

  return (
    <>
      <Nav />
      <main>
        <div className="admin-page">
          <div className="admin-top">
            <div><span className="eyebrow">Blaze231 administration</span><h1>Welcome, {admin.name}</h1></div>
            <button className="button button-outline button-small" onClick={handleLogout}>Sign out</button>
          </div>
          {flash && <Flash type={flash.type} message={flash.message} />}
          {stats && (
            <div className="stats-grid">
              <article className="stat-card"><span>Total certificates</span><strong>{stats.certificates}</strong></article>
              <article className="stat-card"><span>Verified certificates</span><strong>{stats.verified}</strong></article>
              <article className="stat-card"><span>Available templates</span><strong>{stats.active_templates} / 65</strong></article>
            </div>
          )}

          <section className="panel">
            <div className="admin-filters">
              <form onSubmit={handleSearch} style={{display:'flex',gap:8,width:'100%'}}>
                <input type="search" value={search} onChange={e => setSearch(e.target.value)} placeholder="Search certificate ID, recipient, or organization" style={{flex:1,minHeight:38,padding:'0 10px',border:'1px solid #dfe4ea',borderRadius:6}} />
                <button className="button button-primary button-small" type="submit">Search</button>
              </form>
            </div>
            <div className="table-wrap">
              {certificates.length === 0 ? <div className="admin-empty">No certificates found.</div> : (
                <table className="admin-table"><thead><tr><th>Certificate ID</th><th>Recipient</th><th>Title</th><th>Organization</th><th>Template</th><th>Issue date</th><th>Status</th><th>Manage</th></tr></thead>
                  <tbody>{certificates.map(c => (
                    <tr key={c.id}>
                      <td>{c.certificate_id}</td><td>{c.recipient_name}</td><td>{c.certificate_title}</td>
                      <td>{c.organization_name}</td><td>{c.template_name}</td><td>{c.issue_date}</td>
                      <td><span className={`status-pill${c.verification_status === 'revoked' ? ' revoked' : ''}`}>{c.verification_status}</span></td>
                      <td><button className="button button-outline button-small" onClick={() => toggleCert(c)}>{c.verification_status === 'verified' ? 'Revoke' : 'Restore'}</button></td>
                    </tr>
                  ))}</tbody>
                </table>
              )}
            </div>
          </section>

          <h2 className="admin-section-title">Template availability</h2>
          <section className="panel table-wrap">
            <table className="admin-table"><thead><tr><th>Template</th><th>Collection</th><th>Orientation</th><th>Status</th><th>Action</th></tr></thead>
              <tbody>{templates.map(t => (
                <tr key={t.id}>
                  <td>{t.template_name}</td><td>{t.category}</td><td>{t.orientation}</td>
                  <td>{t.is_active ? 'Available' : 'Hidden'}</td>
                  <td><button className="button button-outline button-small" onClick={() => toggleTemplate(t)}>{t.is_active ? 'Hide' : 'Enable'}</button></td>
                </tr>
              ))}</tbody>
            </table>
          </section>

          <h2 className="admin-section-title">Administrator accounts</h2>
          <section className="panel table-wrap">
            <table className="admin-table"><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Created</th><th>Action</th></tr></thead>
              <tbody>{users.map(u => (
                <tr key={u.id}>
                  <td>{u.name}</td><td>{u.email}</td><td>{u.role}</td><td>{new Date(u.created_at).toLocaleDateString()}</td>
                  <td>{u.id !== admin.id ? <button className="button button-outline button-small" onClick={() => toggleRole(u)}>{u.role === 'admin' ? 'Remove admin' : 'Make admin'}</button> : 'Current account'}</td>
                </tr>
              ))}</tbody>
            </table>
          </section>
        </div>
      </main>
      <Footer />
    </>
  );
}
