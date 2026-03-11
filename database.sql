-- =====================================================
-- BCP Clinic Management System - Database Schema
-- =====================================================

-- Create database if not exists
CREATE DATABASE IF NOT EXISTS bcp_clinic;
USE bcp_clinic;

-- =====================================================
-- TABLE: users (Staff/Personnel)
-- =====================================================
DROP TABLE IF EXISTS users;
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('physician', 'nurse', 'clinic_staff') NOT NULL,
    email VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- TABLE: students
-- =====================================================
DROP TABLE IF EXISTS students;
CREATE TABLE students (
    student_id VARCHAR(20) PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(100),
    course VARCHAR(50),
    year_level VARCHAR(20),
    section VARCHAR(20),
    phone VARCHAR(20),
    address TEXT,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FULLTEXT INDEX idx_name (first_name, last_name),
    INDEX idx_course (course),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- TABLE: triage_records
-- =====================================================
DROP TABLE IF EXISTS triage_records;
CREATE TABLE triage_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id VARCHAR(20) NOT NULL,
    student_name VARCHAR(100) NOT NULL,
    section VARCHAR(20),
    temperature DECIMAL(4,1),
    pain_scale INT,
    complaint TEXT,
    triage_level ENUM('emergency', 'urgent', 'stable') DEFAULT 'stable',
    assessed_by VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_student (student_id),
    INDEX idx_triage_level (triage_level),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- TABLE: medical_records
-- =====================================================
DROP TABLE IF EXISTS medical_records;
CREATE TABLE medical_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id VARCHAR(20) NOT NULL,
    triage_id INT,
    diagnosis TEXT,
    prescription TEXT,
    medical_notes TEXT,
    treated_by VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_student (student_id),
    INDEX idx_triage (triage_id),
    INDEX idx_treated_by (treated_by)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- TABLE: medical_clearance
-- =====================================================
DROP TABLE IF EXISTS medical_clearance;
CREATE TABLE medical_clearance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id VARCHAR(20) NOT NULL,
    student_name VARCHAR(100) NOT NULL,
    purpose VARCHAR(100),
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    requested_by VARCHAR(100),
    approved_by VARCHAR(100),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_student (student_id),
    INDEX idx_status (status),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- TABLE: medicines
-- =====================================================
DROP TABLE IF EXISTS medicines;
CREATE TABLE medicines (
    id INT AUTO_INCREMENT PRIMARY KEY,
    medicine_name VARCHAR(100) NOT NULL,
    category VARCHAR(50),
    quantity INT DEFAULT 0,
    unit VARCHAR(20) DEFAULT 'pcs',
    expiry_date DATE,
    min_stock INT DEFAULT 10,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_name (medicine_name),
    INDEX idx_category (category),
    INDEX idx_expiry (expiry_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- TABLE: prescriptions
-- =====================================================
DROP TABLE IF EXISTS prescriptions;
CREATE TABLE prescriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    medical_record_id INT NOT NULL,
    medicine_name VARCHAR(100) NOT NULL,
    dosage VARCHAR(50),
    quantity INT,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_record (medical_record_id),
    INDEX idx_medicine (medicine_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- INSERT DEFAULT USERS (Passwords: physician123, nurse123)
-- =====================================================
INSERT INTO users (username, password, full_name, role, email) VALUES 
('doctor', '$2y$10$YMjPJqCpNjXHBYJCSeKK7.5O0WVqS/7OOBd5KJWxqLJRW0XqZzJ6e', 'Dr. Josh Cudiamat', 'physician', 'josh.cudiamat@bcp.edu'),
('nurse', '$2y$10$YMjPJqCpNjXHBYJCSeKK7.5O0WVqS/7OOBd5KJWxqLJRW0XqZzJ6e', 'Nurse Jessica Jacob', 'nurse', 'jessica.jacob@bcp.edu');

-- =====================================================
-- INSERT SAMPLE STUDENTS
-- =====================================================
INSERT INTO students (student_id, first_name, last_name, email, course, year_level, section, phone, address, status) VALUES
('2023-0145', 'Juan', 'Dela Cruz', 'juan.delacruz@student.bcp.edu', 'BSIT', '3rd Year', 'BSIT 3-A', '09123456789', 'Manila, Philippines', 'active'),
('2023-0182', 'Maria', 'Santos', 'maria.santos@student.bcp.edu', 'BSBA', '2nd Year', 'BSBA 2-B', '09123456788', 'Quezon City, Philippines', 'active'),
('2024-0089', 'Mark', 'Cruz', 'mark.cruz@student.bcp.edu', 'BSHM', '1st Year', 'BSHM 1-A', '09123456787', 'Makati, Philippines', 'active'),
('2024-0156', 'Anna', 'Mendoza', 'anna.mendoza@student.bcp.edu', 'BSOA', '2nd Year', 'BSOA 2-A', '09123456786', 'Caloocan, Philippines', 'active'),
('2023-0201', 'John', 'Reyes', 'john.reyes@student.bcp.edu', 'BSCRIM', '4th Year', 'BSCRIM 4-A', '09123456785', 'Pasay, Philippines', 'active'),
('2024-0222', 'Sarah', 'Garcia', 'sarah.garcia@student.bcp.edu', 'BSIT', '1st Year', 'BSIT 1-B', '09123456784', 'Pasig, Philippines', 'active'),
('2023-0305', 'Michael', 'Torres', 'michael.torres@student.bcp.edu', 'BSBA', '3rd Year', 'BSBA 3-A', '09123456783', 'Marikina, Philippines', 'active'),
('2024-0350', 'Emily', 'Lopez', 'emily.lopez@student.bcp.edu', 'BSHM', '2nd Year', 'BSHM 2-B', '09123456782', 'Cebu City, Philippines', 'active');

-- =====================================================
-- INSERT SAMPLE TRIAGE RECORDS
-- =====================================================
INSERT INTO triage_records (student_id, student_name, section, temperature, pain_scale, complaint, triage_level, assessed_by) VALUES
('2023-0145', 'Dela Cruz, Juan', 'BSIT 3-A', 40.5, 9, 'High Fever, Severe Headache', 'emergency', 'Nurse Jessica Jacob'),
('2023-0182', 'Santos, Maria', 'BSBA 2-B', 38.8, 9, 'High Temperature, Body aches', 'urgent', 'Nurse Jessica Jacob'),
('2024-0089', 'Cruz, Mark', 'BSHM 1-A', 36.5, 5, 'Mild headache, fatigue', 'stable', 'Nurse Jessica Jacob'),
('2024-0156', 'Mendoza, Anna', 'BSOA 2-A', 37.2, 3, 'Cold symptoms, mild sore throat', 'stable', 'Nurse Jessica Jacob'),
('2023-0201', 'Reyes, John', 'BSCRIM 4-A', 39.5, 8, 'Severe stomach pain', 'urgent', 'Nurse Jessica Jacob');

-- =====================================================
-- INSERT SAMPLE MEDICINES
-- =====================================================
INSERT INTO medicines (medicine_name, category, quantity, unit, expiry_date, min_stock) VALUES
('Paracetamol 500mg', 'Pain Relief', 100, 'pcs', '2026-12-31', 20),
('Amoxicillin 250mg', 'Antibiotic', 50, 'capsules', '2026-06-30', 15),
('Ibuprofen 400mg', 'Pain Relief', 80, 'pcs', '2026-09-30', 20),
('Cetirizine 10mg', 'Antihistamine', 60, 'tablets', '2027-01-31', 15),
('ORS Powder', 'Hydration', 40, 'sachets', '2026-08-31', 25),
('Betadine Solution', 'Antiseptic', 25, 'bottles', '2026-11-30', 10),
('Cotton Balls', 'Medical Supplies', 200, 'pcs', '2027-06-30', 50),
('Gauze Pads', 'Medical Supplies', 100, 'pcs', '2027-03-31', 30),
('Bandages (Large)', 'Medical Supplies', 50, 'rolls', '2027-02-28', 20),
('Thermometer', 'Equipment', 5, 'pcs', NULL, 2),
('Blood Pressure Monitor', 'Equipment', 2, 'pcs', NULL, 1),
('Stethoscope', 'Equipment', 3, 'pcs', NULL, 1),
('Vitamin C 500mg', 'Supplements', 75, 'tablets', '2026-10-31', 20),
('Mefenamic Acid 500mg', 'Pain Relief', 45, 'capsules', '2026-07-31', 15),
('Loperamide 2mg', 'Anti-diarrheal', 30, 'tablets', '2026-12-15', 10);

-- =====================================================
-- INSERT SAMPLE MEDICAL CLEARANCE
-- =====================================================
INSERT INTO medical_clearance (student_id, student_name, purpose, status, requested_by, approved_by, notes) VALUES
('2023-0145', 'Dela Cruz, Juan', 'Internship Requirement', 'approved', 'Nurse Jessica Jacob', 'Dr. Josh Cudiamat', 'Cleared for internship - No significant medical conditions'),
('2024-0089', 'Cruz, Mark', 'OJT Requirement', 'pending', 'Nurse Jessica Jacob', NULL, 'Awaiting physician approval'),
('2023-0182', 'Santos, Maria', 'Cross Enrollment', 'approved', 'Nurse Jessica Jacob', 'Dr. Josh Cudiamat', 'Medically cleared'),
('2024-0156', 'Mendoza, Anna', 'Physical Education', 'pending', 'Nurse Jessica Jacob', NULL, 'Pending medical examination');

-- =====================================================
-- INSERT SAMPLE MEDICAL RECORDS
-- =====================================================
INSERT INTO medical_records (student_id, triage_id, diagnosis, prescription, medical_notes, treated_by) VALUES
('2023-0145', 1, 'Acute Febrile Illness', 'Paracetamol 500mg - 1 tablet every 4 hours as needed for fever', 'Patient presented with high fever. Advised rest and adequate hydration. Follow-up after 3 days if symptoms persist.', 'Dr. Josh Cudiamat'),
('2024-0089', 3, 'Common Cold', 'Cetirizine 10mg - 1 tablet at night for 5 days', 'Mild upper respiratory infection. Rest and fluids recommended.', 'Dr. Josh Cudiamat');

-- =====================================================
-- INSERT SAMPLE PRESCRIPTIONS
-- =====================================================
INSERT INTO prescriptions (medical_record_id, medicine_name, dosage, quantity, notes) VALUES
(1, 'Paracetamol 500mg', '1 tablet every 4 hours', 20, 'Take with food'),
(2, 'Cetirizine 10mg', '1 tablet at night', 5, 'May cause drowsiness');

-- =====================================================
-- VIEWS FOR ANALYTICS
-- =====================================================
-- View: Pending Clearances Count
CREATE OR REPLACE VIEW v_pending_clearances AS
SELECT COUNT(*) as count FROM medical_clearance WHERE status = 'pending';

-- View: Today's Triage Count
CREATE OR REPLACE VIEW v_today_triage AS
SELECT COUNT(*) as count FROM triage_records WHERE DATE(created_at) = CURDATE();

-- View: Low Stock Medicines
CREATE OR REPLACE VIEW v_low_stock_medicines AS
SELECT * FROM medicines WHERE quantity <= min_stock;

-- View: Emergency Cases Today
CREATE OR REPLACE VIEW v_emergency_today AS
SELECT COUNT(*) as count FROM triage_records WHERE triage_level = 'emergency' AND DATE(created_at) = CURDATE();

-- =====================================================
-- TABLE: clinic_staff
-- =====================================================
DROP TABLE IF EXISTS clinic_staff;
CREATE TABLE clinic_staff (
    id INT AUTO_INCREMENT PRIMARY KEY,
    staff_id VARCHAR(20) NOT NULL UNIQUE,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    role VARCHAR(50) NOT NULL,
    shift_start TIME,
    shift_end TIME,
    phone VARCHAR(20),
    email VARCHAR(100),
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_staff_id (staff_id),
    INDEX idx_role (role),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- TABLE: health_incidents
-- =====================================================
DROP TABLE IF EXISTS health_incidents;
CREATE TABLE health_incidents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    incident_no VARCHAR(20) NOT NULL UNIQUE,
    student_id VARCHAR(20) NOT NULL,
    student_name VARCHAR(100) NOT NULL,
    incident_type VARCHAR(100) NOT NULL,
    temperature DECIMAL(4,1),
    description TEXT,
    action_taken TEXT,
    hospital_transfer TINYINT(1) DEFAULT 0,
    reported_by VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_incident_no (incident_no),
    INDEX idx_student (student_id),
    INDEX idx_incident_type (incident_type),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- INSERT DEFAULT CLINIC STAFF
-- =====================================================
INSERT INTO clinic_staff (staff_id, first_name, last_name, role, shift_start, shift_end, phone, email, status) VALUES
('3469687', 'Jessica', 'Jacob', 'Head Nurse', '08:00:00', '17:00:00', '0912-345-6789', 'jessica.jacob@bcp.edu', 'active'),
('1234567', 'Josh', 'Cudiamat', 'School Physician', '10:00:00', '15:00:00', '0912-345-6790', 'josh.cudiamat@bcp.edu', 'active'),
('7890123', 'Maria', 'Reyes', 'Staff Nurse', '07:00:00', '16:00:00', '0918-765-4321', 'maria.reyes@bcp.edu', 'active');

-- =====================================================
-- INSERT SAMPLE HEALTH INCIDENTS
-- =====================================================
INSERT INTO health_incidents (incident_no, student_id, student_name, incident_type, temperature, description, action_taken, hospital_transfer, reported_by) VALUES
('INC-2026-01', '2023-0145', 'Juan Dela Cruz', 'Fainting', 36.5, 'Student fainted in the classroom during lecture.', 'Provided first aid, monitored vitals, allowed rest in clinic.', 0, 'Nurse Jessica Jacob'),
('INC-2026-02', '2024-0089', 'Mark Cruz', 'Seizure', 38.2, 'Student had a seizure episode in the cafeteria.', 'Emergency response activated, maintained airway, called ambulance.', 1, 'Nurse Maria Reyes');

-- =====================================================
-- END OF DATABASE SCHEMA
-- =====================================================

