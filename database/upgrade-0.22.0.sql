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
