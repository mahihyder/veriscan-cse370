USE veriscan_demo;

-- Only designated demo courier accounts can receive automatic assignments.
CREATE TABLE IF NOT EXISTS demo_couriers (
    user_id INT UNSIGNED PRIMARY KEY,
    enabled BOOLEAN NOT NULL DEFAULT TRUE,
    FOREIGN KEY (user_id) REFERENCES users (user_id)
) ENGINE = InnoDB;
