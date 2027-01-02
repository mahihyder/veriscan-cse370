# VeriScan

A marketplace built with PHP, MariaDB, HTML, CSS, and JavaScript. Runs locally with XAMPP.

## Nine feature modules

| # | Feature | Included functionality | Main SQL source |
| --- | --- | --- | --- |
| 1 | Account registration and sign-in | Gmail-address registration with a separate VeriScan password, sign-in, sign-out, and account access checks. | [auth.php](auth.php), [account-functions.php](account-functions.php) |
| 2 | Product catalog and discovery | Product details, keyword search, category filtering, price sorting, and ratings displayed on cards. | [views/browse.php](views/browse.php), [views/product.php](views/product.php) |
| 3 | Shopping cart management | Add from cards or product pages, change quantities, remove items, and calculate totals. | [buyer-actions.php](buyer-actions.php), [views/cart.php](views/cart.php) |
| 4 | Checkout and order placement | Delivery address, order/item creation, saved prices, inventory reduction, and cart clearing in one transaction. | [buyer-actions.php](buyer-actions.php), [views/checkout.php](views/checkout.php) |
| 5 | Payment management | Simulated bKash, Nagad, Visa, and Mastercard payments, plus cash on delivery with payment pending until collection. | [payment-actions.php](payment-actions.php), [buyer-actions.php](buyer-actions.php), [views/payment.php](views/payment.php) |
| 6 | Delivery tracking and courier communication | Own order history, delivery status, tracking ID, automatic demo-courier assignment, and buyer/courier chat with saved conversation history. | [views/orders.php](views/orders.php), [common.php](common.php), [staff-actions.php](staff-actions.php), [chat.php](chat.php) |
| 7 | Product inspection and authenticity verification | Staff record inspections, identify Passed/Failed/Needs review results, record Verified/Unverified/Counterfeit authenticity, and update remarks. History identifies the product, inspector, and inspection date. | [views/inspections.php](views/inspections.php), [staff-actions.php](staff-actions.php) |
| 8 | Product ratings and reviews | Paid-purchase eligibility, one editable rating/comment per buyer and product, average scores, and review counts. | [review-actions.php](review-actions.php), [views/product-reviews.php](views/product-reviews.php) |
| 9 | Staff information management | Authorized staff edit staff names, email addresses, and role descriptions. | [views/staff.php](views/staff.php), [staff-actions.php](staff-actions.php) |

These are nine feature groups. Product inspection is a dedicated feature. Delivery tracking, assignment, and chat form one delivery feature. Features 7 and 9 require a separately authorized staff account; buyers use features 1–6 and 8. Courier replies use the assigned courier's account.

Inspection records are stored in `inspections`, with foreign keys to `products` and `staff`. `INSERT` records a new inspection, `UPDATE` changes its findings, and `JOIN` displays the product and inspector in inspection history. Recorded findings are entered by staff; automated authenticity detection and automatic inventory clearance are not implemented.

For CSE370, `schema.sql` defines tables, keys, and constraints; the linked source files contain the SQL that runs each feature. Password hashing, session handling, and screen rendering are handled by PHP/JavaScript.

## Setup

Classroom SQL demonstrations:

- [Features 1, 2, and 3](VeriScan-Features-1-2-3.sql): accounts, product discovery, and cart management.
- [Features 4, 5, and 6](VeriScan-Features-4-5-6.sql): checkout, demo payments, and delivery tracking/chat.
- [Features 7, 8, and 9](VeriScan-Features-7-8-9.sql): inspections, reviews, and staff information.

Copy one labeled step at a time into phpMyAdmin's SQL tab. Run complete transaction blocks together. Write examples in the first two files roll back by default; the features 7–9 file saves its writes and includes staff-restoration queries. These demonstration files are separate from the database setup scripts below.

1. Clone or copy the project into `C:\xampp\htdocs\veriscan`.
2. Start Apache and MySQL in XAMPP.
3. In phpMyAdmin, import `schema.sql`, then `seed.sql` into `veriscan_demo`.
4. Update `database.php` if your database credentials differ from the XAMPP defaults.
5. Open [localhost/veriscan](http://localhost/veriscan/) and create an account.

For existing installations, apply only new files in `migrations/` in order; do not rerun previously applied migrations. New installations use `schema.sql`, which includes the current schema. Existing setups need `migrations/007-payment-options.sql` for Nagad payment attempts and cash-on-delivery orders.

## Demo delivery

Register a separate courier account. In phpMyAdmin, designate its actual user ID:

```sql
INSERT INTO demo_couriers (user_id) VALUES (COURIER_USER_ID);
```

Replace `COURIER_USER_ID` with the registered courier's ID. Successful digital demo payments and confirmed cash-on-delivery orders automatically assign an enabled courier and start delivery chat. Open the courier account in a separate browser profile to reply through **Deliveries**. Buyers use **My orders → Chat with your courier**. Delivered conversations become read-only.

Staff access is assigned separately through `staff_accounts`. Buyers do not need staff access.

## Payments

Checkout and the unpaid-order confirmation screen offer **bKash, Nagad, Visa, Mastercard, and Cash on delivery**. The method selected at checkout stays selected on confirmation. Before payment, buyers can switch to cash there; the button changes to **Confirm cash on delivery** and the decline button is hidden. Digital methods use the classroom success/decline simulation and payment-attempt history. Cash orders skip online payment, reserve stock, and dispatch to an available demo courier immediately. Their payment remains **Pending** until authorized staff record collection through the existing payment tools. Confirmed cash orders cannot be marked paid by submitting a digital payment form. Payment status and delivery status are separate.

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
