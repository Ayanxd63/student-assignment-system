# Final Year Project Viva Preparation Guide
## Student Assignment Submission System
**College:** Government Degree College Totakan  
**Project Team:** Ibad Ullah, Muhammad Ilyas, Haroon Rashid  
**Technologies:** HTML5, CSS3, Bootstrap 5, JavaScript, PHP 8+, MySQL, PDO, XAMPP  

---

This document contains **45 comprehensive Viva Examination Questions and Answers** prepared to assist the project team during external defense and university evaluation.

---

### Section 1: Project Overview & Academic Background

#### Q1: What is the title and purpose of your Final Year Project?
**Ans:** The project is the **"Student Assignment Submission System"** developed for **Government Degree College Totakan**. Its purpose is to digitize and automate the entire academic coursework lifecycle—from assignment creation and attachment distribution to student online submission, teacher grading, qualitative feedback, and deadline notifications.

#### Q2: What real-world problem does your project solve at GDC Totakan?
**Ans:** It eliminates the problems of traditional physical paper submissions and disorganized WhatsApp/email channels, such as lost coursework, lack of verifiable submission timestamps, absence of centralized administrative oversight, and delayed feedback to students.

#### Q3: What academic programs does the system support?
**Ans:** The system natively supports five academic programs:
1. BS Computer Science (BSCS) — 8 Semesters
2. BS Urdu (BSURDU) — 8 Semesters
3. BS Mathematics (BSMATH) — 8 Semesters
4. Associate Degree (AD) — 4 Semesters
5. Associate Degree in Science (ADS) — 4 Semesters

#### Q4: What were the key objectives in developing this project?
**Ans:** The primary objectives were:
- To provide a secure, role-based platform for Admins, Teachers, and Students.
- To enforce the college's academic hierarchy (Programs -> Semesters -> Subjects -> Teachers).
- To automate submission tracking and deadline enforcement with late status flags.
- To protect institutional data using modern web security best practices (PDO, CSRF, bcrypt).

---

### Section 2: Frontend Technologies (HTML5, CSS3, Bootstrap 5, JS)

#### Q5: Why did you use HTML5 as the primary frontend structure instead of generating pages via PHP `echo` statements?
**Ans:** Using standard HTML5 markup maintains clean separation of concerns, improves readability, allows browser-side caching of static assets, and adheres to modern web standards. PHP is reserved for server-side logic, session validation, and database operations.

#### Q6: How is Bootstrap 5 utilized in this project?
**Ans:** Bootstrap 5.3 is used for its responsive 12-column grid system, flexbox utilities, modal dialogs, responsive tables (`table-responsive`), and accessible UI components (cards, forms, alerts, badges). It is loaded via CDN without requiring Node.js or build tools.

#### Q7: How did you implement distinct color branding for each portal in CSS3?
**Ans:** We used CSS3 custom properties (CSS variables) in `assets/css/`:
- **Admin Panel:** Deep Green (`#166534`) with warm gold highlights in `style.css`
- **Teacher Panel:** Warm Amber (`#b45309`) in `teacher.css`
- **Student Panel:** Emerald / Teal (`#059669`) in `student.css`

#### Q8: What role does JavaScript play in your project?
**Ans:** Vanilla JavaScript (`assets/js/script.js`) provides client-side form validation, dynamic password confirmation checking, interactive dismissal of flash alerts, and asynchronous (AJAX) marking of notifications as read.

#### Q9: How is the website optimized for mobile devices?
**Ans:** We used responsive Bootstrap viewports and custom media queries for viewports between 360px and 768px. Mobile sidebars collapse into touch-friendly off-canvas drawer menus with backdrops, tables have horizontal scroll wrappers, and action buttons stack neatly.

---

### Section 3: Backend Technologies (PHP 8+ & Architecture)

#### Q10: Why did you choose pure PHP instead of a heavy framework like Laravel?
**Ans:** Pure PHP 8+ allows the application to run natively in standard XAMPP/Apache environments without Composer, Node/NPM dependencies, or command-line server requirements. This makes it extremely lightweight, fast, easy to deploy on institutional servers, and ideal for academic demonstration.

