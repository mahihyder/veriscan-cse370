-- Original VeriScan SQL for features 1, 2, and 3.
-- The question marks are placeholders filled by VeriScan when each query runs.
-- To run classroom examples in phpMyAdmin, use sections 1 to 3 of demo-queries.sql.

-- Feature 1: Category filtering
-- Load the categories for the dropdown.
SELECT category_id, name FROM categories ORDER BY name;

-- Both placeholders receive the selected category ID. Zero shows all categories.
SELECT p.product_id, p.title, p.price, p.stock_quantity, c.name AS category
FROM products p JOIN categories c ON c.category_id = p.category_id
WHERE p.listing_status = 'Active' AND (? = 0 OR p.category_id = ?)
ORDER BY p.title;

-- Feature 2: Product details
-- The placeholder receives the selected product's primary key.
SELECT p.product_id, p.title, p.description, p.price, p.stock_quantity, c.name AS category
FROM products p JOIN categories c ON c.category_id = p.category_id
WHERE p.product_id = ? AND p.listing_status = 'Active';

-- Feature 3: Add to cart
-- Read stock for this product and the quantity already in this buyer's cart.
SELECT stock_quantity FROM products WHERE product_id = ? AND listing_status = 'Active';
SELECT quantity FROM cart_items WHERE buyer_id = ? AND product_id = ?;

-- The values are buyer ID, product ID, and the new total quantity.
-- UNIQUE (buyer_id, product_id) triggers the update when the row already exists.
INSERT INTO cart_items (buyer_id, product_id, quantity) VALUES (?, ?, ?)
ON DUPLICATE KEY UPDATE quantity = VALUES(quantity);
