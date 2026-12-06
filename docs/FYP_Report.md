# GOVERNMENT DEGREE COLLEGE TOTAKAN
## DEPARTMENT OF COMPUTER SCIENCE

---

# FINAL YEAR PROJECT REPORT

# STUDENT ASSIGNMENT SUBMISSION SYSTEM
### A Web-Based Academic Coursework Management & Evaluation Portal

---

### Submitted by:
1. **Ibad Ullah** (Team Lead) — Roll No / Reg No: [Student Roll/Registration Number]
2. **Muhammad Ilyas** — Roll No / Reg No: [Student Roll/Registration Number]
3. **Haroon Rashid** — Roll No / Reg No: [Student Roll/Registration Number]

### Project Supervisor:
**Professor Zia Ud Din**, Department of Computer Science
Government Degree College Totakan

### Session / Academic Year:
2022–2026

---

## TEAM & ROLES
The three members worked as friends on one team, with Ibad Ullah leading the work:

- **Ibad Ullah (Team Lead):** Designed the whole system and built it — backend in PHP, login and role checks, security, database design, file uploads, notifications, testing and deployment.
- **Muhammad Ilyas:** Helped with the database — schema review, SQL queries and seed data.
- **Haroon Rashid:** Helped with the interface — UI review, testing support and documentation.

The system itself was designed and built by Ibad Ullah, using the Antigravity IDE, with the other two members supporting in the smaller roles above.

---

## CERTIFICATE OF APPROVAL
This is to certify that the project entitled **"Student Assignment Submission System"**, developed by **Ibad Ullah**, **Muhammad Ilyas**, and **Haroon Rashid**, has been completed under the supervision and guidance of the Department of Computer Science, Government Degree College Totakan, in partial fulfillment of the requirements for the award of Bachelor of Science in Computer Science (BSCS).

**Internal Examiner:** ________________________  
**External Examiner:** ________________________  
**Head of Department:** ________________________  

Date: [Date of Examination / Viva]

---

## ABSTRACT
In higher education institutions, effective management of coursework, assignments, and academic evaluation is critical to student success. At Government Degree College Totakan, traditional assignment workflows have historically relied on manual physical paper submissions or ad-hoc communication channels such as WhatsApp groups and personal email. These methods are prone to submission loss, ambiguous deadlines, lack of auditability, and delayed academic feedback. 

To resolve these challenges, the **Student Assignment Submission System** has been designed and implemented as an enterprise-grade, lightweight web application. Built utilizing **HTML5, CSS3, Bootstrap 5, Vanilla JavaScript, PHP 8+, PDO (PHP Data Objects), and MySQL**, the system provides a unified academic environment catering to five degree programs: BS Computer Science, BS Urdu, BS Mathematics, Associate Degree (AD), and Associate Degree in Science (ADS). 

The platform implements rigorous Role-Based Access Control (RBAC) across three distinct actors: Administrators, Teachers, and Students. Features include centralized program and semester administration, subject-faculty assignment, assignment creation with file attachments, student submissions with deadline validation, online grading with qualitative feedback, in-app notification tracking, and server-side search and pagination. Security has been engineered into every layer using prepared SQL statements, bcrypt password hashing, CSRF tokens, session fixation mitigation, and secure MIME-type file verification. This report provides an exhaustive analysis of the system's design, database architecture, security model, implementation details, testing results, and future directions.

---

## TABLE OF CONTENTS
1. Title Page & Certificate of Approval
2. Abstract
3. Introduction
4. Problem Statement
5. Project Objectives
6. Project Scope
7. Existing System Analysis
8. Proposed System
9. Functional Requirements
10. Non-Functional Requirements
11. Software and Hardware Requirements
12. System Architecture
13. Use Case Analysis
14. Database Design & Schema Specifications
15. Entity-Relationship (ER) Model
16. Data Flow Diagrams (DFD Context & Level-1)
17. Implementation Details & Technology Rationale
18. Security Considerations & Defense-in-Depth
19. Testing Methodology
20. Test Cases and Actual Results
21. Limitations
22. Future Enhancements
23. Conclusion
24. References

