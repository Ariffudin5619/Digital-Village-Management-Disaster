<?php
require_once __DIR__ . '/includes/authorize.php';
require_login();
require_once __DIR__ . '/db_connect.php';

$id = isset($_REQUEST['id']) ? (int)$_REQUEST['id'] : 0;
if (! $id) { header('Location: emergencies.php'); exit; }

$res = $conn->prepare('SELECT id, village_id, type FROM emergencies WHERE id = ? LIMIT 1');
$res->bind_param('i', $id);
$res->execute();
$r = $res->get_result();
if (! $r || $r->num_rows === 0) { header('Location: emergencies.php'); exit; }
$em = $r->fetch_assoc();
$res->close();

// Allow village_head for the same village, or penghulu if the emergency was forwarded to penghulu
$allowed = false;
if (has_role('village_head')) {
  $session_vid = isset($_SESSION['village_id']) ? (int)$_SESSION['village_id'] : 0;
  $em_vid = isset($em['village_id']) ? (int)$em['village_id'] : 0;
  if ($session_vid === $em_vid) $allowed = true;
}
if (!$allowed && has_role('penghulu')) {
  // allow penghulu to resolve if the emergency was forwarded to them OR the emergency is an SOS
  if (!empty($em['type']) && strtoupper(trim($em['type'])) === 'SOS') {
    $allowed = true;
  } else {
    $chk = $conn->prepare('SELECT 1 FROM emergency_actions WHERE emergency_id = ? AND (forwarded_to = "penghulu" OR action = "forward") LIMIT 1');
    $chk->bind_param('i', $id);
    $chk->execute();
    $cr = $chk->get_result();
    if ($cr && $cr->num_rows > 0) $allowed = true;
    $chk->close();
  }
}
if (!$allowed && has_role('district_officer')) {
  // allow district officer to resolve if the emergency was forwarded/escalated to district OR the emergency is an SOS
  if (!empty($em['type']) && strtoupper(trim($em['type'])) === 'SOS') {
    $allowed = true;
  } else {
    $chk = $conn->prepare('SELECT 1 FROM emergency_actions WHERE emergency_id = ? AND (forwarded_to = "district_officer" OR action = "escalate") LIMIT 1');
    $chk->bind_param('i', $id);
    $chk->execute();
    $cr = $chk->get_result();
    if ($cr && $cr->num_rows > 0) $allowed = true;
    $chk->close();
  }
}
if (! $allowed) {
  header('Location: view_emergency.php?id=' . $id);
  exit;
}

// Perform update
$newType = 'Resolve';
$u = $conn->prepare('UPDATE emergencies SET type = ? WHERE id = ?');
$u->bind_param('si', $newType, $id);
@ $u->execute();
if (isset($u)) $u->close();

// Record action
$performed_by = (int)($_SESSION['user_id'] ?? 0);
$ins = $conn->prepare('INSERT INTO emergency_actions (emergency_id, action, remarks, performed_by) VALUES (?, ?, ?, ?)');
$act = 'resolve';
$remarks = 'Resolved by village head via quick action';
$ins->bind_param('issi', $id, $act, $remarks, $performed_by);
@ $ins->execute();
if (isset($ins)) $ins->close();

header('Location: view_emergency.php?id=' . $id);
exit;

?>
