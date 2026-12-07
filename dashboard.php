<?php
require __DIR__ . '/db.php';
require_login();

$uid  = (int)$_SESSION['user_id'];
$role = $_SESSION['role'];
$q      = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';

$where  = [];
$params = [];

if ($role === 'reporter') {
    $where[] = "r.reporter_id = :uid";
    $params[':uid'] = $uid;
} elseif ($role === 'technician') {
    $where[] = "r.technician_id = :uid";
    $params[':uid'] = $uid;
}

if ($q !== '') {
    $where[] = "(r.title LIKE :q OR l.building LIKE :q OR c.name LIKE :q)";
    $params[':q'] = "%$q%";
}
if (in_array($status, ['Submitted','Assigned','In progress','Resolved','Closed'], true)) {
    $where[] = "r.status = :st";
    $params[':st'] = $status;
}

$sql = "SELECT r.*, c.name AS category_name, l.building, l.room, u.name AS tech_name
        FROM requests r
        JOIN categories c ON r.category_id = c.category_id
        JOIN locations l ON r.location_id = l.location_id
        LEFT JOIN users u ON r.technician_id = u.user_id";
if ($where) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY r.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$requests = $stmt->fetchAll();

$counts = ['Submitted' => 0, 'Assigned' => 0, 'In progress' => 0, 'Resolved' => 0];
foreach ($requests as $row) {
    if (isset($counts[$row['status']])) $counts[$row['status']]++;
}

function badge_class(string $s): string {
    return match($s) {
        'Submitted'   => 'b-submitted',
        'Assigned'    => 'b-assigned',
        'In progress' => 'b-progress',
        'Resolved'    => 'b-resolved',
        default       => 'b-closed',
    };
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard | CampusFix</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

<nav class="navbar">
  <a href="dashboard.php" class="brand">
    <img src="assets/kyu-logo.png" alt="KyU Logo">
    <span>CampusFix</span>
  </a>
  <div class="nav-links">
    <a href="dashboard.php" class="active">Dashboard</a>
    <?php if ($role === 'reporter'): ?>
      <a href="new_request.php">+ New Request</a>
    <?php endif; ?>
    <?php if ($role === 'coordinator'): ?>
      <a href="reports.php">Management Reports</a>
      <a href="admin_manage.php">Manage System</a>
    <?php endif; ?>
    <a href="logout.php">Logout (<?= e($_SESSION['name']) ?>)</a>
  </div>
</nav>

<main class="container">
  <div class="stats-grid">
    <div class="stat-box"><span>Submitted</span><strong><?= $counts['Submitted'] ?></strong></div>
    <div class="stat-box"><span>Assigned</span><strong><?= $counts['Assigned'] ?></strong></div>
    <div class="stat-box"><span>In Progress</span><strong><?= $counts['In progress'] ?></strong></div>
    <div class="stat-box"><span>Resolved</span><strong><?= $counts['Resolved'] ?></strong></div>
  </div>

  <div class="card">
    <form method="GET" class="filter-bar">
      <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search title, building, or category...">
      <select name="status">
        <option value="">All Statuses</option>
        <?php foreach (['Submitted','Assigned','In progress','Resolved','Closed'] as $st): ?>
          <option value="<?= $st ?>" <?= $status === $st ? 'selected' : '' ?>><?= $st ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-primary">Filter</button>
    </form>

    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Ref</th>
            <th>Title</th>
            <th>Category &amp; Location</th>
            <th>Priority</th>
            <th>Status</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$requests): ?>
            <tr><td colspan="6" style="text-align:center;color:var(--muted);">No maintenance requests found.</td></tr>
          <?php else: foreach ($requests as $r): ?>
            <tr>
              <td><strong><?= e(format_ref((int)$r['request_id'])) ?></strong></td>
              <td><?= e($r['title']) ?></td>
              <td><?= e($r['category_name']) ?><br><small style="color:var(--muted);"><?= e($r['building'] . ' - ' . $r['room']) ?></small></td>
              <td><?= e($r['priority']) ?></td>
              <td><span class="badge <?= badge_class($r['status']) ?>"><?= e($r['status']) ?></span></td>
              <td><a href="request_detail.php?id=<?= (int)$r['request_id'] ?>" class="btn btn-light" style="padding:6px 12px;">Open</a></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</main>
</body>
</html>