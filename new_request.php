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
    $title      = trim($_POST['title'] ?? '');
    $desc       = trim($_POST['description'] ?? '');
    $rawCat     = $_POST['category_id'] ?? '';
    $customCat  = trim($_POST['custom_category'] ?? '');
    $rawLoc     = $_POST['location_id'] ?? '';
    $customBldg = trim($_POST['custom_building'] ?? '');
    $customRoom = trim($_POST['custom_room'] ?? '');

    if ($title === '' || $desc === '' || $rawCat === '' || $rawLoc === '') {
        $error = "Please complete all required fields.";
    } elseif ($rawCat === 'other' && $customCat === '') {
        $error = "Please specify the custom category name.";
    } elseif ($rawLoc === 'other' && ($customBldg === '' || $customRoom === '')) {
        $error = "Please specify both the building and room.";
    } else {
        try {
            $pdo->beginTransaction();

            // 1. Resolve or insert category_id
            if ($rawCat === 'other') {
                $stmt = $pdo->prepare("SELECT category_id FROM categories WHERE name = ? LIMIT 1");
                $stmt->execute([$customCat]);
                $existingCat = $stmt->fetchColumn();

                if ($existingCat) {
                    $catId = (int)$existingCat;
                } else {
                    $insCat = $pdo->prepare("INSERT INTO categories (name, is_active) VALUES (?, 1)");
                    $insCat->execute([$customCat]);
                    $catId = (int)$pdo->lastInsertId();
                }
            } else {
                $catId = (int)$rawCat;
            }

            // 2. Resolve or insert location_id
            if ($rawLoc === 'other') {
                $stmt = $pdo->prepare("SELECT location_id FROM locations WHERE building = ? AND room = ? LIMIT 1");
                $stmt->execute([$customBldg, $customRoom]);
                $existingLoc = $stmt->fetchColumn();

                if ($existingLoc) {
                    $locId = (int)$existingLoc;
                } else {
                    $insLoc = $pdo->prepare("INSERT INTO locations (building, room, is_active) VALUES (?, ?, 1)");
                    $insLoc->execute([$customBldg, $customRoom]);
                    $locId = (int)$pdo->lastInsertId();
                }
            } else {
                $locId = (int)$rawLoc;
            }

            // 3. Insert request & log initial event
            $stmt = $pdo->prepare("INSERT INTO requests (reporter_id, category_id, location_id, title, description) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$_SESSION['user_id'], $catId, $locId, $title, $desc]);
            $reqId = (int)$pdo->lastInsertId();

            $evt = $pdo->prepare("INSERT INTO request_events (request_id, actor_id, event_type, new_value, note) VALUES (?, ?, 'Submitted', 'Submitted', 'Request created by reporter.')");
            $evt->execute([$reqId, $_SESSION['user_id']]);

            $pdo->commit();
            header("Location: request_detail.php?id=$reqId");
            exit;
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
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
        <input type="text" id="title" name="title" value="<?= e($_POST['title'] ?? '') ?>" placeholder="e.g. Broken classroom door lock" required>
      </div>
      <div class="form-group">
        <label for="category_id">Category</label>
        <select id="category_id" name="category_id" onchange="toggleOther('category_id', 'custom_cat_wrap', ['custom_category'])" required>
          <option value="">-- Select Category --</option>
          <?php foreach ($categories as $c): ?>
            <option value="<?= (int)$c['category_id'] ?>" <?= (($_POST['category_id'] ?? '') == $c['category_id']) ? 'selected' : '' ?>><?= e($c['name']) ?></option>
          <?php endforeach; ?>
          <option value="other" <?= (($_POST['category_id'] ?? '') === 'other') ? 'selected' : '' ?>>Other (Specify below)</option>
        </select>
        <div id="custom_cat_wrap" style="display:<?= (($_POST['category_id'] ?? '') === 'other') ? 'block' : 'none' ?>;margin-top:8px;">
          <input type="text" id="custom_category" name="custom_category" value="<?= e($_POST['custom_category'] ?? '') ?>" placeholder="Type custom category (e.g. ICT & Network)">
        </div>
      </div>
      <div class="form-group">
        <label for="location_id">Location</label>
        <select id="location_id" name="location_id" onchange="toggleOther('location_id', 'custom_loc_wrap', ['custom_building', 'custom_room'])" required>
          <option value="">-- Select Building &amp; Room --</option>
          <?php foreach ($locations as $l): ?>
            <option value="<?= (int)$l['location_id'] ?>" <?= (($_POST['location_id'] ?? '') == $l['location_id']) ? 'selected' : '' ?>><?= e($l['building'] . ' - ' . $l['room']) ?></option>
          <?php endforeach; ?>
          <option value="other" <?= (($_POST['location_id'] ?? '') === 'other') ? 'selected' : '' ?>>Other (Specify building &amp; room)</option>
        </select>
        <div id="custom_loc_wrap" style="display:<?= (($_POST['location_id'] ?? '') === 'other') ? 'block' : 'none' ?>;margin-top:8px;">
          <input type="text" id="custom_building" name="custom_building" value="<?= e($_POST['custom_building'] ?? '') ?>" placeholder="Building name (e.g. Science Complex)">
          <input type="text" id="custom_room" name="custom_room" value="<?= e($_POST['custom_room'] ?? '') ?>" placeholder="Room / Area (e.g. Lab 3)" style="margin-top:8px;">
        </div>
      </div>
      <div class="form-group">
        <label for="description">Detailed Description</label>
        <textarea id="description" name="description" rows="4" placeholder="Describe the fault clearly..." required><?= e($_POST['description'] ?? '') ?></textarea>
      </div>
      <button type="submit" class="btn btn-primary">Submit Request</button>
      <a href="dashboard.php" class="btn btn-light">Cancel</a>
    </form>
  </div>
</main>

<script>
function toggleOther(selectId, wrapId, inputIds) {
  const isOther = document.getElementById(selectId).value === 'other';
  document.getElementById(wrapId).style.display = isOther ? 'block' : 'none';
  inputIds.forEach(id => {
    const el = document.getElementById(id);
    el.required = isOther;
    if (!isOther) el.value = '';
  });
}
</script>
</body>
</html>