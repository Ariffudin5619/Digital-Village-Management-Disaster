<?php
// Public registration for normal villagers (role limited to 'officer')
require_once __DIR__ . '/db_connect.php';
session_start();

// redirect if logged in
if (isset($_SESSION['user_id'])) {
  header('Location: dashboard.php');
  exit;
}

 $errors = [];
 if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name = trim($_POST['name'] ?? '');
  $email = trim($_POST['email'] ?? '');
  $password = $_POST['password'] ?? '';
  $village_id = isset($_POST['village_id']) ? (int)$_POST['village_id'] : 0;

  // Required fields
  if ($name === '' || $email === '' || $password === '') {
    $errors[] = 'Name, email and password are required.';
  }

  // Basic validations
  if (count($errors) === 0) {
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
      $errors[] = 'Please enter a valid email address.';
    }
    if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
      $errors[] = 'Password must be at least 8 characters and include letters and numbers.';
    }
  }

  // Check for existing email
  if (count($errors) === 0) {
    $stmt = $conn->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
      $errors[] = 'Email already registered.';
    }
    $stmt->close();
  }

  // Insert user
  if (count($errors) === 0) {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $role = 'villager';
    $ins = $conn->prepare('INSERT INTO users (name,email,password_hash,role,village_id) VALUES (?,?,?,?,?)');
    $ins->bind_param('ssssi', $name, $email, $hash, $role, $village_id);
    if ($ins->execute()) {
      $ins->close();
      $user_id = (int)$conn->insert_id;
      $_SESSION['user_id'] = $user_id;
      $_SESSION['email'] = $email;
      $_SESSION['role'] = $role;
      $_SESSION['name'] = $name;
      $_SESSION['village_id'] = $village_id;
      header('Location: dashboard.php');
      exit;
    } else {
      $errors[] = 'Failed to create account.';
    }
  }
 }

// fetch villages for select
$villages = [];
if ($conn) {
  $r = $conn->query('SELECT id,name FROM villages ORDER BY name');
  if ($r) while ($row = $r->fetch_assoc()) $villages[] = $row;
}

?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Register - DVMD</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/css/dvmd.css" rel="stylesheet">
</head>

<body>
  <div class="d-flex align-items-center justify-content-center" style="height:100vh;background:#f5f7fb">
    <div class="card p-4" style="width:480px">
      <h4 class="mb-3">Register (Villager)</h4>
      <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
          <ul>
            <?php foreach ($errors as $e) echo '<li>' . htmlspecialchars($e) . '</li>'; ?>
          </ul>
        </div>
      <?php endif; ?>
      <form method="post">
        <div class="mb-2"><label class="form-label">Name</label><input name="name" class="form-control" value="<?php echo htmlspecialchars($_POST['name'] ?? '') ?>" required></div>
        <div class="mb-2"><label class="form-label">Email</label><input name="email" type="email" class="form-control" value="<?php echo htmlspecialchars($_POST['email'] ?? '') ?>" required></div>
        <div class="mb-2"><label class="form-label">Password</label><input name="password" type="password" class="form-control" required></div>
        <div class="mb-2"><label class="form-label">Village</label>
          <select name="village_id" class="form-select">
            <option value="0">— None —</option>
            <?php foreach ($villages as $v): ?>
              <option value="<?php echo (int)$v['id'] ?>" <?php echo ((int)($_POST['village_id'] ?? 0) === (int)$v['id']) ? 'selected' : '' ?>><?php echo htmlspecialchars($v['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="d-flex gap-2">
          <button class="btn btn-primary">Register</button>
          <a class="btn btn-secondary" href="login.php">Back to Login</a>
        </div>
      </form>
    </div>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>