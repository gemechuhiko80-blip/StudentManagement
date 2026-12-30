
CREATE DATABASE IF NOT EXISTS student_management_system
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE student_management_system;

-- =========================================
-- 1. USERS TABLE
-- Stores administrators, teachers and students
-- =========================================

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'teacher', 'student') NOT NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    profile_image VARCHAR(255) DEFAULT NULL,
    must_change_password TINYINT(1) NOT NULL DEFAULT 0,
    last_seen_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS app_sessions (
    session_id VARCHAR(128) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    session_data MEDIUMBLOB NOT NULL,
    last_activity INT UNSIGNED NOT NULL,
    INDEX idx_app_sessions_last_activity (last_activity)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS user_profile_images (
    user_id INT UNSIGNED PRIMARY KEY,
    filename VARCHAR(255) NOT NULL,
    mime_type VARCHAR(32) NOT NULL,
    image_data MEDIUMBLOB NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_user_profile_images_user
        FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS password_reset_requests (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    requested_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    reviewed_by INT UNSIGNED DEFAULT NULL,
    reviewed_at TIMESTAMP NULL DEFAULT NULL,

    INDEX idx_password_reset_user_status (user_id, status),
    INDEX idx_password_reset_status_requested (status, requested_at),

    CONSTRAINT fk_password_reset_user
        FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE,

    CONSTRAINT fk_password_reset_reviewer
        FOREIGN KEY (reviewed_by)
        REFERENCES users(id)
        ON DELETE SET NULL
) ENGINE=InnoDB;


-- =========================================
-- 2. STUDENTS TABLE
-- Stores additional student information
-- =========================================

CREATE TABLE IF NOT EXISTS students (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL UNIQUE,
    student_number VARCHAR(50) NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    department VARCHAR(150) NOT NULL,
    year TINYINT UNSIGNED NOT NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_students_user
        FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;


-- =========================================
-- 3. COURSES TABLE
-- Stores university courses
-- =========================================

CREATE TABLE IF NOT EXISTS courses (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(30) NOT NULL UNIQUE,
    title VARCHAR(150) NOT NULL,
    credit_hours TINYINT UNSIGNED NOT NULL,
    teacher_id INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_courses_teacher
        FOREIGN KEY (teacher_id)
        REFERENCES users(id)
        ON DELETE SET NULL
) ENGINE=InnoDB;


-- =========================================
-- 4. TEACHER COURSES TABLE
-- Connects teachers with their courses
-- =========================================

CREATE TABLE IF NOT EXISTS teacher_courses (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    teacher_id INT UNSIGNED NOT NULL,
    course_id INT UNSIGNED NOT NULL,

    UNIQUE KEY unique_teacher_course (teacher_id, course_id),

    CONSTRAINT fk_teacher_courses_teacher
        FOREIGN KEY (teacher_id)
        REFERENCES users(id)
        ON DELETE CASCADE,

    CONSTRAINT fk_teacher_courses_course
        FOREIGN KEY (course_id)
        REFERENCES courses(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;


-- =========================================
-- 5. ENROLLMENTS TABLE
-- Connects students with courses
-- =========================================

CREATE TABLE IF NOT EXISTS enrollments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id INT UNSIGNED NOT NULL,
    course_id INT UNSIGNED NOT NULL,
    date DATE NOT NULL,
    status ENUM(
        'requested',
        'pending',
        'approved',
        'active',
        'rejected'
    ) DEFAULT 'requested',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    UNIQUE KEY unique_student_course (student_id, course_id),

    CONSTRAINT fk_enrollments_student
        FOREIGN KEY (student_id)
        REFERENCES users(id)
        ON DELETE CASCADE,

    CONSTRAINT fk_enrollments_course
        FOREIGN KEY (course_id)
        REFERENCES courses(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;


-- =========================================
-- 6. GRADES TABLE
-- Stores student course results
-- =========================================

CREATE TABLE IF NOT EXISTS grades (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    enrollment_id INT UNSIGNED NOT NULL UNIQUE,
    score DECIMAL(5,2) NOT NULL,
    letter ENUM('A+', 'A', 'A-', 'B+', 'B', 'C+', 'C-', 'D', 'F') NOT NULL,
    semester VARCHAR(80) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_grades_enrollment
        FOREIGN KEY (enrollment_id)
        REFERENCES enrollments(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;


-- =========================================
-- 7. ATTENDANCE TABLE
-- Stores student attendance records
-- =========================================

CREATE TABLE IF NOT EXISTS attendance (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    enrollment_id INT UNSIGNED NOT NULL,
    attendance_date DATE NOT NULL,
    status ENUM('present', 'absent', 'late') NOT NULL,
    recorded_by INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    UNIQUE KEY unique_enrollment_date
        (enrollment_id, attendance_date),

    CONSTRAINT fk_attendance_enrollment
        FOREIGN KEY (enrollment_id)
        REFERENCES enrollments(id)
        ON DELETE CASCADE,

    CONSTRAINT fk_attendance_recorder
        FOREIGN KEY (recorded_by)
        REFERENCES users(id)
        ON DELETE RESTRICT
) ENGINE=InnoDB;


-- =========================================
-- 8. DEMO ACCOUNTS
-- Password for all three accounts: password
-- =========================================

INSERT IGNORE INTO users
    (id, name, email, password_hash, role, status)
VALUES
    (1, 'Dr. Milkesa CEO',
     'admin@sms.local',
     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
     'admin', 'active'),

    (2, 'Demo Teacher',
     'teacher@sms.local',
     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
     'teacher', 'active'),

    (3, 'Demo Student',
     'student@sms.local',
     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
     'student', 'active');


-- =========================================
-- 9. DEMO STUDENT
-- =========================================

INSERT IGNORE INTO students
    (user_id, student_number, name, email, department, year, status)
VALUES
    (3, 'ARS-CS-001',
     'Demo Student',
     'student@sms.local',
     'Computer Science',
     3,
     'active');


-- =========================================
-- 10. DEMO COURSE
-- =========================================

INSERT IGNORE INTO courses
    (id, code, title, credit_hours, teacher_id)
VALUES
    (1, 'CS101',
     'Introduction to Computer Science',
     3,
     2);


-- =========================================
-- 11. ASSIGN COURSE TO TEACHER
-- =========================================

INSERT IGNORE INTO teacher_courses
    (teacher_id, course_id)
VALUES
    (2, 1);


-- =========================================
-- 12. DEMO STUDENT ENROLLMENT
-- =========================================

INSERT IGNORE INTO enrollments
    (student_id, course_id, date, status)
VALUES
    (3, 1, CURDATE(), 'active');
