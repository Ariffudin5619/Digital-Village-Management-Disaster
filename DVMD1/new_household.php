<?php
require_once __DIR__ . '/includes/authorize.php';
require_login();
require_once __DIR__ . '/db_connect.php';

// Penghulu should not create households
if (has_role('penghulu')) {
  header('Location: dashboard.php'); exit;
}

$user_id = (int)($_SESSION['user_id'] ?? 0);

// allow villagers and village heads to add households; admins may too
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $village_id = (int)($_POST['village_id'] ?? ($_SESSION['village_id'] ?? 0));
  $head_name = trim($_POST['head_name'] ?? '');
  $members = (int)($_POST['members_count'] ?? 1);
  // enforce integer bounds: 1..30
  if ($members < 1) $members = 1;
  if ($members > 30) $members = 30;
  $address = $_POST['address'] ?? '';
  $assistance = isset($_POST['assistance_needed']) ? 1 : 0;
  if ($village_id && $head_name) {
    $stmt = $conn->prepare('INSERT INTO households (village_id,head_name,members_count,address,assistance_needed) VALUES (?,?,?,?,?)');
    $stmt->bind_param('isisi', $village_id, $head_name, $members, $address, $assistance);
    $stmt->execute();
    $stmt->close();
    header('Location: households.php');
    exit;
  }
}

$villages = [];
$r = $conn->query('SELECT id,name FROM villages ORDER BY name');
if ($r) while ($row = $r->fetch_assoc()) $villages[] = $row;

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<div class="container-fluid">
  <h3>Add Household</h3>
  <form method="post" style="max-width:720px">
    <div class="mb-2"><label>Village</label>
      <select name="village_id" class="form-select">
        <?php foreach ($villages as $v): ?>
          <option value="<?php echo (int)$v['id'] ?>" <?php echo ((int)($_SESSION['village_id'] ?? 0) === (int)$v['id'])? 'selected':'' ?>><?php echo htmlspecialchars($v['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="mb-2"><label>Head Name</label><input name="head_name" class="form-control" required></div>
    <div class="mb-2"><label>Members Count</label><input name="members_count" type="number" min="1" max="30" step="1" value="1" class="form-control" required></div>
    <div class="mb-2"><label>Address</label><textarea name="address" class="form-control" rows="3"></textarea></div>
    <div class="form-check mb-3"><input type="checkbox" name="assistance_needed" class="form-check-input" id="assistance_needed"><label class="form-check-label" for="assistance_needed">Assistance needed</label></div>
    <div class="d-grid"><button class="btn btn-primary">Add Household</button></div>
  </form>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
