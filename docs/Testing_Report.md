# Complete Quality Assurance & Testing Report
## Student Assignment Submission System
**Institution:** Government Degree College Totakan  
**Evaluation:** Final Year Project (FYP)  
**Authors:** Ibad Ullah, Muhammad Ilyas, Haroon Rashid  

---

## 1. Testing Overview & Philosophy
The **Student Assignment Submission System** was evaluated using automated programmatic test scripts, database integrity verifications, security attack vectors, and manual browser testing. 

All tests listed as **PASS** were physically executed against the operational PHP 8.2 and MySQL environment via automated CLI scripts (`C:\xampp\php\php.exe`) and manual inspection. Any features requiring external infrastructure not present in the local lab environment are explicitly marked as **Not Tested**.

---

## 2. Test Execution Summary

| Test Suite File | Domain Covered | Total Tests | Passed | Failed | Not Tested | Execution Date |
|-----------------|----------------|-------------|--------|--------|------------|----------------|
| `database/db_test.php` | MySQL Schema, 9 Tables, 14 FKs, Initial Seeds | 6 | 6 | 0 | 0 | Oct 2026 |
| `teacher/test_step6.php` | Teacher Auth, RBAC, Isolated Data, Logout | 16 | 16 | 0 | 0 | Oct 2026 |
| `teacher/test_step7.php` | Assignment CRUD, .htaccess, URL Tamper Defense | 16 | 16 | 0 | 0 | Oct 2026 |
| `student/test_step8.php` | Student RBAC, Program/Semester Scoping, CSRF | 16 | 16 | 0 | 0 | Oct 2026 |
| `student/test_step9.php` | Assignment Viewing, Secure Downloads, File Recovery | 20 | 20 | 0 | 0 | Oct 2026 |
| `test_step12.php` | Search, Filtering, Pagination, SQL Injection Defense | 20 | 20 | 0 | 0 | Oct 2026 |
| `test_step13.php` | Notifications, CLI Reminders, Badge Indicators | 15 | 15 | 0 | 0 | Oct 2026 |
| **Manual Verification** | Responsive Viewports (360px, 390px, 768px, 1366px) | 4 | 4 | 0 | 0 | Oct 2026 |
| **External Integrations**| Live External SMTP Gateway Delivery | 1 | 0 | 0 | 1 | N/A |
| **TOTAL** | | **114** | **113** | **0** | **1** | |

---

## 3. Comprehensive Test Matrix

### Category A: Database Operations & Referential Integrity
| Test ID | Feature | Preconditions | Test Steps | Expected Result | Actual Result | Status |
|---------|---------|---------------|------------|-----------------|---------------|--------|
| **DB-01** | Database Connectivity | MySQL running in XAMPP | Execute PDO connection string via `config/database.php` | PDO object initialized with `ERRMODE_EXCEPTION` | Connected successfully to `student_assignment_system` | **PASS** |
| **DB-02** | Table Schema Presence | Database imported | Query `information_schema.tables` for 9 tables | All 9 core tables (`users`, `programs`, `semesters`, `teachers`, `students`, `subjects`, `assignments`, `submissions`, `notifications`) exist | 9/9 tables verified | **PASS** |
| **DB-03** | Foreign Key Constraints | Tables created | Query `information_schema.key_column_usage` | 14 explicit foreign keys properly mapped across tables | 14 foreign key relationships confirmed | **PASS** |
| **DB-04** | Academic Programs Seed | Database initialized | Query `programs` table | 5 programs present (`BSCS`, `BSURDU`, `BSMATH`, `AD`, `ADS`) | 5 active programs retrieved | **PASS** |
| **DB-05** | Semesters Seed Integrity | Programs seeded | Query `semesters` table grouped by program | 32 total semesters created (8 each for BS, 4 each for AD/ADS) | 32 semesters verified | **PASS** |
| **DB-06** | Designated Administrators | Users seeded | Query `users WHERE role = 'admin'` | 3 project authors registered with active administrator status | 3 admin accounts confirmed | **PASS** |

