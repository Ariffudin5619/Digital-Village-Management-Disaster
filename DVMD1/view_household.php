<?php
require_once __DIR__ . '/includes/authorize.php';
require_login();
require_once __DIR__ . '/db_connect.php';

$id = (int)($_GET['id'] ?? 0);
if (! $id) { header('Location: households.php'); exit; }

// Penghulu should not view households
if (has_role('penghulu')) { header('Location: dashboard.php'); exit; }

$stmt = $conn->prepare('SELECT h.*, v.name as village FROM households h JOIN villages v ON h.village_id=v.id WHERE h.id = ? LIMIT 1');
$stmt->bind_param('i', $id);
$stmt->execute();
$res = $stmt->get_result();
$house = $res ? $res->fetch_assoc() : null;
$stmt->close();

if (! $house) { echo 'Household not found'; exit; }

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<div class="container-fluid">
  <h3>Household #<?php echo (int)$house['id'] ?></h3>
  <div class="card p-3" style="max-width:800px">
    <dl class="row">
      <dt class="col-sm-3">Head</dt><dd class="col-sm-9"><?php echo htmlspecialchars($house['head_name']) ?></dd>
      <dt class="col-sm-3">Members</dt><dd class="col-sm-9"><?php echo (int)$house['members_count'] ?></dd>
      <dt class="col-sm-3">Village</dt><dd class="col-sm-9"><?php echo htmlspecialchars($house['village']) ?></dd>
      <dt class="col-sm-3">Assistance</dt><dd class="col-sm-9"><?php echo $house['assistance_needed'] ? 'Yes' : 'No' ?></dd>
      <dt class="col-sm-3">Status</dt><dd class="col-sm-9"><?php echo htmlspecialchars($house['status']) ?></dd>
      <dt class="col-sm-3">Address</dt><dd class="col-sm-9"><?php echo nl2br(htmlspecialchars($house['address'])) ?></dd>
      <dt class="col-sm-3">Created</dt><dd class="col-sm-9"><?php echo htmlspecialchars($house['created_at']) ?></dd>
    </dl>
    <div class="mt-2"><a class="btn btn-sm btn-secondary" href="households.php">Back</a></div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
