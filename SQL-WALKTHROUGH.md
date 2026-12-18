# VeriScan SQL walkthrough

This guide covers the database for all nine CSE370 features. Run the examples in **phpMyAdmin → veriscan_demo → SQL**.

Use [demo-queries.sql](demo-queries.sql) for the presentation. Each numbered section includes its own setup so you can copy and run it by itself.

## Database setup

For a fresh installation, import [schema.sql](schema.sql) first to create the tables, then [seed.sql](seed.sql) to add the sample rows. If the database already has the demo data, start with the examples below.

For each feature, paste **this setup block and the feature’s block into the same SQL submission**. The variables find the sample IDs from the data, so the queries work even if the IDs differ between installations.

```sql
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
SET @order_id = (
    SELECT MAX(order_id) FROM orders WHERE buyer_id = @buyer_id
);
SET @staff_id = 1;
```

Features 6 and 7 need an existing order for the demo buyer. Use the saved rehearsal order or place one through the demo first. Examples with writes end in `ROLLBACK` so you can see their results inside the transaction and keep the saved rehearsal data. Rolled-back inserts can leave gaps in auto-generated IDs.

## Tables and relationships to explain

| Tables | Database design |
| --- | --- |
| `users`, `buyers`, `sellers`, `user_addresses` | Buyer and seller share the user key. The same user can appear in both subtype tables. The address table uses the composite primary key `(user_id, street, zip)` because one user can have multiple addresses. |
| `categories`, `products` | One category can have many products. A product has foreign keys to its category and seller. `stock_quantity` lets one listing represent multiple units. |
| `cart_items` | The buyer and product IDs are foreign keys. `UNIQUE (buyer_id, product_id)` keeps one row per product per buyer. `CHECK (quantity > 0)` requires a positive quantity. |
| `orders`, `order_items` | One order can have many item rows. Delivery and payment details belong to the order. Each item stores its own quantity and checkout unit price. |
| `staff`, `inspections` | An inspection points to one product and one staff member. A product can have an inspection history. Staff email is unique. |

## 1. Filter by category

```sql
SELECT p.product_id, p.title, p.price, c.name AS category
FROM products AS p
JOIN categories AS c ON c.category_id = p.category_id
WHERE c.name = 'Books' AND p.listing_status = 'Active'
ORDER BY p.title;
```

`JOIN` follows the foreign key to get the category name. `WHERE` keeps active books. `ORDER BY` sorts the result by title.

## 2. View product details

```sql
SELECT title, description, price
FROM products
WHERE product_id = @product_id AND listing_status = 'Active';
```

`SELECT` chooses the columns. `WHERE` chooses the row by its primary key. The textbook should show a unit price of **৳950.00**.

## 3. Add a product to the cart

```sql
START TRANSACTION;

INSERT INTO cart_items (buyer_id, product_id, quantity)
VALUES (@buyer_id, @product_id, 1)
ON DUPLICATE KEY UPDATE quantity = quantity + 1;

SELECT buyer_id, product_id, quantity
FROM cart_items
WHERE buyer_id = @buyer_id AND product_id = @product_id;

ROLLBACK;
```

`INSERT` creates the cart row. If that buyer already has the product in their cart, the unique buyer–product pair triggers the update and adds one unit. This example assumes at least one more unit is available. The stock check at checkout is demonstrated in feature 5.

## 4. Change quantity or remove a product

```sql
START TRANSACTION;

INSERT INTO cart_items (buyer_id, product_id, quantity)
VALUES (@buyer_id, @product_id, 1)
ON DUPLICATE KEY UPDATE quantity = 1;

UPDATE cart_items
SET quantity = 2
WHERE buyer_id = @buyer_id AND product_id = @product_id;

SELECT ci.quantity, p.price, ci.quantity * p.price AS line_total
FROM cart_items AS ci
JOIN products AS p ON p.product_id = ci.product_id
WHERE ci.buyer_id = @buyer_id AND ci.product_id = @product_id;

DELETE FROM cart_items
WHERE buyer_id = @buyer_id AND product_id = @product_id;

SELECT COUNT(*) AS matching_cart_rows
FROM cart_items
WHERE buyer_id = @buyer_id AND product_id = @product_id;

ROLLBACK;
```

The first statement prepares a sample cart row. `UPDATE` changes the quantity to two. The price join shows a line total of **৳1,900.00**. After `DELETE`, the count is zero for that buyer and product.

## 5. Place an order

