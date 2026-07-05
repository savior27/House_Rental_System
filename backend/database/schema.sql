-- ============================================
-- House Rental System – Database Schema
-- ============================================

CREATE DATABASE IF NOT EXISTS rent_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE rent_db;

-- --------------------------------------------
-- Table: users (admin only)
-- --------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Default admin: username=admin, password=admin123
INSERT INTO users (username, password) VALUES
('admin', '$2y$12$D8QTI6rCd9wsvgFMu6GR0OgukMKDsCecv/9IP163lmhjWdzN/STne');

-- --------------------------------------------
-- Table: houses
-- --------------------------------------------
CREATE TABLE IF NOT EXISTS houses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    city VARCHAR(100) NOT NULL,
    area VARCHAR(150) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    rooms INT NOT NULL DEFAULT 1,
    description TEXT,
    full_address TEXT NOT NULL,
    status ENUM('available','rented') NOT NULL DEFAULT 'available',
    image VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- --------------------------------------------
-- Table: house_images (gallery)
-- --------------------------------------------
CREATE TABLE IF NOT EXISTS house_images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    house_id INT NOT NULL,
    image VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (house_id) REFERENCES houses(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- --------------------------------------------
-- Table: rental_requests
-- --------------------------------------------
CREATE TABLE IF NOT EXISTS rental_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    house_id INT NOT NULL,
    full_name VARCHAR(200) NOT NULL,
    phone_number VARCHAR(30) NOT NULL,
    email VARCHAR(200) DEFAULT NULL,
    telegram VARCHAR(100) DEFAULT NULL,
    whatsapp VARCHAR(30) DEFAULT NULL,
    message TEXT DEFAULT NULL,
    status ENUM('new','contacted','approved','rejected','completed') NOT NULL DEFAULT 'new',
    address_released TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (house_id) REFERENCES houses(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- --------------------------------------------
-- Table: service_charge
-- --------------------------------------------
CREATE TABLE IF NOT EXISTS service_charge (
    id INT AUTO_INCREMENT PRIMARY KEY,
    request_id INT NOT NULL,
    house_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    paid_by ENUM('tenant','landlord','hybrid') NOT NULL DEFAULT 'hybrid',
    status ENUM('pending','paid') NOT NULL DEFAULT 'pending',
    notes TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (request_id) REFERENCES rental_requests(id) ON DELETE CASCADE,
    FOREIGN KEY (house_id) REFERENCES houses(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- --------------------------------------------
-- Sample Data
-- --------------------------------------------
INSERT INTO houses (title, city, area, price, rooms, description, full_address, status, image) VALUES
('Modern 2-Bedroom Apartment', 'Addis Ababa', 'Bole', 8500.00, 2, 'A beautifully furnished 2-bedroom apartment in the heart of Bole. Features modern kitchen, tiled floors, 24/7 water and power backup.', 'Bole Road, Near Edna Mall, House No. 42B', 'available', NULL),
('Spacious Studio in Kazanchis', 'Addis Ababa', 'Kazanchis', 4500.00, 1, 'Bright and cozy studio apartment perfect for single professionals. Walking distance to commercial areas and public transport.', 'Ras Desta Damtew Ave, Kebele 08, House 17', 'available', NULL),
('3-Bedroom Family House', 'Dire Dawa', 'Sabian', 6000.00, 3, 'Spacious family home with garden and parking. Quiet neighborhood with easy access to schools and markets.', 'Sabian District, Street 4, House No. 89', 'available', NULL),
('Cozy 1-Bedroom Flat', 'Bahir Dar', 'Tis Abay', 3500.00, 1, 'Affordable and comfortable flat near the lake. Includes water, electricity and internet in the rent.', 'Tis Abay Area, Block C, Apartment 5', 'rented', NULL),
('Executive Apartment', 'Addis Ababa', 'Sarbet', 12000.00, 3, 'Premium executive apartment in Sarbet with fully furnished rooms, high-speed internet, backup generator and rooftop access.', 'Sarbet, Cameroon Street, Building 7, Floor 3', 'available', NULL);