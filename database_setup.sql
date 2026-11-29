CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    username VARCHAR(80) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Add audit columns to existing parent entity (customers).
ALTER TABLE customers
    ADD COLUMN added_by INT NULL,
    ADD COLUMN updated_by INT NULL,
    ADD COLUMN last_updated DATETIME NULL,
    ADD CONSTRAINT fk_customers_added_by FOREIGN KEY (added_by) REFERENCES users(user_id) ON DELETE SET NULL,
    ADD CONSTRAINT fk_customers_updated_by FOREIGN KEY (updated_by) REFERENCES users(user_id) ON DELETE SET NULL;

-- Add audit columns to existing child entity (orders).
ALTER TABLE orders
    ADD COLUMN added_by INT NULL,
    ADD COLUMN updated_by INT NULL,
    ADD COLUMN last_updated DATETIME NULL,
    ADD CONSTRAINT fk_orders_added_by FOREIGN KEY (added_by) REFERENCES users(user_id) ON DELETE SET NULL,
    ADD CONSTRAINT fk_orders_updated_by FOREIGN KEY (updated_by) REFERENCES users(user_id) ON DELETE SET NULL;
