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
