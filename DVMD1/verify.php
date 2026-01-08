<?php
// Verify token endpoint
session_start();
session_start();
// Verification disabled: retained for compatibility but no-op
require_once __DIR__ . '/db_connect.php';

?><!doctype html>
<html><head><meta charset="utf-8"><title>Verification Disabled</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"></head><body class="p-4">
<div class="container">
  <div class="alert alert-info">Email verification is currently disabled. You can log in immediately after registering.</div>
  <a class="btn btn-primary" href="login.php">Go to Login</a>
</div>
</body></html>
<?php
?>
