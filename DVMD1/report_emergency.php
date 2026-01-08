<?php
require_once __DIR__ . '/includes/authorize.php';
require_login();
require_once __DIR__ . '/db_connect.php';

$user_id = (int)($_SESSION['user_id'] ?? 0);

// Villagers should not be able to report emergencies via this page
if (has_role('villager')) {
  header('Location: dashboard.php');
  exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // prevent admins from reporting emergencies
  if (is_admin()) {
    die('Admins are not allowed to report emergencies.');
  }
    $village_id = (int)($_POST['village_id'] ?? 0);
    $type_raw = trim($_POST['type'] ?? '');
    $type_up = strtoupper($type_raw);
    if ($type_up === 'SOS') {
      $type = 'SOS';
    } elseif (strtolower($type_raw) === 'resolve' || $type_up === 'RESOLVE') {
      $type = 'Resolve';
    } else {
      die('Invalid emergency type. Allowed values: SOS, Resolve');
    }
    $description = $_POST['description'] ?? '';
    $lat = isset($_POST['lat']) && $_POST['lat'] !== '' ? floatval($_POST['lat']) : null;
    $lng = isset($_POST['lng']) && $_POST['lng'] !== '' ? floatval($_POST['lng']) : null;
    if ($village_id && $type) {
      $stmt = $conn->prepare('INSERT INTO emergencies (reporter_id,village_id,type,lat,lng,description) VALUES (?,?,?,?,?,?)');
      $stmt->bind_param('iisdds', $user_id, $village_id, $type, $lat, $lng, $description);
      $stmt->execute();
      $stmt->close();
      header('Location: emergencies.php');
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
  <h3>Report Emergency</h3>
  <form method="post" style="max-width:720px">
    <div class="mb-2"><label>Village</label>
      <select name="village_id" class="form-select" required>
        <option value="">— Select —</option>
        <?php foreach ($villages as $v): ?><option value="<?php echo (int)$v['id'] ?>"><?php echo htmlspecialchars($v['name']) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="mb-2"><label>Type</label><input name="type" class="form-control" required></div>
    <div class="mb-3">
      <label>Location (click map to choose)</label>
      <div id="emergencyMap" style="height:320px;background:#eee"></div>
      <input type="hidden" name="lat" id="lat">
      <input type="hidden" name="lng" id="lng">
      <small class="form-text text-muted">Optional: choose exact location for the emergency.</small>
    </div>
    <div class="mb-2"><label>Description</label><textarea name="description" class="form-control" rows="4"></textarea></div>
    <div class="d-grid"><button class="btn btn-primary">Report Emergency</button></div>
  </form>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
  (function(){
    var map = L.map('emergencyMap').setView([3.0,101.7], 12);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{attribution:'&copy; OpenStreetMap contributors'}).addTo(map);
    var marker;
    function setMarker(lat,lng){
      if (marker) map.removeLayer(marker);
      marker = L.marker([lat,lng]).addTo(map);
      document.getElementById('lat').value = lat;
      document.getElementById('lng').value = lng;
    }
    map.on('click', function(e){ setMarker(e.latlng.lat, e.latlng.lng); });
    if (navigator.geolocation){ navigator.geolocation.getCurrentPosition(function(p){ map.setView([p.coords.latitude,p.coords.longitude],14); setMarker(p.coords.latitude,p.coords.longitude); }); }
  })();
</script>
