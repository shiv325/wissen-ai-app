-- Smart Seat Booking System - Database Schema
-- Run this in your MySQL database

CREATE DATABASE IF NOT EXISTS smart_seat_booking;
USE smart_seat_booking;

-- Employees table
CREATE TABLE IF NOT EXISTS employees (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    squad_id INT DEFAULT NULL,
    batch TINYINT NOT NULL CHECK (batch IN (1, 2)),
    password_hash VARCHAR(255) DEFAULT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Seats table (50 total: 40 fixed + 10 floating)
CREATE TABLE IF NOT EXISTS seats (
    id INT PRIMARY KEY AUTO_INCREMENT,
    seat_label VARCHAR(20) NOT NULL,
    type ENUM('fixed', 'floating') NOT NULL,
    assigned_batch TINYINT NULL, -- For fixed seats: 1 or 2
    floor_zone VARCHAR(10) DEFAULT 'A',
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Bookings table
CREATE TABLE IF NOT EXISTS bookings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    employee_id INT NOT NULL,
    seat_id INT NOT NULL,
    date DATE NOT NULL,
    status ENUM('booked') NOT NULL DEFAULT 'booked',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
    FOREIGN KEY (seat_id) REFERENCES seats(id) ON DELETE CASCADE,
    UNIQUE KEY unique_seat_date (seat_id, date)
);

-- Holidays table
CREATE TABLE IF NOT EXISTS holidays (
    id INT PRIMARY KEY AUTO_INCREMENT,
    date DATE NOT NULL UNIQUE,
    description VARCHAR(255) DEFAULT NULL
);

-- Registration attempts table for rate limiting
CREATE TABLE IF NOT EXISTS registration_attempts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    ip VARCHAR(45) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_registration_ip_time (ip, created_at)
);

-- Password reset tokens table
CREATE TABLE IF NOT EXISTS password_resets (
    id INT PRIMARY KEY AUTO_INCREMENT,
    employee_id INT NOT NULL,
    token VARCHAR(255) NOT NULL,
    expires_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
    INDEX idx_token (token),
    INDEX idx_employee_id (employee_id)
);

-- Booking confirmations table for two-step booking
CREATE TABLE IF NOT EXISTS booking_confirmations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    employee_id INT NOT NULL,
    seat_id INT NOT NULL,
    date DATE NOT NULL,
    confirmation_token VARCHAR(255) NOT NULL,
    expires_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
    FOREIGN KEY (seat_id) REFERENCES seats(id) ON DELETE CASCADE,
    UNIQUE KEY unique_employee_date (employee_id, date),
    INDEX idx_token (confirmation_token),
    INDEX idx_expires (expires_at)
);

-- Indexes for performance
CREATE INDEX idx_bookings_date ON bookings(date);
CREATE INDEX idx_bookings_employee ON bookings(employee_id);
CREATE INDEX idx_bookings_status ON bookings(status);
CREATE INDEX idx_seats_type ON seats(type);

-- =============================================
-- SEED DATA
-- =============================================

-- 80 Employees organized into 10 squads (8 members each)
-- Squad 1 (Batch 1)
INSERT INTO employees (name, email, squad_id, batch) VALUES
('Arun Kumar',     'arun@company.com',    1, 1),
('Priya Sharma',   'priya@company.com',   1, 1),
('Rahul Verma',    'rahul@company.com',   1, 1),
('Sneha Nair',     'sneha@company.com',   1, 1),
('Vikram Singh',   'vikram@company.com',  1, 1),
('Pooja Menon',    'pooja@company.com',   1, 1),
('Ankit Gupta',    'ankit@company.com',   1, 1),
('Divya Iyer',     'divya@company.com',   1, 1),

-- Squad 2 (Batch 1)
('Rohit Patel',    'rohit@company.com',   2, 1),
('Meena Joshi',    'meena@company.com',   2, 1),
('Amit Shah',      'amit@company.com',    2, 1),
('Kavita Reddy',   'kavita@company.com',  2, 1),
('Nitin Kumar',    'nitin@company.com',   2, 1),
('Swati Desai',    'swati@company.com',   2, 1),
('Rajesh Verma',   'rajesh@company.com',  2, 1),
('Anjali Menon',   'anjali@company.com',  2, 1),

