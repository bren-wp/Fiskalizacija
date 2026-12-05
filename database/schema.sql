CREATE TABLE IF NOT EXISTS companies (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(255) NOT NULL, oib CHAR(11) NOT NULL, address VARCHAR(255) NOT NULL DEFAULT '', city VARCHAR(120) NOT NULL DEFAULT '', iban VARCHAR(34) NOT NULL DEFAULT '', vat_payer BOOLEAN NOT NULL DEFAULT FALSE, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS users (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, email VARCHAR(254) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(company_id) REFERENCES companies(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS clients (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, name VARCHAR(255) NOT NULL, oib CHAR(11) NULL, address VARCHAR(255) NOT NULL DEFAULT '', city VARCHAR(120) NOT NULL DEFAULT '', email VARCHAR(254) NOT NULL DEFAULT '', UNIQUE KEY tenant_client(company_id,id), FOREIGN KEY(company_id) REFERENCES companies(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS products (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, name VARCHAR(255) NOT NULL, price_cents BIGINT UNSIGNED NOT NULL, vat TINYINT UNSIGNED NOT NULL, kpd VARCHAR(20) NOT NULL DEFAULT '', FOREIGN KEY(company_id) REFERENCES companies(id), INDEX(company_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS drafts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, client_id BIGINT UNSIGNED NOT NULL, issue_date DATE NOT NULL, due_date DATE NOT NULL, kind ENUM('invoice','quote') NOT NULL, net_cents BIGINT UNSIGNED NOT NULL, tax_cents BIGINT UNSIGNED NOT NULL, gross_cents BIGINT UNSIGNED NOT NULL, snapshot JSON NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, UNIQUE KEY tenant_draft(company_id,id), FOREIGN KEY(company_id,client_id) REFERENCES clients(company_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS audit_events (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, user_id BIGINT UNSIGNED NOT NULL, event VARCHAR(80) NOT NULL, entity_id BIGINT UNSIGNED NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(company_id) REFERENCES companies(id), FOREIGN KEY(user_id) REFERENCES users(id), INDEX(company_id,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS login_attempts (
 fingerprint CHAR(64) PRIMARY KEY, attempts INT UNSIGNED NOT NULL, window_start BIGINT UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS quote_sequences (
 company_id BIGINT UNSIGNED NOT NULL, document_year SMALLINT UNSIGNED NOT NULL, last_number BIGINT UNSIGNED NOT NULL DEFAULT 0,
 PRIMARY KEY(company_id,document_year), FOREIGN KEY(company_id) REFERENCES companies(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS issued_quotes (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, source_draft_id BIGINT UNSIGNED NOT NULL,
 document_year SMALLINT UNSIGNED NOT NULL, sequence_number BIGINT UNSIGNED NOT NULL, number VARCHAR(40) NOT NULL,
 snapshot LONGTEXT NOT NULL, snapshot_sha256 CHAR(64) NOT NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY quote_source(company_id,source_draft_id), UNIQUE KEY quote_number(company_id,document_year,sequence_number),
 FOREIGN KEY(company_id,source_draft_id) REFERENCES drafts(company_id,id), FOREIGN KEY(company_id) REFERENCES companies(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS invoice_preparation_sequences (
 company_id BIGINT UNSIGNED NOT NULL, document_year SMALLINT UNSIGNED NOT NULL, last_number BIGINT UNSIGNED NOT NULL DEFAULT 0,
 PRIMARY KEY(company_id,document_year), FOREIGN KEY(company_id) REFERENCES companies(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS invoice_preparations (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, source_draft_id BIGINT UNSIGNED NOT NULL,
 document_year SMALLINT UNSIGNED NOT NULL, sequence_number BIGINT UNSIGNED NOT NULL, number VARCHAR(40) NOT NULL,
 snapshot LONGTEXT NOT NULL, snapshot_sha256 CHAR(64) NOT NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY preparation_source(company_id,source_draft_id), UNIQUE KEY preparation_number(company_id,document_year,sequence_number),
 FOREIGN KEY(company_id,source_draft_id) REFERENCES drafts(company_id,id), FOREIGN KEY(company_id) REFERENCES companies(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS fiscal_demo_certificates (
 company_id BIGINT UNSIGNED NOT NULL, fingerprint CHAR(64) NOT NULL, expires_at BIGINT UNSIGNED NOT NULL, sealed MEDIUMTEXT NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY(company_id,fingerprint), FOREIGN KEY(company_id) REFERENCES companies(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
CREATE TABLE IF NOT EXISTS fiscal_demo_sequences (
 company_id BIGINT UNSIGNED NOT NULL, document_year SMALLINT UNSIGNED NOT NULL, space_code VARCHAR(20) NOT NULL, device_code VARCHAR(12) NOT NULL, last_number BIGINT UNSIGNED NOT NULL DEFAULT 0,
 PRIMARY KEY(company_id,document_year,space_code,device_code), FOREIGN KEY(company_id) REFERENCES companies(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
CREATE TABLE IF NOT EXISTS fiscal_demo_outbox (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, source_draft_id BIGINT UNSIGNED NOT NULL, document_year SMALLINT UNSIGNED NOT NULL, number VARCHAR(50) NOT NULL,
 message_id CHAR(36) NOT NULL, certificate_fingerprint CHAR(64) NOT NULL, zki CHAR(32) NOT NULL, request_xml MEDIUMTEXT NOT NULL, request_sha256 CHAR(64) NOT NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY demo_source(company_id,source_draft_id), UNIQUE KEY demo_message(message_id), UNIQUE KEY demo_number(company_id,document_year,number),
 FOREIGN KEY(company_id,source_draft_id) REFERENCES drafts(company_id,id), FOREIGN KEY(company_id,certificate_fingerprint) REFERENCES fiscal_demo_certificates(company_id,fingerprint)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
CREATE TABLE IF NOT EXISTS fiscal_demo_delivery (
 outbox_id BIGINT UNSIGNED PRIMARY KEY, state ENUM('queued','leased','review','retry','accepted','rejected','blocked') NOT NULL DEFAULT 'queued',
 attempts INT UNSIGNED NOT NULL DEFAULT 0, next_attempt BIGINT UNSIGNED NOT NULL DEFAULT 0,
 lease_token CHAR(64) NULL, lease_until BIGINT UNSIGNED NULL, last_code VARCHAR(40) NULL,
 response_xml MEDIUMTEXT NULL, response_sha256 CHAR(64) NULL, jir CHAR(36) NULL,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX delivery_due(state,next_attempt), FOREIGN KEY(outbox_id) REFERENCES fiscal_demo_outbox(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
CREATE TABLE IF NOT EXISTS fiscal_demo_delivery_events (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, outbox_id BIGINT UNSIGNED NOT NULL,
 event VARCHAR(40) NOT NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(outbox_id) REFERENCES fiscal_demo_outbox(id), INDEX(outbox_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS user_roles (
 user_id BIGINT UNSIGNED PRIMARY KEY, role ENUM('owner','operator','viewer','disabled') NOT NULL,
 FOREIGN KEY(user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS faktivo_migrations (version VARCHAR(40) PRIMARY KEY) ENGINE=InnoDB;
INSERT IGNORE INTO user_roles(user_id,role) SELECT id,'owner' FROM users WHERE NOT EXISTS (SELECT 1 FROM faktivo_migrations WHERE version='0.6.0-rbac');
INSERT IGNORE INTO faktivo_migrations(version) VALUES('0.6.0-rbac');
CREATE TABLE IF NOT EXISTS platform_admins (
 user_id BIGINT UNSIGNED PRIMARY KEY, enabled BOOLEAN NOT NULL DEFAULT FALSE,
 FOREIGN KEY(user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS platform_access_events (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL,
 event VARCHAR(64) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS kpd_releases (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, effective_from DATE NOT NULL UNIQUE,
 source_sha256 CHAR(64) NOT NULL UNIQUE, source_label VARCHAR(255) NOT NULL,
 imported_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS kpd_entries (
 release_id BIGINT UNSIGNED NOT NULL, code CHAR(8) NOT NULL, valid_from DATE NOT NULL,
 valid_to DATE NULL, name VARCHAR(1000) NOT NULL,
 PRIMARY KEY(release_id,code,valid_from), FOREIGN KEY(release_id) REFERENCES kpd_releases(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS user_mfa (
 user_id BIGINT UNSIGNED PRIMARY KEY, revision CHAR(64) NOT NULL, enabled BOOLEAN NOT NULL DEFAULT FALSE,
 sealed VARCHAR(255) NULL, last_step BIGINT NOT NULL DEFAULT -1,
 failed_attempts INT UNSIGNED NOT NULL DEFAULT 0, failure_window BIGINT UNSIGNED NOT NULL DEFAULT 0,
 FOREIGN KEY(user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS user_mfa_recovery (
 user_id BIGINT UNSIGNED NOT NULL, revision CHAR(64) NOT NULL,
 code_digest CHAR(64) NOT NULL, used_at BIGINT UNSIGNED NULL,
 PRIMARY KEY(user_id,revision,code_digest),
 FOREIGN KEY(user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS suppliers (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 name VARCHAR(255) NOT NULL, oib CHAR(11) NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY supplier_tenant(company_id,id),
 UNIQUE KEY supplier_oib(company_id,oib),
 FOREIGN KEY(company_id) REFERENCES companies(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS expense_register (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 supplier_id BIGINT UNSIGNED NOT NULL,
 reference VARCHAR(120) NOT NULL,
 document_date DATE NOT NULL,
 description VARCHAR(500) NOT NULL,
 net_cents BIGINT UNSIGNED NOT NULL, tax_cents BIGINT UNSIGNED NOT NULL,
 gross_cents BIGINT UNSIGNED NOT NULL,
 created_by BIGINT UNSIGNED NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 voided_at TIMESTAMP NULL DEFAULT NULL,
 voided_by BIGINT UNSIGNED NULL,
 void_reason VARCHAR(255) NULL,
 UNIQUE KEY expense_reference(company_id,supplier_id,reference),
 INDEX expense_period(company_id,document_date),
 FOREIGN KEY(company_id,supplier_id) REFERENCES suppliers(company_id,id),
 FOREIGN KEY(created_by) REFERENCES users(id), FOREIGN KEY(voided_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS external_receivables (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL,
 client_id BIGINT UNSIGNED NOT NULL, reference VARCHAR(120) NOT NULL, issue_date DATE NOT NULL, due_date DATE NOT NULL,
 gross_cents BIGINT UNSIGNED NOT NULL, created_by BIGINT UNSIGNED NOT NULL,
 UNIQUE KEY ext_ref(company_id,reference), UNIQUE KEY ext_tenant(company_id,id),
 FOREIGN KEY(company_id,client_id) REFERENCES clients(company_id,id), FOREIGN KEY(created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS payment_register (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, receivable_id BIGINT UNSIGNED NOT NULL,
 paid_date DATE NOT NULL, amount_cents BIGINT UNSIGNED NOT NULL, method ENUM('bank','cash','card','other') NOT NULL,
 reference VARCHAR(120) NOT NULL, created_by BIGINT UNSIGNED NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 voided_at TIMESTAMP NULL DEFAULT NULL, voided_by BIGINT UNSIGNED NULL, void_reason VARCHAR(255) NULL,
 UNIQUE KEY payment_ref(company_id,reference), KEY payment_period(company_id,paid_date),
 FOREIGN KEY(company_id,receivable_id) REFERENCES external_receivables(company_id,id), FOREIGN KEY(created_by) REFERENCES users(id), FOREIGN KEY(voided_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS recurring_templates (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, client_id BIGINT UNSIGNED NOT NULL,
 actor_id BIGINT UNSIGNED NOT NULL, label VARCHAR(120) NOT NULL, lines_json LONGTEXT NOT NULL,
 next_date DATE NOT NULL, anchor_day TINYINT UNSIGNED NOT NULL, due_days SMALLINT UNSIGNED NOT NULL,
 enabled BOOLEAN NOT NULL DEFAULT TRUE, UNIQUE KEY recurring_tenant(company_id,id), KEY recurring_due(enabled,next_date),
 FOREIGN KEY(company_id,client_id) REFERENCES clients(company_id,id), FOREIGN KEY(actor_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS recurring_occurrences (
 company_id BIGINT UNSIGNED NOT NULL, template_id BIGINT UNSIGNED NOT NULL, planned_date DATE NOT NULL, draft_id BIGINT UNSIGNED NULL,
 PRIMARY KEY(company_id,template_id,planned_date), FOREIGN KEY(company_id,template_id) REFERENCES recurring_templates(company_id,id),
 FOREIGN KEY(draft_id) REFERENCES drafts(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS incoming_xml_archive (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, supplier_oib CHAR(11) NOT NULL,
 reference VARCHAR(120) NOT NULL, issue_date DATE NOT NULL, currency CHAR(3) NOT NULL,
 xml_data MEDIUMBLOB NOT NULL, xml_sha256 CHAR(64) NOT NULL, created_by BIGINT UNSIGNED NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, review_state ENUM('pending','reviewed','disputed') NOT NULL DEFAULT 'pending',
 reviewed_by BIGINT UNSIGNED NULL, reviewed_at TIMESTAMP NULL, review_note VARCHAR(255) NULL,
 UNIQUE KEY incoming_hash(company_id,xml_sha256), UNIQUE KEY incoming_ref(company_id,supplier_oib,reference),
 FOREIGN KEY(company_id) REFERENCES companies(id), FOREIGN KEY(created_by) REFERENCES users(id), FOREIGN KEY(reviewed_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS company_plan_events (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, actor_id BIGINT UNSIGNED NOT NULL,
 plan ENUM('free','business','pro') NOT NULL, effective_from DATE NOT NULL, note VARCHAR(255) NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, KEY plan_current(company_id,effective_from,id),
 FOREIGN KEY(company_id) REFERENCES companies(id), FOREIGN KEY(actor_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS advance_receipts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, client_id BIGINT UNSIGNED NOT NULL,
 reference VARCHAR(120) NOT NULL, received_date DATE NOT NULL, amount_cents BIGINT UNSIGNED NOT NULL,
 method ENUM('bank','cash','card','other') NOT NULL, created_by BIGINT UNSIGNED NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY advance_ref(company_id,reference), UNIQUE KEY advance_tenant(company_id,id),
 FOREIGN KEY(company_id,client_id) REFERENCES clients(company_id,id), FOREIGN KEY(created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS receivable_adjustments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, receivable_id BIGINT UNSIGNED NOT NULL,
 kind ENUM('credit','advance') NOT NULL, advance_id BIGINT UNSIGNED NULL, reference VARCHAR(120) NOT NULL,
 effective_date DATE NOT NULL, amount_cents BIGINT UNSIGNED NOT NULL, note VARCHAR(255) NOT NULL,
 created_by BIGINT UNSIGNED NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 voided_at TIMESTAMP NULL, voided_by BIGINT UNSIGNED NULL, void_reason VARCHAR(255) NULL,
 UNIQUE KEY adjustment_ref(company_id,reference), KEY adjustment_receivable(company_id,receivable_id), KEY adjustment_advance(company_id,advance_id),
 FOREIGN KEY(company_id,receivable_id) REFERENCES external_receivables(company_id,id), FOREIGN KEY(company_id,advance_id) REFERENCES advance_receipts(company_id,id),
 FOREIGN KEY(created_by) REFERENCES users(id), FOREIGN KEY(voided_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS advance_refunds (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, advance_id BIGINT UNSIGNED NOT NULL,
 reference VARCHAR(120) NOT NULL, refunded_date DATE NOT NULL, amount_cents BIGINT UNSIGNED NOT NULL,
 method ENUM('bank','cash','card','other') NOT NULL, note VARCHAR(255) NOT NULL,
 created_by BIGINT UNSIGNED NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 voided_at TIMESTAMP NULL, voided_by BIGINT UNSIGNED NULL, void_reason VARCHAR(255) NULL,
 UNIQUE KEY advance_refund_ref(company_id,reference), KEY advance_refund_parent(company_id,advance_id), KEY advance_refund_date(company_id,refunded_date),
 FOREIGN KEY(company_id,advance_id) REFERENCES advance_receipts(company_id,id), FOREIGN KEY(created_by) REFERENCES users(id), FOREIGN KEY(voided_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS user_session_epochs (
 user_id BIGINT UNSIGNED PRIMARY KEY, epoch CHAR(64) NOT NULL,
 changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS incoming_document_details (
 archive_id BIGINT UNSIGNED PRIMARY KEY,
 document_kind ENUM('invoice','credit_note') NOT NULL,
 type_code CHAR(3) NULL,
 original_reference VARCHAR(120) NULL,
 FOREIGN KEY(archive_id) REFERENCES incoming_xml_archive(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS fiscal_f2_candidates (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 created_by BIGINT UNSIGNED NOT NULL,
 direction ENUM('I','U') NOT NULL,
 identity_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 source_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 source_xml MEDIUMBLOB NOT NULL,
 request_id VARCHAR(128) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 request_xml MEDIUMBLOB NOT NULL,
 request_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 certificate_fingerprint CHAR(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
 state ENUM('blocked','cancelled') NOT NULL DEFAULT 'blocked',
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 cancelled_at TIMESTAMP NULL,
 cancelled_by BIGINT UNSIGNED NULL,
 cancel_reason VARCHAR(255) NULL,
 UNIQUE KEY f2_identity(company_id,direction,identity_sha256),
 UNIQUE KEY f2_request_id(request_id),
 FOREIGN KEY(company_id) REFERENCES companies(id),
 FOREIGN KEY(created_by) REFERENCES users(id),
 FOREIGN KEY(cancelled_by) REFERENCES users(id),
 FOREIGN KEY(company_id,certificate_fingerprint) REFERENCES fiscal_demo_certificates(company_id,fingerprint)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE IF NOT EXISTS fiscal_f2_delivery (
 candidate_id BIGINT UNSIGNED PRIMARY KEY,
 state ENUM('queued','retry','leased','review','educ_reported_accepted','educ_reported_rejected','blocked','cancelled') NOT NULL DEFAULT 'queued',
 attempts INT UNSIGNED NOT NULL DEFAULT 0,
 next_attempt BIGINT UNSIGNED NOT NULL DEFAULT 0,
 lease_token CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
 lease_until BIGINT UNSIGNED NULL,
 started_at BIGINT UNSIGNED NULL,
 request_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 response_xml MEDIUMBLOB NULL,
 response_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
 server_request_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
 response_cert_pin CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
 last_code VARCHAR(40) NULL,
 UNIQUE KEY f2_server_request(server_request_id),
 FOREIGN KEY(candidate_id) REFERENCES fiscal_f2_candidates(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS fiscal_f2_delivery_events (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 candidate_id BIGINT UNSIGNED NOT NULL,
 actor_id BIGINT UNSIGNED NOT NULL,
 event VARCHAR(40) NOT NULL,
 attempt INT UNSIGNED NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(candidate_id) REFERENCES fiscal_f2_candidates(id),
 FOREIGN KEY(actor_id) REFERENCES users(id),
 INDEX(candidate_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS fiscal_f2_scheduler_runs (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 actor_id BIGINT UNSIGNED NOT NULL,
 state ENUM('running','completed','failed','interrupted') NOT NULL,
 started_at BIGINT UNSIGNED NOT NULL,
 finished_at BIGINT UNSIGNED NULL,
 selected_count INT UNSIGNED NOT NULL DEFAULT 0,
 processed_count INT UNSIGNED NOT NULL DEFAULT 0,
 error_count INT UNSIGNED NOT NULL DEFAULT 0,
 FOREIGN KEY(company_id) REFERENCES companies(id),
 FOREIGN KEY(actor_id) REFERENCES users(id),
 INDEX(company_id,state,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