This SQL rehearsal uses two textbooks. Start with an empty cart if you want the total to be exactly **৳1,900.00**. The transaction includes any other products already in that buyer’s cart.

```sql
START TRANSACTION;

SELECT user_id FROM buyers
WHERE user_id = @buyer_id
FOR UPDATE;

INSERT INTO cart_items (buyer_id, product_id, quantity)
VALUES (@buyer_id, @product_id, 2)
ON DUPLICATE KEY UPDATE quantity = 2;

SELECT p.product_id, ci.quantity, p.stock_quantity
FROM cart_items AS ci
JOIN products AS p ON p.product_id = ci.product_id
WHERE ci.buyer_id = @buyer_id
ORDER BY p.product_id
FOR UPDATE;

INSERT INTO orders (buyer_id, delivery_address, payment_method, total_amount)
SELECT @buyer_id, 'Sample delivery address, Dhaka', 'bKash',
       SUM(ci.quantity * p.price)
FROM cart_items AS ci
JOIN products AS p ON p.product_id = ci.product_id
WHERE ci.buyer_id = @buyer_id
HAVING COUNT(*) > 0
   AND MIN(p.listing_status = 'Active' AND p.stock_quantity >= ci.quantity) = 1;

SET @new_order_id = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);

INSERT INTO order_items (order_id, product_id, quantity, unit_price, sold_date)
SELECT @new_order_id, ci.product_id, ci.quantity, p.price, CURRENT_DATE
FROM cart_items AS ci
JOIN products AS p ON p.product_id = ci.product_id
WHERE ci.buyer_id = @buyer_id AND @new_order_id IS NOT NULL;

UPDATE products AS p
JOIN cart_items AS ci ON ci.product_id = p.product_id
SET p.stock_quantity = p.stock_quantity - ci.quantity
WHERE ci.buyer_id = @buyer_id AND @new_order_id IS NOT NULL;

DELETE FROM cart_items
WHERE buyer_id = @buyer_id AND @new_order_id IS NOT NULL;

SELECT o.order_id, o.total_amount, o.payment_status,
       p.title, oi.quantity, oi.unit_price, p.stock_quantity AS stock_after
FROM orders AS o
JOIN order_items AS oi ON oi.order_id = o.order_id
JOIN products AS p ON p.product_id = oi.product_id
WHERE o.order_id = @new_order_id;

ROLLBACK;
```

- `FOR UPDATE` locks the buyer row and the selected cart and product rows during checkout so stock checks and writes use a consistent set of rows.
- `SUM(quantity * price)` calculates the order total. `HAVING` requires a nonempty cart and checks that every listing is active and has enough stock. If the order insert finds a stock shortfall, there is no new order ID, so the later writes are skipped.
- `LAST_INSERT_ID()` gets the new order’s key after a successful insert. The item rows reference it and save the unit price at checkout. Later listing price changes leave that saved amount accurate.
- The stock update and cart removal complete the checkout. A real checkout uses `COMMIT` after every step succeeds and rolls back if a step fails. The example rolls back after showing the result.

## 6. Track an order

```sql
START TRANSACTION;

UPDATE orders
SET delivery_status = 'In transit',
    order_status = 'Processing',
    tracking_number = CONCAT('SQL-DEMO-', order_id),
    delivery_person_name = 'Demo Courier',
    delivery_person_phone = '01700000003'
WHERE order_id = @order_id;

SELECT order_id, order_status, delivery_status, tracking_number,
       delivery_person_name, delivery_person_phone
FROM orders
WHERE order_id = @order_id AND buyer_id = @buyer_id;

ROLLBACK;
```

`UPDATE` changes one order by its primary key. The buyer’s `SELECT` also checks `buyer_id` so it only returns that buyer’s order.

## 7. Record payment details and status

```sql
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
```

One order keeps one current payment record. `SET` assigns the method, status, reference, and time. The amount is already stored as `total_amount`. The values represent a sample payment record.

## 8. Record and update a product inspection

```sql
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
```

`INSERT` records a new inspection with product and staff foreign keys. `UPDATE` uses the inspection ID to edit one row. The two joins retrieve the product and staff names from their own tables.

## 9. Update staff information

```sql
START TRANSACTION;

UPDATE staff
SET role = 'Operations Supervisor'
WHERE staff_id = @staff_id;

SELECT staff_id, name, email, role
FROM staff
WHERE staff_id = @staff_id;

ROLLBACK;
```

`WHERE staff_id` selects one staff member. The role can change while the primary key stays stable. The same pattern applies to name and email changes, with the unique email constraint preventing duplicates.
