<?php
// Authentication and role-based session login
require __DIR__ . '/db.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pass  = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT user_id, name, email, password_hash, role, is_active FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && $user['is_active'] && password_verify($pass, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['user_id'];
        $_SESSION['name']    = $user['name'];
        $_SESSION['role']    = $user['role'];

        // Backend: Set a 1-hour (3600s) cookie storing the user's email
        if (!empty($_POST['remember_me'])) {
            setcookie('remembered_email', $user['email'], [
                'expires'  => time() + 3600,
                'path'     => '/',
                'httponly' => true,
                'samesite' => 'Lax'
            ]);
        } else {
            setcookie('remembered_email', '', time() - 3600, '/');
        }

        header("Location: dashboard.php");
        exit;
    }
    $error = "Invalid email or password, or account is deactivated.";
}

$savedEmail = $_POST['email'] ?? ($_COOKIE['remembered_email'] ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sign In | CampusFix</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="auth-split">
  <div class="auth-visual">
    <h2>Kirinyaga University</h2>
    <p>Report campus maintenance faults, assign technicians, and track verified repairs.</p>
  </div>
  <div class="auth-panel">
    <div class="auth-card">
      <a href="index.php" style="font-weight:700;font-size:.9rem;">&larr; Back to Home</a>
      <h1 style="margin-top:12px;">Sign In</h1>
      <p style="color:var(--muted);margin-top:0;">Access your CampusFix portal account.</p>

      <?php if ($error): ?>
        <div class="alert-error">
          <?= e($error) ?>
          <div style="margin-top:6px;">
            <a href="forgot_password.php" style="color:#7f1d1d;font-weight:700;text-decoration:underline;">Forgot password? Reset it here</a>
          </div>
        </div>
      <?php endif; ?>

      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="form-group">
          <label>University Email</label>
          <input type="email" name="email" required placeholder="name@kyu.ac.ke" value="<?= e($savedEmail) ?>">
        </div>
        <div class="form-group">
          <label>Password</label>
          <div class="pw-wrap">
            <input type="password" id="login_pw" name="password" required>
            <button type="button" class="pw-toggle" onclick="togglePw('login_pw', this)" aria-label="Show password" title="Show password">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
          </div>
        </div>
        <div class="form-group" style="margin-top:-4px;">
          <label style="display:flex;align-items:center;gap:8px;font-weight:500;cursor:pointer;">
            <input type="checkbox" name="remember_me" value="1" style="width:auto;" <?= isset($_COOKIE['remembered_email']) ? 'checked' : '' ?>>
            Remember me
          </label>
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;">Login</button>
      </form>
      <p style="margin-top:18px;font-size:.92rem;">Need a student or staff reporter account? <a href="register.php" style="font-weight:700;">Register</a></p>
    </div>
  </div>
</div>
<script>
function togglePw(inputId, btn) {
  const input = document.getElementById(inputId);
  const show = input.type === 'password';
  input.type = show ? 'text' : 'password';
  btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
  btn.setAttribute('title', show ? 'Hide password' : 'Show password');
  btn.innerHTML = show
    ? '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>'
    : '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>';
}
</script>
</body>
</html>