# Student Assignment Submission System

> **College:** Government Degree College Totakan  
> **Final Year Project (FYP)**  
> **Project Developers & System Administrators:**  
> 1. **Ibad Ullah**  
> 2. **Muhammad Ilyas**  
> 3. **Haroon Rashid**  

---

## 1. Project Title
**Student Assignment Submission System** (Web-Based Academic Coursework Portal for Government Degree College Totakan).

---

## 2. Project Overview
This is a web portal built for **Government Degree College Totakan** so that assignments stop living on paper and in WhatsApp groups. Teachers create assignments, students submit them online, and teachers grade them with feedback — all in one place, with separate panels for admin, teachers, and students.

It covers all the college's programs:
- **BS Computer Science (BSCS)** — 8 Semesters
- **BS Urdu (BSURDU)** — 8 Semesters
- **BS Mathematics (BSMATH)** — 8 Semesters
- **Associate Degree (AD)** — 4 Semesters
- **Associate Degree in Science (ADS)** — 4 Semesters

---

## 3. Problem Statement
At the moment, assignments at the college run on paper handouts, WhatsApp groups, and email. That causes real problems every semester: paper copies get lost or damaged, and nobody can prove when something was submitted; the admin has no way to see who assigned what or who submitted on time; students hardly ever get proper written feedback or a record of their grades; deadlines from different subjects clash with no reminders; and keeping paper records for audits is a headache.

This project replaces that whole manual process with one system where everything is recorded, timestamped, and visible to the right people.

---

## 4. Project Objectives
1. Put the whole assignment process online — from creating an assignment to grading it.
2. Give admin, teachers, and students their own separate panels, so everyone only sees what concerns them.
3. Tie programs, semesters, subjects, and teachers together, so students only see coursework for their own syllabus.
4. Handle file uploads safely — check file type, size, and extension before accepting anything.
5. Send in-app notifications for new assignments, near deadlines, and released grades.
6. Keep it simple: plain PHP 8+, PDO, MySQL, HTML, CSS, and Bootstrap 5 — no heavy frameworks or build tools.

---

## 5. Main Features
- **Administrator Panel:**
  - Real-time institutional dashboard metrics (Total Students, Teachers, Programs, Subjects, Assignments, Submissions).
  - Program & Semester management with active/inactive statuses.
  - Subject catalog with teacher assignment and semester binding.
  - Student & Faculty record management, status toggling, and profile updates.
  - Academic-wide coursework and submission monitoring with pagination and search.
  - Institution-wide notification logging.
- **Teacher Portal:**
  - Faculty dashboard with subject count, assignment count, submissions, pending grading, and graded metrics.
  - Subject oversight (only showing assigned subjects).
  - Assignment creation with file attachment uploads (PDF, DOC, DOCX, PPT, PPTX, TXT, ZIP).
  - Submission evaluation, point allocation, and detailed student feedback.
  - Secure authenticated download of student submitted files.
- **Student Portal:**
  - Personalized dashboard scoped to the student's enrolled Program and Semester.
  - Subject list with designated instructors.
  - Assignment view with deadline indicators (Active, Overdue, Submitted, Graded).
  - Coursework submission form with single-file attachment and submission remarks.
  - Gradebook ("Marks & Feedback") displaying earned marks, total marks, percentage, and teacher comments.
  - In-app notification center for deadlines and released grades.
- **System-Wide Capabilities:**
  - Server-side pagination with query parameter retention.
  - Multi-parameter search and filtering.
  - CLI-driven deadline reminder script (`deadline_reminder.php`).
  - Mobile responsive drawer sidebar and touch-friendly interface.

---

## 6. Technologies Used
- **Frontend:** HTML5, CSS3, Bootstrap 5.3.2 (via CDN), Bootstrap Icons 1.11.3, Vanilla JavaScript.
- **Backend:** PHP 8.2+ (Pure Procedural/Modular OOP PHP, No heavy frameworks).
- **Database:** MySQL 8.0+ / MariaDB 10.4+ (Managed via phpMyAdmin).
- **Database Access:** PHP Data Objects (PDO) with strict parameterized prepared statements.
- **Local Server Environment:** XAMPP (Apache + MySQL + PHP).
- **IDE:** VS Code.

---

## 7. System Requirements
### Hardware Requirements
- **Processor:** 1.6 GHz dual-core or faster.
- **RAM:** Minimum 2 GB (4 GB recommended).
- **Disk Space:** 500 MB free hard drive space (for XAMPP and coursework uploads).
- **Display:** 1024x768 minimum resolution (fully responsive from 360px mobile to 1920px desktop).

