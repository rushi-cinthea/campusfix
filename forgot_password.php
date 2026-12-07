<?php
require __DIR__ . '/db.php';

$message   = '';
$error     = '';
$resetLink = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim($_POST['email'] ?? ''));

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        $stmt = $pdo->prepare("SELECT user_id, is_active FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && (int)$user['is_active'] === 1) {
            $token   = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', time() + 3600);

            $pdo->prepare("UPDATE users SET reset_token = ?, reset_expires = ? WHERE user_id = ?")
                ->execute([$token, $expires, $user['user_id']]);

            $resetLink = "reset_password.php?token=" . urlencode($token);
        }
        $message = "If an active account matches that email, a password reset link has been generated below (valid for 1 hour).";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Forgot Password | CampusFix</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="auth-split">
  <div class="auth-visual">
    <h2>Account Recovery</h2>
    <p>Reset your CampusFix portal password securely using a one-time recovery token.</p>
  </div>
  <div class="auth-panel">
    <div class="auth-card">
      <a href="login.php" style="font-weight:700;font-size:.9rem;">&larr; Back to Sign In</a>
      <h1 style="margin-top:12px;">Forgot Password</h1>
      <p style="color:var(--muted);margin-top:0;">Enter your university email to generate a reset link.</p>

      <?php if ($error): ?><div class="alert-error"><?= e($error) ?></div><?php endif; ?>
      <?php if ($message): ?>
        <div class="alert-ok">
          <?= e($message) ?>
          <?php if ($resetLink): ?>
            <div style="margin-top:10px;padding-top:10px;border-top:1px solid #bbf7d0;">
              <strong>Local Recovery Link:</strong><br>
              <a href="<?= e($resetLink) ?>" style="font-weight:700;text-decoration:underline;">Click here to reset your password now</a>
            </div>
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="form-group">
          <label>University Email</label>
          <input type="email" name="email" required placeholder="name@kyu.ac.ke">
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;">Generate Reset Link</button>
      </form>
    </div>
  </div>
</div>
</body>
</html>