-- Create database
CREATE DATABASE IF NOT EXISTS user_management;

USE user_management;

-- Create users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    mobile VARCHAR(20) NOT NULL,
    age INT NOT NULL,
    address TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insert sample data (optional)
INSERT INTO users (name, mobile, age, address) VALUES
('John Doe', '+919876543210', 25, '123 Main Street, Mumbai, Maharashtra, India 400001'),
('Jane Smith', '+919876543211', 30, '456 Park Avenue, Delhi, New Delhi, India 110001'),
('Robert Johnson', '+919876543212', 28, '789 Oak Road, Bangalore, Karnataka, India 560001');
