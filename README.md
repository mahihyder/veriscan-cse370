# VeriScan marketplace

Create an account with a Gmail address and a new VeriScan password at `auth.php?mode=signup`. Returning users sign in at `auth.php`. Registration uses password hashing and creates the account and buyer record in one transaction. Each account has its own cart and order history. Email ownership verification and password recovery are future account features.

For an existing installation, import migrations `002-accounts.sql`, `003-demo-payments.sql`, `004-delivery-chat.sql`, and `005-demo-courier-assignment.sql` from the `migrations` folder in order. For a new installation, `schema.sql` includes the current tables and columns. Existing demo records keep their IDs.

## Shopping and delivery chat

Product pages use a purchase panel for stock, quantity, and Add to cart. The cart has a separate subtotal and **Proceed to checkout** button. Checkout reviews the delivery address, payment method, and items before creating the order and opening the demo payment screen.

To enable delivery chat, register a second VeriScan account for the courier. Staff open an order, expand **Edit delivery**, select the **Courier account**, enter the delivery phone and tracking number, and save **In transit**. The account must belong to someone other than the buyer.

For automatic classroom dispatch, the database administrator designates that registered courier once with `INSERT INTO demo_couriers (user_id) VALUES (COURIER_USER_ID);`, replacing the placeholder with the courier's actual ID. Successful demo payments then assign the first enabled demo courier, set delivery to **In transit**, and generate tracking number `VS-DEMO-ORDER_ID` in the same transaction as the payment. The buyer sees **Chat with your courier** immediately, with no staff access needed. Failed payments keep the order pending. Existing assignments are preserved, and the buyer cannot be their own courier. If no eligible demo courier is enabled, payment still succeeds and delivery awaits assignment. This classroom simulation does not dispatch a real delivery service or generate automated courier replies.

The buyer opens **My orders → the order → Delivery chat**. The courier signs into their assigned account and opens **Deliveries → the order**. For a local two-person demonstration, use separate browser profiles or an incognito window with the same XAMPP site. Both sides can send messages and see replies through automatic refresh every five seconds. Delivered orders retain the conversation as read-only history. Reassigning the order removes the previous courier’s access.

