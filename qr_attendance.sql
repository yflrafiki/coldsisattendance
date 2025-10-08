CREATE DATABASE qr_attendance;
USE qr_attendance;

--- Table stucture for table `attendance`
CREATE TABLE attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    status ENUM('Staff', 'Intern') NOT NULL,
    date DATE NOT NULL,
    time TIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
);

--- Admin table sturcture
CREATE TABLE admin(
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL,
);

---default password for admin
INSERT INTO admin (username, password) VALUES ('admin', 'admin123');

-- Create unique constraint to prevent multiple submissions per user per day
ALTER TABLE attendance ADD UNIQUE unique_attendance (name, date);