CREATE DATABASE estatecrm CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE estatecrm;

CREATE TABLE employees (
  id INT AUTO_INCREMENT PRIMARY KEY,
  emp_id VARCHAR(20) UNIQUE,           -- e.g. EMP001
  name VARCHAR(100),
  phone VARCHAR(20),
  email VARCHAR(100),
  address VARCHAR(255),
  designation ENUM('Caller','Editor','Owner') NOT NULL,
  password VARCHAR(255),
  work_status ENUM('work','leave') DEFAULT 'leave'
);

CREATE TABLE leads (
  id INT AUTO_INCREMENT PRIMARY KEY,
  customer_name VARCHAR(100),
  phone VARCHAR(20),
  location VARCHAR(100),
  assigned_to VARCHAR(20),             -- employees.emp_id
  status ENUM('','Connected','Interested','Not-Interested','Call Back','Not Connected','Invalid') DEFAULT '',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE feedback (
  id INT AUTO_INCREMENT PRIMARY KEY,
  lead_id INT,
  emp_id VARCHAR(20),
  note VARCHAR(255),
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (lead_id) REFERENCES leads(id) ON DELETE CASCADE
);