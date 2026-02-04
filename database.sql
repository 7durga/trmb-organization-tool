-- Organization Management Tool Database Schema
-- Created for Admin and Employee Panel System

-- Create database
CREATE DATABASE IF NOT EXISTS organization_tool;
USE organization_tool;

-- Admin table
CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Caste table
CREATE TABLE castes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    caste_name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Sub caste table
CREATE TABLE sub_castes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    caste_id INT NOT NULL,
    sub_caste_name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (caste_id) REFERENCES castes(id) ON DELETE CASCADE
);

-- Employees table
CREATE TABLE employees (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20) NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES admins(id)
);

-- Customer profiles table
CREATE TABLE profiles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(100) NOT NULL,
    surname VARCHAR(100) NOT NULL,
    caste_id INT NOT NULL,
    sub_caste_id INT NOT NULL,
    phone_number VARCHAR(20) NOT NULL,
    alternate_phone VARCHAR(20),
    marriage_status ENUM('1st_marriage', '2nd_marriage') NOT NULL,
    gender ENUM('male', 'female', 'other') NOT NULL,
    date_of_birth DATE NOT NULL,
    education VARCHAR(100),
    job VARCHAR(100),
    salary DECIMAL(10,2),
    photo VARCHAR(255),
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (caste_id) REFERENCES castes(id),
    FOREIGN KEY (sub_caste_id) REFERENCES sub_castes(id),
    FOREIGN KEY (created_by) REFERENCES employees(id)
);

-- Profile assignments to employees
CREATE TABLE profile_assignments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    profile_id INT NOT NULL,
    employee_id INT NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    assigned_by INT NOT NULL,
    assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (profile_id) REFERENCES profiles(id) ON DELETE CASCADE,
    FOREIGN KEY (employee_id) REFERENCES employees(id),
    FOREIGN KEY (assigned_by) REFERENCES admins(id)
);

-- Leads table
CREATE TABLE leads (
    id INT AUTO_INCREMENT PRIMARY KEY,
    profile_id INT NOT NULL,
    lead_name VARCHAR(100) NOT NULL,
    lead_number VARCHAR(20) NOT NULL,
    lead_date DATE NOT NULL,
    employee_id INT NOT NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (profile_id) REFERENCES profiles(id) ON DELETE CASCADE,
    FOREIGN KEY (employee_id) REFERENCES employees(id)
);

-- Matches table
CREATE TABLE matches (
    id INT AUTO_INCREMENT PRIMARY KEY,
    profile_id INT NOT NULL,
    match_date DATE NOT NULL,
    description TEXT,
    employee_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (profile_id) REFERENCES profiles(id) ON DELETE CASCADE,
    FOREIGN KEY (employee_id) REFERENCES employees(id)
);

-- Insert default admin (password: admin123)
INSERT INTO admins (username, password, email) VALUES 
('admin', '$2y$10$ABC123ABC123ABC123ABC123ABC123ABC123ABC123ABC123ABC123ABC123AB', 'admin@organization.com');

-- Insert sample castes
INSERT INTO castes (caste_name) VALUES 
('General'),
('OBC'),
('SC'),
('ST'),
('Other');

-- Insert sample sub castes
INSERT INTO sub_castes (caste_id, sub_caste_name) VALUES 
(1, 'Brahmin'),
(1, 'Kshatriya'),
(1, 'Vaishya'),
(2, 'Yadav'),
(2, 'Kurmi'),
(2, 'Jat'),
(3, 'Chamar'),
(3, 'Dhobi'),
(3, 'Mali'),
(4, 'Bhil'),
(4, 'Gond'),
(4, 'Santhal'),
(5, 'Other Category');
