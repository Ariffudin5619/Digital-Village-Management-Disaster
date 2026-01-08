<?php
// Show verification link (for local dev we display the link so user can click)
require_once __DIR__ . '/db_connect.php';
session_start();

// Email verification is currently disabled. This page retained for compatibility.
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Verification Disabled</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-4">
  <div class="container">
    <div class="alert alert-info">Email verification and OTP are disabled. You can log in immediately after registering.</div>
    <a class="btn btn-primary" href="login.php">Go to Login</a>
  </div>
</body>
</html>
<?php
return;
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Verify Email</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-4">
  <div class="container">
    <?php if ($sent): ?>
      <div class="alert alert-success">A verification email has been sent to your email address. Please check your inbox (and spam folder).</div>
    <?php else: ?>
      <div class="alert alert-info">A verification link/OTP has been generated for your account. Check your email for the OTP. (Local/dev fallback shown below.)</div>
      <?php if ($otp): ?>
        <div class="mb-2"><strong>OTP:</strong> <span class="badge bg-primary"><?php echo htmlspecialchars($otp) ?></span></div>
      <?php endif; ?>
      <?php if ($token): ?>
        <a class="btn btn-primary" href="verify.php?token=<?php echo htmlspecialchars(urlencode($token)) ?>">Verify via link</a>
      <?php else: ?>
        <div class="alert alert-warning">No token provided.</div>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</body>
</html>
