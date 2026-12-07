CampusFix — Kirinyaga University Campus Maintenance Reporting & Tracking System
================================================================================

1. Project Overview
-------------------
CampusFix is a web-based campus maintenance fault reporting, job assignment, and
repair tracking portal built for Kirinyaga University using HTML5, CSS3, PHP,
and MySQL (XAMPP).

2. Folder Structure
-------------------
campusfix/
├── index.php            (Landing page with campus overview & emergency notice)
├── login.php            (User authentication with CSRF protection)
├── register.php         (Self-registration for student/staff reporters)
├── logout.php           (Session termination)
├── dashboard.php        (Role-aware request list, live counters & search/filter)
├── new_request.php      (Submit a new maintenance fault report)
├── edit_request.php     (Edit own unassigned Submitted requests)
├── request_detail.php   (Assign technician, update status, resolve, confirm/reopen & audit log)
├── reports.php          (Coordinator reports: Workload, Technician Performance, Recurring Faults + CSV)
├── admin_manage.php     (Coordinator management of staff accounts, categories & locations)
├── db.php               (PDO database connection, session & CSRF helpers)
├── style.css            (Responsive stylesheet)
├── campusfix.sql        (Database schema & sample seed data)
├── README.txt           (Setup & testing guide)
└── assets/
    ├── kyu-logo.png
    ├── hero-campus.jpg
    └── login-tech.jpg

3. Installation & Setup (XAMPP)
-------------------------------
1. Place the 'campusfix' folder inside C:\xampp\htdocs\
2. Open XAMPP Control Panel (Run as Administrator) and start Apache and MySQL.
3. Open http://localhost/phpmyadmin in your browser.
4. Click the "Import" tab, select C:\xampp\htdocs\campusfix\campusfix.sql, and click "Import".
5. Open http://localhost/campusfix/index.php in your browser.

4. Demo Login Credentials (Password for all accounts: password)
---------------------------------------------------------------
- Coordinator: coordinator@kyu.ac.ke
- Technician:  tech.mwangi@kyu.ac.ke
- Technician:  tech.wambui@kyu.ac.ke
- Reporter:    cynthia.student@kyu.ac.ke