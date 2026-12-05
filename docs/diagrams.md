# System Diagrams Specification
## Student Assignment Submission System
**Institution:** Government Degree College Totakan  
**Authors:** Ibad Ullah, Muhammad Ilyas, Haroon Rashid  

---

This document provides architectural, database, behavioral, and data-flow diagrams for the **Student Assignment Submission System**. All diagrams are formatted using standard **Mermaid.js** syntax, which renders automatically in GitHub, Antigravity IDE, GitLab, and Markdown previewers, and can also be rendered at [mermaid.live](https://mermaid.live).

---

## 1. System Architecture Diagram

The system follows a classic **3-Tier Web Architecture**:
- **Presentation Tier:** HTML5, CSS3, Bootstrap 5.3, Vanilla JS
- **Application Logic Tier:** Apache 2.4, PHP 8+, RBAC Module, Secure File Handler, In-App Notifications
- **Data Tier:** MySQL / MariaDB Relational Database, Uploads File Storage

```mermaid
graph TD
    subgraph ClientLayer["Presentation Tier (Client Devices)"]
        BrowserMobile["Mobile Browser (360px - 400px)"]
        BrowserTablet["Tablet Device (768px)"]
        BrowserDesktop["Desktop / Laptop (1366px+)"]
    end

    subgraph WebServer["Application Logic Tier (Apache & PHP 8+)"]
        Apache["Apache Web Server (XAMPP Port 80)"]
        Router["Request Router & Auth Guard (auth.php / requireRole)"]
        
        subgraph SubModules["Core Modules"]
            AdminMod["Admin Module (/admin)"]
            TeacherMod["Teacher Module (/teacher)"]
            StudentMod["Student Module (/student)"]
            NotifEngine["Notification Dispatcher (notifications.php)"]
            FileEngine["File Upload & Download Guard (finfo & realpath)"]
            PaginationEngine["Pagination & Search Engine (pagination.php)"]
        end
    end

    subgraph DataStorage["Data Tier (Storage)"]
        MySQL[("MySQL Relational Database<br/>9 Normalized Tables<br/>14 Foreign Keys")]
        UploadsStorage[("Secure File Directory (/uploads)<br/>.htaccess Script Blocking<br/>assignments/ & submissions/")]
    end

    BrowserMobile --> Apache
    BrowserTablet --> Apache
    BrowserDesktop --> Apache

    Apache --> Router
    Router --> AdminMod
    Router --> TeacherMod
    Router --> StudentMod

    AdminMod --> NotifEngine
    TeacherMod --> NotifEngine
    StudentMod --> NotifEngine

    TeacherMod --> FileEngine
    StudentMod --> FileEngine

    AdminMod --> PaginationEngine
    TeacherMod --> PaginationEngine
    StudentMod --> PaginationEngine

    SubModules -->|PDO Prepared Queries| MySQL
    FileEngine -->|Safe Hash Storage| UploadsStorage
```

---

## 2. Use-Case Diagram

```mermaid
graph LR
    Admin((Administrator))
    Teacher((Teacher / Faculty))
    Student((Enrolled Student))

    subgraph SystemBoundary["Student Assignment Submission System"]
        UC_Login["Login & Authenticate"]
        UC_Logout["Logout & Invalidate Session"]
        UC_ManagePrograms["Manage Programs & Semesters"]
        UC_ManageSubjects["Manage Subjects & Assign Faculty"]
        UC_ManageUsers["Manage Teachers & Students"]
        UC_AuditSubmissions["Audit Coursework & Submissions"]
        
        UC_CreateAssignment["Create Assignment & Attach Instructions"]
        UC_EditAssignment["Edit Assignment & Deadlines"]
        UC_DownloadSub["Download Student Submission"]
        UC_GradeSubmission["Evaluate Submission & Enter Feedback"]
        
        UC_ViewEnrolled["View Enrolled Subjects & Coursework"]
        UC_DownloadAssign["Download Assignment Attachment"]
        UC_SubmitWork["Submit Assignment File & Remarks"]
        UC_ViewMarks["View Marks & Instructor Feedback"]
        
        UC_Notifications["View & Dismiss In-App Notifications"]
    end

    Admin --> UC_Login
    Admin --> UC_Logout
    Admin --> UC_ManagePrograms
    Admin --> UC_ManageSubjects
    Admin --> UC_ManageUsers
    Admin --> UC_AuditSubmissions
    Admin --> UC_Notifications

    Teacher --> UC_Login
    Teacher --> UC_Logout
    Teacher --> UC_CreateAssignment
    Teacher --> UC_EditAssignment
    Teacher --> UC_DownloadSub
    Teacher --> UC_GradeSubmission
    Teacher --> UC_Notifications

    Student --> UC_Login
    Student --> UC_Logout
    Student --> UC_ViewEnrolled
    Student --> UC_DownloadAssign
    Student --> UC_SubmitWork
    Student --> UC_ViewMarks
    Student --> UC_Notifications
```

---

## 3. Entity-Relationship (ER) Diagram

Represents the exact schema implemented in MySQL (`student_assignment_system.sql` + `add_notifications.sql`).

```mermaid
erDiagram
    users ||--o| teachers : "extends faculty profile"
    users ||--o| students : "extends student profile"
    users ||--o{ notifications : "receives"
    users ||--o{ submissions : "grades as graded_by"

    programs ||--o{ semesters : "contains"
    programs ||--o{ subjects : "offers"
    programs ||--o{ students : "enrolls"

    semesters ||--o{ subjects : "schedules"
    semesters ||--o{ students : "assigns current"

    teachers ||--o{ subjects : "teaches"
    teachers ||--o{ assignments : "authors"

    subjects ||--o{ assignments : "categorizes"

    assignments ||--o{ submissions : "receives"
    students ||--o{ submissions : "uploads"

    users {
        int id PK
        varchar full_name
        varchar email UK
        varchar password
        varchar phone
        enum role
        enum status
        timestamp created_at
        timestamp updated_at
    }

    programs {
        int id PK
        varchar program_name
        varchar program_code UK
        enum status
        timestamp created_at
    }

    semesters {
        int id PK
        int program_id FK
        varchar semester_name
        int semester_number
        enum status
    }

    teachers {
        int id PK
        int user_id FK,UK
        varchar employee_id UK
        varchar department
        varchar qualification
        enum status
    }

    students {
        int id PK
        int user_id FK,UK
        varchar roll_number UK
        int program_id FK
        int semester_id FK
        year admission_year
        enum status
    }

    subjects {
        int id PK
        varchar subject_name
        varchar subject_code UK
        int program_id FK
        int semester_id FK
        int teacher_id FK
        int credit_hours
        enum status
    }

    assignments {
        int id PK
        int subject_id FK
        int teacher_id FK
        varchar title
        text description
        varchar attachment
        decimal total_marks
        datetime due_date
        enum status
        timestamp created_at
    }

    submissions {
        int id PK
        int assignment_id FK
        int student_id FK
        varchar file_path
        varchar original_filename
        text remarks
        enum status
        decimal marks_obtained
        text feedback
        int graded_by FK
        datetime graded_at
        timestamp submitted_at
    }

    notifications {
        int id PK
        int user_id FK
        varchar title
        text message
        enum type
        varchar link
        tinyint is_read
        timestamp created_at
    }
```

---

## 4. Data Flow Diagram (DFD)

### Level 0: Context Diagram
```mermaid
graph TD
    Admin[Administrator]
    Teacher[Teacher / Faculty]
    Student[Student]

    System((Student Assignment<br/>Submission System))

    Admin -->|Academic structure & user configs| System
    System -->|System analytics & audit logs| Admin

    Teacher -->|Assignment guidelines & grades/feedback| System
    System -->|Student submission files & deadline alerts| Teacher

    Student -->|Coursework files & submission remarks| System
    System -->|Coursework guidelines, marks, & notifications| Student
```

### Level 1: Subsystem Data Flow
```mermaid
graph TD
    subgraph Processes
        P1["1.0 Authentication & Session Control"]
        P2["2.0 Academic & User Administration"]
        P3["3.0 Assignment Publishing & Attachment"]
        P4["4.0 Coursework Submission & Validation"]
        P5["5.0 Evaluation, Grading & Feedback"]
        P6["6.0 Notification Generation & Dispatch"]
    end

    subgraph DataStores
        DS_Users[("D1: Users & Profiles")]
        DS_Academic[("D2: Programs, Semesters, Subjects")]
        DS_Assignments[("D3: Assignments")]
        DS_Submissions[("D4: Submissions")]
        DS_Notifs[("D5: Notifications")]
        DS_Files[("D6: Uploads File Directory")]
    end

    User[Any User] -->|Credentials| P1
    P1 -->|Query Credentials| DS_Users
    P1 -->|Session Token| User

    Admin[Administrator] -->|Program/Subject/User Data| P2
    P2 -->|Write Entities| DS_Academic
    P2 -->|Write User Records| DS_Users

    Teacher[Teacher] -->|Assignment Meta + File| P3
    P3 -->|Store Meta| DS_Assignments
    P3 -->|Store Attachment| DS_Files
    P3 -->|Trigger New Assignment Event| P6

    Student[Student] -->|Upload File + Remarks| P4
    P4 -->|Verify Deadlines & Enrollments| DS_Assignments
    P4 -->|Save File| DS_Files
    P4 -->|Save Record| DS_Submissions
    P4 -->|Trigger Submission Event| P6

    Teacher -->|Marks & Comments| P5
    P5 -->|Update Record (status='graded')| DS_Submissions
    P5 -->|Trigger Grade Released Event| P6

    P6 -->|Write Alert| DS_Notifs
    DS_Notifs -->|Display Alerts & Badges| Student
    DS_Notifs -->|Display Alerts & Badges| Teacher
```

---

## 5. Assignment Submission & Evaluation Workflow Diagram

This sequence diagram depicts the complete end-to-end coursework lifecycle from instructor creation to student grade review.

```mermaid
sequenceDiagram
    autonumber
    actor T as Teacher
    actor S as Student
    participant Sys as Web Application (PHP/Apache)
    participant DB as MySQL Database
    participant FS as Uploads Storage

    %% Step 1: Assignment Creation
    T->>Sys: POST /teacher/create_assignment.php (Title, Due Date, Attachment)
    Sys->>Sys: Validate inputs, CSRF token, & verify MIME type
    Sys->>FS: Store sanitized file: uploads/assignments/asg_xxx.pdf
    Sys->>DB: INSERT INTO assignments (...)
    Sys->>DB: INSERT INTO notifications (Eligible enrolled students)
    Sys-->>T: Redirect with Flash Success "Assignment published"

    %% Step 2: Student Discovery & Download
    S->>Sys: GET /student/assignments.php
    Sys->>DB: SELECT assignments WHERE program_id = ? AND semester_id = ?
    DB-->>Sys: Return assignment record
    Sys-->>S: Render assignment with status ("Pending")
    S->>Sys: GET /student/download_assignment.php?id=1
    Sys->>FS: Verify realpath & stream file bytes
    FS-->>S: Download instructional attachment

    %% Step 3: Student Submission
    S->>Sys: POST /student/submit_assignment.php (Submission File, Remarks)
    Sys->>Sys: Validate file extension, size <= 10MB, MIME type
    Sys->>Sys: Check current timestamp vs due_date (status = 'submitted' or 'late')
    Sys->>FS: Store submission file: uploads/submissions/sub_xxx.pdf
    Sys->>DB: INSERT INTO submissions (...)
    Sys->>DB: INSERT INTO notifications (Notify assignment author teacher)
    Sys-->>S: Redirect with Flash Success "Assignment submitted"

    %% Step 4: Teacher Grading
    T->>Sys: GET /teacher/submissions.php
    Sys->>DB: SELECT submissions JOIN assignments WHERE teacher_id = ?
    DB-->>Sys: Return pending submissions
    Sys-->>T: Display submissions list
    T->>Sys: GET /teacher/download_submission.php?id=X
    Sys->>FS: Stream student coursework file
    FS-->>T: Review coursework offline
    T->>Sys: POST /teacher/grade_submission.php (Marks Obtained, Written Feedback)
    Sys->>DB: UPDATE submissions SET marks_obtained = ?, feedback = ?, status = 'graded', graded_by = ?, graded_at = NOW()
    Sys->>DB: INSERT INTO notifications (Notify submitting student)
    Sys-->>T: Flash Success "Submission graded"

    %% Step 5: Student Feedback Review
    S->>Sys: GET /student/marks_feedback.php
    Sys->>DB: SELECT submissions WHERE student_id = ? AND status = 'graded'
    DB-->>Sys: Return score, max marks, percentage, and teacher comments
    Sys-->>S: Render Gradebook with score badges and instructor remarks
```
