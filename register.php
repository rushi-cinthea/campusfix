<?php
require __DIR__ . '/db.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name  = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pass  = $_POST['password'] ?? '';

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 6) {
        $error = "Enter a valid name, email, and a password of at least 6 characters.";
    } else {
        $check = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
        $check->execute([$email]);
        if ($check->fetch()) {
            $error = "An account with this email already exists.";
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $ins = $pdo->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, 'reporter')");
            $ins->execute([$name, $email, $hash]);
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$pdo->lastInsertId();
            $_SESSION['name']    = $name;
            $_SESSION['role']    = 'reporter';
            header("Location: dashboard.php");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Create Account | CampusFix</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="auth-split">
  <div class="auth-visual">
    <h2>Student &amp; Staff Portal</h2>
    <p>Create a reporter account to submit and monitor campus repair requests.</p>
  </div>
  <div class="auth-panel">
    <div class="auth-card">
      <a href="index.php" style="font-weight:700;font-size:.9rem;">&larr; Back to Home</a>
      <h1 style="margin-top:12px;">Create Reporter Account</h1>
      <p style="color:var(--muted);margin-top:0;">Technician and coordinator accounts are issued by ICT administration.</p>

      <?php if ($error): ?><div class="alert-error"><?= e($error) ?></div><?php endif; ?>

      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="form-group">
          <label>Full Name</label>
          <input type="text" name="name" required placeholder="e.g. Cynthia Gitau">
        </div>
        <div class="form-group">
          <label>University Email</label>
          <input type="email" name="email" required placeholder="name@kyu.ac.ke">
        </div>
        <div class="form-group">
          <label>Password (min 6 characters)</label>
          <div class="pw-wrap">
            <input type="password" id="reg_pw" name="password" required minlength="6">
            <button type="button" class="pw-toggle" onclick="togglePw('reg_pw', this)" aria-label="Show password">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
          </div>
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;">Create Account</button>
      </form>
      <p style="margin-top:18px;font-size:.92rem;">Already registered? <a href="login.php" style="font-weight:700;">Sign In</a></p>
    </div>
  </div>
</div>
<script>
function togglePw(inputId, btn) {
  const input = document.getElementById(inputId);
  const show = input.type === 'password';
  input.type = show ? 'text' : 'password';
  btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
  btn.innerHTML = show
    ? '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>'
    : '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>';
}
</script>
</body>
</html>