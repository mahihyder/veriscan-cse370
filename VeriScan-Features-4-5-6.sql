-- VERISCAN: FEATURES 4, 5 AND 6
-- Use the CURRENT nine-feature numbering in README.md.
-- phpMyAdmin -> veriscan_demo -> SQL -> paste one numbered block -> Go.
-- Run every START TRANSACTION ... ROLLBACK block together in one submission.
-- Write examples ROLL BACK: no demo orders, payments or messages are kept.
-- The application uses COMMIT after successful validation.
-- Setup used here: buyer_id 3; product_id 3 = 64 GB USB Drive.
-- Session variables work within one submission; do not split a transaction.
-- No staff access or application code is changed by this demonstration.

-- ============================================================
-- FEATURE 4 - CHECKOUT AND ORDER PLACEMENT
-- Sources: buyer-actions.php and views/checkout.php.
-- ============================================================
USE veriscan_demo;

-- 4A. Read the buyer's current checkout items and total.
SELECT p.product_id, p.title, p.price, ci.quantity,
       ci.quantity * p.price AS line_total
FROM cart_items AS ci
JOIN products AS p ON p.product_id = ci.product_id
WHERE ci.buyer_id = 3
ORDER BY ci.cart_item_id;

SELECT SUM(ci.quantity * p.price) AS order_total
FROM cart_items AS ci
JOIN products AS p ON p.product_id = ci.product_id
WHERE ci.buyer_id = 3;

-- 4B. Rehearse checkout using the actual cart; restore it at the end.
-- First add an item through the website. An empty/unavailable cart is skipped.
-- The app checks the same conditions and rolls back if any stock update fails.
-- Run the WHOLE block together.
START TRANSACTION;

SELECT user_id FROM buyers WHERE user_id = 3 FOR UPDATE;

-- Lock the cart's products before checking stock.
SELECT p.product_id, p.stock_quantity, ci.quantity
FROM cart_items AS ci
JOIN products AS p ON p.product_id = ci.product_id
WHERE ci.buyer_id = 3
ORDER BY p.product_id
FOR UPDATE;

-- This helper is true only for a nonempty cart whose items are available.
SET @can_checkout = EXISTS (
    SELECT 1 FROM cart_items WHERE buyer_id = 3
) AND NOT EXISTS (
    SELECT 1 FROM cart_items AS ci
    JOIN products AS p ON p.product_id = ci.product_id
    WHERE ci.buyer_id = 3
      AND (p.listing_status <> 'Active' OR ci.quantity > p.stock_quantity)
);
SET @checkout_order_id = NULL;

UPDATE products AS p
JOIN cart_items AS ci ON ci.product_id = p.product_id
SET p.stock_quantity = p.stock_quantity - ci.quantity
WHERE ci.buyer_id = 3 AND @can_checkout = 1;

-- SUM creates the total from database prices, not a browser-supplied amount.
INSERT INTO orders (buyer_id, delivery_address, payment_method, total_amount)
SELECT 3, 'CSE370 checkout rehearsal address', 'bKash',
       SUM(ci.quantity * p.price)
FROM cart_items AS ci
JOIN products AS p ON p.product_id = ci.product_id
WHERE ci.buyer_id = 3 AND @can_checkout = 1
HAVING COUNT(*) > 0;

SET @checkout_order_id = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);

-- Preserve each product's price at the time of ordering.
INSERT INTO order_items (order_id, product_id, quantity, unit_price, sold_date)
SELECT @checkout_order_id, ci.product_id, ci.quantity, p.price, CURRENT_DATE
FROM cart_items AS ci
JOIN products AS p ON p.product_id = ci.product_id
WHERE ci.buyer_id = 3 AND @checkout_order_id IS NOT NULL;

DELETE FROM cart_items
WHERE buyer_id = 3 AND @checkout_order_id IS NOT NULL;

SELECT @can_checkout AS cart_is_available, @checkout_order_id AS demo_order_id;
SELECT order_id, buyer_id, total_amount, payment_status
FROM orders WHERE order_id = @checkout_order_id;
SELECT product_id, quantity, unit_price
FROM order_items WHERE order_id = @checkout_order_id;
SELECT product_id, stock_quantity FROM products WHERE product_id = 3;

