<?php
require_once __DIR__ . '/includes/authorize.php';
require_login();
require_once __DIR__ . '/db_connect.php';

$user_id = (int)($_SESSION['user_id'] ?? 0);

// Villagers are not allowed to use messaging
if (has_role('villager')) {
  header('Location: dashboard.php');
  exit;
}

// handle delete action (delete for both parties)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete' && isset($_POST['message_id'])) {
  $mid = (int)$_POST['message_id'];
  // ensure current user is part of the message
  $chk = $conn->prepare('SELECT id FROM messages WHERE id = ? AND (from_user = ? OR to_user = ?) LIMIT 1');
  $chk->bind_param('iii', $mid, $user_id, $user_id);
  $chk->execute();
  $r = $chk->get_result();
  if ($r && $r->num_rows) {
    $del = $conn->prepare('DELETE FROM messages WHERE id = ?');
    $del->bind_param('i', $mid);
    $del->execute();
    $del->close();
  }
  header('Location: messages.php?deleted=1');
  exit;
}

// send message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['to_user']) && !(isset($_POST['action']) && $_POST['action']==='delete')) {
  $to_user = (int)($_POST['to_user'] ?? 0);
  $subject = $_POST['subject'] ?? '';
  $body = $_POST['body'] ?? '';
  if ($to_user && $subject) {
    $stmt = $conn->prepare('INSERT INTO messages (`from_user`,`to_user`,subject,body,read_flag) VALUES (?,?,?,?,0)');
    $stmt->bind_param('iiss', $user_id, $to_user, $subject, $body);
    $stmt->execute();
    $stmt->close();
    header('Location: messages.php?sent=1');
    exit;
  }
}

// list received messages for user
$inbox_q = $conn->prepare('SELECT m.*, u.name as sender FROM messages m LEFT JOIN users u ON m.from_user=u.id WHERE m.to_user = ? ORDER BY m.created_at DESC');
$inbox_q->bind_param('i', $user_id);
$inbox_q->execute();
$inbox = $inbox_q->get_result();

// list sent messages for user
$sent_q = $conn->prepare('SELECT m.*, u.name as recipient FROM messages m LEFT JOIN users u ON m.to_user=u.id WHERE m.from_user = ? ORDER BY m.created_at DESC');
$sent_q->bind_param('i', $user_id);
$sent_q->execute();
$sent = $sent_q->get_result();

// users for sending (exclude villagers)
$users = $conn->query("SELECT id,name,email FROM users WHERE role <> 'villager' ORDER BY name");

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<?php
// view single message
if (isset($_GET['view'])) {
  $mid = (int)$_GET['view'];
  $stmt = $conn->prepare('SELECT m.*, s.name as sender_name, r.name as recipient_name FROM messages m LEFT JOIN users s ON m.from_user=s.id LEFT JOIN users r ON m.to_user=r.id WHERE m.id = ? LIMIT 1');
  $stmt->bind_param('i', $mid);
  $stmt->execute();
  $res = $stmt->get_result();
  if (! $res || $res->num_rows === 0) { echo '<div class="container-fluid"><div class="alert alert-danger">Message not found.</div></div>'; include __DIR__ . '/includes/footer.php'; exit; }
  $msg = $res->fetch_assoc();
  $stmt->close();
  // permission
  if ($msg['from_user'] != $user_id && $msg['to_user'] != $user_id) { echo '<div class="container-fluid"><div class="alert alert-danger">Permission denied.</div></div>'; include __DIR__ . '/includes/footer.php'; exit; }

  ?>
  <div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h3>Message</h3>
      <div>
        <a class="btn btn-sm btn-secondary" href="messages.php">Back</a>
        <form method="post" style="display:inline" onsubmit="return confirm('Delete this message for both users?');">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="message_id" value="<?php echo (int)$msg['id'] ?>">
          <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
        </form>
      </div>
    </div>

    <div class="card mb-3">
      <div class="card-body">
        <h5 class="card-title"><?php echo htmlspecialchars($msg['subject']) ?></h5>
        <h6 class="card-subtitle mb-2 text-muted">From: <?php echo htmlspecialchars($msg['sender_name'] ?? 'system') ?> — To: <?php echo htmlspecialchars($msg['recipient_name'] ?? '') ?> — <?php echo htmlspecialchars($msg['created_at']) ?></h6>
        <p class="card-text mt-3"><?php echo nl2br(htmlspecialchars($msg['body'])) ?></p>
      </div>
    </div>
  </div>

  <?php include __DIR__ . '/includes/footer.php';
  exit;
}
?>