The delivery conversation includes a partner profile, delivery progress, destination, tracking ID, dated message bubbles, and suggested messages. A suggested message fills the composer for review before sending. On desktop, Enter sends and Shift + Enter inserts a new line. On mobile, use the send button. The presentation takes inspiration from the partner identity and delivery stages described in [Pathao's parcel flow](https://www.pathao.com/np/parcel/), while keeping VeriScan's own branding. Status dots describe the delivery stage. Replies are sent from the assigned courier account.

## Demo payments

Checkout offers **bKash, Visa, and Mastercard**. After the order is saved, choose **Complete demo payment** to record a successful result, or **Simulate a declined payment** to demonstrate a failed attempt and retry. These are local classroom payments. The pages ask for a payment method and a sample outcome.

The order total is read from MariaDB. Each attempt records the amount, method, result, and a generated reference in `payment_attempts`. An order lock and unique attempt token prevent a repeated submission from recording the same payment twice. Only the order's buyer can submit its demo payment. Unpaid orders keep their stock reservation, and a retry reuses the same order.

VeriScan runs with XAMPP Apache, PHP, and MariaDB. The pages use plain HTML and CSS. JavaScript previews the cart line total while a quantity is being edited. PHP validates the submitted value, and SQL calculates the actual order total.

## Run in XAMPP

1. Copy this `veriscan` folder into `C:\xampp\htdocs`.
2. In XAMPP Control Panel, start **Apache** and **MySQL**.
3. Open [phpMyAdmin](http://localhost/phpmyadmin/). Import `schema.sql` first, then import `seed.sql`. The scripts use `veriscan_demo` and provide six sample products, a buyer, a seller, and two staff members.
4. Open [the VeriScan demo](http://localhost/veriscan/). If your XAMPP MySQL settings differ from the defaults, edit `database.php`.

Staff access is assigned through `staff_accounts` by the database administrator after an account has been registered. Only assigned accounts see **Staff workspace**. Staff update delivery information and can inspect payment history. Legacy orders without demo attempts retain manual payment editing. The SQL rehearsal sheets use the original sample buyer for classroom practice.

## Code guide

| File or folder | Responsibility |
| --- | --- |
| `schema.sql`, `seed.sql`, `migrations/` | Database tables, sample data, and updates for existing installations. |
| `index.php`, `views/` | Page routing and HTML templates. The view queries stay beside the pages they populate. |
| `common.php`, `account-functions.php` | Shared validation, escaping, sessions, form tokens, and account helpers. |
| `buyer-actions.php`, `payment-actions.php`, `staff-actions.php` | Form processing and the SQL that changes data. |
| `chat.php`, `chat.js` | Authorized message queries, sending, polling, and message rendering. |
| `style.css`, `delivery-chat.css`, `auth.css` | Marketplace, delivery conversation, and account styling. Chat assets load on order and delivery pages. |
| `SQL-WALKTHROUGH.md`, `demo-queries.sql` | Database explanations and feature queries for the class presentation. |

The project uses plain PHP and prepared SQL statements. Database changes that belong together use a transaction. CSS is kept readable, and chat JavaScript separates requesting, rendering, and sending messages. `.editorconfig` records the formatting conventions for compatible editors.

## Nine-feature walkthrough

For the class demo of **category filtering, product details, and adding to the cart**, open the [rehearsal sheet for features 1, 2, and 3](VeriScan-Demo-Features-1-2-3.md). It has the click steps and ready-to-run phpMyAdmin queries.

For the tables, relationships, and phpMyAdmin queries for all nine features, open the [database-only SQL walkthrough](SQL-WALKTHROUGH.md).

| Feature | What to show | SQL in the code |
| --- | --- | --- |
| 1. Category filtering | On Discover, choose Books and click Apply filters. | `JOIN` products with categories and filter with `WHERE` in `views/browse.php`. |
| 2. Product details | Open Database Systems Textbook and show its title, description, and price. | `SELECT` one product by primary key in `views/product.php`. |
| 3. Shopping cart | Add the textbook from its details page. | `INSERT` into `cart_items` in `buyer-actions.php`. The buyer–product `UNIQUE` constraint keeps one row per product in each cart. |
| 4. Update cart | Change the textbook quantity to two and click Update. Add the workbook, then remove it. | `UPDATE` changes the quantity and `DELETE` removes the selected cart row. |
| 5. Order placement | In Cart, click Proceed to checkout, confirm the address, select bKash, and place the order. | Inside one transaction, `UPDATE` reduces stock, `INSERT … SELECT` creates the order and line items, and `DELETE` clears the cart. `SUM` calculates the total. |
| 6. Order tracking | Switch to staff, open the order, and save **In transit** with `VS-DEMO-001`, a delivery name, and a phone. Switch back to buyer and reopen the order. | `UPDATE` saves delivery data. `SELECT` restricts the buyer's order view to that buyer's rows. |
| 7. Payment management | In checkout, choose bKash, Visa, or Mastercard and complete a demo payment. Show the receipt and attempt history. | `INSERT` records the attempt. `UPDATE` writes the saved result to the order within the same transaction. |
| 8. Product inspection | As staff, record an inspection as **Needs review**, then edit it to **Passed** and **Verified**. | `INSERT` and `UPDATE` write to `inspections`. `JOIN` displays the associated product and staff member. |
| 9. Staff management | Edit a staff member's name, email, or role and save. | `UPDATE staff … WHERE staff_id = ?`. The `UNIQUE` constraint prevents duplicate emails. |

## How the database maps to the EER

- `buyers` and `sellers` share the `users` key. The same user can appear in both tables. `user_addresses` maps the multivalued address attribute using a composite primary key.
- `products` references its seller and category. The submission date is stored on the product, on the many side of the submission relationship.
- The EER depicts an individual product sale. The quantity feature needs multiple units, so this demo treats a product row as a listing with `stock_quantity`. A listing can appear in multiple orders. Each order stores its own quantity and unit price at the time of purchase.
- Each order stores one payment method and its current status, following the EER's order attributes. The demo adds a reference and update time. It records mock payments locally.
- Each inspection references the product and the staff member who recorded it. Inventory clearance and payouts are outside the nine-feature demo. Delivery chat is an additional local demonstration feature.
