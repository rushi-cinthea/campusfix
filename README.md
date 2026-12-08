# CampusFix — Campus Maintenance & Fault Reporting System

**Course Unit:** SPI 2301  
**Institution:** Kirinyaga University  
**Live Application:** http://campusfix-kyu.great-site.net

---

## 1. Group Members

| # | Full Name | Registration Number |
| :--- | :--- | :--- |
| 1 | Christopher Ngetha | CT100/G/I18147/23 |
| 2 | Isaac Julius Wainaina | CT100/G/22432/24 |
| 3 | Njoroge Clarence Muchiri | CT100/G/18630/234 |
| 4 | Benson Mutiso | CT100/G/22490/24 |
| 5 | Glenn Otieno Okello | CT100/G/21878/24 |
| 6 | Cynthia Wanjiru Gitau | CT100/G/20299/23 |
| 7 | Macharia Cathrine Njeri | CT100/G/20401/23 |
| 8 | Albert Ngung’u | CT100/G/15899/22 |

---

## 2. System Overview

CampusFix replaces manual paper-based maintenance logs at Kirinyaga University with a centralized, role-based fault tracking platform. Students and staff report campus infrastructure defects (electrical, plumbing, ICT, furniture), maintenance coordinators triage and assign tickets, and technicians update repair statuses through resolution.

### Core Implemented Features
- **Role-Based Access Control (RBAC):** Dedicated dashboards and permissions for Reporters, Coordinators, and Technicians.
- **Fault Reporting & Lifecycle Tracking:** Ticket submission with location, category, priority level, and real-time status progression (`Pending` -> `Assigned` -> `In Progress` -> `Resolved`).
- **Coordinator Dispatch:** Centralized queue to review incoming reports and assign technicians.
- **Technician Work Orders:** Filtered task view for assigned technicians to log progress and close completed repairs.
- **Authentication & Security:** Session-based authentication, password hashing, password visibility toggles, password reset flow, and PDO prepared statements to prevent SQL injection.

---

## 3. Test Login Credentials

Access `http://campusfix-kyu.great-site.net` using the test accounts below. The universal password for all test accounts is **`password`**.

| User Role | Email Address | Password | Primary Test Actions |
| :--- | :--- | :--- | :--- |
| **Coordinator** | `coordinator@kyu.ac.ke` | `password` | View all reports, assign technicians, monitor campus-wide status |
| **Technician** | `tech.mwangi@kyu.ac.ke` | `password` | View assigned tasks, update repair status to In Progress / Resolved |
| **Reporter** | `cynthia.students@kyu.ac.ke` | `password` | Submit a new maintenance fault, track personal ticket status |

---

## 4. Technical Architecture & Project Structure

- **Backend:** PHP 8+ (PDO database abstraction)
- **Database:** MySQL (`campusfix.sql`)
- **Frontend:** HTML5, CSS3, Vanilla JavaScript
- **Hosting:** InfinityFree (`http://campusfix-kyu.great-site.net`)

```text
CampusFix/
├── index.php              # Entry point & login interface
├── register.php           # Reporter account registration
├── forgot_password.php    # Password recovery workflow
├── dashboard.php          # Role-based router / main dashboard
├── db.php                 # PDO MySQL database connection configuration
├── campusfix.sql          # Relational database schema and seed data
├── assets/                # Stylesheets, client-side scripts, and UI icons
└── README.md              # Project documentation