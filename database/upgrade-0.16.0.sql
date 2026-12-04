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
