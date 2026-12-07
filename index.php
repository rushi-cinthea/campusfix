<?php require __DIR__ . '/db.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CampusFix | Kirinyaga University Maintenance Portal</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="notice-bar">
  Urgent hazards (fire, live exposed wires, major flooding) must be reported immediately through official campus emergency channels.
</div>

<nav class="navbar">
  <a href="index.php" class="brand">
    <img src="assets/kyu-logo.png" alt="KyU Logo">
    <span>CampusFix</span>
  </a>
  <div class="nav-links">
    <?php if (!empty($_SESSION['user_id'])): ?>
      <a href="dashboard.php">Dashboard</a>
      <a href="logout.php">Logout</a>
    <?php else: ?>
      <a href="login.php">Login</a>
      <a href="register.php" class="active">Register</a>
    <?php endif; ?>
  </div>
</nav>

<header class="hero">
  <div class="hero-content">
    <h1>Report Campus Faults.<br>Track Every Repair.</h1>
    <p>A transparent maintenance portal for Kirinyaga University students, staff, technicians, and coordinators from initial fault report to verified completion.</p>
    <div class="hero-actions">
      <a href="login.php" class="btn btn-light">Sign In</a>
      <a href="register.php" class="btn btn-outline">Create Reporter Account</a>
    </div>
  </div>
</header>

<main class="container">
  <div class="stats-grid">
    <div class="stat-box"><span>Step 1</span><strong>Report</strong><p>Log classroom, hostel, or washroom faults with exact building and room.</p></div>
    <div class="stat-box"><span>Step 2</span><strong>Assign</strong><p>Coordinators set priority, target dates, and assign active technicians.</p></div>
    <div class="stat-box"><span>Step 3</span><strong>Resolve</strong><p>Technicians record progress and resolution notes in real time.</p></div>
    <div class="stat-box"><span>Step 4</span><strong>Confirm</strong><p>Reporters verify the fix or reopen the ticket with a reason.</p></div>
  </div>
</main>

</body>
</html>