---

## 1. INTRODUCTION
Government Degree College Totakan is a premier public educational institution serving students across multiple degree programs including BS Computer Science, BS Urdu, BS Mathematics, Associate Degree (AD), and Associate Degree in Science (ADS). Academic coursework and continuous evaluations account for a vital portion of the cumulative grade point average (CGPA) under semester regulations.

With growing student enrollment and expanding departmental offerings, the logistical complexity of administering assignments, maintaining deadlines, collecting submissions, preventing late turn-ins, and distributing grades has expanded significantly. The **Student Assignment Submission System** replaces fragmented manual practices with a transparent, digitized portal specifically tailored to the institutional structure of GDC Totakan.

---

## 2. PROBLEM STATEMENT
Prior to this project, academic coursework management at GDC Totakan faced multiple structural problems:
1. **Physical Paper Submissions:** Students handed in printed or handwritten assignments. Submissions were prone to physical damage, misplacement, and lack of verifiable submission timestamps.
2. **Disorganized Digital Channels:** Teachers occasionally received digital submissions via email or messaging apps (e.g., WhatsApp). This led to mixed threads, file corruption, mailbox capacity limits, and loss of student accountability.
3. **Absence of Centralized Administrative Oversight:** College administration and Department Heads had no mechanism to verify whether syllabi assignments were being created, if faculty were reviewing work promptly, or if students were engaging consistently.
4. **Delayed or Missing Feedback:** Graded papers rarely returned to students with detailed constructive feedback; marks were frequently recorded directly into private faculty registers without real-time student visibility.
5. **Security and Data Integrity Risks:** Paper records and informal messaging channels lacked authentication, integrity checking, and protection against unauthorized alteration or unauthorized access.

---

## 3. PROJECT OBJECTIVES
The primary objectives of the Student Assignment Submission System are:
- **Digitize the Complete Coursework Lifecycle:** Automate assignment creation, distribution, student submission, teacher evaluation, and grade publication.
- **Enforce Role-Based Access Control (RBAC):** Provide distinct, secure environments for Administrators, Teachers, and Students.
- **Academic Hierarchy Alignment:** Represent the college's programs (BSCS, BS Urdu, BS Mathematics, AD, ADS), 32+ semesters, and multi-program subjects dynamically.
- **Strict Submission & Deadline Integrity:** Enforce cutoff dates with automated labeling for on-time vs. late submissions.
- **Robust Security Engineering:** Implement defense against OWASP Top 10 vulnerabilities including SQL Injection, Cross-Site Scripting (XSS), CSRF, and arbitrary file uploads.
- **Lightweight, Zero-Dependency Architecture:** Build with pure PHP 8+, PDO, and Vanilla CSS/Bootstrap 5 running seamlessly in standard XAMPP environments without requiring node build tools or heavy MVC frameworks.

---

## 4. PROJECT SCOPE
### Within Scope:
- Multi-role authentication (Admin, Teacher, Student) with secure session handling.
- Program, semester, subject, teacher, and student administrative management.
- Dynamic teacher-subject assignment.
- Assignment publishing with file attachments (PDF, DOCX, TXT, ZIP, PPTX).
- Student submission upload, deadline checking, and late flags.
- Faculty grading interface with score assignment and written feedback.
- Student Gradebook ("Marks & Feedback") view.
- In-app notification center for new assignments, deadlines, and grade publication.
- Server-side search, filtering, and pagination.
- CLI-driven deadline reminder generator.

### Out of Scope:
- Live external SMTP email delivery (due to offline local network constraints in college labs).
- Automated plagiarism detection integration (e.g., Turnitin API).
- Real-time video conferencing or synchronous classroom chat.
- Online fee payment gateway integration.

---

## 5. EXISTING SYSTEM ANALYSIS
The existing manual system relied on in-person classroom interaction and informal messaging:
- **Communication:** Verbal announcements in lecture halls or informal WhatsApp groups.
- **Submissions:** Physical paper handover at the lecturer's desk or faculty office.
- **Tracking:** Manual pen-and-paper registers kept by individual teachers.
- **Drawbacks:**
  - High risk of lost or delayed assignments.
  - Zero institutional audit trail for administration.
  - Paper waste and storage clutter.
  - No automated calculation of student coursework metrics.

