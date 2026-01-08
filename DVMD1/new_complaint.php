<?php
require_once __DIR__ . '/includes/authorize.php';
require_login();
require_once __DIR__ . '/db_connect.php';

$user_id = (int)($_SESSION['user_id'] ?? 0);

$role = $_SESSION['role'] ?? '';
// Prevent village head, penghulu and district officer from creating complaints
if (in_array($role, ['village_head','penghulu','district_officer'], true) || is_admin()) {
  header('Location: dashboard.php');
  exit;
}

  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // disallow admins and local authorities from submitting
  if (is_admin() || in_array($role, ['village_head','penghulu','district_officer'], true)) {
    die('You are not allowed to submit complaints.');
  }
    $village_id = (int)($_POST['village_id'] ?? 0);
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $priority = $_POST['priority'] ?? 'medium';
    $lat = isset($_POST['lat']) ? $_POST['lat'] : null;
    $lng = isset($_POST['lng']) ? $_POST['lng'] : null;
    if ($village_id && $title) {
      // set view flags so appropriate roles can see the complaint
      $villager_view = 1;
      $ketuaKampung_view = 0;
      $penghulu_view = 0;
      $pejabatDaerah_view = 0;

      $stmt = $conn->prepare('INSERT INTO complaints (user_id,village_id,title,description,priority,villager_view,ketuaKampung_view,penghulu_view,pejabatDaerah_view,lat,lng) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
      $stmt->bind_param('iisssiiiidd', $user_id, $village_id, $title, $description, $priority, $villager_view, $ketuaKampung_view, $penghulu_view, $pejabatDaerah_view, $lat, $lng);
        $ok = $stmt->execute();
        if (! $ok) {
          error_log('Failed to insert complaints: ' . ($stmt->error ?? $conn->error ?? 'unknown'));
          $stmt->close();
          header('Location: new_complaint.php');
          exit;
        }
        $complaint_id = $stmt->insert_id;
        $stmt->close();

        header('Location: complaints.php');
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
  <h3>Report Complaint</h3>
  <form method="post" style="max-width:720px">
    <div class="mb-2"><label>Village</label>
      <select name="village_id" class="form-select" required>
        <option value="">— Select —</option>
        <?php foreach ($villages as $v): ?><option value="<?php echo (int)$v['id'] ?>"><?php echo htmlspecialchars($v['name']) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="mb-2"><label>Title</label><input name="title" class="form-control" required></div>
    <div class="mb-2"><label>Description</label><textarea name="description" class="form-control" rows="4"></textarea></div>
    <div class="mb-2"><label>Priority</label>
      <select name="priority" class="form-select"><option>low</option><option selected>medium</option><option>high</option></select>
    </div>
    <div class="mb-3">
      <label>Location (click map to choose)</label>
      <div id="complaintMap" style="height:320px;background:#eee"></div>
      <input type="hidden" name="lat" id="lat">
      <input type="hidden" name="lng" id="lng">
      <small class="form-text text-muted">Optional: choose exact location for the complaint.</small>
    </div>
    <div class="d-grid"><button class="btn btn-primary">Submit Complaint</button></div>
  </form>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
  (function(){
    var map = L.map('complaintMap').setView([3.0,101.7], 12);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{attribution:'&copy; OpenStreetMap contributors'}).addTo(map);
    var marker;
    function setMarker(lat,lng){
      if (marker) map.removeLayer(marker);
      marker = L.marker([lat,lng]).addTo(map);
      document.getElementById('lat').value = lat;
      document.getElementById('lng').value = lng;
    }
    map.on('click', function(e){ setMarker(e.latlng.lat, e.latlng.lng); });
    // try geolocation
    if (navigator.geolocation){ navigator.geolocation.getCurrentPosition(function(p){ map.setView([p.coords.latitude,p.coords.longitude],14); setMarker(p.coords.latitude,p.coords.longitude); }); }
  })();
</script>
