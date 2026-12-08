-- Mini Store schema (MySQL 8). Run as an admin, then use the least-privilege
-- app user created at the bottom — never connect as root.

CREATE DATABASE IF NOT EXISTS mini_store
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE users (
    id            INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    email         VARCHAR(254)     NOT NULL,          -- unique login identity
    password_hash VARCHAR(255)     NOT NULL,          -- password_hash() output only
    created_at    TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email)                 -- index enforcing uniqueness + fast login lookup
) ENGINE = InnoDB;

CREATE TABLE products (
    id          INT UNSIGNED      NOT NULL AUTO_INCREMENT,
    name        VARCHAR(120)      NOT NULL,
    price_cents INT UNSIGNED      NOT NULL,           -- money as integer cents, never floats
    stock       INT UNSIGNED      NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    KEY idx_products_name (name)                       -- catalogue is listed ordered by name
) ENGINE = InnoDB;

CREATE TABLE orders (
    id          INT UNSIGNED   NOT NULL AUTO_INCREMENT,
    user_id     INT UNSIGNED   NOT NULL,
    product_id  INT UNSIGNED   NOT NULL,
    quantity    INT UNSIGNED   NOT NULL,
    total_cents INT UNSIGNED   NOT NULL,
    created_at  TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_orders_user (user_id),                     -- "my orders" lookups
    CONSTRAINT fk_orders_user    FOREIGN KEY (user_id)    REFERENCES users (id),
    CONSTRAINT fk_orders_product FOREIGN KEY (product_id) REFERENCES products (id)
) ENGINE = InnoDB;

INSERT INTO products (name, price_cents, stock) VALUES
    ('Mechanical Keyboard', 7990, 12),
    ('USB-C Hub',           3450, 30),
    ('Laptop Sleeve',       1990, 5);

-- Least-privilege application account: DML only, no DDL, no GRANT OPTION.
CREATE USER IF NOT EXISTS 'mini_store_app'@'localhost' IDENTIFIED BY 'change-me-strong-password';
GRANT SELECT, INSERT, UPDATE ON mini_store.* TO 'mini_store_app'@'localhost';
FLUSH PRIVILEGES;
