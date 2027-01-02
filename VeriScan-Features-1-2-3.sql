-- VERISCAN: FEATURES 1, 2 AND 3
-- Use the CURRENT nine-feature numbering in README.md.
-- phpMyAdmin -> veriscan_demo -> SQL -> paste one numbered block -> Go.
-- Run every START TRANSACTION ... ROLLBACK block together in one submission.
-- Write examples ROLL BACK: their results appear, but changes are not saved.
-- The application uses COMMIT after successful validation.
-- Setup used here: buyer_id 3; product_id 3 = 64 GB USB Drive.
-- These examples do not create staff access or change application files.

-- ============================================================
-- FEATURE 1 - ACCOUNT REGISTRATION AND SIGN-IN
-- Sources: auth.php and account-functions.php.
-- SQL stores account data. The application hashes/verifies passwords
-- and manages sign-in sessions; SQL alone does not log someone in or out.
-- ============================================================
USE veriscan_demo;

-- 1A. Read the existing buyer and confirm a password is stored.
-- Show only a yes/no password flag, not the password hash itself.
SELECT u.user_id, u.name, u.email,
       u.password_hash IS NOT NULL AS has_password,
       u.created_at, u.last_login_at
FROM users AS u
JOIN buyers AS b ON b.user_id = u.user_id
WHERE u.user_id = 3;

-- 1B. Demonstrate creating a User and its Buyer record in one transaction.
-- This temporary SQL-only sample has no password and cannot sign in.
-- Actual website registration also supplies an application-generated hash.
-- Run this entire block together. ROLLBACK removes the sample rows.
START TRANSACTION;

INSERT INTO users (name, email, phone)
VALUES ('CSE370 SQL demo buyer',
        CONCAT('cse370.demo.', REPLACE(UUID(), '-', ''), '@example.test'),
        '');

SET @demo_buyer_id = LAST_INSERT_ID();

INSERT INTO buyers (user_id)
VALUES (@demo_buyer_id);

SELECT u.user_id, u.name, u.email, b.user_id AS buyer_id
FROM users AS u
JOIN buyers AS b ON b.user_id = u.user_id
WHERE u.user_id = @demo_buyer_id;

ROLLBACK;

-- 1C. Demonstrate the last-login timestamp update without keeping the change.
START TRANSACTION;
UPDATE users
SET last_login_at = CURRENT_TIMESTAMP
WHERE user_id = 3;
SELECT user_id, name, last_login_at FROM users WHERE user_id = 3;
ROLLBACK;

-- ============================================================
-- FEATURE 2 - PRODUCT CATALOG AND DISCOVERY
-- Sources: views/browse.php and views/product.php.
-- ============================================================
USE veriscan_demo;

-- 2A. List active products with category, average rating, and review count.
-- GROUP BY calculates each product's review summary once.
-- LEFT JOIN keeps products that have no reviews; COALESCE shows count 0.
SELECT p.product_id, p.title, p.price, p.stock_quantity,
       c.name AS category,
       COALESCE(r.review_count, 0) AS review_count,
       r.average_rating
FROM products AS p
JOIN categories AS c ON c.category_id = p.category_id
LEFT JOIN (
    SELECT product_id, COUNT(*) AS review_count, AVG(rating) AS average_rating
    FROM product_reviews
    GROUP BY product_id
) AS r ON r.product_id = p.product_id
WHERE p.listing_status = 'Active'
ORDER BY p.title;

-- 2B. Filter by Books and sort from lowest to highest price.
SELECT p.product_id, p.title, p.price, c.name AS category
FROM products AS p
JOIN categories AS c ON c.category_id = p.category_id
WHERE p.listing_status = 'Active'
  AND c.name = 'Books'
ORDER BY p.price ASC, p.product_id;

-- 2C. Search for titles containing USB. The % sign matches surrounding text.
SELECT product_id, title, price
FROM products
WHERE listing_status = 'Active'
  AND title LIKE '%USB%'
ORDER BY title;

-- 2D. Read one product's details using its primary key.
SELECT p.product_id, p.title, p.description, p.price,
       p.stock_quantity, c.name AS category
FROM products AS p
JOIN categories AS c ON c.category_id = p.category_id
WHERE p.product_id = 3
  AND p.listing_status = 'Active';

-- ============================================================
-- FEATURE 3 - SHOPPING CART MANAGEMENT
-- Sources: buyer-actions.php and views/cart.php.
-- The website validates quantities and stock before saving a cart change.
-- ============================================================
USE veriscan_demo;

-- 3A. Display the buyer's actual cart and calculate each line total.
SELECT ci.cart_item_id, p.product_id, p.title, p.price, ci.quantity,
       ci.quantity * p.price AS line_total
FROM cart_items AS ci
JOIN products AS p ON p.product_id = ci.product_id
WHERE ci.buyer_id = 3
ORDER BY ci.added_date, ci.cart_item_id;

-- 3B. Add, update and remove an item; roll back to preserve the actual cart.
-- The buyer row lock serializes cart changes for this buyer.
-- Run the WHOLE block together to keep the real cart unchanged.
START TRANSACTION;

SELECT user_id FROM buyers WHERE user_id = 3 FOR UPDATE;

-- Add one unit, or increase the existing quantity for this product.
INSERT INTO cart_items (buyer_id, product_id, quantity)
VALUES (3, 3, 1)
ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity);

SELECT buyer_id, product_id, quantity
FROM cart_items WHERE buyer_id = 3 AND product_id = 3;

-- Change the quantity of the same cart item to two.
UPDATE cart_items
SET quantity = 2
WHERE buyer_id = 3 AND product_id = 3;

-- Show the subtotal for the buyer's complete cart.
SELECT SUM(ci.quantity * p.price) AS cart_total
FROM cart_items AS ci
JOIN products AS p ON p.product_id = ci.product_id
WHERE ci.buyer_id = 3;

-- Remove just this product from this buyer's cart.
DELETE FROM cart_items
WHERE buyer_id = 3 AND product_id = 3;

SELECT buyer_id, product_id, quantity
FROM cart_items WHERE buyer_id = 3;

-- Restore the cart exactly as it was before this demonstration.
ROLLBACK;
