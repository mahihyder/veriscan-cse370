# VeriScan

A marketplace built with PHP, MariaDB, HTML, CSS, and JavaScript. Runs locally with XAMPP.

## Features

- Gmail-address registration and sign-in with a separate VeriScan password.
- Product browsing, search, category filtering, and shopping carts.
- Product star ratings and written reviews from buyers with paid purchases.
- Catalog cards with average ratings, review counts, and quick add-to-cart buttons.
- Checkout with simulated bKash, Visa, and Mastercard payments.
- Order tracking, automatic demo-courier assignment, and delivery chat.
- Authorized staff tools for orders, inspections, and staff records.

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
