-- Database Schema for Kobciye School System

DROP DATABASE IF EXISTS school_system;
CREATE DATABASE school_system;
USE school_system;

-- Users Table (Stores login info for Admin, Teachers, Students)
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    password_text VARCHAR(255),
    role ENUM('admin', 'teacher', 'student') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Classes Table
CREATE TABLE classes (
    class_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL, -- e.g., Form One, Form Two
    section VARCHAR(10) NOT NULL -- e.g., A, B, C
);

-- Subjects Table
CREATE TABLE subjects (
    subject_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
);

-- Teachers Table
-- user_id links to users table for login
CREATE TABLE teachers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    th_code VARCHAR(20) UNIQUE, -- Display ID like TH001 (generated via application logic or trigger, or just stored)
    full_name VARCHAR(100) NOT NULL,
    subject_specialization VARCHAR(100), -- Main subject
    salary DECIMAL(10, 2) DEFAULT 0.00,
    phone VARCHAR(20),
    user_id INT,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
);

-- Students Table
-- user_id links to users table for login
CREATE TABLE students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    st_code VARCHAR(20) UNIQUE, -- Display ID like ST001
    full_name VARCHAR(100) NOT NULL,
    gender ENUM('Male', 'Female') DEFAULT 'Male',
    status ENUM('Active', 'Graduate') DEFAULT 'Active',
    address TEXT NOT NULL,
    age INT NOT NULL,
    parent_phone VARCHAR(15) NOT NULL,
    emergency_phone VARCHAR(15),
    class_id INT,
    user_id INT,
    FOREIGN KEY (class_id) REFERENCES classes(class_id) ON DELETE SET NULL,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
);

-- Exams Table
CREATE TABLE exams (
    exam_id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    subject_id INT NOT NULL,
    score DECIMAL(5,2) NOT NULL,
    term VARCHAR(50) NOT NULL, -- e.g., Mid-Term, Final
    exam_date DATE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(subject_id) ON DELETE CASCADE
);

-- Attendance Table
CREATE TABLE attendance (
    attendance_id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    date DATE NOT NULL,
    status ENUM('Present', 'Absent', 'Late') NOT NULL,
    subject_id INT,
    teacher_id INT,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
);

-- Payments Table (Financials)
CREATE TABLE payments (
    payment_id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    status ENUM('Paid', 'Unpaid') DEFAULT 'Unpaid',
    due_date DATE,
    paid_date DATE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
);

-- Teacher-Class Assignment (Which teacher teaches which class)
CREATE TABLE teacher_classes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    teacher_id INT NOT NULL,
    class_id INT NOT NULL,
    subject_id INT NOT NULL,
    FOREIGN KEY (subject_id) REFERENCES subjects(subject_id) ON DELETE CASCADE
);

-- Staff Table
CREATE TABLE staff (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    position VARCHAR(100) NOT NULL,
    salary DECIMAL(10, 2) DEFAULT 0.00,
    phone VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Default Admin User (Password: admin123)
-- Hash logic: password_hash('admin123', PASSWORD_DEFAULT)
INSERT INTO users (username, password, role) VALUES 
('admin', 'admin123', 'admin');