#### Q11: What PHP version was used, and what modern features does it provide?
**Ans:** PHP 8.2 was used. Key features utilized include strict typing, match expressions, null coalescing operators (`??`), improved `password_hash()` implementations, and built-in `fileinfo` functions for secure MIME detection.

#### Q12: How does the application maintain consistent headers and navigation across pages?
**Ans:** Through modular PHP templates (`include` and `require_once`). Reusable components such as `header.php`, `navbar.php`, `admin_sidebar.php`, `teacher_topbar.php`, and `footer.php` are included across respective page files.

---

### Section 4: Database Design, MySQL & PDO

#### Q13: What is PDO, and why did you use it instead of `mysqli`?
**Ans:** PDO stands for **PHP Data Objects**. We chose it because:
1. It supports prepared statements with bound parameters by default, preventing SQL Injection.
2. It provides object-oriented exception handling (`PDO::ERRMODE_EXCEPTION`).
3. It provides a database-abstraction layer that makes switching databases easy if required.

#### Q14: How many tables are in your database, and what are they?
**Ans:** There are **9 normalized tables**:
1. `users` — Base authentication & credentials
2. `programs` — Degree programs
3. `semesters` — Program semesters
4. `teachers` — Faculty profiles
5. `students` — Student academic profiles
6. `subjects` — Course catalog & teacher allocations
7. `assignments` — Coursework specifications & attachments
8. `submissions` — Student uploaded coursework & grades
9. `notifications` — In-app alerts & reminders

#### Q15: What is the difference between a Primary Key and a Foreign Key in your database?
**Ans:**
- **Primary Key (PK):** Uniquely identifies each record in a table (e.g., `users.id`, `assignments.id`).
- **Foreign Key (FK):** A column that creates a relationship pointing to the Primary Key of another table (e.g., `assignments.subject_id` references `subjects.id`).

#### Q16: How many foreign key relationships exist in your database, and why are they important?
**Ans:** There are **14 foreign key constraints**. They enforce referential integrity, ensuring orphaned records cannot be created (e.g., an assignment cannot be assigned to a non-existent subject, and a student profile cannot exist without a valid user account).

#### Q17: What is the relationship between `users`, `teachers`, and `students`?
**Ans:** It is a **1-to-1 extension relationship**. The `users` table holds shared login credentials (email, password hash, role). If role is `'teacher'`, a corresponding row exists in `teachers` with `employee_id` and `department`. If role is `'student'`, a row exists in `students` with `roll_number`, `program_id`, and `semester_id`.

---

### Section 5: Security & Vulnerability Defense

#### Q18: How does your system prevent SQL Injection?
**Ans:** 100% of database interactions use **PDO prepared statements** with parameter markers (`?` or `:named`). User inputs are never directly concatenated into SQL queries. The database engine parses the SQL structure first, treating user input strictly as literal data.

#### Q19: How are passwords stored and verified in your database?
**Ans:** Passwords are never stored in plain text. They are hashed using **`password_hash($password, PASSWORD_BCRYPT, ['cost' => 12])`** which generates a cryptographically secure 60-character salted hash. Verification uses **`password_verify($password, $hash)`**.

#### Q20: What is CSRF, and how does your application prevent it?
**Ans:** **Cross-Site Request Forgery (CSRF)** is an attack that tricks an authenticated user's browser into executing unwanted actions on a trusted site. We prevent it by generating a random, cryptographic token stored in `$_SESSION['csrf_token']`, injecting it as a hidden input in forms, and validating it server-side using `verify_csrf_token()` before executing state-changing operations.

#### Q21: What is XSS, and how is it mitigated in your project?
**Ans:** **Cross-Site Scripting (XSS)** occurs when malicious JavaScript code is injected into web pages viewed by other users. We mitigate XSS by escaping all dynamic database outputs using `htmlspecialchars($string, ENT_QUOTES, 'UTF-8')`.

