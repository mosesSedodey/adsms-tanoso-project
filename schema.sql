-- ADSMS MySQL Database Schema (Aligned with SRS v2.0 & Design Pack)
CREATE DATABASE IF NOT EXISTS adsms_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE adsms_db;

CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('learner', 'instructor', 'manager') NOT NULL DEFAULT 'learner',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS learners (
    learner_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    transmission_pref ENUM('Manual', 'Automatic') NOT NULL DEFAULT 'Manual',
    total_fee_due DECIMAL(10, 2) NOT NULL DEFAULT 1500.00,
    total_paid DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    exam_ready BOOLEAN NOT NULL DEFAULT FALSE,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS instructors (
    instructor_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    license_number VARCHAR(50) NOT NULL UNIQUE,
    specialty ENUM('Manual', 'Automatic', 'Both') NOT NULL DEFAULT 'Both',
    active_status BOOLEAN NOT NULL DEFAULT TRUE,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS vehicles (
    vehicle_id INT AUTO_INCREMENT PRIMARY KEY,
    plate_number VARCHAR(30) NOT NULL UNIQUE,
    model VARCHAR(80) NOT NULL,
    transmission ENUM('Manual', 'Automatic') NOT NULL,
    status ENUM('Available', 'Maintenance') NOT NULL DEFAULT 'Available'
);

CREATE TABLE IF NOT EXISTS lessons (
    lesson_id INT AUTO_INCREMENT PRIMARY KEY,
    learner_id INT NOT NULL,
    instructor_id INT NOT NULL,
    vehicle_id INT NOT NULL,
    lesson_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    status ENUM('Scheduled', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Scheduled',
    instructor_notes TEXT NULL,
    FOREIGN KEY (learner_id) REFERENCES learners(learner_id),
    FOREIGN KEY (instructor_id) REFERENCES instructors(instructor_id),
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(vehicle_id),
    -- Database-level double-booking protection (Mitigates RSK-02)
    UNIQUE KEY uq_vehicle_slot (vehicle_id, lesson_date, start_time),
    UNIQUE KEY uq_instructor_slot (instructor_id, lesson_date, start_time)
);

CREATE TABLE IF NOT EXISTS payments (
    payment_id INT AUTO_INCREMENT PRIMARY KEY,
    learner_id INT NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    method ENUM('Paystack_MoMo', 'Cash') NOT NULL,
    paystack_ref VARCHAR(100) NULL UNIQUE,
    status ENUM('Pending', 'Success', 'Failed') NOT NULL DEFAULT 'Pending',
    paid_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (learner_id) REFERENCES learners(learner_id)
);

CREATE TABLE IF NOT EXISTS skill_progress (
    progress_id INT AUTO_INCREMENT PRIMARY KEY,
    learner_id INT NOT NULL,
    instructor_id INT NOT NULL,
    skill_name VARCHAR(100) NOT NULL,
    status ENUM('Not_Started', 'In_Progress', 'Completed') NOT NULL DEFAULT 'Not_Started',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (learner_id) REFERENCES learners(learner_id),
    FOREIGN KEY (instructor_id) REFERENCES instructors(instructor_id)
);

CREATE TABLE IF NOT EXISTS exams (
    exam_id INT AUTO_INCREMENT PRIMARY KEY,
    learner_id INT NOT NULL,
    exam_type ENUM('Mock_Theory', 'Mock_Practical', 'DVLA_Final') NOT NULL,
    score INT NULL,
    exam_date DATE NULL,
    outcome ENUM('Pending', 'Pass', 'Fail') NOT NULL DEFAULT 'Pending',
    FOREIGN KEY (learner_id) REFERENCES learners(learner_id)
);

-- Seed Initial 5-Vehicle Fleet for Almighty Driving School (Tanoso)
INSERT IGNORE INTO vehicles (vehicle_id, plate_number, model, transmission, status) VALUES
(1, 'AS-4102-22', 'Toyota Vitz (Manual)', 'Manual', 'Available'),
(2, 'AS-7831-23', 'Hyundai i10 (Manual)', 'Manual', 'Available'),
(3, 'AS-1190-24', 'Toyota Corolla (Automatic)', 'Automatic', 'Available'),
(4, 'AS-5520-21', 'Kia Morning (Manual)', 'Manual', 'Available'),
(5, 'AS-9044-24', 'Honda Civic (Automatic)', 'Automatic', 'Available');

-- Seed Demo Users (Password for all demo accounts: Password123!)
INSERT IGNORE INTO users (user_id, full_name, email, phone, password_hash, role) VALUES
(1, 'Samuel Ofori (Manager)', 'manager@adsms.edu.gh', '0244000001', '$2y$10$7hBzkU6Ex9hM1mHgv4ILHOCiW9mcJbU2hMzWKG84bhZkUIj9oYAO.', 'manager'),
(2, 'Kwame Mensah', 'kwame.mensah@adsms.edu.gh', '0244000002', '$2y$10$7hBzkU6Ex9hM1mHgv4ILHOCiW9mcJbU2hMzWKG84bhZkUIj9oYAO.', 'instructor'),
(3, 'Ama Boateng', 'ama.boateng@adsms.edu.gh', '0244000003', '$2y$10$7hBzkU6Ex9hM1mHgv4ILHOCiW9mcJbU2hMzWKG84bhZkUIj9oYAO.', 'instructor'),
(4, 'Kofi Adjei', 'kofi.adjei@aamusted.edu.gh', '0551000001', '$2y$10$7hBzkU6Ex9hM1mHgv4ILHOCiW9mcJbU2hMzWKG84bhZkUIj9oYAO.', 'learner'),
(5, 'Abena Osei', 'abena.osei@aamusted.edu.gh', '0551000002', '$2y$10$7hBzkU6Ex9hM1mHgv4ILHOCiW9mcJbU2hMzWKG84bhZkUIj9oYAO.', 'learner');

INSERT IGNORE INTO instructors (instructor_id, user_id, license_number, specialty, active_status) VALUES
(1, 2, 'DVLA-INST-1042', 'Manual', TRUE),
(2, 3, 'DVLA-INST-1089', 'Both', TRUE);

INSERT IGNORE INTO learners (learner_id, user_id, transmission_pref, total_fee_due, total_paid, exam_ready) VALUES
(1, 4, 'Manual', 1500.00, 500.00, FALSE),
(2, 5, 'Automatic', 1700.00, 850.00, FALSE);
