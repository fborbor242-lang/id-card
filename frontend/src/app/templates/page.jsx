'use client';
import { useEffect, useState } from 'react';
import Link from 'next/link';
import { useRouter } from 'next/navigation';
import { Nav, Footer } from '../../components/Layout';
import Certificate from '../../components/Certificate';
import { getTemplates } from '../../lib/api';

const PREVIEW_DATA = {
  organization_name: 'Your Organization', certificate_title: 'Certificate of Achievement',
  recipient_name: 'Recipient Name', course_name: 'Course or Achievement',
  description: 'In recognition of dedication, achievement, and excellence.',
  issue_date: new Date().toISOString().slice(0,10), director_name: 'Director / Instructor',
  certificate_id: 'B231-XXXXXXXXXX',
};

const CATEGORIES = ['Classic and Elegant','Modern and Minimalist','Premium and Luxury','Academic and Educational','Creative and Special Recognition','Wedding and Romance'];

export default function Templates() {
  const router = useRouter();
  const [templates, setTemplates] = useState([]);
  const [search, setSearch] = useState('');
  const [category, setCategory] = useState('');

  useEffect(() => { getTemplates().then(setTemplates).catch(() => {}); }, []);

  // If Wedding is selected from the dropdown, redirect to the Wedding Studio
  function handleCategoryChange(val) {
    if (val === 'Wedding and Romance') {
      router.push('/wedding');
      return;
    }
    setCategory(val);
  }

  const filtered = templates.filter(t =>
    t.is_active !== false &&
    !t.isWedding &&
    (!search || t.name.toLowerCase().includes(search.toLowerCase()) || t.category.toLowerCase().includes(search.toLowerCase())) &&
    (!category || t.category === category)
  );

  return (
    <>
      <Nav active="gallery" />
      <main>
        <div className="gallery-top">
          <span className="eyebrow">All designs</span>
          <h1>Certificate templates.</h1>
          <p>Browse {templates.filter(t => t.is_active !== false && !t.isWedding).length} handcrafted designs across five collections. <Link href="/wedding" style={{color:'#b76e79',fontWeight:600}}>Wedding certificates →</Link></p>
        </div>
        <div className="gallery-tools">
          <input className="search-box" placeholder="Search designs…" value={search} onChange={e => setSearch(e.target.value)} />
          <select className="category-filter" value={category} onChange={e => handleCategoryChange(e.target.value)}>
            <option value="">All collections</option>
            {CATEGORIES.map(c => <option key={c} value={c}>{c === 'Wedding and Romance' ? '💍 Wedding and Romance (Studio)' : c}</option>)}
          </select>
          <span className="gallery-count">{filtered.length} design{filtered.length !== 1 ? 's' : ''}</span>
        </div>
        <div className="template-grid">
          {filtered.length === 0 && <div className="empty-gallery">No designs found.</div>}
          {filtered.map(t => (
            <div key={t.id} className="template-card">
              <div className="template-preview">
                <Certificate template={t} data={PREVIEW_DATA} />
              </div>
              <div className="template-info">
                <div className="template-meta"><span>{t.category}</span><span>{t.orientation}</span></div>
                <h2>{t.name}</h2>
                <div className="template-actions">
                  <Link className="button button-outline button-small" href={`/create/${t.id}?mode=quick`}>Quick generate</Link>
                  <Link className="button button-primary button-small" href={`/create/${t.id}?mode=custom`}>Customize</Link>
                </div>
              </div>
            </div>
          ))}
        </div>
      </main>
      <Footer />
    </>
  );
}
