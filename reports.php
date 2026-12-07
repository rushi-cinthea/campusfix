<?php
require __DIR__ . '/db.php';
require_login();
if ($_SESSION['role'] !== 'coordinator') {
    http_response_code(403);
    die("Coordinator access only.");
}

$type = $_GET['type'] ?? 'workload';

if ($type === 'tech') {
    $title = "Technician Performance Report";
    $rows = $pdo->query("SELECT u.name AS technician,
        SUM(CASE WHEN r.status IN ('Assigned','In progress') THEN 1 ELSE 0 END) AS open_jobs,
        SUM(CASE WHEN r.status IN ('Resolved','Closed') THEN 1 ELSE 0 END) AS completed_jobs,
        ROUND(AVG(TIMESTAMPDIFF(HOUR, r.created_at, r.resolved_at)), 1) AS avg_hours
        FROM users u
        LEFT JOIN requests r ON u.user_id = r.technician_id
        WHERE u.role = 'technician'
        GROUP BY u.user_id")->fetchAll();
} elseif ($type === 'recurring') {
    $title = "Recurring Faults Report";
    $rows = $pdo->query("SELECT c.name AS category, CONCAT(l.building, ' - ', l.room) AS location, COUNT(*) AS total_faults
        FROM requests r
        JOIN categories c ON r.category_id = c.category_id
        JOIN locations l ON r.location_id = l.location_id
        GROUP BY r.category_id, r.location_id
        ORDER BY total_faults DESC")->fetchAll();
} else {
    $type = 'workload';
    $title = "Workload & Backlog Report";
    $rows = $pdo->query("SELECT status, priority, COUNT(*) AS total_requests,
        SUM(CASE WHEN target_date < CURDATE() AND status IN ('Submitted','Assigned','In progress') THEN 1 ELSE 0 END) AS overdue_count
        FROM requests
        GROUP BY status, priority
        ORDER BY status, priority")->fetchAll();
}

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="campusfix_' . $type . '_report.csv"');
    $out = fopen('php://output', 'w');
    if ($rows) {
        fputcsv($out, array_keys($rows[0]));
        foreach ($rows as $row) {
            fputcsv($out, $row);
        }
    }
    fclose($out);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reports | CampusFix</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<nav class="navbar">
  <a href="dashboard.php" class="brand">
    <img src="assets/kyu-logo.png" alt="KyU Logo">
    <span>CampusFix</span>
  </a>
  <div class="nav-links">
    <a href="dashboard.php">Dashboard</a>
    <a href="reports.php" class="active">Management Reports</a>
    <a href="admin_manage.php">Manage System</a>
    <a href="logout.php">Logout</a>
  </div>
</nav>

<main class="container">
  <div class="card">
    <div class="filter-bar no-print" style="justify-content:space-between;align-items:center;">
      <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="reports.php?type=workload" class="btn <?= $type==='workload'?'btn-primary':'btn-light' ?>">Workload &amp; Backlog</a>
        <a href="reports.php?type=tech" class="btn <?= $type==='tech'?'btn-primary':'btn-light' ?>">Technician Performance</a>
        <a href="reports.php?type=recurring" class="btn <?= $type==='recurring'?'btn-primary':'btn-light' ?>">Recurring Faults</a>
      </div>
      <div style="display:flex;gap:8px;">
        <button onclick="window.print()" class="btn btn-light">Print Report</button>
        <a href="reports.php?type=<?= e($type) ?>&export=csv" class="btn btn-primary">Download CSV</a>
      </div>
    </div>

    <h2 style="color:var(--green);margin-bottom:4px;"><?= e($title) ?></h2>
    <p style="color:var(--muted);margin-top:0;">Generated: <?= date('Y-m-d H:i') ?> (Africa/Nairobi)</p>

    <div class="table-wrap">
      <table>
        <?php if ($rows): ?>
          <thead>
            <tr><?php foreach (array_keys($rows[0]) as $col): ?><th><?= e(ucwords(str_replace('_', ' ', $col))) ?></th><?php endforeach; ?></tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $row): ?>
              <tr><?php foreach ($row as $val): ?><td><?= e($val ?? '0') ?></td><?php endforeach; ?></tr>
            <?php endforeach; ?>
          </tbody>
        <?php else: ?>
          <tr><td>No records available for this report.</td></tr>
        <?php endif; ?>
      </table>
    </div>
  </div>
</main>
</body>
</html>