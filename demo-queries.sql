-- VeriScan database demonstration for CSE370
-- Import schema.sql and seed.sql once before using this file.
-- In phpMyAdmin, open veriscan_demo and click SQL.
-- Copy one whole numbered section, including USE and any ROLLBACK, then click Go.
-- The write examples show temporary changes and roll them back.
-- Rolled-back inserts can leave gaps in auto-generated IDs.

-- 1. Filter by category
-- Join products to categories. Keep active books.
USE veriscan_demo;

SELECT p.product_id, p.title, p.price, c.name AS category
FROM products AS p
JOIN categories AS c ON c.category_id = p.category_id
WHERE c.name = 'Books' AND p.listing_status = 'Active'
ORDER BY p.title;

-- 2. View product details
-- Read the textbook by its primary key.
USE veriscan_demo;
SET @product_id = (
    SELECT product_id FROM products
    WHERE title = 'Database Systems Textbook'
    ORDER BY product_id LIMIT 1
);

SELECT title, description, price
FROM products
WHERE product_id = @product_id AND listing_status = 'Active';

-- 3. Add a product to the cart
-- Insert one unit or add one to the existing cart row. Assume one more unit is in stock.
USE veriscan_demo;
SET @buyer_id = (
    SELECT b.user_id FROM buyers AS b
    JOIN users AS u ON u.user_id = b.user_id
    WHERE u.email = 'buyer@veriscan.test'
);
SET @product_id = (
    SELECT product_id FROM products
    WHERE title = 'Database Systems Textbook'
    ORDER BY product_id LIMIT 1
);

START TRANSACTION;

INSERT INTO cart_items (buyer_id, product_id, quantity)
VALUES (@buyer_id, @product_id, 1)
ON DUPLICATE KEY UPDATE quantity = quantity + 1;

SELECT buyer_id, product_id, quantity
FROM cart_items
WHERE buyer_id = @buyer_id AND product_id = @product_id;

ROLLBACK;

-- 4. Change quantity or remove a product
-- Prepare one sample row, update its quantity, then remove it.
USE veriscan_demo;
SET @buyer_id = (
    SELECT b.user_id FROM buyers AS b
    JOIN users AS u ON u.user_id = b.user_id
    WHERE u.email = 'buyer@veriscan.test'
);
SET @product_id = (
    SELECT product_id FROM products
    WHERE title = 'Database Systems Textbook'
    ORDER BY product_id LIMIT 1
);

START TRANSACTION;

INSERT INTO cart_items (buyer_id, product_id, quantity)
VALUES (@buyer_id, @product_id, 1)
ON DUPLICATE KEY UPDATE quantity = 1;

-- Change the quantity for one buyer and product.
UPDATE cart_items
SET quantity = 2
WHERE buyer_id = @buyer_id AND product_id = @product_id;

SELECT ci.quantity, p.price, ci.quantity * p.price AS line_total
FROM cart_items AS ci
JOIN products AS p ON p.product_id = ci.product_id
WHERE ci.buyer_id = @buyer_id AND ci.product_id = @product_id;

-- Remove the same cart row. The next result should be zero.
DELETE FROM cart_items
WHERE buyer_id = @buyer_id AND product_id = @product_id;

SELECT COUNT(*) AS matching_cart_rows
FROM cart_items
WHERE buyer_id = @buyer_id AND product_id = @product_id;

ROLLBACK;

-- 5. Place an order
-- Start with an empty cart for a total of 1900.00. Other cart items are included.
USE veriscan_demo;
SET @buyer_id = (
    SELECT b.user_id FROM buyers AS b
    JOIN users AS u ON u.user_id = b.user_id
    WHERE u.email = 'buyer@veriscan.test'
);
SET @product_id = (
    SELECT product_id FROM products
    WHERE title = 'Database Systems Textbook'
    ORDER BY product_id LIMIT 1
);

START TRANSACTION;

-- Lock this buyer's cart workflow during checkout.
SELECT user_id FROM buyers
WHERE user_id = @buyer_id
FOR UPDATE;

INSERT INTO cart_items (buyer_id, product_id, quantity)
VALUES (@buyer_id, @product_id, 2)
ON DUPLICATE KEY UPDATE quantity = 2;

-- Lock and read the products in this cart.
SELECT p.product_id, ci.quantity, p.stock_quantity
FROM cart_items AS ci
JOIN products AS p ON p.product_id = ci.product_id
WHERE ci.buyer_id = @buyer_id
ORDER BY p.product_id
FOR UPDATE;

-- Create one order only if all requested quantities are in stock.
INSERT INTO orders (buyer_id, delivery_address, payment_method, total_amount)
SELECT @buyer_id, 'Sample delivery address, Dhaka', 'bKash',
       SUM(ci.quantity * p.price)
