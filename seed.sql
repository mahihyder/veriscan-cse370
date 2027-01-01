USE veriscan_demo;
START TRANSACTION;

INSERT INTO users (name, email, phone) VALUES
    ('Demo Buyer', 'buyer@veriscan.test', '01700000001'),
    ('Demo Seller', 'seller@veriscan.test', '01700000002')
ON DUPLICATE KEY UPDATE user_id = user_id;

SET @buyer = (SELECT user_id FROM users WHERE email = 'buyer@veriscan.test');
SET @seller = (SELECT user_id FROM users WHERE email = 'seller@veriscan.test');

INSERT IGNORE INTO buyers (user_id) VALUES (@buyer);
INSERT IGNORE INTO sellers (user_id, payment_account) VALUES (@seller, 'Demo seller account');
INSERT IGNORE INTO user_addresses (user_id, street, zip) VALUES (@buyer, '66 Mohakhali, Dhaka', '1212');

INSERT INTO categories (name, description) VALUES
    ('Electronics', 'Audio, storage and other accessories'),
    ('Books', 'Textbooks and books for general reading'),
    ('Home', 'Useful items for the home or study desk')
ON DUPLICATE KEY UPDATE category_id = category_id;

INSERT INTO products (seller_id, category_id, title, price, listing_status, registration_date, description, stock_quantity)
SELECT @seller, c.category_id, sample.title, sample.price, 'Active', CURRENT_DATE, sample.description, sample.stock
FROM (
    SELECT 'Electronics' AS category, 'Wireless Headphones' AS title, 1850.00 AS price,
        'Over-ear Bluetooth headphones with a padded headband and USB charging.' AS description, 6 AS stock
    UNION ALL SELECT 'Electronics', '64 GB USB Drive', 650.00, 'Compact USB 3.0 drive for lab files and backups.', 12
    UNION ALL SELECT 'Books', 'Database Systems Textbook', 950.00, 'Paperback covering ER diagrams, SQL and normalization.', 8
    UNION ALL SELECT 'Books', 'SQL Practice Workbook', 480.00, 'Practice exercises on joins, grouping and subqueries.', 10
    UNION ALL SELECT 'Home', 'LED Desk Lamp', 1200.00, 'Adjustable reading lamp with three brightness levels.', 5
    UNION ALL SELECT 'Home', 'Wooden Book Stand', 720.00, 'Folding stand for reading books at a study desk.', 7
) AS sample
JOIN categories c ON c.name = sample.category
WHERE NOT EXISTS (
    SELECT 1 FROM products p WHERE p.seller_id = @seller AND p.title = sample.title
);

-- Sample staff for SQL exercises. Account access requires a staff_accounts row.
INSERT IGNORE INTO staff (staff_id, name, email, role) VALUES
    (1, 'Nadia Rahman', 'nadia@veriscan.test', 'Inspector'),
    (2, 'Arif Hasan', 'arif@veriscan.test', 'Operations');

COMMIT;
