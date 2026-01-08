<?php
require_once __DIR__ . '/includes/authorize.php';
require_login();
require_once __DIR__ . '/db_connect.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (! $id) { header('Location: emergencies.php'); exit; }

$stmt = $conn->prepare('SELECT e.*, u.name as reporter, v.name as village FROM emergencies e JOIN users u ON e.reporter_id=u.id JOIN villages v ON e.village_id=v.id WHERE e.id=? LIMIT 1');
$stmt->bind_param('i', $id);
$stmt->execute();
$res = $stmt->get_result();
if (! $res || $res->num_rows === 0) { header('Location: emergencies.php'); exit; }
$em = $res->fetch_assoc();
$stmt->close();

$role = $_SESSION['role'] ?? null;

// Treat SOS-type emergencies as view-only for village heads, penghulu and district officers
$is_sos = false;
if (!empty($em['type']) && strtoupper(trim($em['type'])) === 'SOS') {
  $is_sos = true;
}

// Fetch action history for this emergency
$actions = [];
$aSt = $conn->prepare('SELECT ea.*, u.name as performer FROM emergency_actions ea LEFT JOIN users u ON ea.performed_by = u.id WHERE ea.emergency_id = ? ORDER BY ea.created_at DESC');
$aSt->bind_param('i', $id);
$aSt->execute();
$aRes = $aSt->get_result();
if ($aRes) while ($r = $aRes->fetch_assoc()) $actions[] = $r;
$aSt->close();

// detect if this was forwarded to penghulu
$forwarded_to_penghulu = false;
foreach ($actions as $aa) {
  if (!empty($aa['forwarded_to']) && strtolower($aa['forwarded_to']) === 'penghulu') { $forwarded_to_penghulu = true; break; }
}

// detect if this was forwarded/escalated to district officer
$forwarded_to_district = false;
foreach ($actions as $aa) {
  if (!empty($aa['forwarded_to']) && strtolower($aa['forwarded_to']) === 'district_officer') { $forwarded_to_district = true; break; }
}

// compute whether current user can update this emergency.
// For SOS reports, village_head, penghulu and district_officer may only view on the map — no approve/reject/forward.
$can_update_emergency = false;
if ($is_sos) {
  if (is_admin()) {
    $can_update_emergency = true;
  }
} else {
  // District officers may act if this emergency was forwarded/escalated to district (detected via actions)
  $can_update_emergency = can('update','emergency_reports', $em['village_id']) || (has_role('district_officer') && $forwarded_to_district);
}

