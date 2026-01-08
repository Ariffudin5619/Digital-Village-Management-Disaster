<?php
require_once __DIR__ . '/includes/authorize.php';
require_login();
require_once __DIR__ . '/db_connect.php';

$role = $_SESSION['role'] ?? null;
$user_id = $_SESSION['user_id'] ?? 0;


if (has_role('KPLB_HQ')) {
  header('Location: kplb_dashboard.php');
  exit;
}


$can_see_incidents = has_role(array('admin', 'penghulu', 'village_head', 'district_officer'));


$openComplaints = 0;
$reportedEmergencies = 0;
if ($can_see_incidents && $conn) {

  if (has_role('village_head')) {
    $v = (int)($_SESSION['village_id'] ?? 0);
    $stmt = $conn->prepare("SELECT COUNT(*) as c FROM complaints WHERE status='in_progress' AND village_id = ?");
    $stmt->bind_param('i', $v);
    $stmt->execute();
    $res = $stmt->get_result(); if ($res) { $row = $res->fetch_assoc(); $openComplaints = (int)($row['c'] ?? 0); }
    $stmt = $conn->prepare("SELECT COUNT(*) as c FROM emergencies e WHERE e.id NOT IN (SELECT emergency_id FROM emergency_actions) AND e.village_id = ?");
    $stmt->bind_param('i', $v);
    $stmt->execute();
    $res = $stmt->get_result(); if ($res) { $row = $res->fetch_assoc(); $reportedEmergencies = (int)($row['c'] ?? 0); }
  } else {
    $r = $conn->query("SELECT COUNT(*) as c FROM complaints WHERE status='open'");
    if ($r) { $row = $r->fetch_assoc(); $openComplaints = (int)($row['c'] ?? 0); }
    $r = $conn->query("SELECT COUNT(*) as c FROM emergencies e WHERE e.id NOT IN (SELECT emergency_id FROM emergency_actions)");
    if ($r) { $row = $r->fetch_assoc(); $reportedEmergencies = (int)($row['c'] ?? 0); }
  }
}

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<div class="container-fluid">
  <h3>Dashboard</h3>

  <?php if (has_role('penghulu')): ?>
  
    <div class="card mb-3">
      <div class="card-header">Emergencies Assigned</div>
      <div class="card-body">
        <p>View reports forwarded to you by village heads.</p>
        <a href="emergencies.php" class="btn btn-danger">View Emergencies</a>
      </div>
    </div>

  <?php elseif (has_role('village_head')): ?>
   
    <div class="card mb-3">
      <div class="card-header">Emergencies (Your Village)</div>
      <div class="card-body">
        <p>View and verify emergency reports from your village.</p>
        <div class="mb-2"><strong>Reported:</strong> <span class="badge bg-danger"><?php echo $reportedEmergencies ?></span></div>
        <a href="emergencies.php" class="btn btn-danger">View Emergencies</a>
      </div>
    </div>

    <div class="card mb-3">
      <div class="card-header">Complaints (Your Village)</div>
      <div class="card-body">
        <p>View and manage complaints submitted by villagers in your village.</p>
        <?php if (!has_role('district_officer')): ?>
          <div class="mb-2"><strong>Open:</strong> <span class="badge bg-danger"><?php echo $openComplaints ?></span></div>
        <?php endif; ?>
        <a href="complaints.php" class="btn btn-primary">View Complaints</a>
      </div>
    </div>

    <div class="card mb-3">
      <div class="card-header">Households (Your Village)</div>
      <div class="card-body">
        <p>View and update household records for your village only.</p>
        <a href="households.php" class="btn btn-primary">View Households</a>
      </div>
    </div>

  <?php elseif ($can_see_incidents): ?>
    <?php if (has_role('district_officer')): ?>
      <div class="card mb-3">
        <div class="card-header">Escalated Emergencies</div>
        <div class="card-body">
          <p>View and manage emergencies escalated to the district office.</p>
          <a href="emergencies.php" class="btn btn-danger">View Escalated Emergencies</a>
        </div>
      </div>
      <div class="card mb-3">
        <div class="card-header">District Cases</div>
        <div class="card-body">
          <p>Manage district-level cases and generate reports.</p>
            <!-- Reports generation removed -->
        </div>
      </div>
    <?php endif; ?>
    <!-- Complaints Section (hidden for admins) -->
    <?php if (!is_admin()): ?>
    <div class="card mb-3">
      <div class="card-header">Complaints</div>
      <div class="card-body">
        <p>View and manage complaints submitted by villagers.</p>
        <?php if (!has_role('district_officer')): ?>
          <div class="mb-2"><strong>Open:</strong> <span class="badge bg-danger"><?php echo $openComplaints ?></span></div>
        <?php endif; ?>
        <a href="complaints.php" class="btn btn-primary">View Complaints</a>
      </div>
    </div>
    <?php endif; ?>

  
    <?php if (!is_admin()): ?>
    <div class="card mb-3">
      <div class="card-header">Emergencies</div>
      <div class="card-body">
        <p>View and manage emergency reports.</p>
        <?php if (!has_role('district_officer')): ?>
          <div class="mb-2"><strong>Reported:</strong> <span class="badge bg-danger"><?php echo $reportedEmergencies ?></span></div>
        <?php endif; ?>
        <a href="emergencies.php" class="btn btn-danger">View Emergencies</a>
      </div>
    </div>
    <?php endif; ?>
  <?php endif; ?>


  <div class="card">
    <div class="card-header">Welcome</div>
    <div class="card-body">
      <p>Welcome to the DVMD system, <?php echo htmlspecialchars($_SESSION['name'] ?? 'User'); ?>.</p>

      <?php if (!$can_see_incidents): ?>
        <div class="alert alert-info mt-3">
          <h5>Your Role: <?php echo htmlspecialchars($role); ?></h5>
          <p>As a villager, you can:</p>
          <ul>
            <li><a href="new_complaint.php">Report a Complaint</a></li>
            <li><a href="notices.php">View Notices</a></li>
          </ul>
        </div>
        <?php
      
        $imgDir = __DIR__ . '/images';
        $imgs = [];
        if (is_dir($imgDir)) {
            $files = glob($imgDir . '/*.{jpg,jpeg,png,gif,webp}', GLOB_BRACE);
            foreach ($files as $f) $imgs[] = 'images/' . basename($f);
        }
        ?>
        <div class="mt-4">
          <h5>Village Photos</h5>
          <?php if (count($imgs) === 0): ?>
            <div class="alert alert-secondary">No images found in the images/ folder.</div>
          <?php else: ?>
            <div id="villageImagesCarousel" class="carousel slide" data-bs-ride="carousel">
              <div class="carousel-indicators">
                <?php foreach ($imgs as $i => $src): ?>
                  <button type="button" data-bs-target="#villageImagesCarousel" data-bs-slide-to="<?php echo $i ?>" class="<?php echo $i===0? 'active':'' ?>" aria-current="<?php echo $i===0? 'true':'false' ?>" aria-label="Slide <?php echo $i+1 ?>"></button>
                <?php endforeach; ?>
              </div>
              <div class="carousel-inner">
                <?php foreach ($imgs as $i => $src): ?>
                  <div class="carousel-item <?php echo $i===0? 'active':'' ?>">
                    <div style="height:420px;display:flex;align-items:center;justify-content:center;background:#f0f0f0;">
                      <img src="<?php echo htmlspecialchars($src) ?>" style="max-height:400px;max-width:100%;object-fit:cover;" alt="Village image <?php echo $i+1 ?>">
                    </div>
                    <div class="carousel-caption d-none d-md-block bg-dark bg-opacity-50 rounded-pill px-3 py-1">
                      <small><?php echo htmlspecialchars(basename($src)) ?></small>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
              <button class="carousel-control-prev" type="button" data-bs-target="#villageImagesCarousel" data-bs-slide="prev">
                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                <span class="visually-hidden">Previous</span>
              </button>
              <button class="carousel-control-next" type="button" data-bs-target="#villageImagesCarousel" data-bs-slide="next">
                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                <span class="visually-hidden">Next</span>
              </button>
            </div>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>