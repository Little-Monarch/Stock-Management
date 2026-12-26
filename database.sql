-- ============================================================
-- Base de données : gestion de stock - Supermarché
-- ============================================================
CREATE DATABASE IF NOT EXISTS gestion_stock CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gestion_stock;

-- --------------------------------------------------------
-- Table : catégories
-- --------------------------------------------------------
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    description VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table : produits
-- --------------------------------------------------------
CREATE TABLE produits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    categorie_id INT NULL,
    reference VARCHAR(50) NOT NULL UNIQUE,
    nom VARCHAR(150) NOT NULL,
    description TEXT,
    quantite INT NOT NULL DEFAULT 0,
    stock_min INT NOT NULL DEFAULT 5,
    prix_unitaire DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (categorie_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table : mouvements de stock
-- --------------------------------------------------------
CREATE TABLE mouvements_stock (
    id INT AUTO_INCREMENT PRIMARY KEY,
    produit_id INT NOT NULL,
    type ENUM('entree','sortie') NOT NULL,
    quantite INT NOT NULL,
    date_mouvement TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    motif VARCHAR(255),
    utilisateur VARCHAR(100) DEFAULT 'admin',
    FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Données d'exemple - Supermarché (prix en DA)
-- --------------------------------------------------------
INSERT INTO categories (nom, description) VALUES
('Épicerie', 'Produits d\'épicerie sèche et conserves'),
('Produits frais', 'Fruits, légumes, viandes et produits réfrigérés'),
('Boissons', 'Eaux, sodas, jus et boissons chaudes'),
('Hygiène', 'Produits d\'hygiène corporelle et ménagère'),
('Boulangerie', 'Pain, pâtisserie et viennoiserie');

INSERT INTO produits (categorie_id, reference, nom, description, quantite, stock_min, prix_unitaire) VALUES
(1, 'RIZ-001', 'Riz Mama 5kg', 'Riz blanc long grain, sac de 5 kg', 24, 10, 150.00),
(1, 'SUC-002', 'Sucre Cevital 1kg', 'Sucre cristallisé, paquet de 1 kg', 40, 15, 120.00),
(1, 'HUI-003', 'Huile Elio 1L', 'Huile végétale, bouteille de 1 litre', 40, 10, 220.00),
(2, 'LAIT-005', 'Lait Candia 1L', 'Lait pasteurisé, bouteille de 1 litre', 10, 6, 150.00),
(3, 'EAU-006', 'Eau minérale Ifri 1.5L', 'Pack de 6 bouteilles d\'eau 1.5L', 10, 13, 220.00),
(3, 'SOD-007', 'Boisson gazeuse Hamoud Selecto', 'Bouteille de soda cola 1.5 litre', 0, 10, 100.00),
(4, 'SAV-008', 'Savon de toilette Dorex', 'Pain de savon 100g', 30, 12, 60.00),
(4, 'DES-009', 'Détergent lessive Vavo', 'Bidons de lessive 2 kg', 15, 5, 450.00);
