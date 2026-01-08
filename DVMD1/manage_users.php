<?php
require_once __DIR__ . '/includes/authorize.php';
require_role('admin');
require_once __DIR__ . '/db_connect.php';

// handle updates (only village assignment allowed now)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_user') {
  $user_id = (int)($_POST['user_id'] ?? 0);
  $village_id = isset($_POST['village_id']) ? (int)$_POST['village_id'] : 0;
  if ($user_id) {
    if ($village_id === 0) {
      $stmt = $conn->prepare('UPDATE users SET village_id = NULL WHERE id = ?');
      $stmt->bind_param('i', $user_id);
    } else {
      $stmt = $conn->prepare('UPDATE users SET village_id = ? WHERE id = ?');
      $stmt->bind_param('ii', $village_id, $user_id);
    }
    $stmt->execute();
    $stmt->close();
  }
  header('Location: manage_users.php?updated=1');
  exit;
}

// fetch users
$users = [];
$res = $conn->query('SELECT u.id,u.name,u.email,u.role,u.village_id,v.name as village FROM users u LEFT JOIN villages v ON u.village_id = v.id ORDER BY u.id ASC');
if ($res) {
    while ($r = $res->fetch_assoc()) $users[] = $r;
}

// fetch villages for select
$villages = [];
$r = $conn->query('SELECT id,name FROM villages ORDER BY name');
if ($r) { while ($row = $r->fetch_assoc()) $villages[] = $row; }

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<div class="container-fluid">
  <div class="d-flex justify-content-between align-items-center mb-2">
    <h3>Manage Users</h3>
    <div>
      <a class="btn btn-sm btn-success" href="create_user.php">Create User</a>
    </div>
  </div>
  <?php if (isset($_GET['updated'])): ?>
    <div class="alert alert-success">User updated.</div>
  <?php endif; ?>

  <div class="table-responsive">
    <table class="table table-striped table-bordered">
      <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Village</th><th>Action</th></tr></thead>
      <tbody>
        <?php foreach ($users as $u): ?>
        <tr>
          <td><?php echo (int)$u['id'] ?></td>
          <td><?php echo htmlspecialchars($u['name']) ?></td>
          <td><?php echo htmlspecialchars($u['email']) ?></td>
          <td>
              <form method="post" class="d-flex gap-2 align-items-center">
                <input type="hidden" name="action" value="update_user">
                <input type="hidden" name="user_id" value="<?php echo (int)$u['id'] ?>">
                <select name="village_id" class="form-select form-select-sm">
                  <option value="0">— None —</option>
                  <?php foreach ($villages as $v): ?>
                    <option value="<?php echo (int)$v['id'] ?>" <?php echo ((int)$u['village_id']===(int)$v['id'])?'selected':''?>><?php echo htmlspecialchars($v['name']) ?></option>
                  <?php endforeach; ?>
                </select>
          </td>
          <td>
                <button class="btn btn-sm btn-primary" type="submit">Save</button>
              </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
