-- Run this in phpMyAdmin's SQL tab if you already have an existing worktracker
-- database and just want to add the new features without losing your data.
-- (Skip this if you're importing worktracker.sql fresh for the first time.)

ALTER TABLE users ADD COLUMN IF NOT EXISTS role ENUM('user', 'admin') NOT NULL DEFAULT 'user';

CREATE TABLE IF NOT EXISTS activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    actor_id INT NOT NULL,
    action VARCHAR(50) NOT NULL,
    details VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Make yourself an admin (replace with your actual username):
-- UPDATE users SET role = 'admin' WHERE username = 'your_username_here';

-- OR seed a ready-made default admin account:
-- Username: admin  |  Password: Admin@123  (change this after first login)
INSERT INTO users (username, email, password, role)
VALUES ('admin', 'admin@worktracker.local', '$2y$10$1Iv.MiTVtJJY3BPvkGBHpOf242swvHzY9WEyVhbaX/OQ1pSosMSmS', 'admin')
ON DUPLICATE KEY UPDATE username = username;
