<?php
require_once __DIR__ . '/includes/authorize.php';
require_login();
require_once __DIR__ . '/db_connect.php';

// Administrators should not access Emergencies from admin view — redirect them
if (is_admin()) {
  header('Location: dashboard.php');
  exit;
}

$user_id = (int)($_SESSION['user_id'] ?? 0);
$role = $_SESSION['role'] ?? '';

// Villagers should not access the Emergencies page
if (has_role('villager')) {
  header('Location: dashboard.php');
  exit;
}

// Villagers can only see THEIR OWN emergencies
if ($role === 'villager') {
  $stmt = $conn->prepare('SELECT e.*, (SELECT COUNT(*) FROM emergency_actions ea WHERE ea.emergency_id = e.id AND (ea.forwarded_to = \'penghulu\' OR ea.action = \'forward\')) as forwarded_to_penghulu, (SELECT COUNT(*) FROM emergency_actions ea WHERE ea.emergency_id = e.id AND (ea.forwarded_to = \'district_officer\' OR ea.action = \'escalate\')) as forwarded_to_district, u.name as reporter, v.name as village 
                           FROM emergencies e 
                           JOIN users u ON e.reporter_id=u.id 
                           JOIN villages v ON e.village_id=v.id 
                           WHERE e.reporter_id = ? 
                           ORDER BY (CASE WHEN e.type = "SOS" THEN 3 ELSE 0 END) DESC, e.created_at DESC');
  $stmt->bind_param('i', $user_id);
  $stmt->execute();
  $res = $stmt->get_result();
}
// Admin sees all emergencies
else if (is_admin()) {
  $res = $conn->query('SELECT e.*, (SELECT COUNT(*) FROM emergency_actions ea WHERE ea.emergency_id = e.id AND (ea.forwarded_to = \'penghulu\' OR ea.action = \'forward\')) as forwarded_to_penghulu, (SELECT COUNT(*) FROM emergency_actions ea WHERE ea.emergency_id = e.id AND (ea.forwarded_to = \'district_officer\' OR ea.action = \'escalate\')) as forwarded_to_district, u.name as reporter, v.name as village 
                        FROM emergencies e 
                        JOIN users u ON e.reporter_id=u.id 
                        JOIN villages v ON e.village_id=v.id 
                        ORDER BY (CASE WHEN e.type = "SOS" THEN 3 ELSE 0 END) DESC, e.created_at DESC');
}
//
else if ($role === 'penghulu') {
  // Penghulu: show all emergencies (front-end will only show Resolve for forwarded items)
  $stmt = $conn->prepare('SELECT e.*, (SELECT COUNT(*) FROM emergency_actions ea WHERE ea.emergency_id = e.id AND (ea.forwarded_to = \'penghulu\' OR ea.action = \'forward\')) as forwarded_to_penghulu, u.name as reporter, v.name as village 
                           FROM emergencies e 
                           JOIN users u ON e.reporter_id=u.id 
                           JOIN villages v ON e.village_id=v.id 
                           ORDER BY (CASE WHEN e.type = "SOS" THEN 3 ELSE 0 END) DESC, e.created_at DESC');
  $stmt->execute();
  $res = $stmt->get_result();
}
//
else if ($role === 'district_officer') {
  // District officer: show all emergencies (front-end will only show Resolve for forwarded items)
  $stmt = $conn->prepare('SELECT e.*, (SELECT COUNT(*) FROM emergency_actions ea WHERE ea.emergency_id = e.id AND (ea.forwarded_to = \'penghulu\' OR ea.action = \'forward\')) as forwarded_to_penghulu, (SELECT COUNT(*) FROM emergency_actions ea WHERE ea.emergency_id = e.id AND (ea.forwarded_to = \'district_officer\' OR ea.action = \'escalate\')) as forwarded_to_district, u.name as reporter, v.name as village 
                           FROM emergencies e 
                           JOIN users u ON e.reporter_id=u.id 
                           JOIN villages v ON e.village_id=v.id 
                           
                           ORDER BY (CASE WHEN e.type = "SOS" THEN 3 ELSE 0 END) DESC, e.created_at DESC');
  $stmt->execute();
  $res = $stmt->get_result();
}
// 
else {
  $village_id = (int)($_SESSION['village_id'] ?? 0);
  $stmt = $conn->prepare('SELECT e.*, (SELECT COUNT(*) FROM emergency_actions ea WHERE ea.emergency_id = e.id AND (ea.forwarded_to = \'penghulu\' OR ea.action = \'forward\')) as forwarded_to_penghulu, (SELECT COUNT(*) FROM emergency_actions ea WHERE ea.emergency_id = e.id AND (ea.forwarded_to = \'district_officer\' OR ea.action = \'escalate\')) as forwarded_to_district, u.name as reporter, v.name as village 
                           FROM emergencies e 
                           JOIN users u ON e.reporter_id=u.id 
                           JOIN villages v ON e.village_id=v.id 
                           WHERE e.village_id = ? 
                           ORDER BY (CASE WHEN e.type = "SOS" THEN 3 ELSE 0 END) DESC, e.created_at DESC');
  $stmt->bind_param('i', $village_id);
  $stmt->execute();
  $res = $stmt->get_result();
}

$items = [];
if ($res) while ($row = $res->fetch_assoc()) $items[] = $row;

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<div class="container-fluid">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h3>Emergencies</h3>
    <div>
      <?php if ($role !== 'admin' && $role !== 'village_head' && $role !== 'penghulu' && $role !== 'district_officer'): ?>
        <a class="btn btn-sm btn-success" href="report_emergency.php">Report Emergency</a>
      <?php endif; ?>
    </div>
  </div>

  <?php if (empty($items)): ?>
    <div class="alert alert-info">
      <?php if ($role === 'villager'): ?>
        You haven't reported any emergencies yet.
      <?php else: ?>
        No emergencies found.
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-striped">
        <thead>
          <tr>
            <th>ID</th>
            <th>Type</th>
            <th>Village</th>
            <th>Reporter</th>
            <th>Coordinates</th>
            <?php if ($role === 'village_head'): ?>
              <th>Type</th>
            <?php else: ?>
              <th>Status</th>
            <?php endif; ?>
            <th>Created</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($items as $it): ?>
            <tr>
              <td><?php echo (int)$it['id'] ?></td>
              <td><?php echo htmlspecialchars(strtoupper(trim($it['type'] ?? ''))) ?></td>
              <td><?php echo htmlspecialchars($it['village'] ?? '') ?></td>
              <td><?php echo htmlspecialchars($it['reporter'] ?? '') ?></td>
              <td>
                <?php if (!empty($it['lat']) && !empty($it['lng'])): ?>
                  <?php echo htmlspecialchars($it['lat'] ?? '') ?>, <?php echo htmlspecialchars($it['lng'] ?? '') ?>
                <?php else: ?>
                  <span class="text-muted">No coordinates</span>
                <?php endif; ?>
              </td>
              <td>
                <?php
                $st = strtolower($it['status'] ?? '');
                $type = strtoupper($it['type'] ?? '');
                if ($st === 'resolved' || $st === 'closed') {
                  $badge_class = 'bg-success';
                  $label = 'Resolved';
                } else if ($type === 'SOS') {
                  $badge_class = 'bg-danger';
                  $label = 'SOS';
                } else if ($st === 'in_progress') {
                  $badge_class = 'bg-warning';
                  $label = 'In Progress';
                } else {
                  $badge_class = 'bg-danger';
                  $label = 'Reported';
                }
                ?>
                <span class="badge <?php echo $badge_class ?>"><?php echo $label ?></span>
              </td>
              <td><?php echo date('d M Y H:i', strtotime($it['created_at'] ?? '')) ?></td>
              <td>
                <a class="btn btn-sm btn-outline-primary" href="view_emergency.php?id=<?php echo (int)$it['id'] ?>">View</a>
                <?php
                  $showResolve = false;
                  if (has_role('village_head') && isset($_SESSION['village_id']) && (int)$_SESSION['village_id'] === (int)($it['village_id'] ?? 0)) {
                    $showResolve = true;
                  }
                  if (has_role('penghulu') && !empty($it['forwarded_to_penghulu'])) {
                    $showResolve = true;
                  }
                  if (has_role('district_officer') && !empty($it['forwarded_to_district'])) {
                    $showResolve = true;
                  }
                  // Show Resolve for SOS emergencies to village_head, penghulu or district_officer regardless
                  if (strtoupper(trim($it['type'] ?? '')) === 'SOS' && (has_role('village_head') || has_role('penghulu') || has_role('district_officer'))) {
                    $showResolve = true;
                  }
                  if ($showResolve && strtoupper(trim($it['type'] ?? '')) !== 'RESOLVE'):
                ?>
                  <form method="post" action="resolve_emergency.php" style="display:inline;margin-left:6px"> 
                    <input type="hidden" name="id" value="<?php echo (int)$it['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-success" onclick="return confirm('Mark this emergency as Resolved?')">Resolve</button>
                  </form>
                <?php endif; ?>
                <?php if ($role === 'villager' && $user_id == $it['reporter_id']): ?>
                  <a class="btn btn-sm btn-outline-danger" href="delete_emergency.php?id=<?php echo (int)$it['id'] ?>" onclick="return confirm('Are you sure?')">Delete</a>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>