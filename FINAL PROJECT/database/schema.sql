-- CAFE!N: MySQL 8 / MariaDB 10.4+
-- Prefer `php spark cafein:install`; this file documents the matching schema.
CREATE DATABASE IF NOT EXISTS cafein_redesign CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cafein_redesign;
CREATE TABLE products (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL,
 price DECIMAL(10,2) NOT NULL,
 stock_quantity INT NOT NULL DEFAULT 0,
 image VARCHAR(255),
 created_at DATETIME NOT NULL,
 category VARCHAR(60) NOT NULL,
 variant VARCHAR(60) NOT NULL,
 description VARCHAR(500),
 is_active TINYINT NOT NULL DEFAULT 1,
 INDEX products_active_category (is_active,category),
 CHECK (price > 0), CHECK (stock_quantity >= 0)
) ENGINE=InnoDB;
CREATE TABLE customers (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 full_name VARCHAR(100) NOT NULL,
 email VARCHAR(100) NOT NULL,
 phone VARCHAR(20),
 created_at DATETIME NOT NULL
) ENGINE=InnoDB;
CREATE TABLE users (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 username VARCHAR(50) NOT NULL UNIQUE,
 full_name VARCHAR(100) NOT NULL,
 password VARCHAR(255) NOT NULL,
 avatar VARCHAR(255),
 created_at DATETIME NOT NULL,
 role VARCHAR(10) NOT NULL DEFAULT 'staff',
 is_active TINYINT NOT NULL DEFAULT 1,
 auth_version INT NOT NULL DEFAULT 1
) ENGINE=InnoDB;
CREATE TABLE sales (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 product_id INT UNSIGNED NOT NULL,
 customer_id INT UNSIGNED,
 sold_by INT UNSIGNED NOT NULL,
 quantity INT NOT NULL,
 total_price DECIMAL(10,2) NOT NULL,
 created_at DATETIME NOT NULL,
 unit_price DECIMAL(10,2) NOT NULL,
 product_name VARCHAR(100) NOT NULL,
 variant VARCHAR(60) NOT NULL,
 customer_name VARCHAR(100),
 staff_name VARCHAR(100) NOT NULL,
 addons_note VARCHAR(255),
 receipt_id VARCHAR(16),
 request_key VARCHAR(64) NOT NULL UNIQUE,
 FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT,
 FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
 FOREIGN KEY (sold_by) REFERENCES users(id) ON DELETE RESTRICT,
 INDEX sales_created_at (created_at),
 INDEX sales_receipt_id (receipt_id),
 CHECK (quantity > 0), CHECK (total_price > 0)
) ENGINE=InnoDB;
