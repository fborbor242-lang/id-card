'use client';
import Link from 'next/link';

export function Nav({ active = '' }) {
  return (
    <header className="site-header">
      <Link className="brand" href="/" aria-label="Borbor Certificate Generator home">
        <span className="brand-mark">B<span>231</span></span>
        <span className="brand-copy"><strong>Borbor</strong><small>TECHNOLOGIES</small></span>
      </Link>
      <nav className="main-nav" aria-label="Main navigation">
        <Link className={active === 'gallery' ? 'active' : ''} href="/templates">Templates</Link>
        <Link href="/wedding" style={{color:'#b76e79',fontWeight:600}}>💍 Wedding</Link>
        <Link href="/verify">Verify Certificate</Link>
        <Link className="nav-login" href="/login">Sign In</Link>
      </nav>
    </header>
  );
}

export function Footer() {
  return (
    <footer className="site-footer">
      <span>© {new Date().getFullYear()} Borbor Technologies</span>
      <span>Built by Francis</span>
    </footer>
  );
}

export function Flash({ type, message }) {
  if (!message) return null;
  return <div className={`flash flash-${type}`} role="status">{message}</div>;
}
