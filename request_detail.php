<?php
require __DIR__ . '/db.php';
require_login();

$id   = (int)($_GET['id'] ?? 0);
$uid  = (int)$_SESSION['user_id'];
$role = $_SESSION['role'];

$stmt = $pdo->prepare("SELECT r.*, c.name AS category_name, l.building, l.room, rep.name AS reporter_name, tech.name AS tech_name
                       FROM requests r
                       JOIN categories c ON r.category_id = c.category_id
                       JOIN locations l ON r.location_id = l.location_id
                       JOIN users rep ON r.reporter_id = rep.user_id
                       LEFT JOIN users tech ON r.technician_id = tech.user_id
                       WHERE r.request_id = ?");
$stmt->execute([$id]);
$req = $stmt->fetch();

if (!$req) { die("Request not found."); }
if ($role === 'reporter' && (int)$req['reporter_id'] !== $uid) { http_response_code(403); die("Access denied."); }
if ($role === 'technician' && (int)$req['technician_id'] !== $uid) { http_response_code(403); die("Access denied."); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $note   = trim($_POST['note'] ?? '');

    $pdo->beginTransaction();
    if ($action === 'assign' && $role === 'coordinator') {
        $techId = (int)$_POST['technician_id'];
        $prio   = in_array($_POST['priority'], ['Low','Medium','High'], true) ? $_POST['priority'] : 'Medium';
        $target = $_POST['target_date'] ?: null;
        $pdo->prepare("UPDATE requests SET technician_id=?, priority=?, target_date=?, status='Assigned' WHERE request_id=?")
            ->execute([$techId, $prio, $target, $id]);
        $pdo->prepare("INSERT INTO request_events (request_id, actor_id, event_type, old_value, new_value, note) VALUES (?, ?, 'Assigned', ?, 'Assigned', ?)")
            ->execute([$id, $uid, $req['status'], $note ?: "Assigned technician (Priority: $prio)"]);
    } elseif ($action === 'start' && $role === 'technician' && $req['status'] === 'Assigned') {
        $pdo->prepare("UPDATE requests SET status='In progress' WHERE request_id=?")->execute([$id]);
        $pdo->prepare("INSERT INTO request_events (request_id, actor_id, event_type, old_value, new_value, note) VALUES (?, ?, 'Started', 'Assigned', 'In progress', 'Technician started work.')")->execute([$id, $uid]);
    } elseif ($action === 'resolve' && $role === 'technician' && $note !== '') {
        $pdo->prepare("UPDATE requests SET status='Resolved', resolved_at=NOW() WHERE request_id=?")->execute([$id]);
        $pdo->prepare("INSERT INTO request_events (request_id, actor_id, event_type, old_value, new_value, note) VALUES (?, ?, 'Resolved', ?, 'Resolved', ?)")->execute([$id, $uid, $req['status'], $note]);
    } elseif ($action === 'close' && in_array($role, ['reporter','coordinator'], true) && $req['status'] === 'Resolved') {
        $pdo->prepare("UPDATE requests SET status='Closed', closed_at=NOW() WHERE request_id=?")->execute([$id]);
        $pdo->prepare("INSERT INTO request_events (request_id, actor_id, event_type, old_value, new_value, note) VALUES (?, ?, 'Closed', 'Resolved', 'Closed', 'Repair confirmed.')")->execute([$id, $uid]);
    } elseif ($action === 'reopen' && in_array($role, ['reporter','coordinator'], true) && $note !== '') {
        $pdo->prepare("UPDATE requests SET status='In progress', resolved_at=NULL WHERE request_id=?")->execute([$id]);
        $pdo->prepare("INSERT INTO request_events (request_id, actor_id, event_type, old_value, new_value, note) VALUES (?, ?, 'Reopened', ?, 'In progress', ?)")->execute([$id, $uid, $req['status'], $note]);
    } elseif ($action === 'delete' && $role === 'reporter' && $req['status'] === 'Submitted' && $req['technician_id'] === null) {
        $pdo->prepare("DELETE FROM requests WHERE request_id=?")->execute([$id]);
        $pdo->commit();
        header("Location: dashboard.php");
        exit;
    }
    $pdo->commit();
    header("Location: request_detail.php?id=$id");
    exit;
}

$events = $pdo->prepare("SELECT e.*, u.name AS actor_name FROM request_events e JOIN users u ON e.actor_id = u.user_id WHERE e.request_id = ? ORDER BY e.created_at DESC");
$events->execute([$id]);
$history = $events->fetchAll();

$techs = $role === 'coordinator' ? $pdo->query("SELECT user_id, name FROM users WHERE role='technician' AND is_active=1")->fetchAll() : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e(format_ref($id)) ?> | CampusFix</title>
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

<main class="container" style="max-width:860px;">
  <div class="card">
    <h2 style="margin-top:0;color:var(--green);"><?= e(format_ref($id)) ?> - <?= e($req['title']) ?></h2>
    <p><strong>Status:</strong> <?= e($req['status']) ?> | <strong>Priority:</strong> <?= e($req['priority']) ?> | <strong>Target Date:</strong> <?= e($req['target_date'] ?? 'Not set') ?></p>
    <p><strong>Location:</strong> <?= e($req['building'] . ' - ' . $req['room']) ?> | <strong>Category:</strong> <?= e($req['category_name']) ?></p>
    <p><strong>Reporter:</strong> <?= e($req['reporter_name']) ?> | <strong>Assigned Technician:</strong> <?= e($req['tech_name'] ?? 'Unassigned') ?></p>
    <p style="background:#f8faf9;padding:14px;border-radius:10px;"><?= nl2br(e($req['description'])) ?></p>

    <?php if ($role === 'coordinator'): ?>
      <form method="POST" style="border-top:1px solid var(--border);padding-top:16px;margin-top:16px;">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="assign">
        <div class="filter-bar">
          <select name="technician_id" required>
            <option value="">-- Assign Technician --</option>
            <?php foreach ($techs as $t): ?>
              <option value="<?= (int)$t['user_id'] ?>" <?= (int)$req['technician_id'] === (int)$t['user_id'] ? 'selected' : '' ?>><?= e($t['name']) ?></option>
            <?php endforeach; ?>
          </select>
          <select name="priority">
            <?php foreach (['Low','Medium','High'] as $p): ?>
              <option value="<?= $p ?>" <?= $req['priority'] === $p ? 'selected' : '' ?>><?= $p ?></option>
            <?php endforeach; ?>
          </select>
          <input type="date" name="target_date" value="<?= e($req['target_date'] ?? '') ?>">
          <button type="submit" class="btn btn-primary">Save Assignment</button>
        </div>
      </form>
    <?php endif; ?>

    <?php if ($role === 'technician' && $req['status'] === 'Assigned'): ?>
      <form method="POST" style="margin-top:12px;">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="start">
        <button type="submit" class="btn btn-primary">Start Work</button>
      </form>
    <?php elseif ($role === 'technician' && $req['status'] === 'In progress'): ?>
      <form method="POST" style="margin-top:12px;">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="resolve">
        <div class="form-group">
          <label>Mandatory Resolution Note</label>
          <textarea name="note" rows="3" required placeholder="Describe the repair completed..."></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Mark Resolved</button>
      </form>
    <?php endif; ?>

    <?php if (in_array($role, ['reporter','coordinator'], true) && $req['status'] === 'Resolved'): ?>
      <div style="display:flex;flex-wrap:wrap;gap:12px;margin-top:14px;">
        <form method="POST">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="close">
          <button type="submit" class="btn btn-primary">Confirm Repair &amp; Close</button>
        </form>
        <form method="POST" style="display:flex;gap:8px;flex:1;">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="reopen">
          <input type="text" name="note" placeholder="Reason for reopening..." required>
          <button type="submit" class="btn btn-danger">Reopen</button>
        </form>
      </div>
    <?php endif; ?>

    <?php if ($role === 'reporter' && $req['status'] === 'Submitted' && $req['technician_id'] === null): ?>
      <div style="display:flex;flex-wrap:wrap;gap:10px;margin-top:14px;">
        <a href="edit_request.php?id=<?= $id ?>" class="btn btn-light">Edit Request</a>
        <form method="POST" onsubmit="return confirm('Withdraw and delete this unassigned request?');">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="delete">
          <button type="submit" class="btn btn-danger">Delete Unassigned Request</button>
        </form>
      </div>
    <?php endif; ?>
  </div>

  <div class="card">
    <h3 style="margin-top:0;color:var(--green);">Status History</h3>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Date &amp; Time</th><th>Actor</th><th>Event</th><th>Note</th></tr></thead>
        <tbody>
          <?php foreach ($history as $h): ?>
            <tr>
              <td><?= e($h['created_at']) ?></td>
              <td><?= e($h['actor_name']) ?></td>
              <td><strong><?= e($h['event_type']) ?></strong></td>
              <td><?= e($h['note']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</main>
</body>
</html>