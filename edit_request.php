<?php
require __DIR__ . '/db.php';
require_login();

$id  = (int)($_GET['id'] ?? 0);
$uid = (int)$_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT * FROM requests WHERE request_id = ? AND reporter_id = ?");
$stmt->execute([$id, $uid]);
$req = $stmt->fetch();

if (!$req || $req['status'] !== 'Submitted' || $req['technician_id'] !== null) {
    http_response_code(403);
    die("Only your own unassigned Submitted requests can be edited. <a href='dashboard.php'>Back</a>");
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
        $error = "All fields are required.";
    } else {
        $pdo->beginTransaction();
        $pdo->prepare("UPDATE requests SET title = ?, description = ?, category_id = ?, location_id = ? WHERE request_id = ? AND reporter_id = ? AND status = 'Submitted' AND technician_id IS NULL")
            ->execute([$title, $desc, $catId, $locId, $id, $uid]);
        $pdo->prepare("INSERT INTO request_events (request_id, actor_id, event_type, note) VALUES (?, ?, 'Edited', 'Reporter updated request details.')")
            ->execute([$id, $uid]);
        $pdo->commit();
        header("Location: request_detail.php?id=$id");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit <?= e(format_ref($id)) ?> | CampusFix</title>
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
    <h2 style="margin-top:0;color:var(--green);">Edit Request <?= e(format_ref($id)) ?></h2>
    <?php if ($error): ?><div class="alert-error"><?= e($error) ?></div><?php endif; ?>

    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <div class="form-group">
        <label for="title">Fault Title</label>
        <input type="text" id="title" name="title" value="<?= e($req['title']) ?>" required>
      </div>
      <div class="form-group">
        <label for="category_id">Category</label>
        <select id="category_id" name="category_id" required>
          <?php foreach ($categories as $c): ?>
            <option value="<?= (int)$c['category_id'] ?>" <?= (int)$req['category_id'] === (int)$c['category_id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label for="location_id">Location</label>
        <select id="location_id" name="location_id" required>
          <?php foreach ($locations as $l): ?>
            <option value="<?= (int)$l['location_id'] ?>" <?= (int)$req['location_id'] === (int)$l['location_id'] ? 'selected' : '' ?>><?= e($l['building'] . ' — ' . $l['room']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label for="description">Detailed Description</label>
        <textarea id="description" name="description" rows="4" required><?= e($req['description']) ?></textarea>
      </div>
      <button type="submit" class="btn btn-primary">Save Changes</button>
      <a href="request_detail.php?id=<?= $id ?>" class="btn btn-light">Cancel</a>
    </form>
  </div>
</main>
</body>
</html>