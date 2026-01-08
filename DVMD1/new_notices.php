<?php
require_once __DIR__ . '/includes/authorize.php';
require_role(['admin', 'village_head', 'penghulu', 'district_officer']);
require_once __DIR__ . '/db_connect.php';

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // REMOVE OR COMMENT OUT THE DEBUG LINES:
    // echo '<pre>';
    // print_r($_POST); // Check if form data is being received
    // echo '</pre>';
    // exit;

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $type = $_POST['type'] ?? 'notice';
    $village_id = !empty($_POST['village_id']) ? (int)$_POST['village_id'] : null;
    $created_by = $_SESSION['user_id'];

    if ($title === '' || $description === '') {
        $errors[] = 'Title and description are required.';
    }

    if (empty($errors)) {
        $stmt = $conn->prepare('INSERT INTO notices (title, description, type, created_by, village_id) VALUES (?, ?, ?, ?, ?)');
        $stmt->bind_param('sssii', $title, $description, $type, $created_by, $village_id);
        if ($stmt->execute()) {
            header('Location: notices.php'); // Use relative path
            exit;
        } else {
            $errors[] = 'Failed to create notice: ' . $conn->error;
        }
    }
}

// Fetch villages for dropdown
$villages = [];
$res = $conn->query('SELECT id, name FROM villages ORDER BY name');
if ($res) while ($row = $res->fetch_assoc()) $villages[] = $row;

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<div class="container-fluid">
    <h3>Create Notice</h3>
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul>
                <?php foreach ($errors as $e) echo '<li>' . htmlspecialchars($e) . '</li>'; ?>
            </ul>
        </div>
    <?php endif; ?>
    <form method="post">
        <div class="mb-2"><label>Title</label><input name="title" class="form-control" required></div>
        <div class="mb-2"><label>Description</label><textarea name="description" class="form-control" rows="4" required></textarea></div>
        <div class="mb-2"><label>Type</label>
            <select name="type" class="form-select">
                <option value="notice">Notice</option>
                <option value="event">Event</option>
                <option value="alert">Alert</option>
                <option value="announcement">Announcement</option>
            </select>
        </div>
        <div class="mb-2"><label>Village</label>
            <select name="village_id" class="form-select">
                <option value="">All Villages</option>
                <?php foreach ($villages as $v): ?>
                    <option value="<?php echo (int)$v['id'] ?>"><?php echo htmlspecialchars($v['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="d-grid"><button class="btn btn-primary">Create Notice</button></div>
    </form>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>