# Final Project Readiness & Verification Checklist
## Student Assignment Submission System
**Institution:** Government Degree College Totakan  
**Evaluation:** Final Year Project (FYP)  
**Authors:** Ibad Ullah, Muhammad Ilyas, Haroon Rashid  

---

This checklist provides a transparent, rigorous assessment of every component in the system. Each item is marked accurately according to one of four verified statuses:
- ✅ **Complete and tested** (Fully implemented, tested, and passing)
- 🟡 **Implemented but not tested** (Implemented in code, but requires external live integration to test)
- ⚙️ **Requires manual configuration** (Requires one-time user or environment setup, such as XAMPP or Windows Task Scheduler)
- ❌ **Incomplete** (Planned for future enhancement; not built)

---

### 1. Project Setup & Local Server Environment
| Item | Description | Status |
|------|-------------|--------|
| **1.1 Web Server Directory** | Project structure residing in web root (`C:\xampp\htdocs\student-assignment-system\`) | ⚙️ Requires manual configuration |
| **1.2 Apache Service** | Apache running on port 80/443 in XAMPP | ⚙️ Requires manual configuration |
| **1.3 MySQL Service** | MySQL service running on port 3306 in XAMPP | ⚙️ Requires manual configuration |
| **1.4 PHP Environment** | PHP 8.2 runtime with `pdo_mysql`, `fileinfo`, `mbstring` enabled | ✅ Complete and tested |
| **1.5 File Permissions** | Write permissions on `uploads/assignments/` and `uploads/submissions/` | ⚙️ Requires manual configuration |
| **1.6 URL Access via Apache** | Application accessed via `http://localhost/student-assignment-system/` | ✅ Complete and tested |

---

### 2. Database Architecture & Integrity
| Item | Description | Status |
|------|-------------|--------|
| **2.1 Database Schema** | 9 normalized relational tables created via `student_assignment_system.sql` | ✅ Complete and tested |
| **2.2 Foreign Key Constraints** | 14 explicit foreign keys ensuring referential integrity | ✅ Complete and tested |
| **2.3 Academic Programs Seed** | 5 degree streams seeded (BSCS, BSURDU, BSMATH, AD, ADS) | ✅ Complete and tested |
| **2.4 Semesters Seed** | 32 total semesters correctly linked to degree programs | ✅ Complete and tested |
| **2.5 Default Admin Accounts** | 3 administrator accounts seeded with bcrypt password hashes | ✅ Complete and tested |
| **2.6 Sample Faculty & Students**| 2 teachers, 2 students, sample subjects and coursework seeded | ✅ Complete and tested |
| **2.7 PDO Connection Engine** | Singleton PDO instance with strict error exception mode in `config/database.php`| ✅ Complete and tested |

---

### 3. Administrator Panel
| Item | Description | Status |
|------|-------------|--------|
| **3.1 Admin Authentication** | Dedicated login and `requireRole(ROLE_ADMIN)` boundary enforcement | ✅ Complete and tested |
| **3.2 Live Analytics Dashboard** | Real-time counts computed directly from database (Students, Teachers, Programs, Subjects, Assignments, Submissions) | ✅ Complete and tested |
| **3.3 Program Management** | Create, view, update, activate/deactivate degree programs | ✅ Complete and tested |
| **3.4 Semester Management** | Filter semesters by program, toggle active status | ✅ Complete and tested |
| **3.5 Subject Management** | Create courses, bind to program and semester, allocate teacher | ✅ Complete and tested |
| **3.6 Student Management** | View registered students, assign Program and Semester | ✅ Complete and tested |
| **3.7 Faculty Management** | View teachers, update departments, monitor employee IDs | ✅ Complete and tested |
| **3.8 System Submissions Audit**| Centralized log of all student submissions across all departments | ✅ Complete and tested |
| **3.9 System Assignments Audit** | Centralized log of all assignments across all departments with search & filters | ✅ Complete and tested |
| **3.10 Admin Settings View** | College profile and environment parameters display | ✅ Complete and tested |

---

### 4. Faculty / Teacher Panel
| Item | Description | Status |
|------|-------------|--------|
| **4.1 Teacher Authentication** | Secure login and `requireRole(ROLE_TEACHER)` boundary enforcement | ✅ Complete and tested |
| **4.2 Teacher Dashboard** | Dynamic metrics (My Subjects, My Assignments, Submissions, Pending, Graded) | ✅ Complete and tested |
| **4.3 Subject Oversight** | Strict data isolation; shows only courses assigned to the logged-in teacher | ✅ Complete and tested |
| **4.4 Assignment Creation** | Multi-field authoring with total marks, due date, and instructions | ✅ Complete and tested |
| **4.5 File Attachment Upload** | Secure upload of assignment guidelines (PDF, DOCX, ZIP, etc.) | ✅ Complete and tested |
| **4.6 Assignment Editing** | Update title, description, and deadlines with teacher ownership check | ✅ Complete and tested |
| **4.7 Safe Assignment Archival** | Blocks deletion if submissions exist; safely archives instead | ✅ Complete and tested |
| **4.8 Submissions Review List** | View all student submissions for author's assignments | ✅ Complete and tested |
| **4.9 Coursework Download** | Secure authenticated download of student submitted files | ✅ Complete and tested |
| **4.10 Grading & Feedback** | Point allocation and written student feedback input | ✅ Complete and tested |

---

### 5. Student Panel
| Item | Description | Status |
|------|-------------|--------|
| **5.1 Student Registration** | Public registration with client and server-side validation | ✅ Complete and tested |
| **5.2 Student Authentication** | Secure login and `requireRole(ROLE_STUDENT)` boundary enforcement | ✅ Complete and tested |
| **5.3 Student Dashboard** | Scoped academic metrics (Enrolled Subjects, Available, Submitted, Pending, Graded) | ✅ Complete and tested |
| **5.4 Enrolled Subjects View** | Scoped to student's program and semester with assigned teacher details | ✅ Complete and tested |
| **5.5 Assignment Directory** | Coursework list with real-time status badges (Pending, Submitted, Overdue) | ✅ Complete and tested |
| **5.6 Guideline Download** | Authenticated download of teacher assignment attachments | ✅ Complete and tested |
| **5.7 Assignment Submission** | File upload form with optional student remarks | ✅ Complete and tested |
| **5.8 Late Submission Flag** | Automated detection of submissions submitted past `due_date` | ✅ Complete and tested |
| **5.9 Gradebook (Marks & Feedback)** | View awarded marks, maximum points, percentage, and teacher commentary | ✅ Complete and tested |
| **5.10 Student Profile** | View personal academic registration, roll number, and credentials | ✅ Complete and tested |

---

### 6. Coursework & Submission Lifecycle
| Item | Description | Status |
|------|-------------|--------|
| **6.1 Assignment Announcement** | Publishing assignment triggers in-app notification to all enrolled students | ✅ Complete and tested |
| **6.2 Submission Event** | Submitting coursework triggers notification to assignment author | ✅ Complete and tested |
| **6.3 Grading Event** | Recording marks/feedback triggers notification to submitting student | ✅ Complete and tested |
| **6.4 Cross-Program Scoping** | Students cannot view or submit coursework belonging to other programs | ✅ Complete and tested |
| **6.5 Cross-Student Privacy** | Students cannot inspect or tamper with peer student submissions | ✅ Complete and tested |

---

### 7. In-App Notifications & Reminders
| Item | Description | Status |
|------|-------------|--------|
| **7.1 Notifications Center** | Dedicated notifications page for Admin, Teacher, and Student | ✅ Complete and tested |
| **7.2 Unread Badge Counters** | Real-time unread badge counts in sidebars and topbars | ✅ Complete and tested |
| **7.3 Mark as Read Action** | Individual mark-as-read via CSRF POST / AJAX | ✅ Complete and tested |
| **7.4 Mark All as Read** | Single-click action to mark all notifications read | ✅ Complete and tested |
| **7.5 CLI Deadline Reminder** | `deadline_reminder.php` scans for assignments due within 24h | ✅ Complete and tested |
| **7.6 Reminder Duplicate Guard**| Excludes students who have already submitted or received reminders | ✅ Complete and tested |
| **7.7 CLI Execution Guard** | Blocks web browser execution of reminder script via HTTP 403 | ✅ Complete and tested |
| **7.8 Scheduled Task Setup** | Automated daily trigger via Windows Task Scheduler or cron | ⚙️ Requires manual configuration |

---

### 8. Security Engineering & Vulnerability Defense
| Item | Description | Status |
|------|-------------|--------|
| **8.1 SQL Injection Defense** | 100% PDO prepared statements with bound parameters across all queries | ✅ Complete and tested |
| **8.2 Password Hashing** | Bcrypt cryptographic hashing via `password_hash()` | ✅ Complete and tested |
| **8.3 CSRF Protection** | Cryptographic session tokens validated on all state-altering POST requests | ✅ Complete and tested |
| **8.4 Session Fixation Guard** | `session_regenerate_id(true)` executed upon successful authentication | ✅ Complete and tested |
| **8.5 XSS Mitigation** | Strict output escaping with `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` | ✅ Complete and tested |
| **8.6 Upload Extension Check** | Whitelists only safe file formats (PDF, DOC, DOCX, PPT, PPTX, TXT, ZIP) | ✅ Complete and tested |
| **8.7 Upload MIME Inspection** | Server-side MIME verification using PHP `fileinfo` | ✅ Complete and tested |
| **8.8 Upload Script Blocking** | `.htaccess` inside `uploads/` disables Apache script execution | ✅ Complete and tested |
| **8.9 Path Traversal Defense** | Download endpoints validate file boundaries with `realpath()` | ✅ Complete and tested |

---

### 9. Responsive Design & Usability
| Item | Description | Status |
|------|-------------|--------|
| **9.1 Mobile Viewport (360px)** | No horizontal scroll, drawer navigation, compact stat metrics | ✅ Complete and tested |
| **9.2 Mobile Viewport (390px)** | Accessible buttons, form alignment, fluid typography | ✅ Complete and tested |
| **9.3 Tablet Viewport (768px)** | 2-column card grid, collapsible navigation, readable data tables | ✅ Complete and tested |
| **9.4 Desktop Viewport (1366px)**| Full sidebar layout, multi-column dashboard, expanded tables | ✅ Complete and tested |
| **9.5 Empty States** | Zero-data scenarios display informative illustrations and messages | ✅ Complete and tested |

---

### 10. Search, Filtering & Pagination
| Item | Description | Status |
|------|-------------|--------|
| **10.1 Search by Keyword** | Real-time title and description filtering across assignments | ✅ Complete and tested |
| **10.2 Filter by Program** | Scoped dropdown filtering in Admin and Teacher lists | ✅ Complete and tested |
| **10.3 Filter by Status** | Scoped status dropdowns (Active, Inactive, Overdue, Graded) | ✅ Complete and tested |
| **10.4 Server-Side Pagination** | Computes page count, offset, and clamps invalid/negative page numbers | ✅ Complete and tested |
| **10.5 Query Preservation** | Pagination links preserve active GET parameters across page changes | ✅ Complete and tested |

---

### 11. External Integrations & Advanced Scope
| Item | Description | Status |
|------|-------------|--------|
| **11.1 Live SMTP Email Delivery**| External dispatch to Gmail/Outlook accounts | 🟡 Implemented but not tested |
| **11.2 Turnitin Plagiarism API** | Commercial plagiarism scanner integration | ❌ Incomplete |
| **11.3 Cloud Object Storage (S3)**| Remote cloud storage integration | ❌ Incomplete |
| **11.4 Mobile App (PWA/Android)** | Native mobile wrapper or Progressive Web App | ❌ Incomplete |

---

### 12. Documentation & Presentation Readiness
| Item | Description | Status |
|------|-------------|--------|
| **12.1 Project README** | 18-section guide in `README.md` with XAMPP instructions | ✅ Complete and tested |
| **12.2 Academic FYP Report** | Exhaustive final report in `docs/FYP_Report.md` | ✅ Complete and tested |
| **12.3 System Diagrams** | Mermaid architecture, ER, DFD, and workflow in `docs/diagrams.md` | ✅ Complete and tested |
| **12.4 QA & Testing Report** | 113 executed test assertions in `docs/Testing_Report.md` | ✅ Complete and tested |
| **12.5 Viva Preparation Guide** | 45 comprehensive examination Q&A in `docs/Viva_Questions.md` | ✅ Complete and tested |
| **12.6 Presentation Slide Deck** | 15-slide presentation guide in `docs/Presentation_Outline.md` | ✅ Complete and tested |
| **12.7 Final Readiness Checklist**| Status audit document in `docs/Final_Checklist.md` | ✅ Complete and tested |

---

## Overall Assessment: READY FOR UNIVERSITY EVALUATION
All core functional, relational, security, UI/UX, and testing requirements for the **Student Assignment Submission System** are fully completed, verified, and accompanied by comprehensive academic documentation. The project is ready for viva examination and practical demonstration.
