USE veriscan_demo;

-- Keep legacy values so existing classroom orders remain readable.
ALTER TABLE orders MODIFY COLUMN payment_method
    ENUM('bKash', 'Nagad', 'Rocket', 'Card', 'Bank transfer', 'Visa', 'Mastercard', 'Cash on delivery') NOT NULL;

-- Cash orders have no online attempt; they remain Pending until collection.
ALTER TABLE payment_attempts MODIFY COLUMN method
    ENUM('bKash', 'Visa', 'Mastercard', 'Nagad') NOT NULL;