---

## 6. PROPOSED SYSTEM
The proposed web portal replaces manual touchpoints with an automated, secure relational platform:
- **Centralized Database:** MySQL stores all academic entities with strict foreign key integrity.
- **Role Isolation:** Three secure portals ensure that users only view data pertinent to their role and enrolled semester.
- **Real-Time Dashboards:** Interactive metric cards display real-time counts calculated directly from live database tables.
- **Audit Trails & Notifications:** System events trigger immediate in-app notifications.

---

## 7. FUNCTIONAL REQUIREMENTS
### 7.1 Administrator Module
- **FR-ADM-01:** Admin can log in using dedicated administrative credentials.
- **FR-ADM-02:** Admin dashboard displays live system statistics (Students, Teachers, Programs, Subjects, Assignments, Submissions).
- **FR-ADM-03:** Admin can create, edit, activate, and deactivate academic programs.
- **FR-ADM-04:** Admin can manage semesters linked to specific programs.
- **FR-ADM-05:** Admin can register, edit, and assign teachers to specific subjects.
- **FR-ADM-06:** Admin can view registered students and assign them to their enrolled Program and Semester.
- **FR-ADM-07:** Admin can monitor all assignments and submissions across all college departments.

### 7.2 Faculty / Teacher Module
- **FR-TCH-01:** Teacher can authenticate and access the faculty dashboard.
- **FR-TCH-02:** Teacher dashboard displays assigned subjects, created assignments, total submissions, pending evaluations, and graded counts.
- **FR-TCH-03:** Teacher can view only subjects assigned to their user ID by administration.
- **FR-TCH-04:** Teacher can publish assignments with titles, instructions, total marks, deadlines, and downloadable attachments.
- **FR-TCH-05:** Teacher can download student submissions securely.
- **FR-TCH-06:** Teacher can enter scores, submit qualitative feedback, and update submission status to 'graded'.

### 7.3 Student Module
- **FR-STU-01:** Student can register an account and authenticate.
- **FR-STU-02:** Student dashboard displays enrolled subjects, available assignments, pending work, submitted coursework, and graded items.
- **FR-STU-03:** Student can view assignments matching their specific Program and Semester.
- **FR-STU-04:** Student can download teacher instructional attachments.
- **FR-STU-05:** Student can upload coursework files with optional remarks before the deadline.
- **FR-STU-06:** Student can view awarded marks, maximum points, percentages, and written teacher commentary.
- **FR-STU-07:** Student receives notifications for new assignments, approaching deadlines (24 hours), and published grades.

---

## 8. NON-FUNCTIONAL REQUIREMENTS
- **Performance:** Page render times under 500ms on standard local web servers; optimized database indexes on all foreign keys and search columns.
- **Security:** Zero plaintext passwords; protection against SQL Injection, XSS, CSRF, and directory traversal.
- **Usability:** Clean academic visual hierarchy using Bootstrap 5 with responsive layouts adapting from 360px mobile viewports to large desktop monitors.
- **Reliability:** Graceful error handling for missing files, database exceptions, and invalid URL parameters without leaking stack traces.
- **Maintainability:** Modular PHP architecture separating layout templates, configuration, authentication, and database access without extraneous dependencies.

---

## 9. SOFTWARE AND HARDWARE REQUIREMENTS
### Software:
- **Operating System:** Windows 10/11, Linux, or macOS.
- **Local Server:** XAMPP Version 8.0+ (Apache 2.4, PHP 8.2, MySQL 8.0 / MariaDB 10.4).
- **PHP Extensions:** `pdo_mysql`, `fileinfo`, `mbstring`, `session`.
- **Browser:** Evergreen browsers (Chrome, Edge, Firefox, Safari).
- **Development Tool:** Antigravity IDE.

### Hardware:
- **CPU:** Dual Core 1.6 GHz or above.
- **RAM:** Minimum 2 GB (4 GB recommended).
- **Storage:** 500 MB free hard drive capacity.
- **Screen:** Responsive from 360px to 1920px+.

