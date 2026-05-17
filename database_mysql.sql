CREATE DATABASE IF NOT EXISTS psb_online CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE psb_online;

CREATE TABLE IF NOT EXISTS wali_accounts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  whatsapp_no VARCHAR(20) NOT NULL UNIQUE,
  name VARCHAR(150) NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS psb_applications (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  wali_id BIGINT UNSIGNED NOT NULL,
  registration_no VARCHAR(40) NOT NULL UNIQUE,
  entry_year SMALLINT NOT NULL,
  status VARCHAR(40) NOT NULL,
  current_step TINYINT NOT NULL DEFAULT 1,
  student_name VARCHAR(150) NULL,
  student_gender VARCHAR(5) NULL,
  student_birth_place VARCHAR(100) NULL,
  student_birth_date DATE NULL,
  parent_father_name VARCHAR(150) NULL,
  parent_mother_name VARCHAR(150) NULL,
  wali_name VARCHAR(150) NULL,
  kafil_name VARCHAR(150) NULL,
  education_last_school VARCHAR(150) NULL,
  health_notes TEXT NULL,
  motivation TEXT NULL,
  test_schedule VARCHAR(150) NULL,
  test_result TEXT NULL,
  submitted_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  CONSTRAINT fk_psb_app_wali FOREIGN KEY (wali_id) REFERENCES wali_accounts(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS psb_documents (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  application_id BIGINT UNSIGNED NOT NULL,
  doc_type VARCHAR(50) NOT NULL,
  file_name VARCHAR(255) NOT NULL,
  file_path VARCHAR(255) NOT NULL,
  verify_status VARCHAR(30) NOT NULL DEFAULT 'PENDING',
  verify_note VARCHAR(255) NULL,
  verified_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  CONSTRAINT fk_doc_app FOREIGN KEY (application_id) REFERENCES psb_applications(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS psb_payments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  application_id BIGINT UNSIGNED NOT NULL,
  amount DECIMAL(14,2) NOT NULL,
  transfer_date DATE NULL,
  proof_file_path VARCHAR(255) NOT NULL,
  status VARCHAR(30) NOT NULL DEFAULT 'PENDING',
  note VARCHAR(255) NULL,
  confirmed_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  CONSTRAINT fk_pay_app FOREIGN KEY (application_id) REFERENCES psb_applications(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS psb_status_history (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  application_id BIGINT UNSIGNED NOT NULL,
  old_status VARCHAR(40) NULL,
  new_status VARCHAR(40) NOT NULL,
  reason VARCHAR(255) NULL,
  created_at DATETIME NOT NULL,
  CONSTRAINT fk_hist_app FOREIGN KEY (application_id) REFERENCES psb_applications(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS santri_active (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nis VARCHAR(30) NOT NULL UNIQUE,
  full_name VARCHAR(150) NOT NULL,
  entry_year SMALLINT NOT NULL,
  source_psb_id BIGINT UNSIGNED NOT NULL UNIQUE,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  CONSTRAINT fk_santri_psb FOREIGN KEY (source_psb_id) REFERENCES psb_applications(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS billing_invoices (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  wali_id BIGINT UNSIGNED NOT NULL,
  santri_id BIGINT UNSIGNED NOT NULL,
  invoice_no VARCHAR(50) NOT NULL UNIQUE,
  bill_type VARCHAR(40) NOT NULL,
  total_amount DECIMAL(14,2) NOT NULL,
  status VARCHAR(20) NOT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  CONSTRAINT fk_bill_wali FOREIGN KEY (wali_id) REFERENCES wali_accounts(id),
  CONSTRAINT fk_bill_santri FOREIGN KEY (santri_id) REFERENCES santri_active(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS disc_responses (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  application_id BIGINT UNSIGNED NOT NULL UNIQUE,
  answers_json JSON NOT NULL,
  submitted_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  CONSTRAINT fk_disc_app FOREIGN KEY (application_id) REFERENCES psb_applications(id)
) ENGINE=InnoDB;
