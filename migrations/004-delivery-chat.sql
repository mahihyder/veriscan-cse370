USE veriscan_demo;

ALTER TABLE orders ADD COLUMN IF NOT EXISTS delivery_user_id INT UNSIGNED NULL;

SET @delivery_fk_sql = IF(
    EXISTS(SELECT 1 FROM information_schema.REFERENTIAL_CONSTRAINTS
           WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_NAME = 'fk_orders_delivery_user'),
    'DO 0',
    'ALTER TABLE orders ADD CONSTRAINT fk_orders_delivery_user FOREIGN KEY (delivery_user_id) REFERENCES users (user_id)'
);
PREPARE delivery_fk_statement FROM @delivery_fk_sql;
EXECUTE delivery_fk_statement;
DEALLOCATE PREPARE delivery_fk_statement;

CREATE TABLE IF NOT EXISTS delivery_messages (
    message_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    sender_id INT UNSIGNED NOT NULL,
    sender_role ENUM('buyer', 'courier') NOT NULL,
    body VARCHAR(1000) NOT NULL,
    message_token CHAR(32) NOT NULL UNIQUE,
    sent_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX order_message (order_id, message_id),
    FOREIGN KEY (order_id) REFERENCES orders (order_id),
    FOREIGN KEY (sender_id) REFERENCES users (user_id)
) ENGINE = InnoDB;
