const API = process.env.NEXT_PUBLIC_API_URL || 'http://localhost:4000';

async function apiFetch(path, options = {}) {
  const res = await fetch(`${API}${path}`, { credentials: 'include', ...options });
  if (!res.ok) {
    const err = await res.json().catch(() => ({ error: res.statusText }));
    throw new Error(err.error || 'Request failed');
  }
  return res.json();
}

export const getTemplates = () => apiFetch('/api/templates');
export const getTemplate = (id) => apiFetch(`/api/templates/${id}`);
export const verifyCertificate = (id) => apiFetch(`/api/certificates/verify/${id}`);
export const getMe = () => apiFetch('/api/auth/me');
export const login = (email, password) => apiFetch('/api/auth/login', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ email, password }) });
export const logout = () => apiFetch('/api/auth/logout', { method: 'POST' });
export const resetPassword = (current_password, new_password) => apiFetch('/api/auth/reset-password', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ current_password, new_password }) });
export const getAdminStats = () => apiFetch('/api/admin/stats');
export const getAdminCertificates = (q = '') => apiFetch(`/api/admin/certificates${q ? `?q=${encodeURIComponent(q)}` : ''}`);
export const updateCertificateStatus = (id, status) => apiFetch(`/api/admin/certificates/${id}/status`, { method: 'PATCH', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ status }) });
export const getAdminTemplates = () => apiFetch('/api/admin/templates');
export const updateTemplateStatus = (id, is_active) => apiFetch(`/api/admin/templates/${id}/status`, { method: 'PATCH', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ is_active }) });
export const getAdminUsers = () => apiFetch('/api/admin/users');
export const updateUserRole = (id, role) => apiFetch(`/api/admin/users/${id}/role`, { method: 'PATCH', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ role }) });
export const downloadUrl = (id) => `${API}/api/certificates/download/${id}`;

// Wedding API
export const getWeddingTemplates = () => apiFetch('/api/wedding/templates');
export const getWeddingCertificate = (id) => apiFetch(`/api/wedding/certificate/${id}`);
