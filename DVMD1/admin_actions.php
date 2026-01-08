<?php
require_once __DIR__ . '/includes/authorize.php';
require_login();
require_once __DIR__ . '/db_connect.php';
require_once __DIR__ . '/includes/roles.php';

if (!is_admin()) {
  http_response_code(403);
  echo 'Access denied.'; exit;
}

// fetch complaint actions
$complaint_actions = [];
$res = $conn->query('SELECT ca.*, u.name as performer, c.title as complaint_title FROM complaint_actions ca LEFT JOIN users u ON ca.performed_by=u.id LEFT JOIN complaints c ON ca.complaint_id=c.id ORDER BY ca.created_at DESC');
if ($res) while ($r = $res->fetch_assoc()) $complaint_actions[] = $r;

// fetch emergency actions
$emergency_actions = [];
$res2 = $conn->query('SELECT ea.*, u.name as performer, e.type as emergency_type, e.id as emergency_id FROM emergency_actions ea LEFT JOIN users u ON ea.performed_by=u.id LEFT JOIN emergencies e ON ea.emergency_id=e.id ORDER BY ea.created_at DESC');
if ($res2) while ($r = $res2->fetch_assoc()) $emergency_actions[] = $r;

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<div class="container-fluid">
  <h3>Administrative Actions Log</h3>
  <div class="row">
    <div class="col-md-6">
      <div class="card mb-3">
        <div class="card-header">Complaint Actions</div>
        <div class="card-body">
          <?php if (empty($complaint_actions)): ?>
            <div class="alert alert-secondary">No complaint actions recorded.</div>
          <?php else: ?>
            <div class="table-responsive">
              <table class="table table-sm">
                <thead><tr><th>When</th><th>Action</th><th>Complaint</th><th>By</th><th>Remarks</th></tr></thead>
                <tbody>
                  <?php foreach ($complaint_actions as $a): ?>
                    <tr>
                      <td><?php echo htmlspecialchars($a['created_at']) ?></td>
                      <td><?php echo htmlspecialchars($a['action']) ?></td>
                      <td><?php echo htmlspecialchars($a['complaint_title'] ?? ('#'.($a['complaint_id']??''))) ?></td>
                      <td><?php echo htmlspecialchars($a['performer'] ?? 'System') ?></td>
                      <td><?php echo htmlspecialchars($a['remarks'] ?? '') ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="col-md-6">
      <div class="card mb-3">
        <div class="card-header">Emergency Actions</div>
        <div class="card-body">
          <?php if (empty($emergency_actions)): ?>
            <div class="alert alert-secondary">No emergency actions recorded.</div>
          <?php else: ?>
            <div class="table-responsive">
              <table class="table table-sm">
                <thead><tr><th>When</th><th>Action</th><th>Emergency</th><th>By</th><th>Forwarded To</th><th>Remarks</th></tr></thead>
                <tbody>
                  <?php foreach ($emergency_actions as $a): ?>
                    <tr>
                      <td><?php echo htmlspecialchars($a['created_at']) ?></td>
                      <td><?php echo htmlspecialchars($a['action']) ?></td>
                      <td><?php echo htmlspecialchars($a['emergency_type'] ?? ('#'.($a['emergency_id']??''))) ?></td>
                      <td><?php echo htmlspecialchars($a['performer'] ?? 'System') ?></td>
                      <td><?php echo htmlspecialchars($a['forwarded_to'] ?? '') ?></td>
                      <td><?php echo htmlspecialchars($a['remarks'] ?? '') ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