-- Undo the order, item rows, stock reduction and cart clearing.
ROLLBACK;

-- ============================================================
-- FEATURE 5 - PAYMENT MANAGEMENT
-- Sources: payment-actions.php and views/payment.php.
-- Digital methods: bKash, Nagad, Visa, Mastercard; all are local simulations.
-- ============================================================
USE veriscan_demo;

-- 5A. View the buyer's existing payment history.
SELECT o.order_id, o.payment_method, o.payment_status, o.total_amount,
       pa.result, pa.reference, pa.created_at
FROM orders AS o
LEFT JOIN payment_attempts AS pa ON pa.order_id = o.order_id
WHERE o.buyer_id = 3
ORDER BY o.order_id DESC, pa.payment_attempt_id DESC;

-- 5B. Demonstrate a declined attempt followed by a successful retry.
-- Use an isolated temporary order so existing orders are untouched.
-- Change bKash below to Nagad, Visa or Mastercard for the other digital methods.
-- Stock reservation belongs to checkout (feature 4).
-- Run the WHOLE block together.
START TRANSACTION;

INSERT INTO orders (buyer_id, delivery_address, payment_method, total_amount)
SELECT 3, 'CSE370 payment rehearsal address', 'bKash', price
FROM products WHERE product_id = 3;
SET @payment_order_id = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);

INSERT INTO order_items (order_id, product_id, quantity, unit_price, sold_date)
SELECT @payment_order_id, product_id, 1, price, CURRENT_DATE
FROM products WHERE product_id = 3 AND @payment_order_id IS NOT NULL;

SELECT order_id, total_amount, payment_status
FROM orders
WHERE order_id = @payment_order_id AND buyer_id = 3
FOR UPDATE;

-- Attempt tokens and references are unique for each submission.
SET @attempt_token = REPLACE(CONCAT(UUID(), UUID()), '-', '');
SET @payment_reference = CONCAT('DEMO-SQL-', REPLACE(UUID(), '-', ''));

INSERT INTO payment_attempts (order_id, method, amount, result, reference, attempt_token)
SELECT order_id, payment_method, total_amount, 'Failed', @payment_reference, @attempt_token
FROM orders WHERE order_id = @payment_order_id AND buyer_id = 3;

UPDATE orders
SET payment_status = 'Failed', payment_reference = NULL,
    payment_updated_at = CURRENT_TIMESTAMP
WHERE order_id = @payment_order_id AND buyer_id = 3;

SELECT order_id, payment_status FROM orders WHERE order_id = @payment_order_id;

-- Retry on the same order with a fresh token and reference.
SET @attempt_token = REPLACE(CONCAT(UUID(), UUID()), '-', '');
SET @payment_reference = CONCAT('DEMO-SQL-', REPLACE(UUID(), '-', ''));

INSERT INTO payment_attempts (order_id, method, amount, result, reference, attempt_token)
SELECT order_id, payment_method, total_amount, 'Paid', @payment_reference, @attempt_token
FROM orders
WHERE order_id = @payment_order_id AND buyer_id = 3 AND payment_status <> 'Paid';

UPDATE orders
SET payment_status = 'Paid', payment_reference = @payment_reference,
    payment_updated_at = CURRENT_TIMESTAMP
WHERE order_id = @payment_order_id AND buyer_id = 3 AND payment_status <> 'Paid';

SELECT order_id, payment_method, total_amount, payment_status, payment_reference
FROM orders WHERE order_id = @payment_order_id;
SELECT method, amount, result, reference
FROM payment_attempts WHERE order_id = @payment_order_id
ORDER BY payment_attempt_id;

-- The application also assigns the demo courier after successful payment.
-- Feature 6 below shows that assignment and messaging SQL separately.
ROLLBACK;

-- 5C. View cash orders: payment stays Pending until collection is recorded.
-- A cash order skips online payment_attempts and can still be In transit.
SELECT order_id, payment_method, payment_status, delivery_status, total_amount
FROM orders
WHERE buyer_id = 3 AND payment_method = 'Cash on delivery'
ORDER BY order_id DESC;

-- ============================================================
-- FEATURE 6 - DELIVERY TRACKING AND COURIER COMMUNICATION
-- Sources: views/orders.php, common.php, staff-actions.php, chat.php.
-- ============================================================
USE veriscan_demo;

