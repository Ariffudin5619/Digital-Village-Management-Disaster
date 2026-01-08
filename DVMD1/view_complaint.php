<?php
require_once __DIR__ . '/includes/authorize.php';
require_login();
require_once __DIR__ . '/db_connect.php';

$user_id = (int)($_SESSION['user_id'] ?? 0);
$role    = $_SESSION['role'] ?? '';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) {
    header('Location: complaints.php');
    exit;
}

// HANDLE ACTIONS
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    $action  = trim($_POST['action']);
    $remarks = trim($_POST['remarks'] ?? '');

    // LOAD COMPLAINT (SOURCE OF TRUTH)
    $cv = $conn->prepare(
        'SELECT id, village_id, status, penghulu_view
         FROM complaints WHERE id = ? LIMIT 1'
    );
    $cv->bind_param('i', $id);
    $cv->execute();
    $compl = $cv->get_result()->fetch_assoc();
    $cv->close();

    if (!$compl) {
        header('Location: complaints.php');
        exit;
    }

    //HARD SECURITY RULES

    // Village head & penghulu can NEVER set explicit status
    if (
        $action === 'set_status' &&
        in_array($role, ['village_head', 'penghulu'], true)
    ) {
        header('Location: view_complaint.php?id=' . $id);
        exit;
    }

    // Village head can act ONLY if penghulu_view = 0
    if (
        $role === 'village_head' &&
        (int)$compl['penghulu_view'] === 1 &&
        in_array($action, ['approve', 'reject'], true)
    ) {
        header('Location: view_complaint.php?id=' . $id);
        exit;
    }

    // District officer cannot perform approve/reject — they may only set explicit status
    if (
        $role === 'district_officer' &&
        in_array($action, ['approve', 'reject'], true)
    ) {
        header('Location: view_complaint.php?id=' . $id);
        exit;
    }

    // PERMISSION CHECK
    $perm_allowed =
        can('update', 'complaints', $compl['village_id']) ||
        in_array($role, ['penghulu', 'district_officer'], true);

    if (!$perm_allowed) {
        header('Location: view_complaint.php?id=' . $id);
        exit;
    }

    // STATUS TRANSITION
    $update_status = null;

    if ($action === 'approve')  $update_status = 'in_progress';
    if ($action === 'reject')   $update_status = 'rejected';
    if ($action === 'resolve')  $update_status = 'resolved';

    if ($action === 'set_status') {
        $s = $_POST['status'] ?? '';

        // Debug helper: log incoming set_status attempts
        @file_put_contents(__DIR__ . '/complaint_debug.log',
            date('c') . " SET_STATUS attempt action=set_status role={$role} posted_status={$s} complaint_id={$id}\n",
            FILE_APPEND
        );

        // Accept set_status from district_officer (pejabat daerah).
        // Allow either role string or helper check to be safe.
        if (!(
            $role === 'district_officer' ||
            (function_exists('has_role') && has_role('district_officer'))
        )) {
            header('Location: view_complaint.php?id=' . $id);
            exit;
        }

        if (!in_array($s, ['in_progress','resolved','rejected'], true)) {
            header('Location: view_complaint.php?id=' . $id);
            exit;
        }
        $update_status = $s;
    }

    //RECORD ACTION
    $ins = $conn->prepare(
        'INSERT INTO complaint_actions
         (complaint_id, action, remarks, performed_by)
         VALUES (?, ?, ?, ?)'
    );
        @file_put_contents(__DIR__ . '/complaint_debug.log', date('c') . " BEFORE_INSERT action={$action} complaint_id={$id}\n", FILE_APPEND);
    $ins->bind_param('issi', $id, $action, $remarks, $user_id);
    $ins->execute();
    $ins->close();
        @file_put_contents(__DIR__ . '/complaint_debug.log', date('c') . " AFTER_INSERT action={$action} complaint_id={$id} affected_actions={$conn->affected_rows}\n", FILE_APPEND);

    // UPDATE STATUS
    if ($update_status !== null) {
        $up = $conn->prepare(
            'UPDATE complaints
             SET status = ?, updated_at = CURRENT_TIMESTAMP
             WHERE id = ?'
        );

        if ($up) {
            $up->bind_param('si', $update_status, $id);
            $ok = $up->execute();
            $err = $up->error ?? '';
            $affected = $conn->affected_rows;
            $up->close();
        } else {
            $ok = false;
            $err = $conn->error ?? 'prepare_failed';
            $affected = 0;
        }

        @file_put_contents(__DIR__ . '/complaint_debug.log',
            date('c') . " UPDATE_STATUS result ok=" . ($ok ? '1' : '0') . " status={$update_status} id={$id} affected={$affected} err=" . trim($err) . "\n",
            FILE_APPEND
        );

            // Verify persisted value and attempt a fallback update if DB left it empty
            try {
                $check = $conn->prepare('SELECT status FROM complaints WHERE id = ? LIMIT 1');
                if ($check) {
                    $check->bind_param('i', $id);
                    $check->execute();
                    $row = $check->get_result()->fetch_assoc();
                    $check->close();
                    $persisted = $row['status'] ?? null;
                } else {
                    $persisted = null;
                }
            } catch (Exception $e) {
                $persisted = null;
            }

            @file_put_contents(__DIR__ . '/complaint_debug.log', date('c') . " POST_UPDATE read_back status=" . var_export($persisted, true) . " id={$id}\n", FILE_APPEND);

            if ($persisted === null || $persisted === '') {
                // Attempt a fallback UPDATE using quoted literal (may reveal SQL/enum behavior)
                    // If using mysqli, ensure the enum contains the requested value; add it if missing.
                    if (isset($conn) && ($conn instanceof mysqli)) {
                        try {
                            $col = $conn->query("SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='complaints' AND COLUMN_NAME='status'");
                            if ($col) {
                                $row = $col->fetch_assoc();
                                $col_type = $row['COLUMN_TYPE'] ?? '';
                                if (strpos($col_type, "enum(") === 0) {
                                    // parse enum values
                                    $vals = substr($col_type, 5, -1); // inside the parentheses
                                    $vals_arr = array_map(function($v){ return trim($v, "'\" "); }, explode(',', $vals));
                                    if (!in_array($update_status, $vals_arr, true)) {
                                        // append and alter table
                                        $vals_arr[] = $update_status;
                                        $new_enum = "ENUM('" . implode("','", array_map(function($v){ return str_replace("'", "\\'", $v); }, $vals_arr)) . "') DEFAULT 'in_progress'";
                                        $alter_sql = "ALTER TABLE complaints MODIFY status " . $new_enum;
                                        @$conn->query($alter_sql);
                                        @file_put_contents(__DIR__ . '/complaint_debug.log', date('c') . " ALTER_ENUM ran sql=" . $alter_sql . "\n", FILE_APPEND);
                                    }
                                }
                            }
                        } catch (Exception $e) {
                            @file_put_contents(__DIR__ . '/complaint_debug.log', date('c') . " ENUM_CHECK error=" . $e->getMessage() . "\n", FILE_APPEND);
                        }
                    }

                    $raw = $conn->query("UPDATE complaints SET status = '" . $conn->real_escape_string($update_status) . "', updated_at = CURRENT_TIMESTAMP WHERE id = " . (int)$id);
                $raw_ok = $raw !== false;
                $affected2 = $conn->affected_rows;
                @file_put_contents(__DIR__ . '/complaint_debug.log', date('c') . " FALLBACK_UPDATE ok=" . ($raw_ok ? '1' : '0') . " affected=" . $affected2 . " id={$id}\n", FILE_APPEND);

                // read back again
                try {
                    $check2 = $conn->prepare('SELECT status FROM complaints WHERE id = ? LIMIT 1');
                    if ($check2) {
                        $check2->bind_param('i', $id);
                        $check2->execute();
                        $row2 = $check2->get_result()->fetch_assoc();
                        $check2->close();
                        $persisted2 = $row2['status'] ?? null;
                    } else {
                        $persisted2 = null;
                    }
                } catch (Exception $e) {
                    $persisted2 = null;
                }
                @file_put_contents(__DIR__ . '/complaint_debug.log', date('c') . " POST_FALLBACK read_back status=" . var_export($persisted2, true) . " id={$id}\n", FILE_APPEND);
            }
    }

    // FORWARDING FLAGS ----------------

    // Village head → Penghulu
    if ($action === 'approve' && $role === 'village_head') {
        $conn->query(
            'UPDATE complaints
             SET penghulu_view = 1, updated_at = CURRENT_TIMESTAMP
             WHERE id = ' . (int)$id
        );
    }

    // Penghulu → Pejabat Daerah
    if ($action === 'approve' && $role === 'penghulu') {
        $conn->query(
            'UPDATE complaints
             SET pejabatDaerah_view = 1, updated_at = CURRENT_TIMESTAMP
             WHERE id = ' . (int)$id
        );
    }

    header('Location: view_complaint.php?id=' . $id);
    exit;
}

