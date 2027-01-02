-- VERISCAN: FEATURES 7, 8 AND 9
-- Open this file and copy the feature or step you want to demonstrate.
-- phpMyAdmin -> veriscan_demo -> SQL -> paste -> Go.
-- Run one step at a time to show the before/after results.
-- Feature 7's SET and UPDATE statements must run together.
-- The INSERT/UPDATE steps change the demo database.
-- Feature 9 includes a step to restore Arif's original details.
-- This file does not create accounts or change login permissions.


-- ============================================================
-- FEATURE 7 - PRODUCT INSPECTION
-- ============================================================
USE veriscan_demo;

-- VeriScan feature 7: product inspection and authenticity verification.
-- In phpMyAdmin, choose veriscan_demo and run one block at a time.
-- Verified setup: product_id 3 = 64 GB USB Drive; staff_id 1 = Nadia Rahman.

-- A. Confirm the product and inspector used in this demonstration.
SELECT product_id, title FROM products WHERE product_id = 3;
SELECT staff_id, name, role FROM staff WHERE staff_id = 1;

-- B. Create an inspection DIRECTLY IN SQL.
-- Run once to create a marked rehearsal record.
INSERT INTO inspections
    (product_id, staff_id, inspection_date, result, authenticity_status, remarks)
VALUES
    (3, 1, CURRENT_DATE, 'Needs review', 'Unverified', 'CSE370-F7-DEMO');

-- C. Display inspection history with readable product and staff names.
SELECT i.*, p.title AS product, s.name AS inspector
FROM inspections AS i
JOIN products AS p ON p.product_id = i.product_id
JOIN staff AS s ON s.staff_id = i.staff_id
WHERE i.product_id = 3
ORDER BY i.inspection_id DESC;

-- D. Update just the latest marked rehearsal record.
-- Run SET and UPDATE together in ONE phpMyAdmin submission.
-- @inspection_id is a rehearsal helper; the app supplies the selected row's ID.
SET @inspection_id = (
    SELECT MAX(inspection_id)
    FROM inspections
    WHERE product_id = 3
      AND staff_id = 1
      AND remarks LIKE 'CSE370-F7-DEMO%'
);

UPDATE inspections
SET result = 'Passed',
    authenticity_status = 'Verified',
    remarks = 'CSE370-F7-DEMO: packaging and labels checked'
WHERE inspection_id = @inspection_id;

-- E. Run block C again to see the saved findings in phpMyAdmin.
-- The buyer-facing site and account permissions are unchanged.
-- Findings are entered by staff; this feature does not automatically scan products.


-- ============================================================
-- FEATURE 8 - RATINGS AND REVIEWS
-- ============================================================
USE veriscan_demo;

-- Feature 8: product star ratings and written reviews.
-- In phpMyAdmin, choose veriscan_demo. Run one block at a time.
-- Verified setup: buyer_id 3 = Mahi Hyder; product_id 3 = 64 GB USB Drive.

-- A. The application checks for a paid purchase before saving a review.
SELECT 1
FROM order_items AS oi
JOIN orders AS o ON o.order_id = oi.order_id
WHERE oi.product_id = 3
  AND o.buyer_id = 3
  AND o.payment_status = 'Paid'
LIMIT 1;

-- B. Read saved product reviews, including the buyer's name.
SELECT r.review_id, u.name AS reviewer, r.rating, r.comment,
       r.created_at, r.updated_at
FROM product_reviews AS r
JOIN users AS u ON u.user_id = r.buyer_id
WHERE r.product_id = 3
ORDER BY r.updated_at DESC, r.review_id DESC
LIMIT 20;

-- C. Count reviews and calculate the product's average rating.
SELECT COUNT(*) AS review_count,
       AVG(rating) AS average_rating
FROM product_reviews
WHERE product_id = 3;

-- D. The SQL behind Publish review / Update review, using concrete demo values.
-- This changes buyer 3's review. Run only when demonstrating a database write.
-- If the website already saved a review, its existing row is updated.
-- phpMyAdmin is an administrator tool: run eligibility block A first.
-- The paid-purchase rule is checked by the application, not by this INSERT alone.
INSERT INTO product_reviews (product_id, buyer_id, rating, comment)
VALUES (3, 3, 5, 'CSE370 demo: compact and useful for lab files.')
ON DUPLICATE KEY UPDATE
    rating = VALUES(rating),
    comment = VALUES(comment),
    updated_at = CURRENT_TIMESTAMP;

-- E. Run B and C again; refresh the product page and catalog.
-- UNIQUE(product_id, buyer_id) allows one editable review per buyer/product.
-- CHECK(rating BETWEEN 1 AND 5) restricts the rating at the database level.


-- ============================================================
-- FEATURE 9 - STAFF INFORMATION MANAGEMENT
-- ============================================================
USE veriscan_demo;

-- Feature 9: staff information management, using phpMyAdmin only.
-- Choose veriscan_demo and run one block at a time.
-- Verified record: staff_id 2 = Arif Hasan, arif@veriscan.test, Operations.
-- These queries edit profile information and do not grant account access.

-- A. Display staff records (the same SELECT used by the application).
SELECT staff_id, name, email, role
FROM staff
ORDER BY staff_id;

-- B. Inspect the specific record before editing.
SELECT staff_id, name, email, role
FROM staff
WHERE staff_id = 2;

-- C. Update one staff member's profile.
UPDATE staff
SET name = 'Arif Hasan (Demo)',
    email = 'arif.operations@veriscan.test',
    role = 'Operations Supervisor'
WHERE staff_id = 2;

-- D. Confirm that the existing record has changed.
SELECT staff_id, name, email, role
FROM staff
WHERE staff_id = 2;

-- E. Restore the values verified before this rehearsal.
UPDATE staff
SET name = 'Arif Hasan',
    email = 'arif@veriscan.test',
    role = 'Operations'
WHERE staff_id = 2;

-- F. Verify the restored record.
SELECT staff_id, name, email, role
FROM staff
WHERE staff_id = 2;
