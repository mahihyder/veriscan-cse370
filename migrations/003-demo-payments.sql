USE veriscan_demo;

-- Retain older payment values so existing classroom orders remain readable.
ALTER TABLE orders MODIFY COLUMN payment_method
    ENUM('bKash', 'Nagad', 'Rocket', 'Card', 'Bank transfer', 'Visa', 'Mastercard') NOT NULL;

CREATE TABLE IF NOT EXISTS payment_attempts (
    payment_attempt_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    method ENUM('bKash', 'Visa', 'Mastercard') NOT NULL,
    amount DECIMAL(14, 2) NOT NULL CHECK (amount > 0),
    result ENUM('Paid', 'Failed') NOT NULL,
    reference VARCHAR(100) NOT NULL UNIQUE,
    attempt_token CHAR(64) NOT NULL UNIQUE,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders (order_id)
) ENGINE = InnoDB;