#### Q22: How does the system handle session security and prevent Session Fixation?
**Ans:** Upon successful authentication in `login.php`, the system immediately calls **`session_regenerate_id(true)`**. This destroys the old guest session identifier and issues a new, secure session ID, preventing session hijacking through fixation attacks.

#### Q23: What security measures protect file uploads in your system?
**Ans:** The system implements multi-layered file upload defense:
1. **Extension Whitelisting:** Only `.pdf`, `.doc`, `.docx`, `.ppt`, `.pptx`, `.txt`, and `.zip` are allowed.
2. **MIME-Type Verification:** Checked server-side using PHP's `finfo_file(FILEINFO_MIME_TYPE)`.
3. **File Renaming:** Files are renamed to unique randomized hashes (e.g., `asg_a1b2c3d4_timestamp.pdf`) to avoid overwriting or executing predictable files.
4. **Execution Blocking:** An `.htaccess` file inside `uploads/` disables Apache script execution (`php_flag engine off`).
5. **Path Traversal Protection:** Download endpoints validate file existence and paths using `realpath()`.

---

### Section 6: User Roles & Access Control (RBAC)

#### Q24: What are the three user roles in your system, and how are boundaries enforced?
**Ans:**
1. **Administrator:** Institutional oversight and user management.
2. **Teacher:** Coursework authoring, assignment management, and grading.
3. **Student:** Coursework downloading, submission, and grade viewing.  
Boundaries are enforced by calling `requireRole(ROLE_NAME)` at the top of every protected page, which checks `$_SESSION['user_role']`. Unauthorized users are immediately redirected.

#### Q25: Can an Administrator register via the public registration page?
**Ans:** **No.** The public `register.php` page strictly whitelists roles to `'student'` and `'teacher'`. Administrator accounts can only be created directly in the database or by an existing administrator.

#### Q26: Can a teacher edit or delete another teacher's assignments?
**Ans:** **No.** Queries for updating, viewing, or deleting assignments enforce ownership via `WHERE id = :id AND teacher_id = :teacher_id`. If a teacher tries to tamper with the URL parameter of another teacher's assignment, the query returns no rows and access is denied.

#### Q27: Can a student view assignments from another program or semester?
**Ans:** **No.** In `student/assignments.php` and `student/view_assignment.php`, the queries strictly join and filter assignments where `subjects.program_id = student.program_id` and `subjects.semester_id = student.semester_id`.

---

### Section 7: Coursework Lifecycle & Business Logic

#### Q28: What happens when a teacher creates a new assignment?
**Ans:**
1. Form inputs and attached files are validated.
2. The file is saved in `uploads/assignments/`.
3. An assignment record is inserted into the `assignments` table.
4. Notifications are automatically dispatched to all active students enrolled in that subject's program and semester.

#### Q29: What happens when a student submits coursework?
**Ans:**
1. The student uploads their file and optional remarks.
2. The system checks the current timestamp against the assignment's `due_date`.
3. If submitted before the deadline, `status = 'submitted'`. If past the deadline, `status = 'late'`.
4. A notification is automatically sent to the assignment's instructor.

#### Q30: What happens when a teacher grades a submission?
**Ans:**
1. The teacher enters the awarded marks and written feedback in `teacher/grade_submission.php`.
2. The record in `submissions` is updated with `marks_obtained`, `feedback`, `graded_by`, `graded_at`, and `status = 'graded'`.
3. A notification is dispatched to the student informing them that their grade has been released.

#### Q31: How does an assignment deletion work if students have already submitted work?
**Ans:** The system implements **safe archival protection**. If an assignment has one or more student submissions, permanent deletion is blocked to protect student coursework records; instead, its status is changed to `'archived'`. Clean deletion is only permitted when zero submissions exist.

---

### Section 8: In-App Notifications & Background Scripts

#### Q32: What events trigger notifications in the system?
**Ans:**
1. `assignment_new` — When a teacher publishes an assignment (sent to enrolled students).
2. `submission_received` — When a student uploads coursework (sent to the teacher).
3. `grade_released` — When a teacher records marks/feedback (sent to the student).
4. `assignment_due` — When a deadline is approaching within 24 hours.

