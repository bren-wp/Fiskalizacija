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
