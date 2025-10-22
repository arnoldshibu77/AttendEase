-- SIMPLIFIED DATABASE SCHEMA (No Views, No Procedures)
CREATE DATABASE IF NOT EXISTS if0_40212748_attendance_tracker;
USE if0_40212748_attendance_tracker;

-- Drop tables if they exist
DROP TABLE IF EXISTS attendance_records;
DROP TABLE IF EXISTS timetable;
DROP TABLE IF EXISTS subjects;
DROP TABLE IF EXISTS users;

-- Users Table
CREATE TABLE users (
    user_id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email (email)
) ENGINE=InnoDB;

-- Subjects Table
CREATE TABLE subjects (
    subject_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    subject_name VARCHAR(100) NOT NULL,
    subject_code VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_user_subject (user_id, subject_id)
) ENGINE=InnoDB;

-- Timetable Table
CREATE TABLE timetable (
    timetable_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    day_of_week ENUM('Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday') NOT NULL,
    period_number INT NOT NULL,
    subject_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(subject_id) ON DELETE CASCADE,
    UNIQUE KEY unique_slot (user_id, day_of_week, period_number),
    INDEX idx_user_day (user_id, day_of_week)
) ENGINE=InnoDB;

-- Attendance Records Table
CREATE TABLE attendance_records (
    record_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    date DATE NOT NULL,
    subject_id INT NOT NULL,
    attended BOOLEAN NOT NULL,
    period_number INT,
    notes VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(subject_id) ON DELETE CASCADE,
    UNIQUE KEY unique_attendance (user_id, date, subject_id, period_number),
    INDEX idx_user_date (user_id, date),
    INDEX idx_subject_attendance (subject_id, attended)
) ENGINE=InnoDB;

-- Sample Data (Optional - remove if not needed)
INSERT INTO users (name, email, password) VALUES 
('John Doe', 'john.doe@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

INSERT INTO subjects (user_id, subject_name, subject_code) VALUES 
(1, 'Database Management Systems', 'CS301'),
(1, 'Operating Systems', 'CS302'),
(1, 'Computer Networks', 'CS303'),
(1, 'Software Engineering', 'CS304'),
(1, 'Web Technologies', 'CS305');