CREATE DATABASE IF NOT EXISTS smart_track
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE smart_track;

CREATE TABLE stores (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  location VARCHAR(255) DEFAULT NULL,
  currency VARCHAR(10) NOT NULL DEFAULT 'PHP',
  receipt_header TEXT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE store_assistants (
  assistant_id INT AUTO_INCREMENT PRIMARY KEY,
  store_id INT NOT NULL,
  full_name VARCHAR(100) NOT NULL,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_assistant_store FOREIGN KEY (store_id) REFERENCES stores(id)
    ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  store_id INT NOT NULL,
  name VARCHAR(150) NOT NULL,
  category VARCHAR(80) DEFAULT NULL,
  sku VARCHAR(80) DEFAULT NULL,
  cost_price DECIMAL(10,2) NOT NULL DEFAULT 0,
  selling_price DECIMAL(10,2) NOT NULL DEFAULT 0,
  stock_quantity INT NOT NULL DEFAULT 0,
  reorder_level INT NOT NULL DEFAULT 5,
  status ENUM('active','archived') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_store_sku (store_id, sku),
  CONSTRAINT fk_product_store FOREIGN KEY (store_id) REFERENCES stores(id)
    ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE cash_accounts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  store_id INT NOT NULL,
  type VARCHAR(40) NOT NULL,
  balance DECIMAL(12,2) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_store_account (store_id, type),
  CONSTRAINT fk_account_store FOREIGN KEY (store_id) REFERENCES stores(id)
    ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE transactions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  store_id INT NOT NULL,
  type ENUM('income','expense') NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  category VARCHAR(100) NOT NULL,
  payment_method VARCHAR(40) NOT NULL DEFAULT 'Cash',
  description TEXT DEFAULT NULL,
  transaction_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_transaction_store FOREIGN KEY (store_id) REFERENCES stores(id)
    ON DELETE CASCADE,
  INDEX idx_transactions_store_date (store_id, transaction_date)
) ENGINE=InnoDB;

CREATE TABLE store_credits (
  id INT AUTO_INCREMENT PRIMARY KEY,
  store_id INT NOT NULL,
  customer_name VARCHAR(100) NOT NULL,
  contact_number VARCHAR(30) DEFAULT NULL,
  amount_due DECIMAL(12,2) NOT NULL,
  amount_paid DECIMAL(12,2) NOT NULL DEFAULT 0,
  balance DECIMAL(12,2) NOT NULL,
  due_date DATE DEFAULT NULL,
  status ENUM('Unpaid','Partial','Paid') NOT NULL DEFAULT 'Unpaid',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_credit_store FOREIGN KEY (store_id) REFERENCES stores(id)
    ON DELETE CASCADE,
  INDEX idx_credit_store_status (store_id, status)
) ENGINE=InnoDB;

CREATE TABLE credit_payments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  credit_id INT NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  payment_method VARCHAR(40) NOT NULL DEFAULT 'Cash',
  payment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_payment_credit FOREIGN KEY (credit_id) REFERENCES store_credits(id)
    ON DELETE CASCADE
) ENGINE=InnoDB;
