<?php
require __DIR__ . '/db.php';

$token = trim($_GET['token'] ?? $_POST['token'] ?? '');
$error = '';
$done  = false;
$user  = null;

if ($token !== '') {
    $stmt = $pdo->prepare("SELECT user_id, name, email FROM users WHERE reset_token = ? AND reset_expires > NOW() AND is_active = 1");
    $stmt->execute([$token]);
    $user = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $pass    = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (!$user) {
        $error = "This password reset link is invalid or has expired.";
    } elseif (strlen($pass) < 6) {
        $error = "New password must be at least 6 characters.";
    } elseif ($pass !== $confirm) {
        $error = "Passwords do not match.";
    } else {
        $hash = password_hash($pass, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE users SET password_hash = ?, reset_token = NULL, reset_expires = NULL WHERE user_id = ?")
            ->execute([$hash, $user['user_id']]);
        $done = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reset Password | CampusFix</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="auth-split">
  <div class="auth-visual">
    <h2>Set New Password</h2>
    <p>Choose a strong password to protect your CampusFix account.</p>
  </div>
  <div class="auth-panel">
    <div class="auth-card">
      <a href="login.php" style="font-weight:700;font-size:.9rem;">&larr; Back to Sign In</a>
      <h1 style="margin-top:12px;">Reset Password</h1>

      <?php if ($done): ?>
        <div class="alert-ok">Your password has been updated successfully.</div>
        <a href="login.php" class="btn btn-primary" style="width:100%;">Sign In with New Password</a>
      <?php elseif (!$user): ?>
        <div class="alert-error">This reset link is invalid or has expired. Please request a new one.</div>
        <a href="forgot_password.php" class="btn btn-primary" style="width:100%;">Request New Reset Link</a>
      <?php else: ?>
        <p style="color:var(--muted);margin-top:0;">Resetting password for <strong><?= e($user['email']) ?></strong></p>
        <?php if ($error): ?><div class="alert-error"><?= e($error) ?></div><?php endif; ?>

        <form method="POST">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="token" value="<?= e($token) ?>">
          <div class="form-group">
            <label>New Password (min 6 characters)</label>
            <div class="pw-wrap">
              <input type="password" id="new_pw" name="password" required minlength="6">
              <button type="button" class="pw-toggle" onclick="togglePw('new_pw', this)" aria-label="Show password">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
              </button>
            </div>
          </div>
          <div class="form-group">
            <label>Confirm New Password</label>
            <div class="pw-wrap">
              <input type="password" id="confirm_pw" name="confirm_password" required minlength="6">
              <button type="button" class="pw-toggle" onclick="togglePw('confirm_pw', this)" aria-label="Show password">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
              </button>
            </div>
          </div>
          <button type="submit" class="btn btn-primary" style="width:100%;">Update Password</button>
        </form>
      <?php endif; ?>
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