-- ================================================================
-- student_assignment_system.sql
-- ================================================================
-- Project  : Student Assignment Submission System
-- College  : Government Degree College Totakan
-- Team     : M. Ilyas, Ibadullah, Haroon Rashid
-- Step     : 2 — Database Foundation
-- ================================================================
--
-- HOW TO IMPORT:
--   1. Open XAMPP Control Panel → Start Apache & MySQL
--   2. Open browser → http://localhost/phpmyadmin
--   3. Click "Import" tab at the top
--   4. Choose this file → click "Go"
--   OR use the command line:
--      mysql -u root -p < student_assignment_system.sql
--
-- ================================================================
-- TEMPORARY ADMIN PASSWORD NOTICE
-- ================================================================
-- All three admin accounts use the temporary password: Admin@123
-- The hash below was generated with PHP password_hash() using
-- PASSWORD_BCRYPT algorithm at cost=12.
--
-- IMPORTANT: Change these passwords immediately after first login
-- when the authentication system is built in Step 3.
--
-- To verify in PHP:
--   password_verify('Admin@123', $hash_from_db)  → true
-- ================================================================

-- ──────────────────────────────────────────────────────────────
-- SAFETY: Disable foreign key checks during setup,
-- so we can drop and recreate tables in any order.
-- ──────────────────────────────────────────────────────────────
SET FOREIGN_KEY_CHECKS = 0;
SET NAMES utf8mb4;
SET time_zone = '+00:00';


-- ================================================================
-- STEP 1: Create & Select the Database
-- ================================================================

-- Drop the database if it already exists (clean slate for re-import)
DROP DATABASE IF EXISTS `student_assignment_system`;

-- Create the database
-- utf8mb4 supports all languages including Urdu and all emojis
CREATE DATABASE `student_assignment_system`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

-- Select the database for all subsequent statements
USE `student_assignment_system`;


-- ================================================================
-- STEP 2: Create Tables
-- ================================================================
-- Creation order matters for foreign key references:
--   programs → semesters → users → teachers → students
--            → subjects  → assignments → submissions