### Software Requirements
- **Operating System:** Windows 10/11, macOS, or Linux.
- **Web Server:** Apache 2.4+ (via XAMPP).
- **PHP:** PHP 8.0 or higher (PHP 8.2+ recommended with `pdo_mysql`, `fileinfo`, `mbstring` extensions enabled).
- **Database:** MySQL 5.7+ or MariaDB 10.4+.
- **Web Browser:** Google Chrome, Mozilla Firefox, Microsoft Edge, or Safari (Modern Evergreen Browser).

---

## 8. Project Folder Structure
```
student-assignment-system/
│
├── index.php                  # Public college landing page
├── login.php                  # Unified secure login handler
├── register.php               # Student and teacher registration
├── logout.php                 # Session destruction & redirect
├── deadline_reminder.php      # CLI deadline notification generator
├── README.md                  # System manual and instructions
│
├── config/
│   └── database.php           # PDO database connection & constants
│
├── includes/
│   ├── auth.php               # Session, authentication, and RBAC helpers
│   ├── header.php             # Public HTML <head> markup
│   ├── footer.php             # Public footer & script includes
│   ├── navbar.php             # Public navigation bar
│   ├── notifications.php      # In-app notification dispatch & query engine
│   └── pagination.php         # Server-side pagination link generator
│
├── admin/                     # Administrator Module
│   ├── dashboard.php          # Admin analytics & metrics
│   ├── programs.php           # Degree program management
│   ├── semesters.php          # Academic semester management
│   ├── subjects.php           # Subject creation & teacher assignment
│   ├── teachers.php           # Faculty account management
│   ├── students.php           # Student registration & semester assignment
│   ├── users.php              # Comprehensive user accounts catalog
│   ├── assignments.php        # System-wide assignments monitoring
│   ├── submissions.php        # System-wide submission audit log
│   ├── notifications.php      # Admin notifications view
│   ├── profile.php            # Administrator profile settings
│   ├── settings.php           # College profile & system parameters
│   └── includes/
│       ├── admin_header.php   # Admin <head> & CSS includes
│       ├── admin_footer.php   # Admin footer scripts
│       ├── admin_sidebar.php  # Admin navigation menu
│       └── admin_topbar.php   # Admin topbar with user chip & alerts
│
├── teacher/                   # Faculty / Teacher Module
│   ├── dashboard.php          # Teacher analytics & quick stats
│   ├── subjects.php           # Teacher's assigned subjects
│   ├── assignments.php        # Teacher's assignment list & filter
│   ├── create_assignment.php  # Assignment authoring & file upload
│   ├── edit_assignment.php    # Assignment updating & deadline adjustment
│   ├── view_assignment.php    # Assignment detail & submitted work list
│   ├── submissions.php        # Submissions awaiting review
│   ├── grade_submission.php   # Submission grading & feedback entry
│   ├── download_assignment.php# Teacher assignment attachment download
│   ├── download_submission.php# Student submitted coursework download
│   ├── notifications.php      # Teacher notifications center
│   ├── profile.php            # Faculty profile details
│   └── includes/
│       ├── teacher_header.php # Faculty layout header
│       ├── teacher_footer.php # Faculty layout footer
│       ├── teacher_sidebar.php# Faculty navigation sidebar
│       ├── teacher_topbar.php # Faculty topbar
│       └── upload_helper.php  # Secure upload processing helper
│
├── student/                   # Student Module
│   ├── dashboard.php          # Student academic overview & metrics
│   ├── subjects.php           # Enrolled subjects & teacher directory
│   ├── assignments.php        # Enrolled coursework with status filter
│   ├── view_assignment.php    # Assignment guidelines & upload button
│   ├── submit_assignment.php  # Assignment submission upload form
│   ├── submissions.php        # Student submission archive
│   ├── marks_feedback.php     # Gradebook with teacher feedback
│   ├── download_assignment.php# Authenticated assignment download
│   ├── download_submission.php# Authenticated submission review download
│   ├── notifications.php      # Student notifications center
│   ├── profile.php            # Student profile & academic details
│   └── includes/
│       ├── student_header.php # Student layout header
│       ├── student_footer.php # Student layout footer
│       ├── student_sidebar.php# Student navigation sidebar
│       └── student_topbar.php # Student topbar
│
├── assets/
│   ├── css/
│   │   ├── style.css          # Main theme tokens, reset, & admin styles
│   │   ├── teacher.css        # Teacher panel purple accent overrides
│   │   └── student.css        # Student panel emerald accent overrides
│   └── js/
│       └── script.js          # Client-side validation & UI triggers
│
├── uploads/
│   ├── .htaccess              # Prevents direct PHP script execution
│   ├── assignments/           # Teacher assignment attachments
│   └── submissions/           # Student submission coursework files
│
├── database/
│   ├── student_assignment_system.sql  # Complete schema, triggers, & seed data
│   ├── add_notifications.sql          # Standalone notification schema
│   └── db_test.php                    # Automated database diagnostic script
│
└── docs/                      # Comprehensive Documentation (FYP Pack)
    ├── FYP_Report.md          # Complete academic final year project report
    ├── diagrams.md            # System architecture, ER, DFD, & workflow diagrams
    ├── Testing_Report.md      # Detailed test matrix & execution log
    ├── Viva_Questions.md      # 45+ Comprehensive Viva examination Q&A
    ├── Presentation_Outline.md# 15-Slide project presentation guide
    └── Final_Checklist.md     # System verification checklist
```

