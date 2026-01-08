<?php
// Quick SOS endpoint for logged-in villagers to create high-priority emergency
require_once __DIR__ . '/includes/authorize.php';
require_login();
require_once __DIR__ . '/db_connect.php';

// only non-admins can SOS
if (is_admin()) {
    http_response_code(403);
    echo 'Admins cannot send SOS.';
    exit;
}

$user_id = (int)($_SESSION['user_id'] ?? 0);
$village_id = (int)($_SESSION['village_id'] ?? 0);

if (! $user_id) { http_response_code(401); echo 'Not logged in'; exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // allow optional description and coords
    $type = 'SOS';
    $description = trim($_POST['description'] ?? 'SOS: rapid assistance requested');
    $lat_raw = $_POST['lat'] ?? null;
    $lng_raw = $_POST['lng'] ?? null;

    // validate coords
    $has_coords = false;
    $lat = null; $lng = null;
    if ($lat_raw !== null && $lng_raw !== null && $lat_raw !== '' && $lng_raw !== '') {
        if (is_numeric($lat_raw) && is_numeric($lng_raw)) {
            $lat = floatval($lat_raw);
            $lng = floatval($lng_raw);
            $has_coords = true;
        }
    }

    if ($has_coords) {
        $stmt = $conn->prepare('INSERT INTO emergencies (reporter_id,village_id,type,description,lat,lng) VALUES (?,?,?,?,?,?)');
        $stmt->bind_param('iissdd', $user_id, $village_id, $type, $description, $lat, $lng);
    } else {
        $stmt = $conn->prepare('INSERT INTO emergencies (reporter_id,village_id,type,description) VALUES (?,?,?,?)');
        $stmt->bind_param('iiss', $user_id, $village_id, $type, $description);
    }
    $stmt->execute();
    $stmt->close();
    echo 'SOS sent';
    exit;
}

// fallback for non-POST requests
echo 'Send SOS via POST';

?>