FROM cart_items AS ci
JOIN products AS p ON p.product_id = ci.product_id
WHERE ci.buyer_id = @buyer_id
HAVING COUNT(*) > 0
   AND MIN(p.listing_status = 'Active' AND p.stock_quantity >= ci.quantity) = 1;

SET @new_order_id = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);

-- Copy quantities and unit prices into the order history.
INSERT INTO order_items (order_id, product_id, quantity, unit_price, sold_date)
SELECT @new_order_id, ci.product_id, ci.quantity, p.price, CURRENT_DATE
FROM cart_items AS ci
JOIN products AS p ON p.product_id = ci.product_id
WHERE ci.buyer_id = @buyer_id AND @new_order_id IS NOT NULL;

-- Reduce stock and clear the cart only if the order was created.
UPDATE products AS p
JOIN cart_items AS ci ON ci.product_id = p.product_id
SET p.stock_quantity = p.stock_quantity - ci.quantity
WHERE ci.buyer_id = @buyer_id AND @new_order_id IS NOT NULL;

DELETE FROM cart_items
WHERE buyer_id = @buyer_id AND @new_order_id IS NOT NULL;

-- Show the order before rolling back the rehearsal.
SELECT o.order_id, o.total_amount, o.payment_status,
       p.title, oi.quantity, oi.unit_price, p.stock_quantity AS stock_after
FROM orders AS o
JOIN order_items AS oi ON oi.order_id = o.order_id
JOIN products AS p ON p.product_id = oi.product_id
WHERE o.order_id = @new_order_id;

ROLLBACK;

-- 6. Track an order
-- Uses the demo buyer's newest saved order. Place an order in VeriScan first if there is none.
USE veriscan_demo;
SET @buyer_id = (
    SELECT b.user_id FROM buyers AS b
    JOIN users AS u ON u.user_id = b.user_id
    WHERE u.email = 'buyer@veriscan.test'
);
SET @order_id = (SELECT MAX(order_id) FROM orders WHERE buyer_id = @buyer_id);

START TRANSACTION;

UPDATE orders
SET delivery_status = 'In transit',
    order_status = 'Processing',
    tracking_number = CONCAT('SQL-DEMO-', order_id),
    delivery_person_name = 'Demo Courier',
    delivery_person_phone = '01700000003'
WHERE order_id = @order_id;

-- Read the saved values as this buyer would see them.
SELECT order_id, order_status, delivery_status, tracking_number,
       delivery_person_name, delivery_person_phone
FROM orders
WHERE order_id = @order_id AND buyer_id = @buyer_id;

ROLLBACK;

-- 7. Record payment details and status
-- Uses the demo buyer's newest saved order. Payment details are sample data.
USE veriscan_demo;
SET @buyer_id = (
    SELECT b.user_id FROM buyers AS b
    JOIN users AS u ON u.user_id = b.user_id
    WHERE u.email = 'buyer@veriscan.test'
);
SET @order_id = (SELECT MAX(order_id) FROM orders WHERE buyer_id = @buyer_id);

START TRANSACTION;

UPDATE orders
SET payment_method = 'bKash',
    payment_status = 'Paid',
    payment_reference = CONCAT('DEMO-PAY-', order_id),
    payment_updated_at = CURRENT_TIMESTAMP
WHERE order_id = @order_id;

SELECT order_id, total_amount, payment_method, payment_status,
       payment_reference, payment_updated_at
FROM orders
WHERE order_id = @order_id;

ROLLBACK;

-- 8. Record and update a product inspection
-- Insert an inspection, edit that same row, then show the product and inspector names.
USE veriscan_demo;
SET @product_id = (
    SELECT product_id FROM products
    WHERE title = 'Database Systems Textbook'
    ORDER BY product_id LIMIT 1
);
SET @staff_id = 1;

START TRANSACTION;

INSERT INTO inspections
    (product_id, staff_id, inspection_date, result, authenticity_status, remarks)
VALUES
    (@product_id, @staff_id, CURRENT_DATE, 'Needs review', 'Unverified', 'Sample inspection');

SET @inspection_id = LAST_INSERT_ID();

UPDATE inspections
SET result = 'Passed', authenticity_status = 'Verified'
WHERE inspection_id = @inspection_id;

SELECT i.inspection_id, p.title, s.name AS inspector,
       i.result, i.authenticity_status
FROM inspections AS i
JOIN products AS p ON p.product_id = i.product_id
JOIN staff AS s ON s.staff_id = i.staff_id
WHERE i.inspection_id = @inspection_id;

ROLLBACK;

-- 9. Update staff information
-- Change the role by staff ID and show the updated row.
USE veriscan_demo;
SET @staff_id = 1;

START TRANSACTION;

UPDATE staff
SET role = 'Operations Supervisor'
WHERE staff_id = @staff_id;

SELECT staff_id, name, email, role
FROM staff
WHERE staff_id = @staff_id;

ROLLBACK;
