<?php
require_once __DIR__ . '/includes/authorize.php';
require_login();
require_once __DIR__ . '/db_connect.php';

$id = (int)($_GET['id'] ?? 0);
if (! $id) { header('Location: households.php'); exit; }

// Penghulu should not edit households
if (has_role('penghulu')) { header('Location: dashboard.php'); exit; }

$stmt = $conn->prepare('SELECT h.* FROM households h WHERE h.id = ? LIMIT 1');
$stmt->bind_param('i', $id);
$stmt->execute();
$res = $stmt->get_result();
$house = $res ? $res->fetch_assoc() : null;
$stmt->close();

if (! $house) { echo 'Household not found'; exit; }

// Permission: village_head may update households in their village
if (! can('update','households', $house['village_id'])) {
  header('Location: view_household.php?id=' . $house['id']); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $head = trim($_POST['head_name'] ?? '');
  $members = (int)($_POST['members_count'] ?? 1);
  $address = trim($_POST['address'] ?? '');
  $assistance = isset($_POST['assistance_needed']) ? 1 : 0;
  $status = trim($_POST['status'] ?? 'active');

  $up = $conn->prepare('UPDATE households SET head_name=?, members_count=?, address=?, assistance_needed=?, status=?, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
  $up->bind_param('sisisi', $head, $members, $address, $assistance, $status, $house['id']);
  
  // Workaround: use dynamic execute if prepare binding types are complex for sqlite
  $ok = false;
  try {
    $ok = $up->execute();
  } catch (Exception $e) {
    // use direct exec
    $stmtSql = sprintf("UPDATE households SET head_name=%s, members_count=%d, address=%s, assistance_needed=%d, status=%s, updated_at=CURRENT_TIMESTAMP WHERE id=%d",
      $conn->real_escape_string($head) ? ("'".addslashes($head)."'") : "''",
      $members,
      $conn->real_escape_string($address) ? ("'".addslashes($address)."'") : "''",
      $assistance,
      $conn->real_escape_string($status) ? ("'".addslashes($status)."'") : "'active'",
      $house['id']
    );
    $ok = $conn->query($stmtSql);
  }

  if ($ok) {
    header('Location: view_household.php?id=' . $house['id']); exit;
  } else {
    error_log('Failed to update household: ' . ($up->error ?? $conn->error ?? 'unknown'));
  }
}

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<div class="container-fluid">
  <h3>Edit Household #<?php echo (int)$house['id'] ?></h3>
  <form method="post" style="max-width:800px">
    <div class="mb-3">
      <label class="form-label">Head Name</label>
      <input name="head_name" class="form-control" value="<?php echo htmlspecialchars($house['head_name']) ?>">
    </div>
    <div class="mb-3">
      <label class="form-label">Members Count</label>
      <input name="members_count" type="number" class="form-control" value="<?php echo (int)$house['members_count'] ?>">
    </div>
    <div class="mb-3">
      <label class="form-label">Address</label>
      <textarea name="address" class="form-control"><?php echo htmlspecialchars($house['address']) ?></textarea>
    </div>
    <div class="form-check mb-3">
      <input class="form-check-input" type="checkbox" name="assistance_needed" id="assist" <?php echo $house['assistance_needed'] ? 'checked' : '' ?> />
      <label class="form-check-label" for="assist">Assistance Needed</label>
    </div>
    <div class="mb-3">
      <label class="form-label">Status</label>
      <select name="status" class="form-select">
        <?php foreach (['active','affected','assisted'] as $s): ?>
          <option value="<?php echo $s ?>" <?php echo ($house['status']===$s)?'selected':'' ?>><?php echo $s ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <button class="btn btn-primary">Save</button>
    <a class="btn btn-secondary" href="view_household.php?id=<?php echo (int)$house['id'] ?>">Cancel</a>
  </form>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
