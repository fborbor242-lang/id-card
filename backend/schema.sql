CREATE TABLE IF NOT EXISTS users (
  id SERIAL PRIMARY KEY,
  name VARCHAR(190) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role VARCHAR(20) NOT NULL DEFAULT 'user',
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS templates (
  id SERIAL PRIMARY KEY,
  template_code VARCHAR(50) NOT NULL UNIQUE,
  template_name VARCHAR(190) NOT NULL,
  category VARCHAR(100) NOT NULL,
  orientation VARCHAR(20) NOT NULL DEFAULT 'landscape',
  is_active BOOLEAN NOT NULL DEFAULT TRUE,
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS certificates (
  id SERIAL PRIMARY KEY,
  certificate_id VARCHAR(24) NOT NULL UNIQUE,
  recipient_name VARCHAR(180) NOT NULL,
  certificate_title VARCHAR(180) NOT NULL,
  course_name VARCHAR(180) NOT NULL,
  organization_name VARCHAR(180) NOT NULL,
  description TEXT,
  issue_date DATE NOT NULL,
  director_name VARCHAR(180) NOT NULL,
  template_id INTEGER NOT NULL REFERENCES templates(id),
  logo_path VARCHAR(255),
  signature_path VARCHAR(255),
  customization_data JSONB,
  verification_status VARCHAR(20) NOT NULL DEFAULT 'verified',
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
