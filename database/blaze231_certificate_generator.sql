


CREATE TABLE IF NOT EXISTS templates (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  template_code VARCHAR(32) NOT NULL,
  template_name VARCHAR(120) NOT NULL,
  category VARCHAR(80) NOT NULL,
  orientation ENUM('landscape', 'portrait') NOT NULL DEFAULT 'landscape',
  template_file VARCHAR(120) NOT NULL,
  thumbnail VARCHAR(255) NOT NULL DEFAULT '',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  front_design JSON NULL,
  back_design JSON NULL,
  is_custom TINYINT(1) NOT NULL DEFAULT 0,
  duplicate_of INT UNSIGNED NULL,
  page_width_mm DECIMAL(6,2) NOT NULL DEFAULT 297.00,
  page_height_mm DECIMAL(6,2) NOT NULL DEFAULT 210.00,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_templates_code (template_code),
  KEY idx_templates_category_active (category, is_active),
  CONSTRAINT fk_templates_duplicate FOREIGN KEY (duplicate_of) REFERENCES templates (id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS certificate_types (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  type_code VARCHAR(64) NOT NULL,
  type_name VARCHAR(120) NOT NULL,
  field_schema JSON NOT NULL,
  default_front_template_id INT UNSIGNED NULL,
  default_back_template_id INT UNSIGNED NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_certificate_types_code (type_code),
  KEY idx_certificate_types_active (is_active),
  CONSTRAINT fk_certificate_types_front_template FOREIGN KEY (default_front_template_id) REFERENCES templates (id) ON DELETE SET NULL,
  CONSTRAINT fk_certificate_types_back_template FOREIGN KEY (default_back_template_id) REFERENCES templates (id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS certificate_palettes (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  palette_name VARCHAR(100) NOT NULL,
  palette_data JSON NOT NULL,
  created_by INT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_certificate_palettes_name (palette_name),
  CONSTRAINT fk_certificate_palettes_user FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS certificates (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  certificate_id VARCHAR(24) NOT NULL,
  recipient_name VARCHAR(180) NOT NULL,
  certificate_title VARCHAR(180) NOT NULL,
  course_name VARCHAR(180) NOT NULL,
  organization_name VARCHAR(180) NOT NULL,
  description TEXT NULL,
  issue_date DATE NOT NULL,
  director_name VARCHAR(180) NOT NULL,
  template_id INT UNSIGNED NOT NULL,
  back_template_id INT UNSIGNED NULL,
  certificate_type_id INT UNSIGNED NULL,
  logo_path VARCHAR(255) NULL,
  signature_path VARCHAR(255) NULL,
  customization_data JSON NULL,
  front_data JSON NULL,
  back_data JSON NULL,
  generation_mode ENUM('front_only', 'front_and_back') NOT NULL DEFAULT 'front_only',
  design_snapshot JSON NULL,
  generated_pdf_path VARCHAR(255) NULL,
  verification_status ENUM('verified', 'revoked') NOT NULL DEFAULT 'verified',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_certificates_certificate_id (certificate_id),
  KEY idx_certificates_recipient (recipient_name),
  KEY idx_certificates_issue_date (issue_date),
  KEY idx_certificates_status (verification_status),
  CONSTRAINT fk_certificates_template FOREIGN KEY (template_id) REFERENCES templates (id),
  CONSTRAINT fk_certificates_back_template FOREIGN KEY (back_template_id) REFERENCES templates (id) ON DELETE SET NULL,
  CONSTRAINT fk_certificates_type FOREIGN KEY (certificate_type_id) REFERENCES certificate_types (id) ON DELETE SET NULL
) ENGINE=InnoDB;
