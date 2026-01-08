<?php
// Minimal header fragment
require_once __DIR__ . '/roles.php';
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>DVMD</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <link href="assets/css/dvmd.css" rel="stylesheet">
</head>

<body>
  <nav class="navbar navbar-expand-lg navbar-dark navbar-custom">
    <div class="container-fluid">
      <a class="navbar-brand" href="dashboard.php">DVMD</a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#topNav" aria-controls="topNav" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="topNav">
        <ul class="navbar-nav me-auto mb-2 mb-lg-0">
          <li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
          <?php if (!is_admin() && (can('read', 'complaints') || can('create', 'complaints'))): ?>
            <li class="nav-item"><a class="nav-link" href="complaints.php">Complaints</a></li>
          <?php endif; ?>
          <?php if (!is_admin() && (can('read', 'emergency_reports') || can('create', 'emergency_reports')) && !has_role('villager')): ?>
            <li class="nav-item"><a class="nav-link" href="emergencies.php">Emergencies</a></li>
          <?php endif; ?>
          <?php if (has_role('KPLB_HQ')): ?>
            <li class="nav-item"><a class="nav-link" href="kplb_dashboard.php">KPLB Dashboard</a></li>
          <?php endif; ?>
          <li class="nav-item"><a class="nav-link" href="notices.php">Notices</a></li>
          <?php if (isset($_SESSION['user_id']) && !has_role('villager')): ?>
            <li class="nav-item"><a class="nav-link" href="messages.php">Messages</a></li>
          <?php endif; ?>
          <?php if (can('create', 'emergency_reports') && !is_admin()): ?>
            <li class="nav-item"><a id="sosBtn" href="#" role="button" data-bs-toggle="modal" data-bs-target="#sosModal" class="nav-link btn btn-warning btn-sm text-white">SOS</a></li>
          <?php endif; ?>
          <!-- Reports function removed for all users -->
          <?php if (can('read', 'welfare_cases') && !is_admin() && !has_role('penghulu')): ?>
            <li class="nav-item"><a class="nav-link" href="households.php">Households</a></li>
          <?php endif; ?>
          <?php if (can('manage', 'users')): ?>
            <li class="nav-item"><a class="nav-link" href="manage_users.php">Manage Users</a></li>
          <?php endif; ?>
          <?php if (is_admin()): ?>
            <li class="nav-item"><a class="nav-link" href="admin_actions.php">Actions Log</a></li>
          <?php endif; ?>
        </ul>

        <ul class="navbar-nav ms-auto">
          <?php if (!isset($_SESSION['user_id'])): ?>
            <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
            <li class="nav-item"><a class="nav-link" href="register.php">Register</a></li>
          <?php else: ?>
            <li class="nav-item me-3">
              <span class="nav-link"><?php echo htmlspecialchars($_SESSION['name'] ?? ($_SESSION['email'] ?? 'guest')) ?> <small class="text-muted">(<?php echo htmlspecialchars(role_display_name($_SESSION['role'] ?? 'guest')) ?>)</small></span>
            </li>
            <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
          <?php endif; ?>
        </ul>
      </div>
    </div>
  </nav>

  <div class="container-fluid">
    <div class="row">

      <?php
