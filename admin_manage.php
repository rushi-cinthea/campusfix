<?php
require __DIR__ . '/db.php';
require_login();
if ($_SESSION['role'] !== 'coordinator') {
    http_response_code(403);
    die("Coordinator access only.");
}

$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'add_category') {
            $name = trim($_POST['name'] ?? '');
            if ($name !== '') {
                $pdo->prepare("INSERT INTO categories (name) VALUES (?)")->execute([$name]);
                $msg = "Category added.";
            }
        } elseif ($action === 'toggle_category') {
            $cid = (int)$_POST['id'];
            $pdo->prepare("UPDATE categories SET is_active = NOT is_active WHERE category_id = ?")->execute([$cid]);
            $msg = "Category status updated.";
        } elseif ($action === 'add_location') {
            $b = trim($_POST['building'] ?? '');
            $r = trim($_POST['room'] ?? '');
            if ($b !== '' && $r !== '') {
                $pdo->prepare("INSERT INTO locations (building, room) VALUES (?, ?)")->execute([$b, $r]);
                $msg = "Location added.";
            }
        } elseif ($action === 'toggle_location') {
            $lid = (int)$_POST['id'];
            $pdo->prepare("UPDATE locations SET is_active = NOT is_active WHERE location_id = ?")->execute([$lid]);
            $msg = "Location status updated.";
        } elseif ($action === 'add_user') {
            $name  = trim($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $pass  = $_POST['password'] ?? '';
            $role  = in_array($_POST['role'] ?? '', ['technician', 'coordinator'], true) ? $_POST['role'] : 'technician';
            if ($name !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($pass) >= 6) {
                $hash = password_hash($pass, PASSWORD_DEFAULT);
                $pdo->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)")->execute([$name, $email, $hash, $role]);
                $msg = ucfirst($role) . " account created.";
            } else {
                $err = "Provide a valid name, email, and password (min 6 chars).";
            }
        } elseif ($action === 'toggle_user') {
            $targetId = (int)$_POST['id'];
            if ($targetId !== (int)$_SESSION['user_id']) {
                $pdo->prepare("UPDATE users SET is_active = NOT is_active WHERE user_id = ?")->execute([$targetId]);
                $msg = "User account status updated.";
            } else {
                $err = "You cannot deactivate your own account.";
            }
        }
    } catch (PDOException $e) {
        $err = "Action failed: duplicate entry or database constraint.";
    }
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$locations  = $pdo->query("SELECT * FROM locations ORDER BY building, room")->fetchAll();
$users      = $pdo->query("SELECT user_id, name, email, role, is_active FROM users ORDER BY role, name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage System | CampusFix</title>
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
    <a href="reports.php">Management Reports</a>
    <a href="admin_manage.php" class="active">Manage System</a>
    <a href="logout.php">Logout</a>
  </div>
</nav>

<main class="container">
  <?php if ($msg): ?><div class="alert-ok"><?= e($msg) ?></div><?php endif; ?>
  <?php if ($err): ?><div class="alert-error"><?= e($err) ?></div><?php endif; ?>

  <div class="card">
    <h2 style="margin-top:0;color:var(--green);">Users &amp; Technician Accounts</h2>
    <form method="POST" class="filter-bar">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="add_user">
      <input type="text" name="name" placeholder="Full name" required>
      <input type="email" name="email" placeholder="Email address" required>
      <input type="password" name="password" placeholder="Temp password (min 6)" minlength="6" required>
      <select name="role">
        <option value="technician">Technician</option>
        <option value="coordinator">Coordinator</option>
      </select>
      <button type="submit" class="btn btn-primary">Add Staff</button>
    </form>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach ($users as $u): ?>
            <tr>
              <td><?= e($u['name']) ?></td>
              <td><?= e($u['email']) ?></td>
              <td><?= e(ucfirst($u['role'])) ?></td>
              <td><?= $u['is_active'] ? 'Active' : 'Deactivated' ?></td>
              <td>
                <?php if ((int)$u['user_id'] !== (int)$_SESSION['user_id']): ?>
                  <form method="POST" style="display:inline;">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="toggle_user">
                    <input type="hidden" name="id" value="<?= (int)$u['user_id'] ?>">
                    <button type="submit" class="btn btn-light" style="padding:5px 10px;"><?= $u['is_active'] ? 'Deactivate' : 'Activate' ?></button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <h2 style="margin-top:0;color:var(--green);">Fault Categories</h2>
    <form method="POST" class="filter-bar">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="add_category">
      <input type="text" name="name" placeholder="New category name (e.g. Internet & Wi-Fi)" required>
      <button type="submit" class="btn btn-primary">Add Category</button>
    </form>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Category</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach ($categories as $c): ?>
            <tr>
              <td><?= e($c['name']) ?></td>
              <td><?= $c['is_active'] ? 'Active' : 'Inactive' ?></td>
              <td>
                <form method="POST" style="display:inline;">
                  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="toggle_category">
                  <input type="hidden" name="id" value="<?= (int)$c['category_id'] ?>">
                  <button type="submit" class="btn btn-light" style="padding:5px 10px;"><?= $c['is_active'] ? 'Deactivate' : 'Activate' ?></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <h2 style="margin-top:0;color:var(--green);">Campus Locations</h2>
    <form method="POST" class="filter-bar">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="add_location">
      <input type="text" name="building" placeholder="Building (e.g. Science Complex)" required>
      <input type="text" name="room" placeholder="Room (e.g. Lab 4)" required>
      <button type="submit" class="btn btn-primary">Add Location</button>
    </form>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Building</th><th>Room</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach ($locations as $l): ?>
            <tr>
              <td><?= e($l['building']) ?></td>
              <td><?= e($l['room']) ?></td>
              <td><?= $l['is_active'] ? 'Active' : 'Inactive' ?></td>
              <td>
                <form method="POST" style="display:inline;">
                  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="toggle_location">
                  <input type="hidden" name="id" value="<?= (int)$l['location_id'] ?>">
                  <button type="submit" class="btn btn-light" style="padding:5px 10px;"><?= $l['is_active'] ? 'Deactivate' : 'Activate' ?></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</main>
</body>
</html>