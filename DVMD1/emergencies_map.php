<?php
require_once __DIR__ . '/includes/authorize.php';
// allow district officers and village heads and higher to view incidents map
require_role(array('admin','penghulu','village_head','district_officer'));
require_once __DIR__ . '/db_connect.php';

// fetch emergencies and complaints with coords
$rows = [];
$res = $conn->query('SELECT e.id,e.type,e.description,e.lat,e.lng,e.created_at,v.name AS village,u.name AS reporter, "emergency" as kind FROM emergencies e LEFT JOIN villages v ON e.village_id=v.id LEFT JOIN users u ON e.reporter_id=u.id');
if ($res) while ($r = $res->fetch_assoc()) $rows[] = $r;
$res = $conn->query('SELECT c.id,c.title as type,c.description,c.status,c.lat,c.lng,c.created_at,v.name AS village,u.name AS reporter, "complaint" as kind FROM complaints c LEFT JOIN villages v ON c.village_id=v.id LEFT JOIN users u ON c.user_id=u.id');
if ($res) while ($r = $res->fetch_assoc()) $rows[] = $r;

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>
<main class="col-md-10 p-4">
  <h3>Incidents Map</h3>
  <div id="map" style="height:80vh"></div>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://unpkg.com/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js"></script>
<script>
  const incidents = <?php echo json_encode($rows, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); ?>;
  const map = L.map('map').setView([3.0,101.7], 10);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{attribution:'&copy; OpenStreetMap contributors'}).addTo(map);
  const markers = L.markerClusterGroup();
  incidents.forEach(i => {
    if (!i.lat || !i.lng) return;
    const lat = parseFloat(i.lat), lng = parseFloat(i.lng);
    const st = (i.status||'').toLowerCase();
    const pri = (i.priority||'').toLowerCase();
    let badgeClass='bg-danger', badgeLabel='Reported';
    if (st === 'resolved') { badgeClass='bg-success'; badgeLabel='Resolved'; }
    else if ((i.type||'').toUpperCase()==='SOS') { badgeClass='bg-danger'; badgeLabel='SOS'; }
    else if (st === 'in_progress') { badgeClass='bg-warning'; badgeLabel='In Progress'; }
    const popup = `<strong>${i.kind.toUpperCase()}</strong> <span class="badge ${badgeClass}">${badgeLabel}</span><br/><small>${i.village||''} — ${i.reporter||''}</small><div>${i.description||''}</div>`;
    const m = L.marker([lat,lng]);
    m.bindPopup(popup);
    markers.addLayer(m);
  });
  map.addLayer(markers);
</script>
