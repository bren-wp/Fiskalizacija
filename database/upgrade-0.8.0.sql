CREATE TABLE IF NOT EXISTS user_mfa_recovery (
 user_id BIGINT UNSIGNED NOT NULL, revision CHAR(64) NOT NULL,
 code_digest CHAR(64) NOT NULL, used_at BIGINT UNSIGNED NULL,
 PRIMARY KEY(user_id,revision,code_digest),
 FOREIGN KEY(user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
