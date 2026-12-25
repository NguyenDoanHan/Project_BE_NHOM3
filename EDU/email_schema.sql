CREATE TABLE IF NOT EXISTS email_outbox (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id VARCHAR(40) NULL,
 recipient VARCHAR(200) NOT NULL,
 subject VARCHAR(180) NOT NULL,
 body TEXT NOT NULL,
 kind VARCHAR(20) NOT NULL DEFAULT 'notice',
 status VARCHAR(20) NOT NULL DEFAULT 'pending',
 attempts INT NOT NULL DEFAULT 0,
 error VARCHAR(250) NOT NULL DEFAULT '',
 created_at DATETIME NOT NULL,
 updated_at DATETIME NOT NULL,
 INDEX idx_email_pending (status,id),
 INDEX idx_email_user (user_id),
 CONSTRAINT fk_email_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS email_verifications (
 user_id VARCHAR(40) PRIMARY KEY,
 verified_at DATETIME NULL,
 CONSTRAINT fk_email_verify_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS email_codes (
 user_id VARCHAR(40) NOT NULL,
 purpose VARCHAR(12) NOT NULL,
 code_hash VARCHAR(255) NOT NULL,
 expires_at BIGINT NOT NULL,
 sent_at BIGINT NOT NULL,
 failures INT NOT NULL DEFAULT 0,
 PRIMARY KEY (user_id,purpose),
 CONSTRAINT fk_email_code_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
