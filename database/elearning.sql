CREATE DATABASE IF NOT EXISTS db_elearning CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_elearning;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS activity_logs;
DROP TABLE IF EXISTS submissions;
DROP TABLE IF EXISTS assignments;
DROP TABLE IF EXISTS materials;
DROP TABLE IF EXISTS enrollments;
DROP TABLE IF EXISTS courses;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Tabel Users
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    identity_no VARCHAR(30) NULL COMMENT 'NIM / NIDN',
    role ENUM('admin', 'teacher', 'student') NOT NULL DEFAULT 'student',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    last_login_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Tabel Courses
CREATE TABLE courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    teacher_id INT NOT NULL,
    join_code CHAR(8) NOT NULL UNIQUE,
    deleted_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_courses_deleted (deleted_at),
    CONSTRAINT fk_courses_teacher FOREIGN KEY (teacher_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Tabel Enrollments
CREATE TABLE enrollments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT NOT NULL,
    student_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_enroll (course_id, student_id),
    CONSTRAINT fk_enr_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    CONSTRAINT fk_enr_student FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Tabel Materials
CREATE TABLE materials (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT NOT NULL,
    title VARCHAR(150) NOT NULL,
    description TEXT,
    stored_name VARCHAR(80) NOT NULL COMMENT 'nama acak di disk',
    original_name VARCHAR(255) NOT NULL COMMENT 'hanya untuk tampilan/unduhan',
    mime VARCHAR(100) NOT NULL,
    size INT NOT NULL,
    uploaded_by INT NOT NULL,
    deleted_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_materials_deleted (deleted_at),
    CONSTRAINT fk_mat_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    CONSTRAINT fk_mat_user FOREIGN KEY (uploaded_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Tabel Assignments
CREATE TABLE assignments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT NOT NULL,
    title VARCHAR(150) NOT NULL,
    description TEXT,
    due_at DATETIME NOT NULL,
    max_score INT NOT NULL DEFAULT 100,
    allow_late TINYINT(1) NOT NULL DEFAULT 0,
    deleted_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_assignments_deleted (deleted_at),
    CONSTRAINT fk_asg_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. Tabel Submissions
CREATE TABLE submissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    assignment_id INT NOT NULL,
    student_id INT NOT NULL,
    stored_name VARCHAR(80) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    mime VARCHAR(100) NOT NULL,
    size INT NOT NULL,
    submitted_at DATETIME NOT NULL,
    score DECIMAL(5,2) NULL,
    feedback TEXT NULL,
    graded_by INT NULL,
    graded_at DATETIME NULL,
    UNIQUE KEY uq_submission (assignment_id, student_id),
    CONSTRAINT fk_sub_asg FOREIGN KEY (assignment_id) REFERENCES assignments(id) ON DELETE CASCADE,
    CONSTRAINT fk_sub_student FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_sub_grader FOREIGN KEY (graded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. Tabel Activity Logs (Modul 05 Langkah 1)
CREATE TABLE activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    username VARCHAR(50) NULL,
    action VARCHAR(50) NOT NULL,
    detail VARCHAR(255) NULL,
    ip_address VARCHAR(45) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_logs_created (created_at),
    CONSTRAINT fk_logs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ==========================================
-- SEED DATA (Password semua akun: password123)
-- Hash dihasilkan dari password_hash('password123', PASSWORD_DEFAULT)
-- ==========================================
INSERT INTO users (id, username, password, full_name, identity_no, role, is_active) VALUES
(1, 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin Sistem', NULL, 'admin', 1),
(2, 'rina.wijaya', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Dr. Rina Wijaya', '0412058801', 'teacher', 1),
(3, 'budi.hartono', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Budi Hartono, M.Kom.', '0415098502', 'teacher', 1),
(4, 'andi.pratama', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Andi Pratama', '2311001', 'student', 1),
(5, 'bela.kusuma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Bela Kusuma', '2311002', 'student', 1),
(6, 'citra.dewi', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Citra Dewi', '2311003', 'student', 1);

INSERT INTO courses (id, code, name, description, teacher_id, join_code) VALUES
(1, 'TI-301', 'Pemrograman Web (PHP dan MySQL)', 'Membangun aplikasi web dengan arsitektur MVC murni, PDO, dan keamanan web.', 2, 'K7M2QX9A'),
(2, 'TI-205', 'Basis Data', 'Perancangan ERD, normalisasi, query SQL lanjutan, dan transaksi database.', 3, 'B4T9WE2L');

INSERT INTO enrollments (course_id, student_id) VALUES
(1, 4), (1, 5), (1, 6),
(2, 4);

INSERT INTO assignments (id, course_id, title, description, due_at, max_score, allow_late) VALUES
(1, 1, 'Tugas 1: Routing & Front Controller', 'Buat implementasi router sederhana menggunakan .htaccess dan index.php.', '2026-12-01 23:59:00', 100, 0),
(2, 1, 'Tugas 2: Implementasi CRUD dengan MVC', 'Bangun modul CRUD kategori menggunakan pola MVC murni. Sertakan skema database dan tangkapan layar setiap halaman.', '2026-12-12 23:59:00', 100, 0);