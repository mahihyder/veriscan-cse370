-- VeriScan classroom demo. InnoDB provides foreign keys and transactions.
CREATE DATABASE IF NOT EXISTS veriscan_demo CHARACTER SET utf8mb4;
USE veriscan_demo;

CREATE TABLE IF NOT EXISTS users (
    user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(254) NOT NULL UNIQUE,
    phone VARCHAR(25) NOT NULL
) ENGINE = InnoDB;

-- Address is a multivalued attribute of User, so it gets its own table.
CREATE TABLE IF NOT EXISTS user_addresses (
    user_id INT UNSIGNED NOT NULL,
    street VARCHAR(200) NOT NULL,
    zip VARCHAR(12) NOT NULL,
    PRIMARY KEY (user_id, street, zip),
    FOREIGN KEY (user_id) REFERENCES users (user_id)
) ENGINE = InnoDB;

-- A user can be in both subtype tables. Each user needs at least one role.
-- The demo data gives each user a role in seed.sql.
CREATE TABLE IF NOT EXISTS buyers (
    user_id INT UNSIGNED PRIMARY KEY,
    FOREIGN KEY (user_id) REFERENCES users (user_id)
) ENGINE = InnoDB;

CREATE TABLE IF NOT EXISTS sellers (
    user_id INT UNSIGNED PRIMARY KEY,
    payment_account VARCHAR(100),
    FOREIGN KEY (user_id) REFERENCES users (user_id)
) ENGINE = InnoDB;

CREATE TABLE IF NOT EXISTS categories (
    category_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description VARCHAR(255)
) ENGINE = InnoDB;

-- Each product has one seller and one category. Submits is a 1:N relationship,
-- so its registration date can be stored with the product on the N side.
CREATE TABLE IF NOT EXISTS products (
    product_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    seller_id INT UNSIGNED NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    title VARCHAR(150) NOT NULL,
    price DECIMAL(10, 2) NOT NULL CHECK (price > 0),
    listing_status VARCHAR(25) NOT NULL,
    registration_date DATE NOT NULL,
    FOREIGN KEY (seller_id) REFERENCES sellers (user_id),
    FOREIGN KEY (category_id) REFERENCES categories (category_id)
) ENGINE = InnoDB;

-- These columns also extend an existing copy of the starter schema.
ALTER TABLE products
    ADD COLUMN IF NOT EXISTS description TEXT NULL,
    ADD COLUMN IF NOT EXISTS stock_quantity INT UNSIGNED NOT NULL DEFAULT 0;

CREATE TABLE IF NOT EXISTS staff (
    staff_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(254) NOT NULL UNIQUE,
    role VARCHAR(80) NOT NULL
) ENGINE = InnoDB;

CREATE TABLE IF NOT EXISTS inspections (
    inspection_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL,
    staff_id INT UNSIGNED NOT NULL,
    inspection_date DATE NOT NULL,
    result ENUM('Passed', 'Failed', 'Needs review') NOT NULL,
    authenticity_status ENUM('Verified', 'Unverified', 'Counterfeit') NOT NULL,
    remarks VARCHAR(500) NOT NULL,
    FOREIGN KEY (product_id) REFERENCES products (product_id),
    FOREIGN KEY (staff_id) REFERENCES staff (staff_id)
) ENGINE = InnoDB;

CREATE TABLE IF NOT EXISTS cart_items (
    cart_item_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    buyer_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    quantity INT UNSIGNED NOT NULL CHECK (quantity > 0),
    added_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (buyer_id, product_id),
    FOREIGN KEY (buyer_id) REFERENCES buyers (user_id),
    FOREIGN KEY (product_id) REFERENCES products (product_id)
) ENGINE = InnoDB;

CREATE TABLE IF NOT EXISTS orders (
    order_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    buyer_id INT UNSIGNED NOT NULL,
    order_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    total_amount DECIMAL(14, 2) NOT NULL CHECK (total_amount > 0),
    order_status ENUM('Placed', 'Processing', 'Completed') NOT NULL DEFAULT 'Placed',
    delivery_address VARCHAR(255) NOT NULL,
    delivery_status ENUM('Pending dispatch', 'In transit', 'Delivered') NOT NULL DEFAULT 'Pending dispatch',
    tracking_number VARCHAR(60) UNIQUE,
    delivery_person_name VARCHAR(100),
    delivery_person_phone VARCHAR(25),
    payment_method ENUM('bKash', 'Nagad', 'Rocket', 'Card', 'Bank transfer') NOT NULL,
    payment_status ENUM('Pending', 'Paid', 'Failed') NOT NULL DEFAULT 'Pending',
    payment_reference VARCHAR(100),
    payment_updated_at DATETIME,
    FOREIGN KEY (buyer_id) REFERENCES buyers (user_id)
) ENGINE = InnoDB;

CREATE TABLE IF NOT EXISTS order_items (
    order_item_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    quantity INT UNSIGNED NOT NULL CHECK (quantity > 0),
    unit_price DECIMAL(10, 2) NOT NULL CHECK (unit_price > 0),
    sold_date DATE NOT NULL,
    UNIQUE (order_id, product_id),
    FOREIGN KEY (order_id) REFERENCES orders (order_id),
    FOREIGN KEY (product_id) REFERENCES products (product_id)
) ENGINE = InnoDB;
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
USE veriscan_demo;

-- Retain older payment values so existing classroom orders remain readable.
ALTER TABLE orders MODIFY COLUMN payment_method
    ENUM('bKash', 'Nagad', 'Rocket', 'Card', 'Bank transfer', 'Visa', 'Mastercard', 'Cash on delivery') NOT NULL;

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
USE veriscan_demo;

-- Only designated demo courier accounts can receive automatic assignments.
CREATE TABLE IF NOT EXISTS demo_couriers (
    user_id INT UNSIGNED PRIMARY KEY,
    enabled BOOLEAN NOT NULL DEFAULT TRUE,
    FOREIGN KEY (user_id) REFERENCES users (user_id)
) ENGINE = InnoDB;
USE veriscan_demo;

CREATE TABLE IF NOT EXISTS product_reviews (
    review_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL,
    buyer_id INT UNSIGNED NOT NULL,
    rating TINYINT UNSIGNED NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment VARCHAR(1000) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (product_id, buyer_id),
    FOREIGN KEY (product_id) REFERENCES products (product_id),
    FOREIGN KEY (buyer_id) REFERENCES buyers (user_id)
) ENGINE = InnoDB;
USE veriscan_demo;

-- Keep legacy values so existing classroom orders remain readable.
ALTER TABLE orders MODIFY COLUMN payment_method
    ENUM('bKash', 'Nagad', 'Rocket', 'Card', 'Bank transfer', 'Visa', 'Mastercard', 'Cash on delivery') NOT NULL;

-- Cash orders have no online attempt; they remain Pending until collection.
ALTER TABLE payment_attempts MODIFY COLUMN method
    ENUM('bKash', 'Visa', 'Mastercard', 'Nagad') NOT NULL;
