CREATE DATABASE IF NOT EXISTS enrollment;
USE enrollment;

CREATE TABLE IF NOT EXISTS student (
    student_id INT AUTO_INCREMENT PRIMARY KEY,
    student_name VARCHAR(255) NOT NULL,
    student_email VARCHAR(255) UNIQUE NOT NULL,
    student_course VARCHAR(20) NOT NULL,
    student_picture VARCHAR(255) NOT NULL
);

CREATE TABLE IF NOT EXISTS faculty (
    faculty_id INT AUTO_INCREMENT PRIMARY KEY,
    faculty_name VARCHAR(255) NOT NULL,
    faculty_email VARCHAR(255) UNIQUE NOT NULL
);

CREATE TABLE IF NOT EXISTS subject (
    subject_id INT AUTO_INCREMENT PRIMARY KEY,
    subject_code VARCHAR(20) NOT NULL,
    subject_name VARCHAR(255) NOT NULL,
    schedule_day VARCHAR(50) NOT NULL,
    schedule_time VARCHAR(50) NOT NULL
);

CREATE TABLE IF NOT EXISTS faculty_subject_assignment (
    assignment_id INT AUTO_INCREMENT PRIMARY KEY,
    faculty_id INT NOT NULL,
    subject_id INT NOT NULL,
    FOREIGN KEY (faculty_id) REFERENCES faculty (faculty_id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subject (subject_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS enrollment (
    enrollment_id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    subject_id INT NOT NULL,
    enrollment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES student (student_id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subject (subject_id) ON DELETE CASCADE,
    UNIQUE (student_id, subject_id)
);

INSERT IGNORE INTO student (student_name, student_email, student_course, student_picture) VALUES 
('Maria Danika J. Dela Cruz', 'mdjdelacruz@gmail.com', 'BSIT', 'uploads/maria.jpg'),
('Juan Karlo L. Gimenez', 'jklgimenez@gmail.com', 'BTVTED', 'uploads/juan.jpg'),
('Elena Mae A. Reyes', 'emareyes@gmail.com', 'BSNED', 'uploads/elena.jpg'),
('Jhon Mark B. Santos', 'jmbsantos@email.com', 'BSIT', 'uploads/mark.jpg');

INSERT IGNORE INTO faculty (faculty_name, faculty_email) VALUES 
('Dr. Ricardo Garcia', 'rgarcia@univ.edu.ph'),
('Prof. Sarah Jimenez', 'sjimenez@univ.edu.ph'),
('Engr. Antonio Luna', 'aluna@univ.edu.ph');

INSERT IGNORE INTO subject (subject_code, subject_name, schedule_day, schedule_time) VALUES 
('IT226', 'Web Development 2', 'Mon, Wed', '09:00 AM - 10:30 AM'),
('STS101', 'Science, Technology, and Society', 'Tue, Thu', '01:30 PM - 03:00 PM'),
('MATH121', 'Calculus 1', 'Fri', '08:00 AM - 11:00 AM'),
('ETHICS1', 'Ethics', 'Mon, Wed', '01:00 PM - 02:30 PM'),
('PATHFIT1', 'Movement Competency', 'Sat', '07:00 AM - 09:00 AM');

INSERT IGNORE INTO faculty_subject_assignment (faculty_id, subject_id) VALUES 
(1, 1), 
(2, 2), 
(3, 3), 
(2, 4); 

INSERT IGNORE INTO enrollment (student_id, subject_id) VALUES 
(1, 1),
(1, 2), 
(2, 1),
(3, 3),
(4, 1); 