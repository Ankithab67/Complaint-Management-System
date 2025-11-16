-- Create database
DROP DATABASE IF EXISTS complaint_system;
CREATE DATABASE complaint_system;
USE complaint_system;

-- Drop existing tables if they exist
DROP TABLE IF EXISTS responses;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS reminders;
DROP TABLE IF EXISTS complaints;
DROP TABLE IF EXISTS student;
DROP TABLE IF EXISTS committee;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS department;

-- Users Table
CREATE TABLE users (
    id INT(11) NOT NULL AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) NOT NULL,
    role ENUM('student', 'committee', 'admin') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY unique_username (username),
    UNIQUE KEY unique_email (email)
) ENGINE=InnoDB;

-- Department Table (singular form as per existing schema)
CREATE TABLE department (
    dept_id INT(11) NOT NULL AUTO_INCREMENT,
    dept_name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (dept_id)
) ENGINE=InnoDB;

-- Student Table
CREATE TABLE student (
    student_id INT(11) NOT NULL AUTO_INCREMENT,
    user_id INT(11) NOT NULL,
    department_id INT(11),
    registration_number VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (student_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (department_id) REFERENCES department(dept_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Committee Table
CREATE TABLE committee (
    committee_id INT(11) NOT NULL AUTO_INCREMENT,
    user_id INT(11) NOT NULL,
    department_id INT(11),
    position VARCHAR(100),
    joined_date DATE NOT NULL,
    PRIMARY KEY (committee_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (department_id) REFERENCES department(dept_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Complaints Table
CREATE TABLE complaints (
    complaint_id INT(11) NOT NULL AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    user_id INT(11) NOT NULL,
    department_id INT(11),
    status ENUM('pending', 'in_progress', 'resolved', 'rejected') DEFAULT 'pending',
    priority ENUM('low', 'medium', 'high') DEFAULT 'medium',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (complaint_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (department_id) REFERENCES department(dept_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Responses Table
CREATE TABLE responses (
    response_id INT(11) NOT NULL AUTO_INCREMENT,
    complaint_id INT(11) NOT NULL,
    user_id INT(11) NOT NULL,
    response_text TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (response_id),
    FOREIGN KEY (complaint_id) REFERENCES complaints(complaint_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Notifications Table
CREATE TABLE notifications (
    notification_id INT(11) NOT NULL AUTO_INCREMENT,
    user_id INT(11) NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (notification_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Reminders Table
CREATE TABLE reminders (
    reminder_id INT(11) NOT NULL AUTO_INCREMENT,
    complaint_id INT(11) NOT NULL,
    user_id INT(11) NOT NULL,
    reminder_text TEXT NOT NULL,
    reminder_date DATETIME NOT NULL,
    is_completed BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (reminder_id),
    FOREIGN KEY (complaint_id) REFERENCES complaints(complaint_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB; 