-- ────────────────────────────────────────────────────────────────
-- TABLE 1: programs
-- Stores the academic programmes offered by the college.
-- Must be created BEFORE semesters, students, subjects.
-- ────────────────────────────────────────────────────────────────
CREATE TABLE `programs` (
    `id`           INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `program_name` VARCHAR(120)    NOT NULL COMMENT 'Full programme name e.g. BS Computer Science',
    `program_code` VARCHAR(20)     NOT NULL COMMENT 'Short code e.g. BSCS, BSURDU',
    `status`       ENUM('active','inactive') NOT NULL DEFAULT 'active',
    `created_at`   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_program_code` (`program_code`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Academic programmes offered by the college';


-- ────────────────────────────────────────────────────────────────
-- TABLE 2: semesters
-- Stores semesters linked to specific programmes.
-- A semester (e.g. "3rd Semester") belongs to ONE programme.
-- ────────────────────────────────────────────────────────────────
CREATE TABLE `semesters` (
    `id`              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `semester_name`   VARCHAR(50)     NOT NULL COMMENT 'e.g. 1st Semester, 2nd Semester',
    `semester_number` TINYINT UNSIGNED NOT NULL COMMENT 'Numeric value: 1, 2, 3 … 8',
    `program_id`      INT UNSIGNED    NOT NULL COMMENT 'Which programme this semester belongs to',
    `status`          ENUM('active','inactive') NOT NULL DEFAULT 'active',
    `created_at`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    -- A programme cannot have two identical semester numbers
    UNIQUE KEY `uq_program_semester` (`program_id`, `semester_number`),

    -- FK → programs
    -- RESTRICT: Do not delete a programme that still has semesters
    CONSTRAINT `fk_semesters_program`
        FOREIGN KEY (`program_id`)
        REFERENCES `programs` (`id`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    KEY `idx_semesters_program` (`program_id`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Semesters per programme (1st–8th)';


-- ────────────────────────────────────────────────────────────────
-- TABLE 3: users
-- Master authentication table for ALL system users.
-- Role column determines which role-specific table has details.
-- ────────────────────────────────────────────────────────────────
CREATE TABLE `users` (
    `id`         INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `full_name`  VARCHAR(100)    NOT NULL COMMENT 'User\'s full name',
    `email`      VARCHAR(150)    NOT NULL COMMENT 'Login email — must be unique',
    `phone`      VARCHAR(20)     DEFAULT NULL COMMENT 'Optional phone number',
    `password`   VARCHAR(255)    NOT NULL COMMENT 'bcrypt hash — NEVER plain text',
    `role`       ENUM('admin','teacher','student') NOT NULL COMMENT 'Access role',
    `status`     ENUM('active','inactive','suspended') NOT NULL DEFAULT 'active',
    `created_at` DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP
                                          ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    -- Enforce unique emails so each person has one account
    UNIQUE KEY `uq_users_email` (`email`),
    -- Index role for fast role-based queries
    KEY `idx_users_role`   (`role`),
    KEY `idx_users_status` (`status`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Master user accounts — all roles share this table';


-- ────────────────────────────────────────────────────────────────
-- TABLE 4: teachers
-- Extended profile for users with role = 'teacher'.
-- One row per teacher. Linked 1-to-1 with users.
-- ────────────────────────────────────────────────────────────────
CREATE TABLE `teachers` (
    `id`          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `user_id`     INT UNSIGNED    NOT NULL COMMENT 'FK → users.id',
    `employee_id` VARCHAR(30)     NOT NULL COMMENT 'College employee / staff ID',
    `department`  VARCHAR(120)    DEFAULT NULL COMMENT 'Department or Programme the teacher belongs to',
    `status`      ENUM('active','inactive') NOT NULL DEFAULT 'active',
    `created_at`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP
                                           ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    -- One user can only be one teacher
    UNIQUE KEY `uq_teachers_user`     (`user_id`),
    UNIQUE KEY `uq_teachers_employee` (`employee_id`),

    -- FK → users
    -- CASCADE DELETE: if the user account is deleted, the teacher record
    -- is also removed (safe because subjects use teacher_id → teachers.id)
    CONSTRAINT `fk_teachers_user`
        FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    KEY `idx_teachers_status` (`status`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Teacher profile — extended info for teacher-role users';


-- ────────────────────────────────────────────────────────────────
-- TABLE 5: students
-- Extended profile for users with role = 'student'.
-- Links to users, programs, and semesters.
-- ────────────────────────────────────────────────────────────────
CREATE TABLE `students` (
    `id`             INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `user_id`        INT UNSIGNED    NOT NULL COMMENT 'FK → users.id',
    `roll_number`    VARCHAR(30)     NOT NULL COMMENT 'College roll number — must be unique',
    `program_id`     INT UNSIGNED    NOT NULL COMMENT 'FK → programs.id',
    `semester_id`    INT UNSIGNED    NOT NULL COMMENT 'FK → semesters.id (current semester)',
    `admission_year` YEAR            NOT NULL COMMENT 'Year of admission e.g. 2024',
    `status`         ENUM('active','inactive','graduated','expelled') NOT NULL DEFAULT 'active',
    `created_at`     DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`     DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP
                                              ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_students_user`        (`user_id`),
    UNIQUE KEY `uq_students_rollnumber`  (`roll_number`),

    -- FK → users (CASCADE: removing user removes student profile)
    CONSTRAINT `fk_students_user`
        FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    -- FK → programs (RESTRICT: do not delete a programme with enrolled students)
    CONSTRAINT `fk_students_program`
        FOREIGN KEY (`program_id`)
        REFERENCES `programs` (`id`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    -- FK → semesters (RESTRICT: do not delete a semester with enrolled students)
    CONSTRAINT `fk_students_semester`
        FOREIGN KEY (`semester_id`)
        REFERENCES `semesters` (`id`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    KEY `idx_students_program`  (`program_id`),
    KEY `idx_students_semester` (`semester_id`),
    KEY `idx_students_status`   (`status`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Student profiles — extended info for student-role users';


-- ────────────────────────────────────────────────────────────────
-- TABLE 6: subjects
-- Subjects taught in a specific programme, semester, by a teacher.
-- All managed dynamically — no PHP hardcoding.
-- ────────────────────────────────────────────────────────────────
CREATE TABLE `subjects` (
    `id`           INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `subject_name` VARCHAR(150)    NOT NULL COMMENT 'Full subject name',
    `subject_code` VARCHAR(20)     NOT NULL COMMENT 'Short code e.g. CS-301',
    `program_id`   INT UNSIGNED    NOT NULL COMMENT 'FK → programs.id',
    `semester_id`  INT UNSIGNED    NOT NULL COMMENT 'FK → semesters.id',
    `teacher_id`   INT UNSIGNED    DEFAULT NULL COMMENT 'FK → teachers.id (NULL if unassigned)',
    `credit_hours` TINYINT UNSIGNED NOT NULL DEFAULT 3 COMMENT 'Credit hours for this subject',
    `status`       ENUM('active','inactive') NOT NULL DEFAULT 'active',
    `created_at`   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP
                                           ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    -- A subject code must be unique within a programme-semester combination
    UNIQUE KEY `uq_subject_code_program_sem` (`subject_code`, `program_id`, `semester_id`),

    -- FK → programs (RESTRICT: deleting a programme with subjects is unsafe)
    CONSTRAINT `fk_subjects_program`
        FOREIGN KEY (`program_id`)
        REFERENCES `programs` (`id`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    -- FK → semesters (RESTRICT: same reason)
    CONSTRAINT `fk_subjects_semester`
        FOREIGN KEY (`semester_id`)
        REFERENCES `semesters` (`id`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    -- FK → teachers (SET NULL: if a teacher is deleted, subject becomes unassigned)
    CONSTRAINT `fk_subjects_teacher`
        FOREIGN KEY (`teacher_id`)
        REFERENCES `teachers` (`id`)
        ON UPDATE CASCADE
        ON DELETE SET NULL,

    KEY `idx_subjects_program`  (`program_id`),
    KEY `idx_subjects_semester` (`semester_id`),
    KEY `idx_subjects_teacher`  (`teacher_id`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Subjects offered per programme, semester, and teacher';


-- ────────────────────────────────────────────────────────────────
-- TABLE 7: assignments
-- Assignments created by teachers for a specific subject.
-- ────────────────────────────────────────────────────────────────
CREATE TABLE `assignments` (
    `id`            INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `subject_id`    INT UNSIGNED    NOT NULL COMMENT 'FK → subjects.id',
    `teacher_id`    INT UNSIGNED    NOT NULL COMMENT 'FK → teachers.id (who created it)',
    `title`         VARCHAR(200)    NOT NULL COMMENT 'Assignment title',
    `description`   TEXT            DEFAULT NULL COMMENT 'Detailed instructions',
    `attachment`    VARCHAR(255)    DEFAULT NULL COMMENT 'Optional file path for reference material',
    `assigned_date` DATE            NOT NULL COMMENT 'Date assignment was given',
    `due_date`      DATETIME        NOT NULL COMMENT 'Submission deadline (date + time)',
    `total_marks`   SMALLINT UNSIGNED NOT NULL DEFAULT 100 COMMENT 'Maximum marks',
    `status`        ENUM('active','inactive','archived','draft','closed') NOT NULL DEFAULT 'active'
                    COMMENT 'active=open, inactive=hidden, archived=saved, draft=not ready, closed=past deadline',
    `created_at`    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP
                                             ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),

    -- FK → subjects
    -- RESTRICT: Do not delete a subject that has assignments (data loss risk)
    CONSTRAINT `fk_assignments_subject`
        FOREIGN KEY (`subject_id`)
        REFERENCES `subjects` (`id`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    -- FK → teachers
    -- RESTRICT: Do not delete a teacher with active assignments
    CONSTRAINT `fk_assignments_teacher`
        FOREIGN KEY (`teacher_id`)
        REFERENCES `teachers` (`id`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    KEY `idx_assignments_subject`  (`subject_id`),
    KEY `idx_assignments_teacher`  (`teacher_id`),
    KEY `idx_assignments_due_date` (`due_date`),
    KEY `idx_assignments_status`   (`status`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Assignments created by teachers';


-- ────────────────────────────────────────────────────────────────
-- TABLE 8: submissions
-- Student submissions for a specific assignment.
-- Business rule: One student = one active submission per assignment.
-- Re-submissions can be handled by updating the existing row.
-- ────────────────────────────────────────────────────────────────
CREATE TABLE `submissions` (
    `id`            INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `assignment_id` INT UNSIGNED    NOT NULL COMMENT 'FK → assignments.id',
    `student_id`    INT UNSIGNED    NOT NULL COMMENT 'FK → students.id',
    `file_name`     VARCHAR(255)    NOT NULL COMMENT 'Original uploaded file name',
    `file_path`     VARCHAR(500)    NOT NULL COMMENT 'Server path to the stored file',
    `submitted_at`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Submission timestamp',
    `status`        ENUM('submitted','late','graded','resubmitted')
                    NOT NULL DEFAULT 'submitted'
                    COMMENT 'submitted=on time, late=after deadline, graded=marks given',
    `marks`         SMALLINT UNSIGNED DEFAULT NULL COMMENT 'Marks awarded (NULL until graded)',
    `feedback`      TEXT            DEFAULT NULL COMMENT 'Teacher written feedback',
    `graded_at`     DATETIME        DEFAULT NULL COMMENT 'When grading was done',
    `graded_by`     INT UNSIGNED    DEFAULT NULL COMMENT 'FK → users.id (the teacher who graded)',
    `created_at`    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP
                                             ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),

    -- UNIQUE CONSTRAINT: One student can have only ONE submission per assignment.
    -- To re-submit, the system updates the existing row rather than inserting a new one.
    -- This prevents accidental duplicate submissions.
    UNIQUE KEY `uq_submission_student_assignment` (`assignment_id`, `student_id`),

    -- FK → assignments
    -- RESTRICT: Do not delete an assignment that has submissions (academic record)
    CONSTRAINT `fk_submissions_assignment`
        FOREIGN KEY (`assignment_id`)
        REFERENCES `assignments` (`id`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    -- FK → students
    -- RESTRICT: Do not delete a student who has submissions (academic record)
    CONSTRAINT `fk_submissions_student`
        FOREIGN KEY (`student_id`)
        REFERENCES `students` (`id`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    -- FK → users (the grader — a teacher's user account)
    -- SET NULL: if the teacher user account is removed, keep the grade but clear who did it
    CONSTRAINT `fk_submissions_graded_by`
        FOREIGN KEY (`graded_by`)
        REFERENCES `users` (`id`)
        ON UPDATE CASCADE
        ON DELETE SET NULL,

    KEY `idx_submissions_assignment` (`assignment_id`),
    KEY `idx_submissions_student`    (`student_id`),
    KEY `idx_submissions_status`     (`status`),
    KEY `idx_submissions_graded_by`  (`graded_by`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Student work submissions — one row per student per assignment';


-- ================================================================
-- STEP 3: Re-enable foreign key checks
-- ================================================================
SET FOREIGN_KEY_CHECKS = 1;


-- ================================================================
-- STEP 4: Insert Sample / Seed Data
-- ================================================================


-- ────────────────────────────────────────────────────────────────
-- 4a. Programs
-- Five official programmes of Government Degree College Totakan
-- ────────────────────────────────────────────────────────────────
INSERT INTO `programs` (`program_name`, `program_code`, `status`) VALUES
('BS Computer Science', 'BSCS',  'active'),
('BS Urdu',             'BSURDU','active'),
('BS Mathematics',      'BSMATH','active'),
('AD',                  'AD',    'active'),
('ADS',                 'ADS',   'active');


-- ────────────────────────────────────────────────────────────────
-- 4b. Semesters
-- BS programmes (BSCS=1, BSURDU=2, BSMATH=3) have 8 semesters.
-- AD (id=4) and ADS (id=5) are associate degree programmes — 4 semesters.
-- Semester names follow standard Pakistani university naming convention.
-- ────────────────────────────────────────────────────────────────

-- BS Computer Science (program_id = 1) — 8 semesters
INSERT INTO `semesters` (`semester_name`, `semester_number`, `program_id`, `status`) VALUES
('1st Semester', 1, 1, 'active'),
('2nd Semester', 2, 1, 'active'),
('3rd Semester', 3, 1, 'active'),
('4th Semester', 4, 1, 'active'),
('5th Semester', 5, 1, 'active'),
('6th Semester', 6, 1, 'active'),
('7th Semester', 7, 1, 'active'),
('8th Semester', 8, 1, 'active');

-- BS Urdu (program_id = 2) — 8 semesters
INSERT INTO `semesters` (`semester_name`, `semester_number`, `program_id`, `status`) VALUES
('1st Semester', 1, 2, 'active'),
('2nd Semester', 2, 2, 'active'),
('3rd Semester', 3, 2, 'active'),
('4th Semester', 4, 2, 'active'),
('5th Semester', 5, 2, 'active'),
('6th Semester', 6, 2, 'active'),
('7th Semester', 7, 2, 'active'),
('8th Semester', 8, 2, 'active');

-- BS Mathematics (program_id = 3) — 8 semesters
INSERT INTO `semesters` (`semester_name`, `semester_number`, `program_id`, `status`) VALUES
('1st Semester', 1, 3, 'active'),
('2nd Semester', 2, 3, 'active'),
('3rd Semester', 3, 3, 'active'),
('4th Semester', 4, 3, 'active'),
('5th Semester', 5, 3, 'active'),
('6th Semester', 6, 3, 'active'),
('7th Semester', 7, 3, 'active'),
('8th Semester', 8, 3, 'active');

-- AD (program_id = 4) — 4 semesters (2-year Associate Degree)
INSERT INTO `semesters` (`semester_name`, `semester_number`, `program_id`, `status`) VALUES
('1st Semester', 1, 4, 'active'),
('2nd Semester', 2, 4, 'active'),
('3rd Semester', 3, 4, 'active'),
('4th Semester', 4, 4, 'active');

-- ADS (program_id = 5) — 4 semesters (2-year Associate Degree in Science)
INSERT INTO `semesters` (`semester_name`, `semester_number`, `program_id`, `status`) VALUES
('1st Semester', 1, 5, 'active'),
('2nd Semester', 2, 5, 'active'),
('3rd Semester', 3, 5, 'active'),
('4th Semester', 4, 5, 'active');


-- ────────────────────────────────────────────────────────────────
-- 4c. Admin User Accounts
--
-- TEMPORARY PASSWORD: Admin@123
--
-- This is a valid PHP password_hash() bcrypt hash (cost=10) for
-- the string "Admin@123".
--
-- HOW TO VERIFY:
--   PHP: password_verify('Admin@123', '<hash_below>') === true
--
-- IMPORTANT: Replace these passwords via the admin panel after
-- the authentication system is implemented in Step 3.
--
-- The hash below was generated using:
--   password_hash('Admin@123', PASSWORD_BCRYPT)
-- ────────────────────────────────────────────────────────────────
INSERT INTO `users` (`full_name`, `email`, `phone`, `password`, `role`, `status`) VALUES
(
    'Ibad Ullah',
    'ibadullah@gdctotakan.edu.pk',
    NULL,
    -- bcrypt hash of "Admin@123" (PASSWORD_BCRYPT, cost=10)
    '$2y$12$1RDFP74HwxbRJPau3qdBJO98P3T9Pmv2knm4LqZjzAU/roBJdcqIm',
    'admin',
    'active'
),
(
    'Muhammad Ilyas',
    'muhammadilyas@gdctotakan.edu.pk',
    NULL,
    '$2y$12$1RDFP74HwxbRJPau3qdBJO98P3T9Pmv2knm4LqZjzAU/roBJdcqIm',
    'admin',
    'active'
),
(
    'Haroon Rashid',
    'haroonrashid@gdctotakan.edu.pk',
    NULL,
    '$2y$12$1RDFP74HwxbRJPau3qdBJO98P3T9Pmv2knm4LqZjzAU/roBJdcqIm',
    'admin',
    'active'
);


-- ────────────────────────────────────────────────────────────────
-- 4d. Teacher Accounts & Profiles (Step 6 Foundation)
-- Password for all seed teachers: Admin@123
-- ────────────────────────────────────────────────────────────────
INSERT INTO `users` (`id`, `full_name`, `email`, `phone`, `password`, `role`, `status`) VALUES
(
    4,
    'Prof. Tariq Ahmad',
    'tariqahmad@gdctotakan.edu.pk',
    '0345-1234567',
    '$2y$12$1RDFP74HwxbRJPau3qdBJO98P3T9Pmv2knm4LqZjzAU/roBJdcqIm',
    'teacher',
    'active'
),
(
    5,
    'Dr. Nisar Muhammad',
    'nisarmuhammad@gdctotakan.edu.pk',
    '0333-9876543',
    '$2y$12$1RDFP74HwxbRJPau3qdBJO98P3T9Pmv2knm4LqZjzAU/roBJdcqIm',
    'teacher',
    'active'
);

INSERT INTO `teachers` (`id`, `user_id`, `employee_id`, `department`, `status`) VALUES
(1, 4, 'EMP-T101', 'Computer Science', 'active'),
(2, 5, 'EMP-T102', 'Mathematics', 'active');


-- ────────────────────────────────────────────────────────────────
-- 4e. Student Accounts & Profiles
-- Password for seed students: Admin@123
-- ────────────────────────────────────────────────────────────────
INSERT INTO `users` (`id`, `full_name`, `email`, `phone`, `password`, `role`, `status`) VALUES
(
    6,
    'Asad Khan',
    'asadkhan@gdctotakan.edu.pk',
    '0300-1122334',
    '$2y$12$1RDFP74HwxbRJPau3qdBJO98P3T9Pmv2knm4LqZjzAU/roBJdcqIm',
    'student',
    'active'
),
(
    7,
    'Bilal Ahmad',
    'bilalahmad@gdctotakan.edu.pk',
    '0312-5566778',
    '$2y$12$1RDFP74HwxbRJPau3qdBJO98P3T9Pmv2knm4LqZjzAU/roBJdcqIm',
    'student',
    'active'
);

INSERT INTO `students` (`id`, `user_id`, `roll_number`, `program_id`, `semester_id`, `admission_year`, `status`) VALUES
(1, 6, 'CS-2024-001', 1, 3, 2024, 'active'),
(2, 7, 'MATH-2024-001', 3, 17, 2024, 'active');


-- ────────────────────────────────────────────────────────────────
-- 4f. Assigned Academic Subjects
-- Taught by teacher_id 1 (Prof. Tariq Ahmad) & teacher_id 2 (Dr. Nisar)
-- ────────────────────────────────────────────────────────────────
INSERT INTO `subjects` (`id`, `subject_name`, `subject_code`, `program_id`, `semester_id`, `teacher_id`, `credit_hours`, `status`) VALUES
(1, 'Data Structures & Algorithms', 'CS-301', 1, 3, 1, 4, 'active'),
(2, 'Database Management Systems', 'CS-501', 1, 5, 1, 3, 'active'),
(3, 'Introduction to Computing',    'CS-101', 5, 29, 1, 3, 'active'),
(4, 'Calculus & Analytical Geometry', 'MATH-101', 3, 17, 2, 3, 'active'),
(5, 'Linear Algebra',                 'MATH-201', 3, 19, 2, 3, 'active');


-- ────────────────────────────────────────────────────────────────
-- 4g. Academic Assignments (Teacher-scoped)
-- ────────────────────────────────────────────────────────────────
INSERT INTO `assignments` (`id`, `subject_id`, `teacher_id`, `title`, `description`, `attachment`, `assigned_date`, `due_date`, `total_marks`, `status`) VALUES
(
    1,
    1,
    1,
    'Binary Search Tree Implementation',
    'Implement a BST in C++ with Insert, Delete, and Inorder Traversal methods.',
    'uploads/assignments/asg_bst_guidelines.pdf',
    CURDATE(),
    DATE_ADD(CURDATE(), INTERVAL 14 DAY),
    20,
    'active'
),
(
    2,
    2,
    1,
    'Relational Schema Design & Normalization',
    'Design a relational model up to 3NF for a university library management system.',
    NULL,
    CURDATE(),
    DATE_ADD(CURDATE(), INTERVAL 21 DAY),
    25,
    'active'
),
(
    3,
    3,
    1,
    'Computing History & Architecture',
    'Write a 4-page report on Von Neumann vs Harvard computer architecture.',
    NULL,
    DATE_SUB(CURDATE(), INTERVAL 30 DAY),
    DATE_SUB(CURDATE(), INTERVAL 10 DAY),
    15,
    'closed'
),
(
    4,
    4,
    2,
    'Limits & Continuity Problem Set',
    'Solve all exercises from Chapter 2 of Thomas Calculus.',
    NULL,
    CURDATE(),
    DATE_ADD(CURDATE(), INTERVAL 10 DAY),
    20,
    'active'
);


-- ────────────────────────────────────────────────────────────────
-- 4h. Student Submissions (Scoped to assignments)
-- ────────────────────────────────────────────────────────────────
INSERT INTO `submissions` (`id`, `assignment_id`, `student_id`, `file_name`, `file_path`, `submitted_at`, `status`, `marks`, `feedback`, `graded_at`, `graded_by`) VALUES
(
    1,
    1,
    1,
    'bst_implementation_asad.cpp',
    'uploads/submissions/bst_implementation_asad.cpp',
    NOW(),
    'submitted',
    NULL,
    NULL,
    NULL,
    NULL
),
(
    2,
    3,
    1,
    'computer_architecture_report_asad.pdf',
    'uploads/submissions/computer_architecture_report_asad.pdf',
    DATE_SUB(NOW(), INTERVAL 12 DAY),
    'graded',
    14,
    'Well researched report. Good comparison table between Von Neumann and Harvard architectures.',
    DATE_SUB(NOW(), INTERVAL 8 DAY),
    4
);


-- ================================================================
-- DATABASE SETUP COMPLETE
-- ================================================================
-- Summary:
--   Database   : student_assignment_system
--   Tables     : 8 tables (programs, semesters, users, teachers,
--                students, subjects, assignments, submissions)
--   Programs   : 5 (BSCS, BSURDU, BSMATH, AD, ADS)
--   Semesters  : 36 total (8+8+8+4+4)
--   Admins     : 3 (Ibad Ullah, Muhammad Ilyas, Haroon Rashid)
--   Teachers   : 2 (Prof. Tariq Ahmad, Dr. Nisar Muhammad)
--   Students   : 2 (Asad Khan, Bilal Ahmad)
--   Subjects   : 5 assigned courses
--   Assignments: 4 sample tasks
--   Submissions: 2 student submissions (1 pending review, 1 graded)
--   Password   : Admin@123 (for all accounts)
-- ================================================================


-- ================================================================
-- STEP 13 — NOTIFICATION SYSTEM
-- ================================================================
-- TABLE: notifications
-- In-app notifications for students, teachers, and admins.
-- Uses IF NOT EXISTS so this block is safe to re-run.
-- ================================================================

CREATE TABLE IF NOT EXISTS `notifications` (
    `id`         INT UNSIGNED   NOT NULL AUTO_INCREMENT,
    `user_id`    INT UNSIGNED   NOT NULL COMMENT 'FK → users.id (recipient)',
    `title`      VARCHAR(160)   NOT NULL COMMENT 'Short notification headline',
    `message`    TEXT           NOT NULL COMMENT 'Full notification body',
    `type`       ENUM(
                     'assignment_new',
                     'assignment_due',
                     'submission_received',
                     'grade_released',
                     'system',
                     'info'
                 ) NOT NULL DEFAULT 'info'
                 COMMENT 'Category used to pick icon/colour',
    `related_id` INT UNSIGNED   DEFAULT NULL COMMENT 'Optional FK to related row (assignment/submission id)',
    `link`       VARCHAR(255)   DEFAULT NULL COMMENT 'Optional URL to navigate to on click',
    `is_read`    TINYINT(1)     NOT NULL DEFAULT 0 COMMENT '0=unread, 1=read',
    `created_at` DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    KEY `idx_notif_user_id`  (`user_id`),
    KEY `idx_notif_is_read`  (`user_id`, `is_read`),
    KEY `idx_notif_created`  (`created_at`),

    CONSTRAINT `fk_notifications_user`
        FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='In-app notifications for all user roles';

SET FOREIGN_KEY_CHECKS = 1;