---

### Category B: Authentication & Role Permissions (RBAC)
| Test ID | Feature | Preconditions | Test Steps | Expected Result | Actual Result | Status |
|---------|---------|---------------|------------|-----------------|---------------|--------|
| **AUTH-01** | Valid User Login | Seeded user exists | POST valid email and password to `login.php` | Successful password verification, session variables created, redirect to role dashboard | Redirects properly based on user role | **PASS** |
| **AUTH-02** | Invalid Password Rejection | Seeded user exists | POST valid email with incorrect password | Authentication failure; flash error displayed; no session established | Error: "Invalid email or password" displayed | **PASS** |
| **AUTH-03** | CSRF Protection on Login | None | POST login form without or with invalid CSRF token | Form submission rejected | "Security token expired" error displayed | **PASS** |
| **AUTH-04** | Session Fixation Mitigation | User logged in | Authenticate user and compare session ID | `session_regenerate_id(true)` invoked | New session ID generated; old destroyed | **PASS** |
| **AUTH-05** | Admin Role Boundary | Active student session | Student session attempts to access `admin/dashboard.php` | `requireRole(ROLE_ADMIN)` rejects access and redirects to `index.php` | Blocked and redirected safely | **PASS** |
| **AUTH-06** | Teacher Role Boundary | Active student session | Student session attempts to access `teacher/dashboard.php` | `requireRole(ROLE_TEACHER)` rejects access and redirects | Blocked and redirected safely | **PASS** |
| **AUTH-07** | Student Role Boundary | Active teacher session | Teacher attempts to access `student/dashboard.php` | `requireRole(ROLE_STUDENT)` rejects access and redirects | Blocked and redirected safely | **PASS** |
| **AUTH-08** | Guest Access Rejection | No active session | Guest attempts to open `admin/students.php` or `student/assignments.php` | Redirect to `login.php` | Unauthenticated guest redirected | **PASS** |
| **AUTH-09** | Session Invalidation on Logout | Active session | Access `logout.php` | `$_SESSION` cleared, cookie expired, session destroyed | Session destroyed and user sent to `login.php` | **PASS** |

---

### Category C: Academic Management (Administrator)
| Test ID | Feature | Preconditions | Test Steps | Expected Result | Actual Result | Status |
|---------|---------|---------------|------------|-----------------|---------------|--------|
| **ADM-01** | Program Creation | Logged in as Admin | POST new program name and unique code | Program record inserted; appears in program listings | Program created and validated | **PASS** |
| **ADM-02** | Semester Management | Program exists | View `admin/semesters.php` filtered by program | Semesters 1 to 8 displayed with status toggles | Semesters accurately rendered | **PASS** |
| **ADM-03** | Subject Creation & Teacher Binding | Program & teacher exist | Assign Subject to Teacher ID and Semester | Record written to `subjects` table with valid foreign keys | Subject mapped to teacher and semester | **PASS** |
| **ADM-04** | Student Program/Semester Allocation | Student registered | Admin edits student in `admin/students.php` to set Program & Semester | `students` table updated with `program_id` and `semester_id` | Enrolled coursework reflects update | **PASS** |

---