---

## 10. SYSTEM ARCHITECTURE
The system employs a classic **3-Tier Architecture**:
1. **Presentation Tier (Client):** Responsive web interface rendered via HTML5, CSS3 (with custom variables for themes: Admin Navy, Teacher Purple, Student Emerald), Bootstrap 5.3, and Vanilla JavaScript for asynchronous notification badges and client-side validation.
2. **Application Logic Tier (Server):** PHP 8+ modular scripts executing on Apache web server. Responsible for session authentication, Role-Based Access Control (`requireRole()`), CSRF verification, input sanitization, file inspection, and business rules.
3. **Data Tier (Database):** MySQL relational database engine enforcing referential integrity with foreign key constraints, cascading rules, and indexes.

---

## 11. USE CASE ANALYSIS
### Actors:
- **Administrator:** Full managerial control over academic configurations, user accounts, and system-wide audits.
- **Teacher:** Coursework author, instructor, and academic evaluator.
- **Student:** Coursework recipient, submitter, and learner.

### Primary Use Cases:
- **UC-01:** Authenticate User (Login / Logout).
- **UC-02:** Manage Academic Structure (Programs, Semesters, Subjects).
- **UC-03:** Manage Users (Teachers & Students).
- **UC-04:** Create & Distribute Assignment (Teacher).
- **UC-05:** Download Assignment Guidelines (Student).
- **UC-06:** Submit Coursework (Student).
- **UC-07:** Download & Evaluate Submission (Teacher).
- **UC-08:** View Marks and Feedback (Student).
- **UC-09:** Generate & View In-App Notifications (All Roles).

---

## 12. DATABASE DESIGN & SCHEMA SPECIFICATIONS
The database `student_assignment_system` consists of 9 normalized relational tables:

1. **`users`**: Central authentication table.
   - `id` (PK, INT AUTO_INCREMENT)
   - `full_name` (VARCHAR 100)
   - `email` (VARCHAR 100, UNIQUE)
   - `password` (VARCHAR 255 - bcrypt hash)
   - `phone` (VARCHAR 20, NULL)
   - `role` (ENUM: 'admin', 'teacher', 'student')
   - `status` (ENUM: 'active', 'inactive')
   - `created_at`, `updated_at` (TIMESTAMP)

2. **`programs`**: Academic degree programs.
   - `id` (PK), `program_name` (VARCHAR 100), `program_code` (VARCHAR 20, UNIQUE), `status` (ENUM), `created_at`.

3. **`semesters`**: Semesters linked to programs.
   - `id` (PK), `program_id` (FK -> programs.id), `semester_name` (VARCHAR 50), `semester_number` (INT), `status` (ENUM).

4. **`teachers`**: Faculty profile extensions.
   - `id` (PK), `user_id` (FK -> users.id UNIQUE), `employee_id` (VARCHAR 50, UNIQUE), `department` (VARCHAR 100), `qualification` (VARCHAR 100), `status` (ENUM).

5. **`students`**: Student academic extensions.
   - `id` (PK), `user_id` (FK -> users.id UNIQUE), `roll_number` (VARCHAR 50, UNIQUE), `program_id` (FK -> programs.id), `semester_id` (FK -> semesters.id), `admission_year` (YEAR), `status` (ENUM).

6. **`subjects`**: Course catalog.
   - `id` (PK), `subject_name` (VARCHAR 100), `subject_code` (VARCHAR 20, UNIQUE), `program_id` (FK -> programs.id), `semester_id` (FK -> semesters.id), `teacher_id` (FK -> teachers.id, NULLABLE), `credit_hours` (INT), `status` (ENUM).

7. **`assignments`**: Coursework deliverables.
   - `id` (PK), `subject_id` (FK -> subjects.id), `teacher_id` (FK -> teachers.id), `title` (VARCHAR 200), `description` (TEXT), `attachment` (VARCHAR 255, NULL), `total_marks` (DECIMAL 5,2), `due_date` (DATETIME), `status` (ENUM: 'active', 'inactive', 'draft', 'archived'), `created_at`.

