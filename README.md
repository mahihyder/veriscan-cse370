# VeriScan · CSE370 marketplace demo

VeriScan runs with XAMPP Apache, PHP, and MariaDB. The pages use plain HTML and CSS. JavaScript previews the cart line total while a quantity is being edited. PHP validates the submitted value, and SQL calculates the actual order total.

## Run in XAMPP

1. Copy this `veriscan` folder into `C:\xampp\htdocs`.
2. In XAMPP Control Panel, start **Apache** and **MySQL**.
3. Open [phpMyAdmin](http://localhost/phpmyadmin/). Import `schema.sql` first, then import `seed.sql`. The scripts use `veriscan_demo` and provide six sample products, a buyer, a seller, and two staff members.
4. Open [the VeriScan demo](http://localhost/veriscan/). If your XAMPP MySQL settings differ from the defaults, edit `database.php`.

Use **Switch to staff** and **Switch to buyer** during the presentation. These buttons select local demo identities. Payment records and delivery updates use sample values entered in the staff view.

## Nine-feature walkthrough

For the class demo of **product details, checkout, and order tracking**, open the [rehearsal sheet for features 2, 5, and 6](VeriScan-Demo-Features-2-5-6.md). It has the click steps and ready-to-run phpMyAdmin queries.

For the exact SQL locations, the reason behind each query, and a short checkout explanation, open the [CSE370 SQL presentation notes](SQL-WALKTHROUGH.md).

| Feature | What to show | SQL in the code |
| --- | --- | --- |
| 1. Category filtering | On Browse, choose Books and click Filter. | `JOIN` products with categories and filter with `WHERE` in `views/browse.php`. |
| 2. Product details | Open Database Systems Textbook and show its title, description, and price. | `SELECT` one product by primary key in `views/product.php`. |
| 3. Shopping cart | Add the textbook from its details page. | `INSERT` into `cart_items` in `buyer-actions.php`. The buyer–product `UNIQUE` constraint keeps one row per product in each cart. |
| 4. Update cart | Change the textbook quantity to two and click Update. Add the workbook, then remove it. | `UPDATE` changes the quantity and `DELETE` removes the selected cart row. |
| 5. Order placement | In Cart, confirm the address, select bKash, and place the order. | Inside one transaction, `UPDATE` reduces stock, `INSERT … SELECT` creates the order and line items, and `DELETE` clears the cart. `SUM` calculates the total. |
| 6. Order tracking | Switch to staff, open the order, and save **In transit** with `VS-DEMO-001`, a delivery name, and a phone. Switch back to buyer and reopen the order. | `UPDATE` saves delivery data. `SELECT` restricts the buyer's order view to that buyer's rows. |
| 7. Payment management | In staff view, edit payment and set it to **Paid** with reference `DEMO-PAY-001`. Open the order as buyer to verify the status. | `UPDATE` writes method, status, reference, and update time to `orders`. |
| 8. Product inspection | As staff, record an inspection as **Needs review**, then edit it to **Passed** and **Verified**. | `INSERT` and `UPDATE` write to `inspections`. `JOIN` displays the associated product and staff member. |
| 9. Staff management | Edit a staff member's name, email, or role and save. | `UPDATE staff … WHERE staff_id = ?`. The `UNIQUE` constraint prevents duplicate emails. |

## How the database maps to the EER

- `buyers` and `sellers` share the `users` key. The same user can appear in both tables. `user_addresses` maps the multivalued address attribute using a composite primary key.
- `products` references its seller and category. The submission date is stored on the product, on the many side of the submission relationship.
- The EER depicts an individual product sale. The quantity feature needs multiple units, so this demo treats a product row as a listing with `stock_quantity`. A listing can appear in multiple orders. Each order stores its own quantity and unit price at the time of purchase.
- Each order stores one payment method and its current status, following the EER's order attributes. The demo adds a reference and update time. It records mock payments locally.
- Each inspection references the product and the staff member who recorded it. Inventory clearance, payouts, and external delivery chat are outside the nine-feature demo.