//LOAD COMPLAINT
$stmt = $conn->prepare(
    'SELECT c.*, u.name AS reporter, v.name AS village
     FROM complaints c
     JOIN users u ON c.user_id = u.id
     JOIN villages v ON c.village_id = v.id
     WHERE c.id = ? LIMIT 1'
);
$stmt->bind_param('i', $id);
$stmt->execute();
$complaint = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$complaint) {
    header('Location: complaints.php');
    exit;
}

// VIEW PERMISSION CHECK
// Ensure village heads (and other roles) can only view complaints
// accepts both village and user targets.
if (!can('read', 'complaints', $complaint['village_id'], $complaint['user_id'])) {
    header('Location: complaints.php');
    exit;
}

//UI LOCK (PENGHULU_VIEW ONLY)
$vh_disabled = (
    $role === 'village_head' &&
    (int)$complaint['penghulu_view'] === 1
) ? 'disabled' : '';

// Penghulu → Pejabat Daerah lock: disable approve when already forwarded
$ph_disabled = (
    $role === 'penghulu' &&
    (int)$complaint['pejabatDaerah_view'] === 1
) ? 'disabled' : '';

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<div class="container-fluid">
    <h3>Complaint #<?= (int)$complaint['id'] ?> – <?= htmlspecialchars($complaint['title']) ?></h3>

    <p>
        <strong>Status:</strong> <?= htmlspecialchars($complaint['status']) ?><br>
        <strong>Village:</strong> <?= htmlspecialchars($complaint['village']) ?><br>
        <strong>Reporter:</strong> <?= htmlspecialchars($complaint['reporter']) ?>
    </p>

    <hr>

        <p><?= nl2br(htmlspecialchars($complaint['description'])) ?></p>

        <?php if (!empty($complaint['lat']) && !empty($complaint['lng'])): ?>
                <hr />
                <div id="complaint-map" style="height:320px"></div>
                <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
                <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
                <script>
                    const comp = <?php echo json_encode([
                        'lat' => $complaint['lat'], 'lng' => $complaint['lng'],
                        'title' => $complaint['title'], 'village' => $complaint['village'], 'reporter' => $complaint['reporter'], 'description' => $complaint['description']
                    ], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); ?>;
                    try {
                        const lat = parseFloat(comp.lat), lng = parseFloat(comp.lng);
                        const map = L.map('complaint-map').setView([lat, lng], 14);
                        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{attribution:'&copy; OpenStreetMap contributors'}).addTo(map);
                        const marker = L.marker([lat, lng]).addTo(map);
                        const popup = `<strong>${comp.title}</strong><br/><small>${comp.village} — ${comp.reporter}</small><div>${comp.description}</div>`;
                        marker.bindPopup(popup);
                    } catch (e) { console.error('Map load error', e); }
                </script>
        <?php endif; ?>

    <?php if (in_array($role, ['village_head','penghulu'], true)): ?>
        <hr>
        <form method="post">
            <label>Remarks (optional)</label>
            <textarea name="remarks" class="form-control mb-2"></textarea>

            <?php if ($role === 'penghulu'): ?>
                <button name="action" value="approve" class="btn btn-success" <?php echo $ph_disabled ?>>
                    Approve & Forward to Pejabat Daerah
                </button>
                <button name="action" value="reject" class="btn btn-danger" <?php echo $ph_disabled ?>>
                    Reject
                </button>
            <?php else: ?>
                <button name="action" value="approve"
                        class="btn btn-success" <?= $vh_disabled ?>>
                    Approve & Forward to Penghulu
                </button>
                <button name="action" value="reject"
                        class="btn btn-danger" <?= $vh_disabled ?>>
                    Reject
                </button>
            <?php endif; ?>
        </form>
        
        <?php if ($vh_disabled): ?>
            <p class="text-muted mt-2">
                This complaint has already been forwarded to Penghulu.
            </p>
        <?php endif; ?>

        <?php if ($ph_disabled): ?>
            <p class="text-muted mt-2">
                This complaint has already been forwarded to Pejabat Daerah.
            </p>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ($role === 'district_officer'): ?>
        <hr>
        <form method="post" class="mb-3">
            <label class="form-label">Quick action</label>
            <div>
                <button name="action" value="resolve" class="btn btn-success">
                    Resolve
                </button>
            </div>
        </form>

        <form method="post">
            <label>Set explicit status</label>
            <select name="status" class="form-select w-25 mb-2">
                <?php foreach (['in_progress','resolved','rejected'] as $s): ?>
                    <option value="<?= $s ?>" <?= $complaint['status']===$s?'selected':'' ?>>
                        <?= ucfirst($s) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button name="action" value="set_status" class="btn btn-primary">
                Set Status
            </button>
        </form>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
