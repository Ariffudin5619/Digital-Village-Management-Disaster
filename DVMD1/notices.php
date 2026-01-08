<?php
require_once __DIR__ . '/includes/authorize.php';
require_login();
require_once __DIR__ . '/db_connect.php';

$role = $_SESSION['role'] ?? null;
$village_id = $_SESSION['village_id'] ?? null;

// Fetch notices: Admin sees all, others see village-specific notices
$sql = "SELECT n.*, u.name AS author, v.name AS village 
        FROM notices n 
        LEFT JOIN users u ON n.created_by = u.id 
        LEFT JOIN villages v ON n.village_id = v.id";
if (!is_admin() && $role !== 'penghulu' && $role !== 'district_officer') {
    if (!empty($village_id)) {
        $sql .= " WHERE (n.village_id = " . (int)$village_id . " OR n.village_id IS NULL)";
    } else {
        // If user has no village assigned, show only global notices
        $sql .= " WHERE n.village_id IS NULL";
    }
}
$sql .= " ORDER BY n.created_at DESC";

$notices = [];
$res = $conn->query($sql);
if ($res) while ($row = $res->fetch_assoc()) $notices[] = $row;

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3>Community Notices & Events</h3>
        <?php if (can('create', 'notices')): ?>
            <a class="btn btn-sm btn-success" href="new_notices.php">Create Notice</a>
        <?php endif; ?>
    </div>

    <div class="list-group">
        <?php foreach ($notices as $n): ?>
            <div class="list-group-item">
                <h5><?php echo htmlspecialchars($n['title']) ?> <small class="text-muted">(<?php echo htmlspecialchars($n['type']) ?>)</small></h5>
                <p><?php echo nl2br(htmlspecialchars($n['description'])) ?></p>
                <small class="text-muted">By <?php echo htmlspecialchars($n['author']) ?> in <?php echo htmlspecialchars($n['village'] ?? 'All Villages') ?> on <?php echo htmlspecialchars($n['created_at']) ?></small>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>