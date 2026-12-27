DROP DATABASE IF EXISTS library_ms_db;
CREATE DATABASE library_ms_db CHARACTER SET utf8mb4;
USE library_ms_db;

CREATE TABLE books (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  author VARCHAR(100) NOT NULL,
  isbn VARCHAR(30),
  category VARCHAR(60),
  copies INT NOT NULL DEFAULT 1
);

CREATE TABLE members (
  id INT AUTO_INCREMENT PRIMARY KEY,
  reg_no VARCHAR(30) NOT NULL UNIQUE,
  full_name VARCHAR(100) NOT NULL,
  phone VARCHAR(20),
  email VARCHAR(100)
);

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','member') NOT NULL DEFAULT 'member',
  member_id INT NULL,
  FOREIGN KEY (member_id) REFERENCES members(id)
);

CREATE TABLE borrowings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  book_id INT NOT NULL,
  member_id INT NOT NULL,
  request_date DATE NOT NULL,
  borrow_date DATE NULL,
  due_date DATE NULL,
  return_date DATE NULL,
  status ENUM('pending','approved','rejected','returned') NOT NULL DEFAULT 'pending',
  FOREIGN KEY (book_id) REFERENCES books(id),
  FOREIGN KEY (member_id) REFERENCES members(id)
);

-- Sample books
INSERT INTO books (title, author, isbn, category, copies) VALUES
('Introduction to Algorithms', 'Thomas H. Cormen', '9780262033848', 'Computer Science', 3),
('Clean Code', 'Robert C. Martin', '9780132350884', 'Programming', 2),
('Database System Concepts', 'Abraham Silberschatz', '9780078022159', 'Databases', 2);

-- Sample members
INSERT INTO members (reg_no, full_name, phone, email) VALUES
('IT/001/2026', 'Amina Juma', '0712000001', 'amina@example.com'),
('IT/002/2026', 'John Mwakyusa', '0712000002', 'john@example.com');

-- Logins:  admin / admin123   |   amina / member123
INSERT INTO users (username, password, role, member_id) VALUES
('admin', '$2b$10$oPDzavM6xi2e4PWG92cBLOCZDslvxwrpQg5WWkNlCMyfIWIcCssZ.', 'admin', NULL),
('amina', '$2b$10$ocZdrT.brhjBLpyJp1FcGe8VF/Mvn9eJNBXWKVrMK1ubB5yFMXQja', 'member', 1);