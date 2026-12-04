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
