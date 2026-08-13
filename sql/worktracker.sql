-- WorkTracker Database Schema
-- Import this file in phpMyAdmin (or run via MySQL CLI) before using the app.

CREATE DATABASE IF NOT EXISTS worktracker_db;
USE worktracker_db;

-- ------------------------------
-- Table: users
-- ------------------------------
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------
-- Table: tasks
-- ------------------------------
CREATE TABLE IF NOT EXISTS tasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(150) NOT NULL,
    description TEXT,
    priority ENUM('Low', 'Medium', 'High') DEFAULT 'Medium',
    due_date DATE,
    category VARCHAR(50),
    status ENUM('Pending', 'In Progress', 'Completed') DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------
-- Table: activity_log
-- Records who did what, and when (especially important now that
-- admins can edit/delete tasks belonging to other users)
-- ------------------------------
CREATE TABLE IF NOT EXISTS activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    actor_id INT NOT NULL,
    action VARCHAR(50) NOT NULL,
    details VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------
-- Default admin account (seeded automatically)
-- Username: admin  |  Password: Admin@123
-- CHANGE THIS PASSWORD after your first login (or delete this account
-- once you've set up your own admin via the registration page).
-- ------------------------------
INSERT INTO users (username, email, password, role)
VALUES ('admin', 'admin@worktracker.local', '$2y$10$1Iv.MiTVtJJY3BPvkGBHpOf242swvHzY9WEyVhbaX/OQ1pSosMSmS', 'admin')
ON DUPLICATE KEY UPDATE username = username;
