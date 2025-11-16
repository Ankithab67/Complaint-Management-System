-- Create the database
CREATE DATABASE IF NOT EXISTS complaint_system;
USE complaint_system;

-- Create users table
CREATE TABLE IF NOT EXISTS users (
    id INT NOT NULL PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert a test user (password: admin123)
INSERT INTO users (username, password) VALUES 
('admin', '$2y$10$8jg/TG3zLI1XS4yqnL3NiOYgpYs0ltDC9UJ/Tv.69qGBj8qOBJKfG'); 