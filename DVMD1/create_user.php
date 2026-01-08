<?php
require_once __DIR__ . '/includes/authorize.php';
require_role('admin');
require_once __DIR__ . '/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'village_head';
    $village_id = isset($_POST['village_id']) ? (int)$_POST['village_id'] : null;
    if ($name && $email && $password) {
      $available_roles = array_keys(get_roles());
      if (!in_array($role, $available_roles, true)) $role = 'villager';
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare('INSERT INTO users (name,email,password_hash,role,village_id) VALUES (?,?,?,?,?)');
        $stmt->bind_param('ssssi', $name, $email, $hash, $role, $village_id);
        $stmt->execute();
        $stmt->close();
        header('Location: manage_users.php');
        exit;
    }
}

// villages
$villages = [];
$r = $conn->query('SELECT id,name FROM villages ORDER BY name');
if ($r) while ($row = $r->fetch_assoc()) $villages[] = $row;

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<div class="container-fluid">
  <h3>Create User</h3>
  <form method="post" style="max-width:560px">
    <div class="mb-2"><label>Name</label><input name="name" class="form-control" required></div>
    <div class="mb-2"><label>Email</label><input name="email" type="email" class="form-control" required></div>
    <div class="mb-2"><label>Password</label><input name="password" type="password" class="form-control" required></div>
    <div class="mb-2"><label>Role</label>
      <select name="role" class="form-select">
        <?php foreach (get_roles() as $rk => $rv): ?>
          <option value="<?php echo $rk ?>" <?php echo ($rk==='villager')? 'selected' : '' ?>><?php echo htmlspecialchars($rv) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="mb-3"><label>Village</label>
      <select name="village_id" class="form-select">
        <option value="0">— None —</option>
        <?php foreach ($villages as $v): ?>
          <option value="<?php echo (int)$v['id'] ?>"><?php echo htmlspecialchars($v['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="d-grid"><button class="btn btn-primary">Create</button></div>
  </form>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
