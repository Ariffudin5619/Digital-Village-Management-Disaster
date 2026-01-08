<?php
require_once __DIR__ . '/includes/authorize.php';
require_login();
require_once __DIR__ . '/db_connect.php';

$user_id = $_SESSION['user_id'] ?? 0;
$role = $_SESSION['role'] ?? '';
$role_lc = strtolower($role);

// Administrators should not manage complaints from the admin interface
if (is_admin()) {
    header('Location: dashboard.php');
    exit;
}

// Consolidated complaints query: use the single `complaints` table and scope by role
$base_select = 'SELECT c.id, c.user_id, c.title, c.description, c.status, c.priority, c.created_at, u.name as reporter, v.name as village, c.penghulu_view, c.pejabatDaerah_view,
                                (SELECT COUNT(*) FROM complaint_actions ca WHERE ca.complaint_id=c.id AND ca.action = \'forwarded_to_district_officer\') AS forwarded_to_district,
                                (SELECT ca.action FROM complaint_actions ca WHERE ca.complaint_id=c.id AND ca.action IN (\'approve\',\'reject\') ORDER BY ca.created_at DESC LIMIT 1) AS last_action,
                                (SELECT ca.remarks FROM complaint_actions ca WHERE ca.complaint_id=c.id AND ca.action IN (\'approve\',\'reject\') ORDER BY ca.created_at DESC LIMIT 1) AS last_remarks,
                                (SELECT ca.created_at FROM complaint_actions ca WHERE ca.complaint_id=c.id AND ca.action IN (\'approve\',\'reject\') ORDER BY ca.created_at DESC LIMIT 1) AS last_action_at
                                FROM complaints c JOIN users u ON c.user_id=u.id JOIN villages v ON c.village_id=v.id ';

if ($role_lc === 'villager') {
    $stmt = $conn->prepare($base_select . 'WHERE c.user_id = ? ORDER BY CASE WHEN c.priority = \'high\' THEN 3 WHEN c.priority = \'medium\' THEN 2 ELSE 1 END DESC, c.created_at DESC');
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $res = $stmt->get_result();
}
else if (is_admin()) {
    $res = $conn->query($base_select . 'ORDER BY CASE WHEN c.priority = \'high\' THEN 3 WHEN c.priority = \'medium\' THEN 2 ELSE 1 END DESC, c.created_at DESC');
}
else {
    $user_village_id = (int)($_SESSION['village_id'] ?? 0);
    $subdistrict = null;
    $district = null;
    if ($user_village_id) {
        $vst = $conn->prepare('SELECT sub_district, district FROM villages WHERE id = ? LIMIT 1');
        $vst->bind_param('i', $user_village_id);
        $vst->execute();
        $vr = $vst->get_result();
        if ($vr && $r = $vr->fetch_assoc()) {
            $subdistrict = $r['sub_district'];
            $district = $r['district'];
        }
    }

    if ($role_lc === 'village_head') {
        // Village head should only see complaints from their own village
        $stmt = $conn->prepare($base_select . 'WHERE c.village_id = ? ORDER BY CASE WHEN c.priority = \'high\' THEN 3 WHEN c.priority = \'medium\' THEN 2 ELSE 1 END DESC, c.created_at DESC');
        $stmt->bind_param('i', $user_village_id);
        $stmt->execute();
        $res = $stmt->get_result();
    }
    else if ($role_lc === 'penghulu') {
        // Show all complaints that have been marked for Penghulu visibility.
        $res = $conn->query($base_select . 'WHERE c.penghulu_view = 1 ORDER BY CASE WHEN c.priority = \'high\' THEN 3 WHEN c.priority = \'medium\' THEN 2 ELSE 1 END DESC, c.created_at DESC');
    }
    else if ($role_lc === 'district_officer') {
        // Show all complaints forwarded to Pejabat Daerah
        $res = $conn->query($base_select . 'WHERE c.pejabatDaerah_view = 1 ORDER BY CASE WHEN c.priority = \'high\' THEN 3 WHEN c.priority = \'medium\' THEN 2 ELSE 1 END DESC, c.created_at DESC');
    }
    else {
        $stmt = $conn->prepare($base_select . 'WHERE c.village_id = ? ORDER BY CASE WHEN c.priority = \'high\' THEN 3 WHEN c.priority = \'medium\' THEN 2 ELSE 1 END DESC, c.created_at DESC');
        $stmt->bind_param('i', $user_village_id);
        $stmt->execute();
        $res = $stmt->get_result();
    }
}

$complaints = [];
if ($res) while ($row = $res->fetch_assoc()) $complaints[] = $row;

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3>Complaints</h3>
        <div>
            <?php if (!in_array($role, ['village_head','penghulu','district_officer'], true)): ?>
                <a class="btn btn-sm btn-success" href="new_complaint.php">Report Complaint</a>
            <?php endif; ?>
        </div>
    </div>

    <?php if (empty($complaints)): ?>
        <div class="alert alert-info">No complaints found.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Title</th>
                        <th>Village</th>
                        <th>Reporter</th>
                        <th>Status</th>
                        <th>Priority</th>
                        <?php if ($role_lc !== 'villager' && $role_lc !== 'village_head' && $role_lc !== 'penghulu' && $role_lc !== 'district_officer'): ?>
                        <th>Last Action</th>
                        <?php endif; ?>
                        <?php if ($role_lc !== 'villager' && $role_lc !== 'district_officer'): ?>
                        <th>Forwarded</th>
                        <?php endif; ?>
                        <th>Created</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($complaints as $c): ?>
                        <tr id="c<?php echo (int)$c['id'] ?>">
                            <td><?php echo (int)$c['id'] ?></td>
                            <td><?php echo htmlspecialchars($c['title']) ?></td>
                            <td><?php echo htmlspecialchars($c['village']) ?></td>
                            <td><?php echo htmlspecialchars($c['reporter']) ?></td>
                            <td><?php
                                $status = strtolower($c['status'] ?? '');
                                if ($status === 'resolved' || $status === 'closed') { $badge_class = 'bg-success'; $label = 'Resolved'; }
                                else if ($status === 'approved') { $badge_class = 'bg-success'; $label = 'Approved'; }
                                else if ($status === 'rejected') { $badge_class = 'bg-danger'; $label = 'Rejected'; }
                                else if ($status === 'in_progress') { $badge_class = 'bg-warning'; $label = 'In Progress'; }
                                else { $badge_class = 'bg-danger'; $label = 'Reported'; }
                                ?><span class="badge <?php echo $badge_class ?>"><?php echo $label ?></span></td>
                            <td><?php echo htmlspecialchars($c['priority']) ?></td>
                            <?php if ($role_lc !== 'villager' && $role_lc !== 'village_head' && $role_lc !== 'penghulu' && $role_lc !== 'district_officer'): ?>
                            <td>
                                <?php if (!empty($c['last_action'])): ?>
                                    <?php echo htmlspecialchars(ucwords(str_replace('_',' ',$c['last_action']))) ?>
                                    <?php if (!empty($c['last_remarks'])): ?>
                                        <div class="small text-muted"><?php echo htmlspecialchars($c['last_remarks']) ?></div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    &ndash;
                                <?php endif; ?>
                            </td>
                            <?php endif; ?>
                            <?php if ($role_lc !== 'villager' && $role_lc !== 'district_officer'): ?>
                            <td>
                                <?php if ($role_lc === 'village_head'): ?>
                                    <?php if (!empty($c['penghulu_view']) && (int)$c['penghulu_view'] === 1): ?>
                                        <span class="badge bg-info">Forwarded</span>
                                    <?php else: ?>
                                        &ndash;
                                    <?php endif; ?>
                                <?php elseif ($role_lc === 'penghulu'): ?>
                                    <?php if (!empty($c['pejabatDaerah_view']) && (int)$c['pejabatDaerah_view'] === 1): ?>
                                        <span class="badge bg-info">Forwarded</span>
                                    <?php else: ?>
                                        &ndash;
                                    <?php endif; ?>
                                <?php else: ?>
                                    <?php if (!empty($c['forwarded_to_district']) && (int)$c['forwarded_to_district'] > 0): ?>
                                        <span class="badge bg-info">Forwarded</span>
                                    <?php else: ?>
                                        &ndash;
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                            <?php endif; ?>
                            <td><?php echo date('d M Y', strtotime($c['created_at'])) ?></td>
                            <td>
                                <a class="btn btn-sm btn-outline-primary" href="view_complaint.php?id=<?php echo (int)$c['id'] ?>">View</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