-- 6A. View the buyer's existing order status and assigned delivery contact.
SELECT o.order_id, o.order_status, o.delivery_status, o.tracking_number,
       o.delivery_person_name, o.delivery_person_phone
FROM orders AS o
WHERE o.buyer_id = 3
ORDER BY o.order_id DESC;

-- Read the saved conversation for this buyer's sample order 2.
SELECT m.message_id, u.name AS sender, m.sender_role, m.body, m.sent_at
FROM delivery_messages AS m
JOIN users AS u ON u.user_id = m.sender_id
JOIN orders AS o ON o.order_id = m.order_id
WHERE o.order_id = 2 AND o.buyer_id = 3
ORDER BY m.message_id;

-- 6B. Rehearse assignment, two-way chat and delivery completion.
-- A temporary paid order isolates this example from actual deliveries.
-- An enabled registered demo courier must already exist.
-- Cash orders use the same assignment logic while their payment stays Pending.
-- Run the WHOLE block together.
START TRANSACTION;

INSERT INTO orders (buyer_id, delivery_address, payment_method, total_amount, payment_status)
SELECT 3, 'CSE370 delivery rehearsal address', 'bKash', price, 'Paid'
FROM products WHERE product_id = 3;
SET @delivery_order_id = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);

INSERT INTO order_items (order_id, product_id, quantity, unit_price, sold_date)
SELECT @delivery_order_id, product_id, 1, price, CURRENT_DATE
FROM products WHERE product_id = 3 AND @delivery_order_id IS NOT NULL;

SET @courier_id = (
    SELECT u.user_id
    FROM demo_couriers AS dc
    JOIN users AS u ON u.user_id = dc.user_id
    WHERE dc.enabled = TRUE AND u.password_hash IS NOT NULL AND u.user_id <> 3
    ORDER BY u.user_id
    LIMIT 1
);

UPDATE orders AS o
JOIN users AS u ON u.user_id = @courier_id
SET o.delivery_user_id = u.user_id,
    o.delivery_person_name = u.name,
    o.delivery_person_phone = u.phone,
    o.delivery_status = 'In transit',
    o.order_status = 'Processing',
    o.tracking_number = CONCAT('VS-SQL-', o.order_id)
WHERE o.order_id = @delivery_order_id
  AND o.buyer_id = 3 AND (o.payment_status = 'Paid' OR o.payment_method = 'Cash on delivery')
  AND o.delivery_user_id IS NULL;

SELECT order_id, delivery_user_id, delivery_person_name, delivery_status, tracking_number
FROM orders WHERE order_id = @delivery_order_id;

-- Save a buyer message only while the assigned delivery is in transit.
INSERT INTO delivery_messages (order_id, sender_id, sender_role, body, message_token)
SELECT order_id, buyer_id, 'buyer', 'CSE370 demo: please call at the gate.', REPLACE(UUID(), '-', '')
FROM orders
WHERE order_id = @delivery_order_id AND buyer_id = 3
  AND delivery_user_id IS NOT NULL AND delivery_status = 'In transit';

-- Save the assigned courier's reply.
INSERT INTO delivery_messages (order_id, sender_id, sender_role, body, message_token)
SELECT order_id, delivery_user_id, 'courier', 'CSE370 demo: I will call when I arrive.', REPLACE(UUID(), '-', '')
FROM orders
WHERE order_id = @delivery_order_id AND delivery_user_id = @courier_id
  AND delivery_status = 'In transit';

SELECT u.name AS sender, m.sender_role, m.body, m.sent_at
FROM delivery_messages AS m
JOIN users AS u ON u.user_id = m.sender_id
WHERE m.order_id = @delivery_order_id
ORDER BY m.message_id;

UPDATE orders
SET delivery_status = 'Delivered', order_status = 'Completed'
WHERE order_id = @delivery_order_id AND delivery_user_id = @courier_id;

SELECT order_id, delivery_status,
       delivery_status = 'In transit' AS chat_can_send
FROM orders WHERE order_id = @delivery_order_id;

-- The app verifies the signed-in participant, CSRF token and delivery state.
-- Admin SQL can bypass application checks. Use the site to demonstrate access rules.
-- After Delivered, the app displays chat history and blocks new messages.
ROLLBACK;
