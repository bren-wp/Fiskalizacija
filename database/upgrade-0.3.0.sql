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
