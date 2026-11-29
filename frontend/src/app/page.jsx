'use client';
import { Nav, Footer } from '../components/Layout';
import Certificate from '../components/Certificate';
import Link from 'next/link';

const FEATURED_TEMPLATE = {
  id: 1, code: 'template-01', name: 'Classic Gold Certificate', category: 'Classic and Elegant',
  orientation: 'landscape', style_family: 'classic', font: 'Georgia',
  layout: 'centered', frame: 'double', ornament: 'laurel',
  colors: { background: '#fffdf7', border: '#b48a3c', heading: '#162744', name: '#162744', text: '#263750', accent: '#c19a55' },
};

const FEATURED_DATA = {
  organization_name: 'NORTHSTAR LEARNING INSTITUTE',
  certificate_title: 'Certificate of Excellence',
  recipient_name: 'Alexandra Morgan',
  course_name: 'Leadership & Innovation',
  description: 'In recognition of exceptional dedication, creativity, and outstanding achievement.',
  issue_date: new Date().toISOString().slice(0,10),
  director_name: 'Dr. Morgan Ellis',
  certificate_id: 'B231-7F2A91C4B0',
};

export default function Home() {
  return (
    <>
      <Nav />
      <main>
        <section className="home-hero">
          <div className="hero-copy">
            <span className="eyebrow">Blaze231 Certificate Generator</span>
            <h1>Create professional certificates <span>in minutes.</span></h1>
            <p>Celebrate every achievement with a beautifully crafted, print-ready certificate. Choose a design, add your details, and make the recognition official.</p>
            <div className="hero-actions">
              <Link className="button button-primary" href="/templates">Start creating <span aria-hidden="true">→</span></Link>
              <Link className="button button-outline" href="/verify">Verify a certificate</Link>
            </div>
            <div className="hero-proof">
              <span>65 original designs</span>
              <span>Print-ready A4 PDFs</span>
              <span>No account needed</span>
            </div>
          </div>
          <div className="hero-preview">
            <div className="hero-preview-stage">
              <Certificate template={FEATURED_TEMPLATE} data={FEATURED_DATA} />
            </div>
            <div className="preview-caption"><strong>Thoughtfully designed to be treasured.</strong><span>01 / 65</span></div>
          </div>
        </section>

        <section className="section-wrap">
          <div className="section-heading">
            <span className="eyebrow">Simple by design</span>
            <h2>Recognition, made beautifully simple.</h2>
            <p>Everything you need to create, personalize, and share a polished certificate—without needing design experience.</p>
          </div>
          <div className="steps-grid">
            <article className="step-card"><span className="step-number">01</span><h3>Choose your design</h3><p>Explore 65 handcrafted layouts, from timeless academic styles to contemporary wedding designs.</p></article>
            <article className="step-card"><span className="step-number">02</span><h3>Make it yours</h3><p>Enter the recipient and achievement. Add your logo, signature, and optional personal styling.</p></article>
            <article className="step-card"><span className="step-number">03</span><h3>Print with confidence</h3><p>Preview your certificate, download a high-quality A4 PDF, and verify it anytime by ID.</p></article>
          </div>
        </section>

        <section className="section-wrap features-section">
          <div className="section-heading">
            <span className="eyebrow">Made for meaningful moments</span>
            <h2>Professional from first preview to final print.</h2>
          </div>
          <div className="features-grid">
            <article className="feature-card"><span className="feature-icon">65</span><h3>Distinctive designs</h3><p>Six thoughtful collections with different layouts, frames, decorative details, and palettes.</p></article>
            <article className="feature-card"><span className="feature-icon">A4</span><h3>Ready to print</h3><p>Portrait and landscape certificates are composed for clean, high-quality A4 PDF output.</p></article>
            <article className="feature-card"><span className="feature-icon">✓</span><h3>Easy to verify</h3><p>Unique certificate IDs make it simple to confirm an issued certificate.</p></article>
          </div>
        </section>
      </main>
      <Footer />
    </>
  );
}