// Handle status update POST
// Handle action POST (status change, verify/reject/forward/escalate with remarks)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
  $action = trim($_POST['action']);
  $remarks = trim($_POST['remarks'] ?? '');
  $role = $_SESSION['role'] ?? null;
  // District officer may only set explicit status; disallow approve/reject
  if ($role === 'district_officer' && in_array($action, ['approve','reject'], true)) {
    header('Location: view_emergency.php?id=' . $em['id']);
    exit;
  }
  // Allow penghulu to perform escalation actions; other actions require update permission.
  // Also allow district officers to act on escalated items (handled by $can_update_emergency flag).
  if ($action === 'escalate') {
    // disallow escalation actions on SOS by local authorities
    if (!can('create','escalations') || $is_sos) {
      header('Location: view_emergency.php?id=' . $em['id']);
      exit;
    }
  } else {
    // Allow district officers to set explicit status even if they don't have general update rights
    if (!($action === 'set_status' && has_role('district_officer'))) {
      if (! $can_update_emergency) {
        header('Location: view_emergency.php?id=' . $em['id']);
        exit;
      }
    }
  }

  $allowed_actions = ['approve','reject','forward','set_status','escalate','resolve'];
  if (!in_array($action, $allowed_actions, true)) {
    header('Location: view_emergency.php?id=' . $em['id']);
    exit;
  }

  $performed_by = (int)($_SESSION['user_id'] ?? 0);
  $forwarded_to = null;
  $update_status = null;

  if ($action === 'approve') {
    // map to an internal action representing approval
    $action = 'approve';
  } else if ($action === 'reject') {
    $action = 'reject';
  } else if ($action === 'forward') {
    $action = 'forward';
    $forwarded_to = 'penghulu';
  } else if ($action === 'escalate') {
    $action = 'escalate';
    $forwarded_to = 'district_officer';
  } else if ($action === 'resolve') {
    // Village head may mark an emergency as resolved for their village
    if (!has_role('village_head') || !can('update','emergency_reports', $em['village_id'])) {
      header('Location: view_emergency.php?id=' . $em['id']);
      exit;
    }
    // Update the emergencies.type column to the DB-allowed Resolve value
    $newType = 'Resolve';
    $u = $conn->prepare('UPDATE emergencies SET type = ? WHERE id = ?');
    $u->bind_param('si', $newType, $em['id']);
    @ $u->execute();
    if (isset($u)) $u->close();
    // record action as a resolved action in history as well
    $action = 'resolve';
  } else if ($action === 'set_status') {
    $s = trim($_POST['status'] ?? '');
    $allowed = ['reported','in_progress','resolved','closed','rejected','forwarded','escalated'];
    if (!in_array($s, $allowed, true)) {
      header('Location: view_emergency.php?id=' . $em['id']);
      exit;
    }
    // encode the chosen status into the action string so history preserves it
    $action = 'set_status_' . $s;
  }

  // Record action
  $ins = $conn->prepare('INSERT INTO emergency_actions (emergency_id, action, remarks, performed_by, forwarded_to) VALUES (?, ?, ?, ?, ?)');
  $ins->bind_param('issis', $em['id'], $action, $remarks, $performed_by, $forwarded_to);
  @$ins->execute();
  $ins->close();

    // status is represented via emergency_actions history now; no emergencies.status column to update

  header('Location: view_emergency.php?id=' . $em['id']);
  exit;
}

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<div class="container-fluid">
  <h3>Emergency #<?php echo (int)$em['id'] ?> - <?php echo htmlspecialchars($em['type'] ?? '') ?></h3>
  <p><strong>Village:</strong> <?php echo htmlspecialchars($em['village'] ?? '') ?> | <strong>Reporter:</strong> <?php echo htmlspecialchars($em['reporter'] ?? '') ?></p>
  <?php
    // Derive current status from action history (most recent relevant action)
    $current_status = '';
    foreach ($actions as $aa) {
      if (strpos($aa['action'], 'set_status_') === 0) {
        $current_status = substr($aa['action'], strlen('set_status_'));
        break;
      }
      if ($aa['action'] === 'approve') { $current_status = 'in_progress'; break; }
      if ($aa['action'] === 'reject') { $current_status = 'rejected'; break; }
      if ($aa['action'] === 'forward') { $current_status = 'forwarded'; break; }
      if ($aa['action'] === 'escalate') { $current_status = 'escalated'; break; }
      if ($aa['action'] === 'resolve') { $current_status = 'resolved'; break; }
    }
  ?>
  <?php
    // Treat resolved state from either history or emergency type
    $is_resolved = ($current_status === 'resolved' || strtoupper(trim($em['type'] ?? '')) === 'RESOLVE');
  ?>
  <p><strong>Status:</strong> <?php echo htmlspecialchars($current_status) ?> | <strong>Created:</strong> <?php echo htmlspecialchars($em['created_at'] ?? '') ?></p>
  <hr>
  <h5>Description</h5>
  <p><?php echo nl2br(htmlspecialchars($em['description'] ?? '')) ?></p>

  <?php // Action history removed per request ?>

  <?php if (!empty($em['lat']) && !empty($em['lng'])): ?>
    <div class="mt-4">
      <h5>Location</h5>
      <div id="emergencyMap" style="height:360px;background:#eee;border-radius:8px"></div>
    </div>
  <?php endif; ?>

  <?php if ($can_update_emergency): ?>
    <div class="mt-4">
      <form method="post" action="">
        <div class="d-flex gap-2">
          <?php if (!has_role('district_officer') && !has_role('penghulu') && !(has_role('village_head') && $is_resolved)): ?>
            <button name="action" value="approve" class="btn btn-success">Verify (Approve)</button>
            <button name="action" value="reject" class="btn btn-danger" onclick="return confirm('Reject this report?')">Reject</button>
            <button name="action" value="forward" class="btn btn-warning">Forward to Penghulu</button>
          <?php endif; ?>
          <?php if (has_role('village_head') && can('update','emergency_reports', $em['village_id'])): ?>
            <!-- Resolve button moved to the Emergencies listing as a single green action button -->
          <?php endif; ?>
        </div>
        <?php if (!(has_role('village_head') && $is_resolved) && !has_role('penghulu') && !has_role('district_officer')): ?>
        <hr>
        <label class="form-label">Or set explicit status</label>
        <div class="d-flex gap-2 align-items-center">
          <select name="status" class="form-select" style="width:220px">
              <?php foreach (['reported','in_progress','resolved','closed'] as $s): ?>
                <option value="<?php echo $s ?>" <?php echo ($current_status === $s) ? 'selected' : '' ?>><?php echo $s ?></option>
              <?php endforeach; ?>
          </select>
          <button name="action" value="set_status" class="btn btn-primary">Set Status</button>
        </div>
        <?php endif; ?>
      </form>
    </div>
  <?php endif; ?>

  <?php // Removed debug alert shown to village heads about resolve availability ?>

  <?php
    $session_vid = isset($_SESSION['village_id']) ? (int)$_SESSION['village_id'] : 0;
    $em_vid = isset($em['village_id']) ? (int)$em['village_id'] : 0;
  ?>
  <?php // Removed per-view Resolve form; single Resolve action is available from the Emergencies list for village heads ?>

  <?php // Removed district officer explicit-status form per request ?>

  <?php // Escalate button removed per request ?>

  <?php // Quick Resolve removed from individual view; use the single green Resolve button on the Emergencies listing page. ?>

</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

<?php if (!empty($em['lat']) && !empty($em['lng'])): ?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
  (function(){
    var lat = <?php echo json_encode($em['lat']) ?>;
    var lng = <?php echo json_encode($em['lng']) ?>;
    var map = L.map('emergencyMap').setView([lat,lng],14);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{attribution:'&copy; OpenStreetMap contributors'}).addTo(map);
    L.marker([lat,lng]).addTo(map).bindPopup(<?php echo json_encode(($em['type'] ?? '') . ' - ' . ($em['village'] ?? '')) ?>);
  })();
</script>
<?php endif; ?>
