<?php
require_once __DIR__ . '/db_connect.php';
require_once __DIR__ . '/includes/authorize.php';
require_login();

header('Content-Type: application/json; charset=utf-8');

$user_id = $_SESSION['role'] ?? 0;
$out = [];

if (is_admin()) {
    // Admins can see all emergencies
    $r = $conn->query("SELECT id,type,description,lat,lng,created_at,'emergency' as kind FROM emergencies ORDER BY created_at DESC LIMIT 1000");
} else {
    // Villagers can only see their own emergencies
    $stmt = $conn->prepare("SELECT id,type,description,lat,lng,created_at,'emergency' as kind FROM emergencies WHERE reporter_id = ? ORDER BY created_at DESC LIMIT 1000");
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $r = $stmt->get_result();
}

if ($r) while ($row = $r->fetch_assoc()) $out[] = $row;
echo json_encode($out);
