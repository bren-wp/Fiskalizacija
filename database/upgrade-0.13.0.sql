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
