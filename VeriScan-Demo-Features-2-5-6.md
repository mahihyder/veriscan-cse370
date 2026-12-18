# VeriScan demo for features 2, 5, and 6

The current class demo uses [features 1, 2, and 3](VeriScan-Demo-Features-1-2-3.md).

## Before class

1. Open **XAMPP Control Panel**. Start **Apache** and **MySQL** if either is stopped. Both should be green.
2. Open [VeriScan](http://localhost/veriscan/) and [phpMyAdmin](http://localhost/phpmyadmin/) in separate Chrome tabs.
3. In phpMyAdmin, select **`veriscan_demo`** in the sidebar, then click **SQL**. Paste one complete query block at a time and click **Go**.

The textbook is **product #2**. **Order #1** is the saved rehearsal order. The checkout and tracking queries below find the demo buyer’s newest order automatically. Check that the `order_id` in phpMyAdmin matches the number you’re showing in VeriScan.

## Feature 2 · Product details

**Click** → In **Buyer view**, open **Browse → Database Systems Textbook**. Show the name, description, and **৳950.00** price. The page URL ends in `page=product&id=2`.

**Run in phpMyAdmin**

```sql
SELECT title, description, price
FROM products
WHERE product_id = 2
  AND listing_status = 'Active';
```

**Say** → “`SELECT` lists the three fields I want. `FROM products` tells SQL where to read them. `WHERE product_id = 2` chooses the textbook by its primary key. `AND` also checks that it is an active listing.”

## Feature 5 · Place an order

**Click** → In **Buyer view**, open the textbook, set **Quantity** to **2**, and click **Add to cart**. If it’s already in the cart, use **Update** to set its quantity to **2**. With just that product in the cart, point to **৳1,900.00**. Keep the sample delivery address, choose **bKash**, and click **Place order**. Read out the new order number and show that its payment is **Pending**. Open **Cart** to show that it’s empty.

**Run in phpMyAdmin**

```sql
SELECT o.order_id, o.total_amount, o.payment_status,
       p.title, oi.quantity, oi.unit_price,
       oi.quantity * oi.unit_price AS line_total
FROM orders AS o
JOIN order_items AS oi ON oi.order_id = o.order_id
JOIN products AS p ON p.product_id = oi.product_id
WHERE o.order_id = (
    SELECT MAX(o2.order_id)
    FROM orders AS o2
    JOIN users AS u ON u.user_id = o2.buyer_id
    WHERE u.email = 'buyer@veriscan.test'
);
```

**Say** → “`SELECT` lists the order and item fields and calculates quantity times unit price. `FROM orders` starts with the order. The first `JOIN` finds its item rows by `order_id`. The second `JOIN` gets the product title by `product_id`. The query inside `WHERE` finds the newest order ID for the demo buyer, so the result follows the order I just placed.”

**If asked how checkout saves it** → “Checkout reduces stock, inserts the order and its items, and clears the cart in one transaction. If a step fails, it rolls back the changes. Each order item saves the checkout price so a later change to the product price leaves the order history accurate.”

## Feature 6 · Track an order

**Click** → Open **Buyer → My orders** and select the same order you placed for feature 5. If your teacher asks for feature 6 first, use [rehearsal order #1](http://localhost/veriscan/index.php?page=orders&id=1). Run the query below once to show the starting status.

Next click **Switch to staff → Orders → the same order → Edit delivery**. For a new order, choose **In transit**. Enter a tracking number based on the actual order number, such as `VS-DEMO-002` for order #2. Use **Demo Courier** and **01700000003** for the sample contact. If you’re using rehearsal order #1 and it already shows **In transit**, change it to **Delivered** and keep its existing tracking details. Click **Save delivery**.

Switch back to **Buyer → My orders**, reopen the order, and show the changed delivery status. Run the same SQL again to show that MariaDB saved it.

**Run in phpMyAdmin**

```sql
SELECT order_id, order_status, delivery_status, tracking_number,
       delivery_person_name, delivery_person_phone
FROM orders
WHERE order_id = (
    SELECT MAX(o.order_id)
    FROM orders AS o
    JOIN users AS u ON u.user_id = o.buyer_id
    WHERE u.email = 'buyer@veriscan.test'
);
```

If you chose rehearsal order #1 and the query above shows a newer order, run this exact query for #1 instead:

```sql
SELECT order_id, order_status, delivery_status, tracking_number,
       delivery_person_name, delivery_person_phone
FROM orders
WHERE order_id = 1;
```

**Say** → “`SELECT` lists the tracking fields. `FROM orders` reads them from the same table that stores the order. `WHERE` picks the order by its ID. Clicking Save delivery runs an `UPDATE` on that order. Running `SELECT` again shows the changed values on the same row.”
