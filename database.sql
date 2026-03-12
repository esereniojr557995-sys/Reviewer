-- ============================================================
--  ProductVault - Database Setup
--  Import this file in phpMyAdmin or run via MySQL CLI:
--    mysql -u root -p < database.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS productvault
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE productvault;

-- ── Table 1: categories ──────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS categories (
    id         INT          AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100) NOT NULL,
    created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Table 2: brands ─────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS brands (
    id         INT          AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100) NOT NULL,
    created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Table 3: products (main table with FK references) ────────────────────────
CREATE TABLE IF NOT EXISTS products (
    id          INT           AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(255)  NOT NULL,
    description TEXT          NOT NULL,
    category_id INT           NOT NULL,
    brand_id    INT           NOT NULL,
    image       VARCHAR(255)  DEFAULT NULL,   -- stores filename, file lives in /uploads/
    created_at  TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
    CONSTRAINT fk_brand    FOREIGN KEY (brand_id)    REFERENCES brands(id)     ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Seed Data ────────────────────────────────────────────────────────────────
INSERT INTO categories (name) VALUES
    ('Electronics'),
    ('Clothing'),
    ('Footwear'),
    ('Accessories'),
    ('Home & Living');

INSERT INTO brands (name) VALUES
    ('Sony'),
    ('Nike'),
    ('Apple'),
    ('Zara'),
    ('IKEA'),
    ('Adidas'),
    ('Samsung'),
    ('Uniqlo');

INSERT INTO products (name, description, category_id, brand_id) VALUES
    ('WH-1000XM5 Headphones', 'Industry-leading noise cancellation with premium 30-hour battery life.', 1, 1),
    ('Air Max 270',           'Lightweight running shoes featuring Max Air cushioning for all-day comfort.', 3, 2),
    ('MacBook Pro 16"',       'Supercharged by the M3 Pro chip — the most powerful MacBook Pro ever built.', 1, 3);
