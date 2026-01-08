<?php
require_once __DIR__ . '/includes/authorize.php';
require_login();
require_once __DIR__ . '/db_connect.php';

$role = $_SESSION['role'] ?? null;

// Administrators and penghulu should not access Household management — redirect them away
if (is_admin() || has_role('penghulu')) {
  header('Location: dashboard.php');
  exit;
}

// Non-admins: show households for their village
$village_id = (int)($_SESSION['village_id'] ?? 0);
$stmt = $conn->prepare('SELECT h.*, v.name as village FROM households h JOIN villages v ON h.village_id=v.id WHERE h.village_id = ? ORDER BY h.created_at DESC');
$stmt->bind_param('i', $village_id);
$stmt->execute();
$res = $stmt->get_result();

$households = [];
if ($res) while ($r = $res->fetch_assoc()) $households[] = $r;

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<div class="container-fluid">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h3>Household Records</h3>
    <div>
      <a class="btn btn-sm btn-success" href="new_household.php">Add Household</a>
    </div>
  </div>

  <div class="table-responsive">
    <table class="table table-striped">
      <thead><tr><th>ID</th><th>Head Name</th><th>Members Count</th><th>Village</th><th>Address</th><th>Assistance Needed</th><th>Status</th><th>Created</th><th>Updated</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($households as $h): ?>
        <tr>
          <td><?php echo (int)$h['id'] ?></td>
          <td><?php echo htmlspecialchars($h['head_name']) ?></td>
          <td><?php echo (int)$h['members_count'] ?></td>
          <td><?php echo htmlspecialchars($h['village']) ?></td>
          <td><?php echo htmlspecialchars(mb_strimwidth($h['address'] ?? '', 0, 80, '...')) ?></td>
          <td><?php echo $h['assistance_needed'] ? 'Yes' : 'No' ?></td>
          <td><?php echo htmlspecialchars($h['status']) ?></td>
          <td><?php echo htmlspecialchars($h['created_at']) ?></td>
          <td><?php echo htmlspecialchars($h['updated_at'] ?? '') ?></td>
          <td>
            <a class="btn btn-sm btn-outline-primary" href="view_household.php?id=<?php echo (int)$h['id'] ?>">View</a>
            <?php if (can('update','households', $h['village_id'])): ?>
              <a class="btn btn-sm btn-outline-secondary" href="edit_household.php?id=<?php echo (int)$h['id'] ?>">Edit</a>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
