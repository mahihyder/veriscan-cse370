# VeriScan

A marketplace built with PHP, MariaDB, HTML, CSS, and JavaScript. Runs locally with XAMPP.

## Nine feature modules

| # | Feature | Included functionality | Main SQL source |
| --- | --- | --- | --- |
| 1 | Account registration and sign-in | Gmail-address registration with a separate VeriScan password, sign-in, sign-out, and account access checks. | [auth.php](auth.php), [account-functions.php](account-functions.php) |
| 2 | Product catalog and discovery | Product details, keyword search, category filtering, price sorting, and ratings displayed on cards. | [views/browse.php](views/browse.php), [views/product.php](views/product.php) |
| 3 | Shopping cart management | Add from cards or product pages, change quantities, remove items, and calculate totals. | [buyer-actions.php](buyer-actions.php), [views/cart.php](views/cart.php) |
| 4 | Checkout and order placement | Delivery address, order/item creation, saved prices, inventory reduction, and cart clearing in one transaction. | [buyer-actions.php](buyer-actions.php), [views/checkout.php](views/checkout.php) |
| 5 | Demo digital payments | Simulated bKash, Visa, and Mastercard payments, decline/retry, references, and payment history. | [payment-actions.php](payment-actions.php), [views/payment.php](views/payment.php) |
| 6 | Order tracking and courier assignment | Own order history, delivery status, tracking ID, and automatic demo-courier assignment after successful payment. | [views/orders.php](views/orders.php), [payment-actions.php](payment-actions.php), [staff-actions.php](staff-actions.php) |
| 7 | Delivery messaging | Buyer/assigned-courier conversations, saved messages, suggested messages, and read-only history after delivery. | [chat.php](chat.php), [views/deliveries.php](views/deliveries.php) |
| 8 | Product ratings and reviews | Paid-purchase eligibility, one editable rating/comment per buyer and product, average scores, and review counts. | [review-actions.php](review-actions.php), [views/product-reviews.php](views/product-reviews.php) |
| 9 | Staff operations | Staff-only product inspections, inspection-result updates, delivery administration, and staff-record editing. | [staff-actions.php](staff-actions.php), [views/inspections.php](views/inspections.php), [views/staff.php](views/staff.php) |

These are nine feature groups. Catalog actions, cart actions, and staff operations each include several related functions. Buyers use features 1–8; feature 9 requires a separately authorized staff account. Courier replies use the assigned courier's account.

For CSE370, `schema.sql` defines tables, keys, and constraints; the linked source files contain the SQL that runs each feature. Password hashing, session handling, and screen rendering are handled by PHP/JavaScript.

## Setup

1. Clone or copy the project into `C:\xampp\htdocs\veriscan`.
2. Start Apache and MySQL in XAMPP.
3. In phpMyAdmin, import `schema.sql`, then `seed.sql` into `veriscan_demo`.
4. Update `database.php` if your database credentials differ from the XAMPP defaults.
5. Open [localhost/veriscan](http://localhost/veriscan/) and create an account.

For existing installations, apply the numbered files in `migrations/` in order. New installations use `schema.sql`, which includes the current schema.

## Demo delivery

Register a separate courier account. In phpMyAdmin, designate its actual user ID:

```sql
INSERT INTO demo_couriers (user_id) VALUES (COURIER_USER_ID);
```

Replace `COURIER_USER_ID` with the registered courier's ID. Successful demo payments automatically assign an enabled courier and start delivery chat. Open the courier account in a separate browser profile to reply through **Deliveries**. Buyers use **My orders → Chat with your courier**. Delivered conversations become read-only.

Staff access is assigned separately through `staff_accounts`. Buyers do not need staff access.

## Product reviews

Open a product and scroll to **Ratings & reviews**. After paying for that item, choose 1–5 stars, write a comment, and publish it. Each buyer has one editable review per product. Average ratings and the latest 20 reviews are visible to everyone. Existing installations need `migrations/006-product-reviews.sql`.

## Project structure

- `views/` — page templates and display queries.
- `*-actions.php` — form processing and database updates.
- `common.php`, `account-functions.php` — shared validation, sessions, and account helpers.
- `chat.php`, `chat.js`, `delivery-chat.css` — delivery messaging.
- `assets/`, `*.css`, `*.js` — images, styles, and browser interactions.
- `schema.sql`, `seed.sql`, `migrations/` — database setup and upgrades.

Payments and delivery are classroom simulations. Email verification, password recovery, and real payment processing are not implemented. The Apache configuration restricts access to this computer by default.