8. **`submissions`**: Student coursework deliverables.
   - `id` (PK), `assignment_id` (FK -> assignments.id), `student_id` (FK -> students.id), `file_path` (VARCHAR 255), `original_filename` (VARCHAR 255), `remarks` (TEXT, NULL), `status` (ENUM: 'submitted', 'late', 'graded', 'resubmitted'), `marks_obtained` (DECIMAL 5,2, NULL), `feedback` (TEXT, NULL), `graded_by` (FK -> users.id, NULL), `graded_at` (DATETIME, NULL), `submitted_at` (TIMESTAMP).

9. **`notifications`**: Real-time user alert records.
   - `id` (PK), `user_id` (FK -> users.id), `title` (VARCHAR 150), `message` (TEXT), `type` (ENUM: 'assignment_new', 'assignment_due', 'submission_received', 'grade_released', 'system'), `link` (VARCHAR 255, NULL), `is_read` (TINYINT 1), `created_at` (TIMESTAMP).

---

## 13. ENTITY-RELATIONSHIP (ER) MODEL
The schema establishes 14 explicit foreign keys ensuring complete referential integrity:
- `users` (1) ── (1) `teachers`
- `users` (1) ── (1) `students`
- `programs` (1) ── (N) `semesters`
- `programs` (1) ── (N) `subjects`
- `semesters` (1) ── (N) `subjects`
- `teachers` (1) ── (N) `subjects`
- `programs` (1) ── (N) `students`
- `semesters` (1) ── (N) `students`
- `subjects` (1) ── (N) `assignments`
- `teachers` (1) ── (N) `assignments`
- `assignments` (1) ── (N) `submissions`
- `students` (1) ── (N) `submissions`
- `users` (1) ── (N) `submissions` (`graded_by`)
- `users` (1) ── (N) `notifications`

*(Detailed ER Diagram is provided in Section 15 and in `docs/diagrams.md`)*

---

## 14. DATA FLOW DIAGRAMS (DFD)
- **DFD Level-0 (Context Diagram):** Depicts Admin, Teacher, and Student interacting with the centralized system boundary, exchanging credentials, coursework data, file streams, and grade notifications.
- **DFD Level-1:** Deconstructs the system into sub-processes:
  1.0 Authentication & Session Management
  2.0 Academic Hierarchy Configuration
  3.0 Assignment Publishing & File Storage
  4.0 Coursework Submission & Deadline Verification
  5.0 Grading, Marks Recording & Feedback Delivery
  6.0 In-App Notification Generation

---

## 15. IMPLEMENTATION DETAILS
- **Procedural / Modular Architecture:** Pure PHP 8 code structured with separation of concerns. Global helpers (`includes/auth.php`, `includes/notifications.php`, `includes/pagination.php`) provide reusable logic.
- **Strict Database Layer:** `config/database.php` creates a singleton PDO connection instance with `PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION` and `PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC`.
- **Search & Filter Engine:** Dynamic query builders in `admin/assignments.php`, `teacher/assignments.php`, and `student/assignments.php` safely append SQL WHERE conditions while parameterizing inputs.
- **Pagination Component:** `render_pagination()` computes total pages, offset limits, and preserves existing GET search queries across page numbers.
- **File Upload Security Pipeline:** Files are verified for maximum size (10 MB), whitelisted extensions (PDF, DOC, DOCX, PPT, PPTX, TXT, ZIP), and verified MIME types via `finfo_open(FILEINFO_MIME_TYPE)`. Files are given randomized unique names to prevent directory poisoning.

---

