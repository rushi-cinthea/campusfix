<?php
require __DIR__ . '/db.php';
require_login();
if ($_SESSION['role'] !== 'reporter') {
    header("Location: dashboard.php");
    exit;
}

$categories = $pdo->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY name")->fetchAll();
$locations  = $pdo->query("SELECT * FROM locations WHERE is_active = 1 ORDER BY building, room")->fetchAll();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $title = trim($_POST['title'] ?? '');
    $desc  = trim($_POST['description'] ?? '');
    $catId = (int)($_POST['category_id'] ?? 0);
    $locId = (int)($_POST['location_id'] ?? 0);

    if ($title === '' || $desc === '' || !$catId || !$locId) {
        $error = "Please complete all required fields.";
    } else {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("INSERT INTO requests (reporter_id, category_id, location_id, title, description) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$_SESSION['user_id'], $catId, $locId, $title, $desc]);
            $reqId = (int)$pdo->lastInsertId();

            $evt = $pdo->prepare("INSERT INTO request_events (request_id, actor_id, event_type, new_value, note) VALUES (?, ?, 'Submitted', 'Submitted', 'Request created by reporter.')");
            $evt->execute([$reqId, $_SESSION['user_id']]);

            $pdo->commit();
            header("Location: request_detail.php?id=$reqId");
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Could not save request. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>New Request | CampusFix</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<nav class="navbar">
  <a href="dashboard.php" class="brand">
    <img src="assets/kyu-logo.png" alt="KyU Logo">
    <span>CampusFix</span>
  </a>
  <div class="nav-links"><a href="dashboard.php">Dashboard</a><a href="logout.php">Logout</a></div>
</nav>

<main class="container" style="max-width:720px;">
  <div class="card">
    <h2 style="margin-top:0;color:var(--green);">Submit Maintenance Request</h2>
    <?php if ($error): ?><div class="alert-error"><?= e($error) ?></div><?php endif; ?>

    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <div class="form-group">
        <label for="title">Fault Title</label>
        <input type="text" id="title" name="title" placeholder="e.g. Broken classroom door lock" required>
      </div>
      <div class="form-group">
        <label for="category_id">Category</label>
        <select id="category_id" name="category_id" required>
          <option value="">-- Select Category --</option>
          <?php foreach ($categories as $c): ?>
            <option value="<?= (int)$c['category_id'] ?>"><?= e($c['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label for="location_id">Location</label>
        <select id="location_id" name="location_id" required>
          <option value="">-- Select Building &amp; Room --</option>
          <?php foreach ($locations as $l): ?>
            <option value="<?= (int)$l['location_id'] ?>"><?= e($l['building'] . ' - ' . $l['room']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label for="description">Detailed Description</label>
        <textarea id="description" name="description" rows="4" placeholder="Describe the fault clearly..." required></textarea>
      </div>
      <button type="submit" class="btn btn-primary">Submit Request</button>
      <a href="dashboard.php" class="btn btn-light">Cancel</a>
    </form>
  </div>
</main>
</body>
</html>