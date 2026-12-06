# 🎓 Student Assignment Submission System

<p align="center">
  <img src="https://img.shields.io/badge/PHP-8.2-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.2">
  <img src="https://img.shields.io/badge/MySQL-8.0-4479A1?style=for-the-badge&logo=mysql&logoColor=white" alt="MySQL 8.0">
  <img src="https://img.shields.io/badge/Bootstrap-5.3-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white" alt="Bootstrap 5.3">
  <img src="https://img.shields.io/badge/License-Educational-green?style=for-the-badge" alt="Educational">
</p>

<p align="center"><b>A web portal for Government Degree College Totakan — teachers create assignments, students submit them online, and teachers grade them with feedback. No more paper, no more WhatsApp groups.</b></p>

---

## 👥 Team

| Member | Role |
|---|---|
| **Ibad Ullah** | **Team Lead** — system design, backend, login & security, database, testing |
| Muhammad Ilyas | Database & SQL support |
| Haroon Rashid | UI review, testing & documentation support |

**Supervisor:** Professor Zia Ud Din, Department of Computer Science
**College:** Government Degree College Totakan, Malakand
**Session:** 2022–2026

---

## ✨ What it does

| Panel | Features |
|---|---|
| **👨‍💼 Admin** | Live dashboard, programs & semesters, subjects, teachers & students, full submission audit |
| **👨‍🏫 Teacher** | Own dashboard, create assignments with file attachments, download submissions, grade with feedback |
| **👨‍🎓 Student** | Enrolled subjects only, download guidelines, submit before deadline, see marks & feedback |

- 🔔 In-app notifications for new assignments, deadlines (24h) and released grades
- ⏰ Automatic late-submission flag after the due date
- 🔍 Search, filters and server-side pagination everywhere
- 🔒 Login with roles, bcrypt passwords, CSRF tokens, prepared statements, safe file uploads

---

## 🛠️ Built with

- **PHP 8+** (plain PHP, no framework) + **PDO** for safe database queries
- **MySQL** — 9 tables, 14 foreign keys
- **Bootstrap 5** + custom CSS (green / amber / teal theme)
- **Vanilla JavaScript** — no build tools, no Node needed
- Runs on **XAMPP** (Apache + MySQL)

---

## 🚀 Quick start

```bash
# 1. Copy the project into XAMPP
C:\xampp\htdocs\student-assignment-system\

# 2. Start Apache and MySQL from the XAMPP Control Panel

# 3. Import the database in phpMyAdmin
database/student_assignment_system.sql

# 4. Open in your browser
http://localhost/student-assignment-system/
```

Default login details are in the SQL seed file. Change the admin password after the first login.

> 💡 **Tip:** on Windows you can also double-click `start-website.bat` — it starts the servers and opens the site for you.

---

## 📁 Project structure

```
student-assignment-system/
├── admin/          # Admin panel (dashboard, programs, users, audit)
├── teacher/        # Teacher panel (assignments, submissions, grading)
├── student/        # Student panel (subjects, submit, marks & feedback)
├── config/         # Database connection (config/database.php)
├── includes/       # Login checks, notifications, pagination, layout
├── assets/         # CSS and JavaScript
├── database/       # SQL file to create the database
├── docs/           # Report, diagrams, testing report, viva questions
└── uploads/        # Assignment & submission files (uploads blocked from running code)
```

---

## 🔐 Security

- Every query uses **PDO prepared statements** — no SQL injection
- Passwords stored with **bcrypt** (`password_hash`)
- **CSRF tokens** on all forms, **session regeneration** on login
- Uploads checked by **extension + MIME type**, renamed randomly, max 10 MB
- `uploads/` cannot run PHP code (`.htaccess` blocks it)
- Downloads checked with `realpath()` — no path can escape the uploads folder

---

## 📄 Documents

| File | What is inside |
|---|---|
| `docs/FYP_Report.md` | Full final-year project report |
| `docs/diagrams.md` | Architecture, ER diagram, data-flow diagrams |
| `docs/Testing_Report.md` | Test cases — **113 passed out of 114** |
| `docs/Viva_Questions.md` | 45 viva questions with answers |
| `docs/Presentation_Outline.md` | 15-slide presentation guide |
| `docs/Final_Checklist.md` | Readiness checklist |

---

## 📌 Programs covered

BS Computer Science (8 semesters) · BS Urdu (8) · BS Mathematics (8) · Associate Degree (4) · Associate Degree in Science (4)

---

<p align="center">Made for Government Degree College Totakan 🎓</p>