-- Squad 3 (Batch 1)
('Suresh Reddy',   'suresh@company.com',  3, 1),
('Kavya Pillai',   'kavya@company.com',   3, 1),
('Deepak Rao',     'deepak@company.com',  3, 1),
('Manoj Kumar',    'manoj@company.com',   3, 1),
('Lakshmi TR',     'lakshmi@company.com', 3, 1),
('Vijay Kumar',    'vijay@company.com',  3, 1),
('Sunita Sharma',  'sunita@company.com',  3, 1),
('Ramesh Gupta',   'ramesh@company.com',  3, 1),

-- Squad 4 (Batch 1)
('Anjali Das',     'anjali@company.com',  4, 1),
('Pankaj Singh',   'pankaj@company.com',  4, 1),
('Madhuri Patel',  'madhuri@company.com', 4, 1),
('Sanjay Kumar',   'sanjay@company.com',  4, 1),
('Geeta Nair',     'geeta@company.com',   4, 1),
('Ravi Verma',     'ravi@company.com',   4, 1),
('Shweta Menon',   'shweta@company.com',  4, 1),
('Amitabh Iyer',   'amitabh@company.com',  4, 1),

-- Squad 5 (Batch 1)
('Arjun Reddy',    'arjun@company.com',  5, 1),
('Bhavya Sharma',  'bhavya@company.com',  5, 1),
('Chetan Kumar',   'chetan@company.com',  5, 1),
('Divya Rao',      'divya@company.com',   5, 1),
('Esha Menon',     'esha@company.com',   5, 1),
('Farhan Singh',   'farhan@company.com',  5, 1),
('Gauri Patel',    'gauri@company.com',  5, 1),
('Harsh Verma',    'harsh@company.com',  5, 1),

-- Squad 6 (Batch 2)
('Isha Reddy',     'isha@company.com',    6, 2),
('Jatin Pillai',   'jatin@company.com',   6, 2),
('Kunal Rao',      'kunal@company.com',   6, 2),
('Leela Kumar',    'leela@company.com',   6, 2),
('Maya TR',        'maya@company.com',    6, 2),
('Naveen Kumar',   'naveen@company.com',  6, 2),
('Ojas Sharma',    'ojas@company.com',   6, 2),
('Pooja Verma',    'pooja@company.com',  6, 2),

-- Squad 7 (Batch 2)
('Qadir Singh',    'qadir@company.com',   7, 2),
('Rashmi Menon',   'rashmi@company.com',  7, 2),
('Saurabh Patel',  'saurabh@company.com', 7, 2),
('Tanuja Nair',    'tanuja@company.com',  7, 2),
('Uday Kumar',     'uday@company.com',    7, 2),
('Vanya Reddy',    'vanya@company.com',   7, 2),
('Wasim Pillai',   'wasim@company.com',   7, 2),
('Xavier Rao',     'xavier@company.com',  7, 2),

-- Squad 8 (Batch 2)
('Yash Kumar',      'yash@company.com',    8, 2),
('Zoya Sharma',     'zoya@company.com',   8, 2),
('Abhinav Verma',   'abhinav@company.com', 8, 2),
('Bhavna Menon',    'bhavna@company.com',  8, 2),
('Chetan Singh',    'chetan@company.com',  8, 2),
('Divya Patel',     'divya@company.com',  8, 2),
('Eshan Nair',       'eshan@company.com',   8, 2),
('Fardeen Kumar',   'fardeen@company.com', 8, 2),

