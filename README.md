# Research Project Management System (RPMS)

A full-stack academic web application for managing research proposals, supervisor assignments, tasks, milestones, documents, and notifications.

## Technology Stack
- **Frontend:** HTML5, CSS3, JavaScript, Bootstrap 5.3, Font Awesome 6.5, Chart.js 4.4, Inter Typography
- **Backend:** PHP 8+ (PDO prepared statements, PHP Sessions, CSRF protection, `password_hash`/`password_verify`)
- **Database:** MySQL / MariaDB (`rpms_db`)
- **Environment:** Windows + XAMPP (Apache & MySQL)

## Local Installation (XAMPP)
1. Ensure the project folder is located at `C:\xampp\htdocs\rpms\`.
2. Open **XAMPP Control Panel** and start **Apache** and **MySQL**.
3. Open **phpMyAdmin** at `http://localhost/phpmyadmin`.
4. Click **Import**, select `database/rpms_db.sql`, and click **Go** (or run `mysql -u root < database/rpms_db.sql`).
5. Access the application in your browser at:
   `http://localhost/rpms/`

## Sample Test Accounts
| Role | Email | Password |
| :--- | :--- | :--- |
| **Administrator** | `admin@rpms.edu` | `Admin@123` |
| **Researcher 1** | `researcher1@rpms.edu` | `Researcher@123` |
| **Researcher 2** | `researcher2@rpms.edu` | `Researcher@123` |
| **Researcher 3** | `researcher3@rpms.edu` | `Researcher@123` |
| **Supervisor 1** | `supervisor1@rpms.edu` | `Supervisor@123` |
| **Supervisor 2** | `supervisor2@rpms.edu` | `Supervisor@123` |

## Key Features
- **Role-Based Access Control:** Independent dashboards and strict route/ownership enforcement for Administrator, Researcher, and Supervisor roles.
- **Proposal Lifecycle:** Auto-generated unique IDs (`RPMS-YYYY-XXXX`), editing prior to approval, supervisor assignment, and structured review decisions (`Approved`, `Rejected`, `Modification Required`).
- **Tasks & Milestones:** Prioritized task tracking, milestone deadlines, and automatic overdue detection with in-app notifications.
- **Secure Document Repository:** Project-wise storage under `uploads/projects/<project_code>/` with MIME/extension validation, `.htaccess` direct-access blocking, and role-gated downloads via `download.php`.
- **Analytics:** Live Chart.js visualizations and CSV report exports backed by MySQL queries.