#### Q33: How does the deadline reminder script work?
**Ans:** `deadline_reminder.php` is a CLI script that scans for active assignments due within the next 24 hours. For each upcoming assignment, it finds enrolled students who have not yet submitted and inserts a reminder notification. It checks existing alerts to prevent sending duplicate reminders.

#### Q34: Why is `deadline_reminder.php` blocked from web browser execution?
**Ans:** To prevent denial-of-service or unauthorized triggering by public web requests. The script checks `php_sapi_name() === 'cli'` and terminates with HTTP 403 Forbidden if accessed through a browser.

---

### Section 9: Search, Filtering & Pagination

#### Q35: How is pagination implemented across assignment listings?
**Ans:** It is implemented via server-side SQL queries using `LIMIT` and `OFFSET`. The helper `includes/pagination.php` calculates the total number of pages based on `COUNT(*)`, sanitizes the `page` GET parameter, and generates Bootstrap 5 pagination links that preserve search and filter queries.

#### Q36: How does search filtering work without resetting pagination?
**Ans:** The pagination link generator (`render_pagination()`) accepts an array of current query parameters (e.g., `search`, `program`, `subject`, `status`) and encodes them into each page link using `http_build_query()`.

---

### Section 10: Testing, Quality Assurance & Operations

#### Q37: What testing methodology was used for this project?
**Ans:** A combination of automated test scripts run during development and manual UI/cross-device responsiveness tests. Over 113 automated assertions were executed with 100% pass rates.

#### Q38: How should this application be launched in XAMPP?
**Ans:**
1. Start Apache and MySQL from the XAMPP Control Panel.
2. Place the project folder in `C:\xampp\htdocs\student-assignment-system\`.
3. Open `http://localhost/student-assignment-system/` in any modern web browser.

#### Q39: Why does the project fail to run if opened with VS Code Live Server (`http://127.0.0.1:5500/`)?
**Ans:** Live Server is a static file server that only serves HTML, CSS, and JS. It cannot execute PHP scripts. PHP requires a server engine with a PHP preprocessor such as Apache in XAMPP.

#### Q40: What happens if the database is initially empty?
**Ans:** All dashboards and tables display friendly empty-state illustrations with "0" metrics rather than crashing or showing PHP database errors.

---

### Section 11: Limitations & Future Enhancements

#### Q41: What are the current limitations of your project?
**Ans:**
1. In-app notifications are stored in MySQL; live SMTP emails are not dispatched due to offline college network constraints.
2. Submissions support one file attachment per attempt (students package multiple files into `.zip`).
3. Plagiarism detection is manual; automated third-party plagiarism APIs are not integrated.

#### Q42: What future enhancements do you plan for this project?
**Ans:**
1. Integration with cloud storage (AWS S3) for coursework attachments.
2. SMS / WhatsApp notification alerts for students without consistent internet access.
3. Automated plagiarism scanning for text and source code submissions.
4. A dedicated Progressive Web App (PWA) or Android mobile application.

#### Q43: What was each team member's role in this project?
**Ans:**
- **Ibad Ullah:** Team Lead, backend PHP architecture, authentication, RBAC, and security engineering.
- **Muhammad Ilyas:** Database schema design, SQL optimization, foreign key constraints, and seed data.
- **Haroon Rashid:** Frontend UI/UX development, Bootstrap 5 integration, mobile responsiveness, and quality assurance testing.

#### Q44: If an examiner asks to demonstrate SQL Injection immunity, how will you prove it?
**Ans:** Enter `' OR 1=1 -- ` into any search bar (e.g., assignment search). The system safely treats the string as a literal search term, returns 0 matching results, and throws no SQL syntax errors because PDO parameterized bindings separate data from code.

#### Q45: How do you verify that role boundaries cannot be bypassed via URL tampering?
**Ans:** Log in as a student and attempt to navigate to `http://localhost/student-assignment-system/admin/dashboard.php` or `teacher/dashboard.php`. The `requireRole()` guard immediately detects the role mismatch and redirects the browser back to `index.php` or the student dashboard.
