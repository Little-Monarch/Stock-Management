-- ============================================================
-- Database: stock_management - Supermarket inventory
-- ============================================================
CREATE DATABASE IF NOT EXISTS stock_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE stock_management;

-- --------------------------------------------------------
-- Table: categories
-- --------------------------------------------------------
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table: products
-- --------------------------------------------------------
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NULL,
    reference VARCHAR(50) NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    quantity INT NOT NULL DEFAULT 0,
    min_stock INT NOT NULL DEFAULT 5,
    unit_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table: stock_movements
-- --------------------------------------------------------
CREATE TABLE stock_movements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    type ENUM('in','out') NOT NULL,
    quantity INT NOT NULL,
    movement_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    reason VARCHAR(255),
    user VARCHAR(100) DEFAULT 'admin',
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Sample data - Supermarket (prices in DA)
-- --------------------------------------------------------
INSERT INTO categories (name, description) VALUES
('Grocery', 'Dry grocery products and canned goods'),
('Fresh Products', 'Fruits, vegetables, meat and refrigerated products'),
('Beverages', 'Water, sodas, juices and hot drinks'),
('Hygiene', 'Personal care and household cleaning products'),
('Bakery', 'Bread, pastries and viennoiserie');

INSERT INTO products (category_id, reference, name, description, quantity, min_stock, unit_price) VALUES
(1, 'RICE-001', 'Mama Rice 5kg', 'Long grain white rice, 5 kg bag', 24, 10, 150.00),
(1, 'SUGAR-002', 'Cevital Sugar 1kg', 'Granulated sugar, 1 kg pack', 40, 15, 120.00),
(1, 'OIL-003', 'Elio Oil 1L', 'Vegetable oil, 1 litre bottle', 40, 10, 220.00),
(2, 'MILK-004', 'Candia Milk 1L', 'Pasteurized milk, 1 litre bottle', 10, 6, 150.00),
(3, 'WATER-005', 'Ifri Mineral Water 1.5L', 'Pack of 6 bottles of water 1.5L', 10, 13, 220.00),
(3, 'SODA-006', 'Hamoud Selecto Soda', 'Cola soda bottle 1.5 litre', 0, 10, 100.00),
(4, 'SOAP-007', 'Dorex Toilet Soap', '100g soap bar', 30, 12, 60.00),
(4, 'DETERGENT-008', 'Vavo Laundry Detergent', '2 kg laundry detergent bottles', 15, 5, 450.00);
