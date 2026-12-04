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