## 16. SECURITY CONSIDERATIONS
1. **SQL Injection:** 100% mitigated using PDO prepared statements.
2. **Password Security:** Hashes generated with `password_hash($pass, PASSWORD_BCRYPT, ['cost' => 12])`.
3. **Cross-Site Scripting (XSS):** All dynamic strings escaped with `htmlspecialchars($var, ENT_QUOTES, 'UTF-8')`.
4. **Cross-Site Request Forgery (CSRF):** Unique cryptographic tokens generated per session, embedded in forms as hidden fields, and verified via `hash_equals()`.
5. **Session Security:** `session_regenerate_id(true)` executed upon login to stop session fixation.
6. **File Execution Blocking:** An `.htaccess` file inside `uploads/` disables PHP script execution via Apache `php_flag engine off` and `RemoveHandler`.
7. **Directory Traversal:** Downloads validate paths with `realpath()` and ensure target paths are strictly within the designated uploads root.

---

## 17. TESTING METHODOLOGY
Testing was done in three layers, and every result was written down in `docs/Testing_Report.md`:
- **Functional testing:** Each panel was tested end to end — admin creating programs and subjects, a teacher publishing an assignment, a student submitting it, and the teacher grading it with feedback.
- **Security testing:** We tried cross-role URL tampering (opening another role's pages while logged in as a student), SQL injection payloads in search boxes, and direct file access without login. All of these were blocked.
- **Database testing:** Schema checks, all 14 foreign keys, seed data (5 programs, 32 semesters), and pagination math were verified against the live database.

---

## 18. TEST CASES AND ACTUAL RESULTS
A total of **114 test cases** were run. **113 passed, 0 failed, and 1 was not tested** — the live email (SMTP) test, because it needs a real mail server and the college labs are offline. The full case-by-case list is in `docs/Testing_Report.md`.

| Area tested | Result |
|------------|--------|
| Database schema, foreign keys, seed data | PASSED |
| Teacher login, role checks, assignment work | PASSED |
| Student portal, enrolled filtering, downloads | PASSED |
| Search, filters, pagination, SQL injection defense | PASSED |
| Notifications, deadline reminders, ownership checks | PASSED |
| Live email (SMTP) delivery | NOT TESTED — needs a live mail server |

---

## 19. LIMITATIONS
1. **Local Mail Notification:** Automated emails are not dispatched to external email providers (e.g., Gmail) in standard offline college computer labs; in-app notifications are utilized instead.
2. **Single Attachment Submission:** Coursework submissions accept one attachment file per turn-in. Multiple files must be packaged into a `.zip` file.
3. **Automated Turnitin Integration:** Does not currently feature automated API connectivity with commercial plagiarism checking services.
4. **Task Scheduling:** Deadline reminder automation requires local operating system scheduler setup (Windows Task Scheduler or Linux crontab) for CLI execution.

---

## 20. FUTURE ENHANCEMENTS
- **Cloud Object Storage:** Integration with AWS S3 or Google Cloud Storage for coursework file hosting.
- **SMS / WhatsApp Alerts:** Integration with institutional SMS gateways for real-time mobile notifications.
- **Rich Text Grading Rubrics:** Interactive multi-criteria rubric evaluation forms for faculty.
- **Plagiarism Engine:** Open-source text similarity comparison engine for text-based submissions.
- **Mobile Application:** Progressive Web App (PWA) or native Android application wrapper.

---

## 21. CONCLUSION
The **Student Assignment Submission System** successfully resolves the persistent logistical and pedagogical challenges of assignment administration at **Government Degree College Totakan**. By delivering a secure, role-based, and performant web portal built with pure PHP 8+, MySQL, and Bootstrap 5, the project replaces error-prone paper workflows with an accountable digital repository. The application fulfills all academic requirements, passes all security and functional test suites, and provides a scalable foundation for institutional adoption.

---

## 22. REFERENCES
1. W3C HTML5 Specification — World Wide Web Consortium (https://www.w3.org/TR/html5/)
2. Bootstrap 5.3 Documentation — The Bootstrap Authors (https://getbootstrap.com/docs/5.3/)
3. PHP 8.2 Documentation & Manual — The PHP Group (https://www.php.net/docs.php)
4. MySQL 8.0 Reference Manual — Oracle Corporation (https://dev.mysql.com/doc/)
5. OWASP Top 10 Security Risks — Open Web Application Security Project (https://owasp.org/www-project-top-ten/)
6. Academic Regulations & Semester System Guidelines — Higher Education Department, Khyber Pakhtunkhwa.
