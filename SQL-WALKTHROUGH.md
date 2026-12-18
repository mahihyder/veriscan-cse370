# VeriScan SQL walkthrough

## Where the SQL lives

| File | What to show |
| --- | --- |
| [`schema.sql`](schema.sql) | DDL. `CREATE TABLE` and `ALTER TABLE` define the structure. This is where the primary keys, foreign keys, and constraints live. |
| [`seed.sql`](seed.sql) | Sample data. `INSERT` adds the demo users, categories, products, and staff so the screens have data to work with. |
| [`common.php`](common.php#L14-L19) | The `query()` function prepares the SQL and passes the values for each `?` separately. |
| [`buyer-actions.php`](buyer-actions.php) and [`staff-actions.php`](staff-actions.php) | The SQL that changes data when someone submits a form. |
| [`views/`](views/) | The `SELECT` queries that read data for the pages. |

## Explain the nine features

| Feature | Where to open the code | Why the query is written this way |
| --- | --- | --- |
| 1. Category filtering | [`views/browse.php`](views/browse.php#L2-L9) | Each product stores a category ID. `JOIN` finds the category name once in `categories`, and `WHERE` filters active listings by the selected ID. The zero option means all categories. |
| 2. Product details | [`views/product.php`](views/product.php#L2-L4) | `WHERE p.product_id = ?` selects the exact product because the ID is a primary key. Two products could have similar names and still be different rows. |
| 3. Add to cart | [`buyer-actions.php`](buyer-actions.php#L55-L73), [`schema.sql`](schema.sql#L78-L87) | `INSERT ... ON DUPLICATE KEY UPDATE` creates a cart row or updates its quantity. The pair `(buyer_id, product_id)` is unique, so each buyer has one row per product. Both IDs are foreign keys. |
| 4. Update or remove from cart | [`buyer-actions.php`](buyer-actions.php#L47-L73), [`views/cart.php`](views/cart.php#L2-L14) | `UPDATE` changes quantity, and `DELETE` removes the cart row. Both use the buyer ID and product ID in `WHERE`. A `JOIN` gets the current product prices, and `SUM(quantity * price)` gives the total. |
| 5. Place an order | [`buyer-actions.php`](buyer-actions.php#L8-L44), [`actions.php`](actions.php#L23-L37) | Checkout groups the stock update, order insert, order-item inserts, and cart removal in one transaction. If a required write fails, `ROLLBACK` reverses the earlier writes. |
| 6. Track an order | [`views/orders.php`](views/orders.php#L2-L15), [`staff-actions.php`](staff-actions.php#L12-L28) | Staff updates the order and its delivery information by `order_id`. The buyer's `SELECT` also filters by `buyer_id`, so the page only displays orders for the active demo buyer. |
| 7. Manage payment | [`staff-actions.php`](staff-actions.php#L31-L39), [`schema.sql`](schema.sql#L89-L105) | The demo stores one current payment record with the order, following the EER's payment attributes. `UPDATE` saves method, status, reference, and update time. The order total supplies the amount, and a paid order requires a sample reference. |
| 8. Inspect products | [`staff-actions.php`](staff-actions.php#L41-L62), [`views/inspections.php`](views/inspections.php#L2-L5) | `INSERT` makes a new inspection so a product can have a history. `UPDATE` edits one inspection by its ID. `JOIN` follows the product and staff foreign keys to display their names. |
| 9. Manage staff | [`staff-actions.php`](staff-actions.php#L64-L77), [`schema.sql`](schema.sql#L59-L64) | `UPDATE ... WHERE staff_id = ?` targets one staff record even when the name or email changes. `UNIQUE` prevents two staff members from having the same email. |

## Explain checkout in about a minute

1. “The cart temporarily stores what the buyer wants. At checkout, SQL joins `cart_items` with `products` and calculates `SUM(quantity * price)`.”
2. “I put the address, total, and statuses in `orders`. I put each product and quantity in `order_items`. This represents a one-to-many relationship. One order can hold several item rows, and each item row points to its order through `order_id`.”
3. “I save the unit price on the order item because the product's listed price can change later. The order still needs the price the buyer agreed to at checkout.”
4. “I check available stock in the `UPDATE` itself. If it finds insufficient stock, the transaction rolls back. If everything succeeds, `COMMIT` saves the order, the stock changes, and the cart removal together.”

## Two quick questions from the EER

- **Why does `products` have `stock_quantity`?** The original diagram models an individual product sale. The cart feature asks the buyer to change quantity, so I used one product row for a listing with several units. The listing can appear in several orders, with quantity stored on each order item.
- **Why are there separate `buyers` and `sellers` tables?** The revised EER uses overlapping specialization. Both tables use `user_id` as their primary key and as a foreign key to `users`. The same user can appear in both and keep one name and email in `users`.

## Show a real result in phpMyAdmin

After placing a demo order, open the `veriscan_demo` database in phpMyAdmin, select the **SQL** tab, and run this read-only query. It shows the newest orders first. Find your order number and point out the stored quantity and unit price.

```sql
SELECT o.order_id, p.title, oi.quantity, oi.unit_price,
       oi.quantity * oi.unit_price AS line_total
FROM orders AS o
JOIN order_items AS oi ON oi.order_id = o.order_id
JOIN products AS p ON p.product_id = oi.product_id
ORDER BY o.order_id DESC, oi.order_item_id;
```
