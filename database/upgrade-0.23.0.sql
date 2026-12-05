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