---

## 9. Installation Instructions
1. Download or clone the project repository.
2. Locate your XAMPP installation directory (normally `C:\xampp\`).
3. Copy or move the `student-assignment-system` folder into the `htdocs` directory:
   ```
   C:\xampp\htdocs\student-assignment-system\
   ```
4. Verify directory permissions on `uploads/` (`uploads/assignments/` and `uploads/submissions/`) to ensure the web server has write permissions.

---

## 10. XAMPP Configuration
1. Open the **XAMPP Control Panel** with administrative rights.
2. Ensure Apache and MySQL ports are available:
   - Apache default: Port 80, 443.
   - MySQL default: Port 3306.
3. Start both the **Apache** and **MySQL** services.
4. Verify PHP configuration by checking that `extension=pdo_mysql` and `extension=fileinfo` are active in `C:\xampp\php\php.ini` (standard XAMPP installations enable these by default).

---

## 11. Database Import Instructions (phpMyAdmin)
1. Start **Apache** and **MySQL** in XAMPP Control Panel.
2. Open your web browser and navigate to phpMyAdmin:
   ```
   http://localhost/phpmyadmin/
   ```
3. Click on the **Import** tab at the top.
4. Click **Choose File** and select the database schema file:
   ```
   d:\project\student-assignment-system\database\student_assignment_system.sql
   ```
   *(Or browse to `database/student_assignment_system.sql` inside the project folder).*
5. Click **Go** at the bottom of the page.
6. Verify that all tables (`users`, `programs`, `semesters`, `students`, `teachers`, `subjects`, `assignments`, `submissions`, `notifications`) are created and populated.

---

## 12. Database Configuration
The database connection is configured in `config/database.php`:
```php
define('DB_HOST', '127.0.0.1');                 // Loopback connection (with localhost fallback)
define('DB_PORT', 3306);                        // MySQL port
define('DB_NAME', 'student_assignment_system'); // Target database
define('DB_USER', 'root');                      // Local XAMPP MySQL user
define('DB_PASS', '');                          // Local XAMPP MySQL password
define('DB_CHARSET', 'utf8mb4');                // Full Unicode encoding
```
If your local MySQL root password is non-empty, configure `DB_PASS` in `config/database.php`.

---

## 13. How to Run the Website (One-Click)
### Option A: One-Click Startup Script (Recommended)
Double-click `start-website.bat` in the project root:
```
d:\project\start-website.bat
```
This automatically verifies PHP, checks port 8000, starts the PHP development server, and opens your browser directly to:
```
http://127.0.0.1:8000/
```

### Option B: XAMPP Apache
Start Apache & MySQL in XAMPP and open:
```
http://localhost/student-assignment-system/
```

> **WARNING:** Do NOT use VS Code Live Server (`http://127.0.0.1:5500/`) to run PHP scripts. Live Server is a static file server and cannot execute PHP or connect to MySQL.

---

## 14. Testing Registration & Login Workflow
1. **Student Registration:**
   - Go to `register.php`.
   - Select **Register As: Student**.
   - Fill in Full Name, Email, Phone, Roll Number, Admission Year, Program (e.g. BS Computer Science), and Semester (e.g. 1st Semester).
   - Submit the form. All details are saved permanently across `users` and `students` tables via a database transaction.
2. **Student Login:**
   - Go to `login.php`.
   - Sign in using your registered email and password.
   - The system verifies the bcrypt hash and redirects directly to `student/dashboard.php`.
3. **Teacher Registration & Login:**
   - Go to `register.php` and select **Register As: Teacher**.
   - Enter Employee ID and Department.
   - After creation, sign in to access `teacher/dashboard.php`.

---

## 15. User Workflows
### Administrator Workflow:
1. Log in via `login.php` with admin credentials.
2. Review system metrics on `admin/dashboard.php`.
3. Configure Programs (e.g., BSCS) and Semesters (1st–8th).
4. Review and approve registered Teachers and Students.
5. Create Subjects and link them to their Program, Semester, and assigned Faculty.
6. Audit assignments and monitor submission flow.

### Teacher Workflow:
1. Log in via `login.php` using teacher credentials (e.g., `tariqahmad@gdctotakan.edu.pk`).
2. View assigned subjects in `teacher/subjects.php`.
3. Click **Create Assignment**, enter title, description, total marks, due date, and upload instructional material.
4. Receive notifications when students submit coursework.
5. Open `teacher/submissions.php`, download student work, input marks, and write evaluation remarks.

### Student Workflow:
1. Register account via `register.php` (Select role: Student).
2. Contact Admin to verify Program and Semester allocation.
3. Log in via `login.php` (e.g., `asadkhan@gdctotakan.edu.pk`).
4. View enrolled subjects and current assignments on `student/dashboard.php`.
5. Open assignment details, download teacher attachments, and submit completed coursework before the deadline.
6. Receive real-time alerts when marks and feedback are posted by the instructor.

---

## 16. Security Features
1. **SQL Injection Immunization:** 100% of database queries utilize PDO prepared statements with parameter binding.
2. **Password Cryptography:** Passwords hashed with standard `password_hash(..., PASSWORD_BCRYPT)` with cost factor 12.
3. **Cross-Site Request Forgery (CSRF):** Cryptographic session tokens validated on all state-altering POST requests.
4. **Session Fixation Prevention:** Session identifiers regenerated using `session_regenerate_id(true)` upon successful authentication.
5. **Strict Role-Based Access Control:** Every restricted page invokes `requireRole()` to ensure absolute boundary enforcement.
6. **Cross-Site Scripting (XSS) Mitigation:** All user inputs escaped with `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
7. **Secure File Upload Pipeline:** Strict extension whitelisting, MIME-type inspection via PHP `finfo`, file renaming to prevent collisions, and directory execution blocking via `.htaccess`.
8. **Path Traversal Protection:** Absolute path resolution and directory boundary validation (`realpath()`) before serving downloads.

---

## 17. Known Limitations
1. **Local Mail Server:** In local XAMPP environments, notifications are delivered strictly within the application database; external SMTP email delivery requires a live mail transport configuration.
2. **Single-File Submissions:** Current assignment submission accepts one file attachment per submission attempt (archive files such as `.zip` may be used for multi-file deliverables).
3. **Plagiarism Detection:** The system provides full submission archiving and timestamping, but does not include third-party automated plagiarism checking (e.g., Turnitin API).
4. **Automated Reminders Schedule:** In local development, `deadline_reminder.php` must be executed via CLI or Windows Task Scheduler rather than a native Linux cron daemon.

---

## 18. Troubleshooting Instructions
| Symptom | Probable Cause | Remediation |
|---------|----------------|-------------|
| Browser displays directory listing or raw PHP | Opened via file:// or Live Server | Use `http://localhost/student-assignment-system/` via XAMPP Apache |
| "Database connection failed" | MySQL stopped or wrong credentials | Start MySQL in XAMPP; verify `config/database.php` password |
| Blank white screen on loading | PHP error with error display disabled | Review `C:\xampp\php\logs\php_error_log` |
| "Access Denied" or redirect to login | Session expired or role mismatch | Log in with an account having the required role |
| Student sees no assignments | Student has no program/semester assigned | Log in as Admin -> Students -> Edit student -> assign Program & Semester |
| File upload fails | File exceeds 10MB or disallowed extension | Upload a PDF/DOC/ZIP under 10MB and ensure `uploads/` is writable |
| CSRF token expired | Form submitted after session timeout | Refresh the page and resubmit the form |

---

## 👥 FYP Project Author Information
**Project:** Student Assignment Submission System  
**Institution:** Government Degree College Totakan  
**Team Members:**  
- **Ibad Ullah** (Team Lead & Full-Stack Developer)
- **Muhammad Ilyas** (Developer & Database Designer)
- **Haroon Rashid** (Developer & Quality Analyst)
