'use client';
import Link from 'next/link';

export function Nav({ active = '' }) {
  return (
    <header className="site-header">
      <Link className="brand" href="/" aria-label="Blaze231 Certificate Generator home">
        <span className="brand-mark">B<span>231</span></span>
        <span className="brand-copy"><strong>Blaze231</strong><small>TECHNOLOGIES</small></span>
      </Link>
      <nav className="main-nav" aria-label="Main navigation">
        <Link className={active === 'gallery' ? 'active' : ''} href="/templates">Templates</Link>
        <Link href="/verify">Verify a certificate</Link>
        <Link className="nav-login" href="/login">Admin</Link>
      </nav>
    </header>
  );
}

export function Footer() {
  return (
    <footer className="site-footer">
      <span>© {new Date().getFullYear()} Blaze231 Technologies</span>
      <span>Thoughtful recognition, beautifully presented.</span>
    </footer>
  );
}

export function Flash({ type, message }) {
  if (!message) return null;
  return <div className={`flash flash-${type}`} role="status">{message}</div>;
}
