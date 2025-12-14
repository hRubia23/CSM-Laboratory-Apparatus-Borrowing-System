-- CSM Lab Borrowing System - Database Setup
-- Created: December 13, 2025
-- Run this file in phpMyAdmin or MySQL to setup the database

-- Create Database
CREATE DATABASE IF NOT EXISTS csm_lab_db;
USE csm_lab_db;

-- User Table
CREATE TABLE IF NOT EXISTS user (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'staff', 'teacher', 'student') DEFAULT 'student',
    verification_code VARCHAR(6),
    verification_code_expires_at DATETIME,
    is_verified TINYINT(1) DEFAULT 0,
    must_change_password TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_email (email),
    INDEX idx_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Apparatus Table
CREATE TABLE IF NOT EXISTS apparatus (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    description TEXT,
    quantity INT NOT NULL DEFAULT 0,
    status ENUM('available', 'unavailable', 'maintenance') DEFAULT 'available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_name (name),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Borrow Request Table
CREATE TABLE IF NOT EXISTS borrow_request (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    apparatus_id INT NOT NULL,
    quantity INT NOT NULL,
    borrow_date DATE NOT NULL,
    return_date DATE NOT NULL,
    purpose TEXT,
    status ENUM('pending', 'approved', 'rejected', 'returned') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES user(id) ON DELETE CASCADE,
    FOREIGN KEY (apparatus_id) REFERENCES apparatus(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_apparatus_id (apparatus_id),
    INDEX idx_status (status),
    INDEX idx_borrow_date (borrow_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Return Record Table
CREATE TABLE IF NOT EXISTS return_record (
    id INT AUTO_INCREMENT PRIMARY KEY,
    borrow_request_id INT NOT NULL,
    return_date DATE NOT NULL,
    `condition` VARCHAR(100),
    penalty_amount DECIMAL(10,2) DEFAULT 0.00,
    remarks TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (borrow_request_id) REFERENCES borrow_request(id) ON DELETE CASCADE,
    INDEX idx_borrow_request_id (borrow_request_id),
    INDEX idx_return_date (return_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Login Attempts Table (Security Feature)
CREATE TABLE IF NOT EXISTS login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL,
    attempt_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ip_address VARCHAR(45),
    INDEX idx_username (username),
    INDEX idx_attempt_time (attempt_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert Sample Admin Account
-- Username: admin
-- Password: admin123 (change this after first login!)
INSERT INTO user (username, email, password, role, is_verified, must_change_password) VALUES
('admin', 'admin@csmlab.local', '$2y$10$YDe/FXqNf/1DdPIJC/zcMegBIOwifu8S05LVhqZCJDZ.6.Im1JnGO', 'admin', 1, 1);
-- Note: Password is 'admin123' - System will FORCE password change on first login!

-- Insert Sample Apparatus
INSERT INTO apparatus (name, description, quantity, status) VALUES
('Microscope', 'Compound microscope for biology lab', 10, 'available'),
('Beaker Set', 'Glass beakers 50ml-500ml', 25, 'available'),
('Test Tubes', 'Standard test tubes with rack', 50, 'available'),
('Bunsen Burner', 'Gas burner for heating', 8, 'available'),
('Thermometer', 'Digital thermometer -50 to 300°C', 15, 'available'),
('pH Meter', 'Digital pH meter with calibration solution', 5, 'available'),
('Pipette Set', 'Graduated pipettes 1ml-25ml', 30, 'available'),
('Safety Goggles', 'Protective eyewear', 40, 'available'),
('Lab Coat', 'Standard white lab coat (various sizes)', 20, 'available'),
('Petri Dishes', 'Sterile petri dishes 90mm', 100, 'available');

-- Success message
SELECT 'Database setup completed successfully!' AS Message;
SELECT 'Default admin account created' AS Info;
SELECT 'Username: admin' AS Username;
SELECT 'Password: admin123 (CHANGE THIS!)' AS Password;
