-- ==========================================================
-- NexBus: Bus Booking System Database Schema
-- Run this file in your MySQL environment (e.g., phpMyAdmin)
-- ==========================================================

CREATE DATABASE IF NOT EXISTS nexbus;
USE nexbus;

-- 1. USERS TABLE (Handles both customers and admins)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(15) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. BUSES TABLE (Stores bus inventory)
CREATE TABLE IF NOT EXISTS buses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    bus_name VARCHAR(100) NOT NULL,
    bus_number VARCHAR(20) NOT NULL UNIQUE,
    bus_type ENUM('AC', 'Non-AC') NOT NULL,
    seat_layout ENUM('Seater', 'Sleeper', 'Semi-Sleeper') NOT NULL,
    total_seats INT NOT NULL,
    status ENUM('Active', 'Maintenance') DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 3. ROUTES TABLE (Source to Destination)
CREATE TABLE IF NOT EXISTS routes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    source_city VARCHAR(100) NOT NULL,
    destination_city VARCHAR(100) NOT NULL,
    distance_km INT NOT NULL,
    estimated_duration VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 4. SCHEDULES TABLE (Links buses to routes with times & fares)
CREATE TABLE IF NOT EXISTS schedules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    bus_id INT NOT NULL,
    route_id INT NOT NULL,
    departure_time DATETIME NOT NULL,
    arrival_time DATETIME NOT NULL,
    base_fare DECIMAL(10, 2) NOT NULL,
    status ENUM('Scheduled', 'Completed', 'Cancelled') DEFAULT 'Scheduled',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (bus_id) REFERENCES buses(id) ON DELETE CASCADE,
    FOREIGN KEY (route_id) REFERENCES routes(id) ON DELETE CASCADE
);

-- 5. BOOKINGS TABLE (Records customer bookings)
CREATE TABLE IF NOT EXISTS bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    schedule_id INT NOT NULL,
    seat_numbers VARCHAR(255) NOT NULL, -- e.g. "A1,A2"
    total_seats INT NOT NULL,
    total_amount DECIMAL(10, 2) NOT NULL,
    booking_status ENUM('Confirmed', 'Pending', 'Cancelled') DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (schedule_id) REFERENCES schedules(id) ON DELETE CASCADE
);

-- 6. PAYMENTS TABLE (Tracks transactions)
CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    transaction_id VARCHAR(100) NOT NULL UNIQUE,
    payment_method VARCHAR(50) NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    payment_status ENUM('Success', 'Failed', 'Refunded') DEFAULT 'Success',
    payment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
);

-- ==========================================================
-- DUMMY DATA FOR TESTING
-- ==========================================================

-- Insert an Admin and a regular User (Passwords are 'password123')
INSERT IGNORE INTO users (full_name, email, phone, password_hash, role) VALUES 
('Admin User', 'admin@nexbus.com', '9999999999', '$2y$10$hJieY0MuTedB3dKgaoBah.EJe6e71XkcFBGLQULkxCWIHy2Z5AazO', 'admin'),
('John Doe', 'user@example.com', '8888888888', '$2y$10$hJieY0MuTedB3dKgaoBah.EJe6e71XkcFBGLQULkxCWIHy2Z5AazO', 'user');

-- Insert Sample Buses
INSERT IGNORE INTO buses (bus_name, bus_number, bus_type, seat_layout, total_seats) VALUES
('NexBus Express', 'MH-12-AB-1234', 'AC', 'Seater', 40),
('Night Rider', 'MH-14-XY-9876', 'AC', 'Sleeper', 30),
('City Connect', 'MH-01-CD-4567', 'Non-AC', 'Seater', 45);

-- Insert Sample Routes
INSERT IGNORE INTO routes (source_city, destination_city, distance_km, estimated_duration) VALUES
('Mumbai', 'Pune', 150, '3 Hours'),
('Bangalore', 'Hyderabad', 570, '9 Hours'),
('Delhi', 'Jaipur', 280, '5 Hours');

-- Insert Sample Schedules (Assuming dates in the future)
INSERT IGNORE INTO schedules (bus_id, route_id, departure_time, arrival_time, base_fare) VALUES
(1, 1, DATE_ADD(NOW(), INTERVAL 1 DAY), DATE_ADD(NOW(), INTERVAL '1 3' DAY_HOUR), 500.00),
(2, 2, DATE_ADD(NOW(), INTERVAL 2 DAY), DATE_ADD(NOW(), INTERVAL '2 9' DAY_HOUR), 1200.00),
(3, 3, DATE_ADD(NOW(), INTERVAL 1 DAY), DATE_ADD(NOW(), INTERVAL '1 5' DAY_HOUR), 400.00);
