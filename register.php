<?php
require __DIR__ . '/db.php';

$error = '';
$name  = '';
$raw_email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name      = trim($_POST['name'] ?? '');
    $raw_email = $_POST['email'] ?? '';
    $pass      = $_POST['password'] ?? '';

    $email_check = validate_kyu_email($raw_email);

    if ($name === '') {
        $error = "Please enter your full name.";
    } elseif (!$email_check['valid']) {
        $error = $email_check['error'];
    } elseif (strlen($pass) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {
        $email = $email_check['email'];
        $role  = $email_check['role'];

        $check = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
        $check->execute([$email]);
        if ($check->fetch()) {
            $error = "An account with this email already exists.";
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $ins = $pdo->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)");
            $ins->execute([$name, $email, $hash, $role]);

            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$pdo->lastInsertId();
            $_SESSION['name']    = $name;
            $_SESSION['role']    = $role;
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
    <p>Create an account using your official Kirinyaga University email to submit, manage, or resolve campus repair requests.</p>
  </div>
  <div class="auth-panel">
    <div class="auth-card">
      <a href="index.php" style="font-weight:700;font-size:.9rem;">&larr; Back to Home</a>
      <h1 style="margin-top:12px;">Create CampusFix Account</h1>
      <p style="color:var(--muted);margin-top:0;">Use <strong>name.students@kyu.ac.ke</strong> for student reporters, <strong>tech.name@kyu.ac.ke</strong> for technicians, or <strong>name@kyu.ac.ke</strong> for coordinators.</p>

      <?php if ($error): ?><div class="alert-error"><?= e($error) ?></div><?php endif; ?>

      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="form-group">
          <label>Full Name</label>
          <input type="text" name="name" required value="<?= e($name) ?>" placeholder="e.g. Cynthia Gitau">
        </div>
        <div class="form-group">
          <label>University Email</label>
          <input type="email" name="email" required value="<?= e($raw_email) ?>"
                 pattern="^[a-zA-Z0-9._\-]+@kyu\.ac\.ke$"
                 title="Enter a valid @kyu.ac.ke address with no spaces (e.g. cynthia.students@kyu.ac.ke)"
                 placeholder="cynthia.students@kyu.ac.ke">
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