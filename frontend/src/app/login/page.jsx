'use client';
import { useState } from 'react';
import { useRouter } from 'next/navigation';
import { Nav, Footer, Flash } from '../../components/Layout';
import { login } from '../../lib/api';

export default function Login() {
  const router = useRouter();
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [error, setError] = useState('');
  const [loading, setLoading] = useState(false);

  async function handleSubmit(e) {
    e.preventDefault();
    setLoading(true); setError('');
    try {
      await login(email, password);
      router.push('/admin');
    } catch (e) {
      setError(e.message);
      setLoading(false);
    }
  }

  return (
    <>
      <Nav />
      <main>
        <section className="login-wrap">
          <div className="login-card">
            <span className="eyebrow">Secure administration</span>
            <h1>Administrator sign in.</h1>
            <p>Manage certificate records, templates, and administrator accounts.</p>
            {error && <Flash type="error" message={error} />}
            <form onSubmit={handleSubmit}>
              <div className="field"><label htmlFor="email">Administrator email</label><input id="email" type="email" maxLength={190} required autoComplete="username" value={email} onChange={e => setEmail(e.target.value)} /></div>
              <div className="field" style={{marginTop:14}}><label htmlFor="password">Password</label><input id="password" type="password" required autoComplete="current-password" value={password} onChange={e => setPassword(e.target.value)} /></div>
              <button className="button button-primary form-submit" type="submit" disabled={loading}>{loading ? 'Signing in…' : 'Sign in securely'}</button>
            </form>
          </div>
        </section>
      </main>
      <Footer />
    </>
  );
}
