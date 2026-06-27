

CREATE DATABASE IF NOT EXISTS student_management
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE student_management;

CREATE TABLE IF NOT EXISTS students (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    first_name  VARCHAR(50)  NOT NULL,
    last_name   VARCHAR(50)  NOT NULL,
    email       VARCHAR(100) NOT NULL UNIQUE,
    phone       VARCHAR(20)  DEFAULT NULL,
    major       VARCHAR(100) NOT NULL,
    gpa         DECIMAL(3,2) DEFAULT 0.00,
    enrollment_date DATE NOT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Sample data
INSERT INTO students (first_name, last_name, email, phone, major, gpa, enrollment_date) VALUES
('Ahmed',   'Anas',   'ahmed.Anas@gmail.com',   '0599-111-222', 'Computer Science',       3.75, '2022-09-01'),
('Layla',   'Khalid',   'layla.khalid@gmail.com',   '0599-222-333', 'Business Administration',3.90, '2021-09-01'),
('Yousef',  'Nasser',   'yousef.nasser@gmail.com',  '0599-333-444', 'Mechanical Engineering', 3.20, '2023-09-01'),
('Mira',    'Saleh',    'mira.saleh@gmail.com',     '0599-444-555', 'Computer Science',       3.55, '2022-09-01'),
('Omar',    'Tamimi',   'omar.tamimi@gmail.com',    '0599-555-666', 'Civil Engineering',      2.95, '2020-09-01'),
('Hala',    'Odeh',     'hala.odeh@gmail.com',      '0599-666-777', 'Pharmacy',               3.85, '2021-09-01'),
('Karim',   'Daoud',    'karim.daoud@gmail.com',    '0599-777-888', 'Medicine',               3.95, '2019-09-01'),
('Rania',   'Suleiman', 'rania.suleiman@gmail.com', '0599-888-999', 'Law',                    3.40, '2022-09-01'),
('Tariq',   'Hammad',   'tariq.hammad@gmail.com',   '0599-999-000', 'Computer Science',       3.10, '2023-09-01'),
('Dina',    'Awad',     'dina.awad@gmail.com',      '0599-000-111', 'Business Administration',3.65, '2021-09-01'),
('Samer',   'Qassem',   'samer.qassem@gmail.com',   '0599-121-232', 'Architecture',           3.30, '2022-09-01'),
('Noor',    'Barghouti','noor.barghouti@gmail.com', '0599-232-343', 'Computer Science',       3.99, '2020-09-01'),
('Bilal',   'Shaheen',  'bilal.shaheen@gmail.com',  '0599-343-454', 'Mechanical Engineering', 2.80, '2023-09-01'),
('Sara',    'Atallah',  'sara.atallah@gmail.com',   '0599-454-565', 'Pharmacy',               3.50, '2022-09-01'),
('Fadi',    'Mansour',  'fadi.mansour@gmail.com',   '0599-565-676', 'Civil Engineering',      3.05, '2021-09-01');