-- Squad 9 (Batch 2)
('Gaurav Reddy',    'gaurav@company.com',  9, 2),
('Hema Pillai',     'hema@company.com',    9, 2),
('Inder Rao',       'inder@company.com',   9, 2),
('Jaya Kumar',      'jaya@company.com',    9, 2),
('Karan TR',        'karan@company.com',   9, 2),
('Lavanya Sharma',  'lavanya@company.com', 9, 2),
('Mohit Verma',     'mohit@company.com',  9, 2),
('Nisha Menon',     'nisha@company.com',  9, 2),

-- Squad 10 (Batch 2)
('Omkar Singh',    'omkar@company.com',   10, 2),
('Prachi Patel',    'prachi@company.com',  10, 2),
('Rohan Nair',      'rohan@company.com',   10, 2),
('Sanya Kumar',     'sanya@company.com',   10, 2),
('Tanmay Reddy',    'tanmay@company.com',  10, 2),
('Ujjwal Pillai',   'ujjwal@company.com',  10, 2),
('Vikram Rao',      'vikram@company.com',  10, 2),
('Yuvraj Sharma',   'yuvraj@company.com',  10, 2);

-- Seats: 40 fixed (20 per batch) + 10 floating = 50 total seats
-- Fixed seats for Batch 1 (20 seats)
INSERT INTO seats (seat_label, type, assigned_batch, floor_zone) VALUES
('B1-01','fixed',1,'Zone B'),('B1-02','fixed',1,'Zone B'),('B1-03','fixed',1,'Zone B'),('B1-04','fixed',1,'Zone B'),
('B1-05','fixed',1,'Zone B'),('B1-06','fixed',1,'Zone B'),('B1-07','fixed',1,'Zone B'),('B1-08','fixed',1,'Zone B'),
('B1-09','fixed',1,'Zone B'),('B1-10','fixed',1,'Zone B'),('B1-11','fixed',1,'Zone B'),('B1-12','fixed',1,'Zone B'),
('B1-13','fixed',1,'Zone B'),('B1-14','fixed',1,'Zone B'),('B1-15','fixed',1,'Zone B'),('B1-16','fixed',1,'Zone B'),
('B1-17','fixed',1,'Zone B'),('B1-18','fixed',1,'Zone B'),('B1-19','fixed',1,'Zone B'),('B1-20','fixed',1,'Zone B'),

-- Fixed seats for Batch 2 (20 seats)
('B2-01','fixed',2,'Zone B'),('B2-02','fixed',2,'Zone B'),('B2-03','fixed',2,'Zone B'),('B2-04','fixed',2,'Zone B'),
('B2-05','fixed',2,'Zone B'),('B2-06','fixed',2,'Zone B'),('B2-07','fixed',2,'Zone B'),('B2-08','fixed',2,'Zone B'),
('B2-09','fixed',2,'Zone B'),('B2-10','fixed',2,'Zone B'),('B2-11','fixed',2,'Zone B'),('B2-12','fixed',2,'Zone B'),
('B2-13','fixed',2,'Zone B'),('B2-14','fixed',2,'Zone B'),('B2-15','fixed',2,'Zone B'),('B2-16','fixed',2,'Zone B'),
('B2-17','fixed',2,'Zone B'),('B2-18','fixed',2,'Zone B'),('B2-19','fixed',2,'Zone B'),('B2-20','fixed',2,'Zone B'),

-- Floating seats (10 seats) - available to anyone on non-designated days
('F-01','floating',NULL,'Zone F'),('F-02','floating',NULL,'Zone F'),('F-03','floating',NULL,'Zone F'),
('F-04','floating',NULL,'Zone F'),('F-05','floating',NULL,'Zone F'),('F-06','floating',NULL,'Zone F'),
('F-07','floating',NULL,'Zone F'),('F-08','floating',NULL,'Zone F'),('F-09','floating',NULL,'Zone F'),
('F-10','floating',NULL,'Zone F');

-- Sample Holidays
INSERT INTO holidays (date, description) VALUES
('2025-01-26', 'Republic Day'),
('2025-08-15', 'Independence Day'),
('2025-10-02', 'Gandhi Jayanti'),
('2025-11-01', 'Diwali'),
('2025-12-25', 'Christmas');