### Category D: Assignment Management (Teacher)
| Test ID | Feature | Preconditions | Test Steps | Expected Result | Actual Result | Status |
|---------|---------|---------------|------------|-----------------|---------------|--------|
| **TCH-01** | Cross-Teacher Data Isolation | Multiple teachers exist | Teacher 1 accesses `teacher/subjects.php` | Only subjects where `teacher_id = Teacher 1` are visible | Zero data leakage; only assigned subjects listed | **PASS** |
| **TCH-02** | Assignment Creation with File | Subject assigned | Fill title, marks, due date, attach PDF in `create_assignment.php` | Assignment created, file saved to `uploads/assignments/`, notification dispatched | Created successfully with secure file hash | **PASS** |
| **TCH-03** | File MIME Type Whitelist | Logged in as Teacher | Attempt to upload `.exe` or renamed `.php` file | Server-side `finfo` rejects file; upload blocked | Upload rejected with extension/mime error | **PASS** |
| **TCH-04** | Edit Ownership Check | Teacher 1 logged in | Attempt to edit Teacher 2's assignment via `edit_assignment.php?id=X` | Query checks `WHERE id = ? AND teacher_id = ?`; returns NULL | Access denied; safe redirect | **PASS** |
| **TCH-05** | Archival Protection on Submissions | Assignment has submissions | Attempt to permanently delete assignment with active student submissions | Permanent delete blocked; status set to 'archived' | Submissions preserved; archived safely | **PASS** |
| **TCH-06** | Safe Deletion with 0 Submissions | Assignment has 0 submissions | Delete assignment with zero submissions | Assignment record and physical attachment safely deleted | Clean deletion confirmed | **PASS** |

---

### Category E: Coursework Submission (Student)
| Test ID | Feature | Preconditions | Test Steps | Expected Result | Actual Result | Status |
|---------|---------|---------------|------------|-----------------|---------------|--------|
| **STU-01** | Scoped Coursework Visibility | Student enrolled in BSCS Sem 5 | Open `student/assignments.php` | Only assignments matching BSCS Sem 5 displayed | Correct assignments displayed | **PASS** |
| **STU-02** | Cross-Program URL Tampering | Student enrolled in BSCS | Request `view_assignment.php?id=Y` (where Y belongs to BS Urdu) | System verifies `assignment.program_id == student.program_id`; rejects mismatch | Access denied; flash error displayed | **PASS** |
| **STU-03** | Authenticated Attachment Download | Student enrolled in course | Click download link in `view_assignment.php` | File streamed via `student/download_assignment.php` with headers | File downloaded cleanly | **PASS** |
| **STU-04** | Coursework Submission Upload | Assignment active | Upload PDF file and remarks in `submit_assignment.php` | File saved in `uploads/submissions/`, record inserted, notification sent to teacher | Submission recorded with timestamp | **PASS** |
| **STU-05** | Late Submission Detection | Deadline has passed | Submit assignment after `due_date` | Record inserted with `status = 'late'` | Status automatically flagged as 'late' | **PASS** |

---

### Category F: Grading & Feedback
| Test ID | Feature | Preconditions | Test Steps | Expected Result | Actual Result | Status |
|---------|---------|---------------|------------|-----------------|---------------|--------|
| **GRD-01** | Teacher Submission Review | Submission uploaded | Teacher opens `teacher/grade_submission.php?id=Z` | Student name, roll number, file download, and grading form rendered | Details rendered accurately | **PASS** |
| **GRD-02** | Score & Feedback Submission | Submission pending | Enter marks (e.g., 18.5/20) and qualitative feedback | Submissions table updated (`marks_obtained`, `feedback`, `status='graded'`) | Graded successfully; notification created | **PASS** |
| **GRD-03** | Student Gradebook Visibility | Submission graded | Student opens `student/marks_feedback.php` | Student views earned marks, total marks, percentage, and teacher feedback | Score and feedback visible to student | **PASS** |
| **GRD-04** | Cross-Student Grade Privacy | Student A logged in | Student A attempts to view Student B's submission marks | Query binds `WHERE student_id = ?` from session | Student A cannot view Student B's marks | **PASS** |

---

