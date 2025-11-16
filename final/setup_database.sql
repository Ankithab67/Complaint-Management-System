-- Create database if not exists
CREATE DATABASE IF NOT EXISTS complaint_system;
USE complaint_system;

-- Drop existing tables in correct order
DROP TABLE IF EXISTS complaint_files;
DROP TABLE IF EXISTS complaint_updates;
DROP TABLE IF EXISTS responses;
DROP TABLE IF EXISTS complaints;
DROP TABLE IF EXISTS committee_departments;
DROP TABLE IF EXISTS complaint_categories;
DROP TABLE IF EXISTS departments;
DROP TABLE IF EXISTS users;

-- Create users table
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(100),
    email VARCHAR(100),
    role ENUM('student', 'committee', 'admin') NOT NULL DEFAULT 'student',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Create departments table
CREATE TABLE IF NOT EXISTS departments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL UNIQUE,
    type ENUM('academic', 'administrative') NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Create complaint_categories table
CREATE TABLE IF NOT EXISTS complaint_categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    parent_id INT,
    department_id INT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_id) REFERENCES complaint_categories(id) ON DELETE SET NULL,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL
);

-- Create committee_departments table
CREATE TABLE IF NOT EXISTS committee_departments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    department_id INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE CASCADE,
    UNIQUE KEY unique_committee_dept (user_id, department_id)
);

-- Create complaints table
CREATE TABLE IF NOT EXISTS complaints (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    category_id INT,
    department_id INT,
    subject VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    location VARCHAR(255),
    usn VARCHAR(20),
    priority ENUM('low', 'medium', 'high') DEFAULT 'medium',
    status ENUM('pending', 'in_progress', 'resolved') DEFAULT 'pending',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (category_id) REFERENCES complaint_categories(id) ON DELETE SET NULL,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL
);

-- Create complaint_updates table
CREATE TABLE IF NOT EXISTS complaint_updates (
    id INT PRIMARY KEY AUTO_INCREMENT,
    complaint_id INT NOT NULL,
    user_id INT NOT NULL,
    update_text TEXT NOT NULL,
    status VARCHAR(20),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (complaint_id) REFERENCES complaints(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Create complaint_files table
CREATE TABLE IF NOT EXISTS complaint_files (
    id INT PRIMARY KEY AUTO_INCREMENT,
    complaint_id INT NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    file_type VARCHAR(100),
    uploaded_by INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (complaint_id) REFERENCES complaints(id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by) REFERENCES users(id)
);

-- Create responses table
CREATE TABLE IF NOT EXISTS responses (
    id INT PRIMARY KEY AUTO_INCREMENT,
    complaint_id INT NOT NULL,
    user_id INT NOT NULL,
    response_text TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (complaint_id) REFERENCES complaints(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Insert Academic Departments
INSERT IGNORE INTO departments (name, type) VALUES
('Computer Science & Engineering', 'academic'),
('Information Technology', 'academic'),
('Electronics & Communication', 'academic'),
('Electrical Engineering', 'academic'),
('Mechanical Engineering', 'academic'),
('Civil Engineering', 'academic');

-- Insert Administrative Departments
INSERT IGNORE INTO departments (name, type) VALUES
('Academic Administration', 'administrative'),
('Examination Cell', 'administrative'),
('Training & Placement', 'administrative'),
('Hostel & Mess', 'administrative'),
('Infrastructure', 'administrative'),
('Student Affairs', 'administrative');

-- Insert Main Categories
INSERT IGNORE INTO complaint_categories (name, parent_id) VALUES
('Academic', NULL),
('Infrastructure', NULL),
('Administrative', NULL),
('Campus Life', NULL);

-- Insert Academic Sub-categories
INSERT IGNORE INTO complaint_categories (name, parent_id) 
SELECT 'Faculty', id FROM complaint_categories WHERE name = 'Academic'
UNION ALL
SELECT 'Course Material', id FROM complaint_categories WHERE name = 'Academic'
UNION ALL
SELECT 'Laboratory', id FROM complaint_categories WHERE name = 'Academic'
UNION ALL
SELECT 'Class Schedule', id FROM complaint_categories WHERE name = 'Academic';

-- Insert Infrastructure Sub-categories
INSERT IGNORE INTO complaint_categories (name, parent_id)
SELECT 'Classroom', id FROM complaint_categories WHERE name = 'Infrastructure'
UNION ALL
SELECT 'Laboratory Equipment', id FROM complaint_categories WHERE name = 'Infrastructure'
UNION ALL
SELECT 'Internet/Wi-Fi', id FROM complaint_categories WHERE name = 'Infrastructure'
UNION ALL
SELECT 'Washroom', id FROM complaint_categories WHERE name = 'Infrastructure';

-- Insert Administrative Sub-categories
INSERT IGNORE INTO complaint_categories (name, parent_id)
SELECT 'Examination', id FROM complaint_categories WHERE name = 'Administrative'
UNION ALL
SELECT 'Fees/Scholarship', id FROM complaint_categories WHERE name = 'Administrative'
UNION ALL
SELECT 'Documents/Certificates', id FROM complaint_categories WHERE name = 'Administrative'
UNION ALL
SELECT 'Placement', id FROM complaint_categories WHERE name = 'Administrative';

-- Insert Campus Life Sub-categories
INSERT IGNORE INTO complaint_categories (name, parent_id)
SELECT 'Hostel', id FROM complaint_categories WHERE name = 'Campus Life'
UNION ALL
SELECT 'Mess/Canteen', id FROM complaint_categories WHERE name = 'Campus Life'
UNION ALL
SELECT 'Transportation', id FROM complaint_categories WHERE name = 'Campus Life'
UNION ALL
SELECT 'Sports/Cultural', id FROM complaint_categories WHERE name = 'Campus Life'
UNION ALL
SELECT 'Ragging/Harassment', id FROM complaint_categories WHERE name = 'Campus Life';

-- Create an admin user if not exists (password: admin123)
INSERT IGNORE INTO users (username, password, name, email, role) VALUES
('admin', '$2y$10$8FPi8P.U0F1JX5bCUGXvzeqxDtUjqsW.PWqW8YGkYz4.qwGY8Zp0O', 'Administrator', 'admin@college.edu', 'admin'); 