<div class="container-fluid">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h3>Messages</h3>
    <a class="btn btn-sm btn-primary" href="#compose" data-bs-toggle="modal">Compose</a>
  </div>

  <?php if (isset($_GET['sent'])): ?><div class="alert alert-success">Message sent.</div><?php endif; ?>
  <?php if (isset($_GET['deleted'])): ?><div class="alert alert-success">Message deleted.</div><?php endif; ?>

  <ul class="nav nav-tabs mb-3" role="tablist">
    <li class="nav-item" role="presentation"><button class="nav-link active" id="inbox-tab" data-bs-toggle="tab" data-bs-target="#inbox" type="button" role="tab">Inbox</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" id="sent-tab" data-bs-toggle="tab" data-bs-target="#sent" type="button" role="tab">Sent</button></li>
  </ul>

  <div class="tab-content">
    <div class="tab-pane fade show active" id="inbox" role="tabpanel">
      <div class="list-group">
        <?php while ($m = $inbox->fetch_assoc()): ?>
          <div class="list-group-item">
            <div class="d-flex justify-content-between align-items-start">
              <div>
                <strong><?php echo htmlspecialchars($m['subject']) ?></strong>
                <div class="text-muted">From: <?php echo htmlspecialchars($m['sender'] ?? 'system') ?> — <?php echo htmlspecialchars($m['created_at']) ?></div>
              </div>
              <div>
                <a class="btn btn-sm btn-outline-primary" href="messages.php?view=<?php echo (int)$m['id'] ?>">View</a>
                <form method="post" style="display:inline" onsubmit="return confirm('Delete this message for both users?');">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="message_id" value="<?php echo (int)$m['id'] ?>">
                  <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                </form>
              </div>
            </div>
            <div class="mt-2"><?php echo nl2br(htmlspecialchars($m['body'])) ?></div>
          </div>
        <?php endwhile; ?>
      </div>
    </div>

    <div class="tab-pane fade" id="sent" role="tabpanel">
      <div class="list-group">
        <?php while ($s = $sent->fetch_assoc()): ?>
          <div class="list-group-item">
            <div class="d-flex justify-content-between align-items-start">
              <div>
                <strong><?php echo htmlspecialchars($s['subject']) ?></strong>
                <div class="text-muted">To: <?php echo htmlspecialchars($s['recipient'] ?? 'unknown') ?> — <?php echo htmlspecialchars($s['created_at']) ?></div>
              </div>
              <div>
                <a class="btn btn-sm btn-outline-primary" href="messages.php?view=<?php echo (int)$s['id'] ?>">View</a>
                <form method="post" style="display:inline" onsubmit="return confirm('Delete this message for both users?');">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="message_id" value="<?php echo (int)$s['id'] ?>">
                  <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                </form>
              </div>
            </div>
            <div class="mt-2"><?php echo nl2br(htmlspecialchars($s['body'])) ?></div>
          </div>
        <?php endwhile; ?>
      </div>
    </div>
  </div>

  <!-- Compose modal -->
  <div class="modal fade" id="compose" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content">
        <form method="post">
        <div class="modal-header"><h5 class="modal-title">Compose Message</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <div class="mb-2"><label>To</label>
            <select name="to_user" class="form-select" required>
              <option value="">— Select —</option>
              <?php while ($u = $users->fetch_assoc()): ?><option value="<?php echo (int)$u['id'] ?>"><?php echo htmlspecialchars($u['name']) ?> (<?php echo htmlspecialchars($u['email']) ?>)</option><?php endwhile; ?>
            </select>
          </div>
          <div class="mb-2"><label>Subject</label><input name="subject" class="form-control" required></div>
          <div class="mb-2"><label>Body</label><textarea name="body" class="form-control" rows="4"></textarea></div>
        </div>
        <div class="modal-footer"><button class="btn btn-primary">Send</button></div>
        </form>
      </div>
    </div>
  </div>

</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
