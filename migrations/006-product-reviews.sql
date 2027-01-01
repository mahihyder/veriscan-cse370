USE veriscan_demo;

CREATE TABLE IF NOT EXISTS product_reviews (
    review_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL,
    buyer_id INT UNSIGNED NOT NULL,
    rating TINYINT UNSIGNED NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment VARCHAR(1000) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (product_id, buyer_id),
    FOREIGN KEY (product_id) REFERENCES products (product_id),
    FOREIGN KEY (buyer_id) REFERENCES buyers (user_id)
) ENGINE = InnoDB;
