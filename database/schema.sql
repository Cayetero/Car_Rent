-- Rental Management System Database Schema
-- Created: 2025-12-11

-- Create database
CREATE DATABASE IF NOT EXISTS rental_management_system;
USE rental_management_system;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'staff', 'customer') DEFAULT 'customer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Rental items table
CREATE TABLE IF NOT EXISTS rental_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    category VARCHAR(50),
    daily_rate DECIMAL(10, 2) NOT NULL,
    hourly_rate DECIMAL(10, 2) NOT NULL,
    quantity_available INT DEFAULT 0,
    status ENUM('available', 'maintenance', 'retired') DEFAULT 'available',
    image_url VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_category (category),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Transactions table
CREATE TABLE IF NOT EXISTS transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaction_code VARCHAR(20) UNIQUE NOT NULL,
    customer_id INT NOT NULL,
    staff_id INT NOT NULL,
    rental_start DATETIME NOT NULL,
    rental_end DATETIME NOT NULL,
    total_amount DECIMAL(10, 2) NOT NULL,
    payment_method ENUM('cash', 'card', 'online') NOT NULL,
    status ENUM('active', 'completed', 'cancelled') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (staff_id) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_transaction_code (transaction_code),
    INDEX idx_customer (customer_id),
    INDEX idx_status (status),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Transaction items table
CREATE TABLE IF NOT EXISTS transaction_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaction_id INT NOT NULL,
    item_id INT NOT NULL,
    quantity INT NOT NULL,
    rate DECIMAL(10, 2) NOT NULL,
    subtotal DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE,
    FOREIGN KEY (item_id) REFERENCES rental_items(id) ON DELETE RESTRICT,
    INDEX idx_transaction (transaction_id),
    INDEX idx_item (item_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Receipts table
CREATE TABLE IF NOT EXISTS receipts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaction_id INT NOT NULL,
    receipt_number VARCHAR(20) UNIQUE NOT NULL,
    generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    pdf_path VARCHAR(255),
    FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE,
    INDEX idx_receipt_number (receipt_number),
    INDEX idx_transaction (transaction_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert sample admin user (password: admin123)
INSERT INTO users (username, email, password, role) VALUES
('admin', 'admin@rental.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('staff1', 'staff@rental.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'staff'),
('customer1', 'customer@rental.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer');

-- Insert sample rental items
INSERT INTO rental_items (name, description, category, daily_rate, hourly_rate, quantity_available, status, image_url) VALUES
('Camera Canon EOS R5', 'Professional mirrorless camera with 45MP sensor', 'Photography', 150.00, 25.00, 5, 'available', 'images/camera.jpg'),
('DJI Mavic 3 Drone', 'Professional drone with 4K camera', 'Drones', 200.00, 35.00, 3, 'available', 'images/drone.jpg'),
('MacBook Pro 16"', 'High-performance laptop for creative work', 'Computers', 100.00, 18.00, 8, 'available', 'images/laptop.jpg'),
('Sony A7 IV', 'Full-frame mirrorless camera', 'Photography', 120.00, 22.00, 4, 'available', 'images/sony.jpg'),
('GoPro Hero 12', 'Action camera for extreme sports', 'Action Cameras', 50.00, 10.00, 10, 'available', 'images/gopro.jpg'),
('Lighting Kit Pro', 'Professional studio lighting setup', 'Lighting', 80.00, 15.00, 6, 'available', 'images/lighting.jpg'),
('Audio Recorder Zoom H6', 'Professional audio recording device', 'Audio', 60.00, 12.00, 7, 'available', 'images/audio.jpg'),
('Projector 4K', '4K resolution projector for events', 'Projectors', 90.00, 16.00, 4, 'available', 'images/projector.jpg');