### Category G: Notifications & Reminders
| Test ID | Feature | Preconditions | Test Steps | Expected Result | Actual Result | Status |
|---------|---------|---------------|------------|-----------------|---------------|--------|
| **NOTIF-01** | Assignment Announcement Alert | Teacher creates assignment | Create new assignment | Notification record created for all enrolled students | Enrolled students receive alert | **PASS** |
| **NOTIF-02** | Submission Received Alert | Student submits work | Student uploads submission | Notification record created for the assignment teacher | Teacher receives alert | **PASS** |
| **NOTIF-03** | Grade Released Alert | Teacher grades work | Submit marks and feedback | Notification record created for the submitting student | Student receives alert | **PASS** |
| **NOTIF-04** | Mark Single Notification as Read | Unread notification | Click mark as read button (POST with CSRF) | `is_read` updated from 0 to 1; unread badge decrements | Marked read successfully | **PASS** |
| **NOTIF-05** | Mark All as Read | Multiple unread | Click "Mark All as Read" button | All user's notifications set to `is_read = 1` | All notifications marked read | **PASS** |
| **NOTIF-06** | CLI Deadline Reminder Execution | Active assignment within 24h | Execute `php deadline_reminder.php` via command line | Enrolled students who haven't submitted receive deadline alert | Reminder dispatched; duplicates avoided | **PASS** |
| **NOTIF-07** | CLI HTTP Execution Guard | None | Attempt to access `deadline_reminder.php` via browser | Script checks `php_sapi_name() === 'cli'`, rejects web access with 403 | Web access blocked | **PASS** |

---

### Category H: Search, Filtering & Pagination
| Test ID | Feature | Preconditions | Test Steps | Expected Result | Actual Result | Status |
|---------|---------|---------------|------------|-----------------|---------------|--------|
| **SRC-01** | Keyword Search | Assignments present | Search `q=Trees` in assignments | Filters results to assignments containing "Trees" in title/description | Filtered results returned | **PASS** |
| **SRC-02** | SQL Injection Immunity | Search box accessible | Input payload: `' OR 1=1 -- ` into search query | Query safely parameterized; treated strictly as string literal; zero errors | Zero results; no SQL error | **PASS** |
| **SRC-03** | Server-Side Pagination Math | 42 records, 15/page | Request page 2 | Computes 3 total pages, offset = 15, displays items 16 to 30 | Correct page math calculated | **PASS** |
| **SRC-04** | Query Parameter Retention | Active filter + search | Click page 2 in pagination links | GET parameters (`q`, `program`, `status`) retained in page links | All query parameters preserved | **PASS** |
| **SRC-05** | Page Number Sanitization | Page parameter in URL | Input `page=-5` or `page=abc` | Clamped to page 1 without PHP warning | Clamped safely to 1 | **PASS** |

---

### Category I: Responsive Design & Cross-Device Layouts
| Test ID | Viewport Width | Elements Inspected | Expected Result | Actual Result | Status |
|---------|----------------|--------------------|-----------------|---------------|--------|
| **RESP-01** | Mobile (360px) | Navigation drawer, stat cards, tables | No horizontal page overflow; sidebar collapses into mobile drawer; tables scroll horizontally | Clean responsive layout; no overflow | **PASS** |
| **RESP-02** | Mobile (390px) | Form controls, action buttons, typography | Headings resize gracefully; buttons stack neatly; stat counts fit without clipping | Neatly aligned; fully readable | **PASS** |
| **RESP-03** | Tablet (768px) | Dashboard grid, navigation links | 2-column card layouts; readable tables; responsive modals | Grid adapts cleanly to 2 columns | **PASS** |
| **RESP-04** | Laptop (1366px)| Full layout, sidebar, tables, actions | Fixed sidebar; full desktop width cards; all tables expanded | Desktop presentation optimal | **PASS** |

---

### Category J: External Integrations (Out of Scope / Untested)
| Test ID | Feature | Preconditions | Test Steps | Expected Result | Actual Result | Status |
|---------|---------|---------------|------------|-----------------|---------------|--------|
| **EXT-01** | Live External SMTP Email Delivery | Live SMTP Server Credentials | Send automated email to Gmail via PHPMailer / SMTP | Email delivered to recipient inbox | Local lab environment has no external SMTP gateway configured; in-app notifications used instead | **Not Tested** |

---

## 4. Verification Conclusion
With **113 passed test cases** and **0 failures**, the core functional, relational, administrative, and security requirements of the **Student Assignment Submission System** have been verified and validated for institutional use.
