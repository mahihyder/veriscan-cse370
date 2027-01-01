# VeriScan class demo for features 1, 2, and 3

## Before class

1. Open **XAMPP Control Panel**. Make sure **Apache** and **MySQL** are green.
2. Open [VeriScan](http://localhost/veriscan/) and [phpMyAdmin](http://localhost/phpmyadmin/) in separate Chrome tabs.
3. In phpMyAdmin, choose **`veriscan_demo` → SQL**. Paste one query at a time and click **Go**. The three queries below read the results of your clicks.

Keep the [original VeriScan SQL for features 1, 2, and 3](original-queries-features-1-2-3.sql) open on GitHub to show the statements the website runs.

## Feature 1 · Category filtering

**Click.** In Buyer view, open **Discover**, select **Books**, and click **Search**. Point to **Database Systems Textbook** and **SQL Practice Workbook**.

```sql
SELECT p.title, c.name AS category, p.price
FROM products AS p
JOIN categories AS c ON c.category_id = p.category_id
WHERE c.name = 'Books' AND p.listing_status = 'Active'
ORDER BY p.title;
```

**Explain.** `SELECT` chooses the title, category name, and price. `FROM` starts with products. `JOIN … ON` matches each product’s category ID to its category row. `WHERE` keeps active books, and `ORDER BY` sorts them by title.

## Feature 2 · Product details

**Click.** Open **Database Systems Textbook** from the results. Show its title, description, and **৳950.00** price. The textbook is **product #2** on this XAMPP installation.

```sql
SELECT title, description, price
FROM products
WHERE product_id = 2 AND listing_status = 'Active';
```

**Explain.** `SELECT` chooses the three fields. `FROM products` names the table. `WHERE` uses `product_id`, the primary key, to find the exact listing and checks that it is active. Two products can share a title, but each has its own ID.

## Feature 3 · Add to cart

**Click.** On the textbook page, enter **1** for quantity and click **Add to cart**. On the cart page, show the textbook row. If the textbook was already in your cart, point out that its quantity increased by one.

```sql
SELECT ci.product_id, p.title, ci.quantity, p.price,
       ci.quantity * p.price AS line_total
FROM cart_items AS ci
JOIN products AS p ON p.product_id = ci.product_id
JOIN users AS u ON u.user_id = ci.buyer_id
WHERE u.email = 'buyer@veriscan.test' AND ci.product_id = 2;
```

**Explain.** `FROM cart_items` gives the saved quantity. The first `JOIN` gets the product title and price. The second `JOIN` identifies the demo buyer by email. `WHERE` chooses that buyer’s textbook row. The calculated `line_total` is quantity times unit price.

**If asked what the button changes.** `INSERT` adds the buyer ID, product ID, and quantity to `cart_items`. `UNIQUE (buyer_id, product_id)` keeps one row for a buyer’s textbook. Adding it again updates that row’s quantity. Show the `INSERT … ON DUPLICATE KEY UPDATE` in the [Feature 3 SQL example](demo-queries.sql#L31-L55). Copy that entire section into phpMyAdmin if asked to run the write query. It displays the result and rolls back the practice change.
