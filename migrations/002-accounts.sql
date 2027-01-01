USE veriscan_demo;

ALTER TABLE users
    ADD COLUMN IF NOT EXISTS password_hash VARCHAR(255) NULL,
    ADD COLUMN IF NOT EXISTS created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ADD COLUMN IF NOT EXISTS last_login_at DATETIME NULL;

-- Administrators assign staff access after an account has been created.
CREATE TABLE IF NOT EXISTS staff_accounts (
    user_id INT UNSIGNED PRIMARY KEY,
    staff_id INT UNSIGNED NOT NULL UNIQUE,
    FOREIGN KEY (user_id) REFERENCES users (user_id),
    FOREIGN KEY (staff_id) REFERENCES staff (staff_id)
) ENGINE = InnoDB;

CREATE TABLE IF NOT EXISTS auth_attempts (
    bucket VARCHAR(100) PRIMARY KEY,
    attempts INT UNSIGNED NOT NULL DEFAULT 1,
    window_started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE = InnoDB;
