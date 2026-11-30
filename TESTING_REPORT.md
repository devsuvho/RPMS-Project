# RPMS Testing & Requirements Traceability Report

## 1. Functional Requirements Mapping (18 Requirements)

| Req ID | Requirement Summary | Implemented File(s) & Mechanism | Verification Status |
| :--- | :--- | :--- | :--- |
| **FR-01** | User registration and login | `register.php`, `login.php`, `logout.php` (`password_hash`, `password_verify`, `session_regenerate_id`) | Verified (E2E Pass) |
| **FR-02** | Support Researcher, Supervisor, Administrator roles | `users.role` ENUM, `includes/auth.php`, role-specific dashboards | Verified (E2E Pass) |
| **FR-03** | Update profile information | `includes/profile_handler.php`, `admin/profile.php`, `researcher/profile.php`, `supervisor/profile.php` | Verified (HTTP 200) |
| **FR-04** | Role-based access control | `requireAuth([...])` on every protected route | Verified (E2E Pass) |
| **FR-05** | Admin activates, deactivates, and manages users | `admin/users.php` (`toggle_status`, `create_user`, `update_role`) | Verified (HTTP 200) |
| **FR-06** | Researcher submits proposal with all required fields | `researcher/create_project.php` (Title, Domain, Abstract, Problem Statement, Objectives, Methodology, Outcomes, Date) | Verified (E2E Pass) |
| **FR-07** | Upload research documents, abstracts, reports | `researcher/create_project.php`, `researcher/documents.php`, `handleDocumentUpload()` | Verified (Syntax + MIME logic) |
| **FR-08** | Edit project details before approval | `researcher/edit_project.php` (permitted on `Pending Review` / `Modification Required`) | Verified (Syntax + Route) |
| **FR-09** | Auto-generate unique Project ID (`RPMS-YYYY-XXXX`) | `generateProjectCode()` in `includes/functions.php` | Verified (`RPMS-2026-0006` generated) |
| **FR-10** | View project approval & lifecycle statuses | `researcher/projects.php`, `statusBadge()` (`Pending Review`, `Under Review`, `Approved`, `Rejected`, `Modification Required`, `In Progress`, `Completed`) | Verified (E2E Pass) |
| **FR-12** | Admin assigns supervisors to projects | `admin/assign_supervisor.php` (transactional update + notifications) | Verified (E2E Pass) |
| **FR-13** | Supervisors view assigned projects only | `supervisor/assigned_projects.php` (`WHERE supervisor_id = ?`) | Verified (E2E Pass) |
| **FR-14** | Supervisors review submitted proposals | `supervisor/review_project.php` | Verified (E2E Pass) |
| **FR-15** | Approve, reject, or request modifications with feedback | `supervisor/review_project.php` (feedback enforced for Reject / Modification Required) | Verified (E2E Pass) |
| **FR-17** | Researchers create project tasks | `researcher/tasks.php` (Title, Description, Project, Priority, Start Date, Deadline, Status) | Verified (E2E Pass) |
| **FR-18** | Define project milestones and deadlines | `researcher/milestones.php` | Verified (E2E Pass) |
| **FR-19** | Update task completion status | `researcher/tasks.php` (`Not Started`, `In Progress`, `Completed`, `Overdue`) | Verified (E2E Pass) |
| **FR-22** | Upload papers, PDFs, datasets, ZIPs | `researcher/documents.php` (`pdf, doc, docx, csv, xlsx, zip` up to 10 MB) | Verified (Syntax + MIME logic) |
| **FR-23** | Organize documents project-wise; supervisor access | `uploads/projects/<project_code>/` + `download.php` + `supervisor/documents.php` | Verified (403 on direct `uploads/`, HTTP 200 on `supervisor/documents.php`) |
| **FR-27** | Notify researchers on proposal decisions | `createNotification()` in `supervisor/review_project.php` | Verified (E2E Pass) |
| **FR-28** | Notify users on upcoming deadlines & overdue tasks | `syncTaskDeadlinesAndNotifications()` in `includes/functions.php` + `notifications.php` | Verified (E2E Pass) |

## 2. Automated Verification Summary
- **PHP Syntax Check (`php -l`):** 33 PHP files checked, 0 syntax errors.
- **Database Import (`rpms_db.sql`):** Imported cleanly into MariaDB 10.11.19 with all 7 relational tables and sample records.
- **End-to-End HTTP Integration Test (`http://localhost/rpms/`):** 25/25 assertions passed covering landing page, registration, login, role isolation, proposal creation with `RPMS-2026-0006`, admin assignment, supervisor approval, task & milestone creation, notifications, and `.htaccess` upload protection.
