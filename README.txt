CAMPUSFIX — CAMPUS MAINTENANCE & FAULT REPORTING SYSTEM
=======================================================

Course Unit:      SPI 2301
Institution:      Kirinyaga University
Live Application: http://campusfix-kyu.great-site.net


1. GROUP MEMBERS
----------------
1. Christopher Ngetha         - CT100/G/18147/23
2. Isaac Julius Wainaina      - CT100/G/22432/24
3. Njoroge Clarence Muchiri   - CT100/G/18630/23
4. Benson Mutiso              - CT100/G/22490/24
5. Glenn Otieno Okello        - CT100/G/21878/24
6. Cynthia Wanjiru Gitau      - CT100/G/20299/23
7. Macharia Cathrine Njeri    - CT100/G/20401/23
8. Albert Ngung'u             - CT100/G/15899/22


2. SYSTEM OVERVIEW
------------------
CampusFix replaces manual paper-based maintenance logs at Kirinyaga University with a centralized, role-based fault tracking platform. Students and staff report campus infrastructure defects (electrical, plumbing, ICT, furniture), maintenance coordinators triage and assign tickets, and technicians update repair statuses through resolution.

Core Implemented Features:
- Role-Based Access Control (RBAC): Dedicated dashboards and permissions for Reporters, Coordinators, and Technicians.
- Fault Reporting & Lifecycle Tracking: Ticket submission with location, category, priority level, and real-time status progression (Pending -> Assigned -> In Progress -> Resolved).
- Coordinator Dispatch: Centralized queue to review incoming reports and assign technicians.
- Technician Work Orders: Filtered task view for assigned technicians to log progress and close completed repairs.
- Authentication & Security: Session-based authentication, password hashing, password visibility toggles, password reset flow, and PDO prepared statements to prevent SQL injection.


3. TEST LOGIN CREDENTIALS
-------------------------
Access http://campusfix-kyu.great-site.net using the test accounts below.
Universal Password for all test accounts: password

- Coordinator: coordinator@kyu.ac.ke  | Password: password
- Technician:  tech.mwangi@kyu.ac.ke  | Password: password
- Reporter:    cynthia.students@kyu.ac.ke | Password: password


4. TECHNICAL ARCHITECTURE & PROJECT STRUCTURE
---------------------------------------------
- Backend:  PHP 8+ (PDO database abstraction)
- Database: MySQL (campusfix.sql)
- Frontend: HTML5, CSS3, Vanilla JavaScript
- Hosting:  InfinityFree (http://campusfix-kyu.great-site.net)

CampusFix/
  index.php              - Entry point & login interface
  register.php           - Reporter account registration
  forgot_password.php    - Password recovery workflow
  dashboard.php          - Role-based router / main dashboard
  db.php                 - PDO MySQL database connection configuration
  campusfix.sql          - Relational database schema and seed data
  assets/                - Stylesheets, client-side scripts, and UI icons
  README.txt             - Project documentation


5. LOCAL DEPLOYMENT INSTRUCTIONS (XAMPP)
----------------------------------------
1. Place the CampusFix directory inside C:\xampp\htdocs\.
2. Open the XAMPP Control Panel and start Apache and MySQL.
3. Navigate to http://localhost/phpmyadmin, create a database named campusfix, and import campusfix.sql.
4. Confirm db.php matches your local credentials (host: localhost, dbname: campusfix, user: root, password: "").
5. Access the system at http://localhost/CampusFix/.