<?php
require_once __DIR__ . '/includes/authorize.php';
require_login();
require_once __DIR__ . '/db_connect.php';

if (!has_role('KPLB_HQ')) {
  http_response_code(403);
  echo 'Access denied.'; exit;
}

// Set of emergencies that were received by district officers
$cond = "(e.id IN (SELECT emergency_id FROM emergency_actions WHERE forwarded_to = 'district_officer' OR action = 'escalate'))";


// Complaints by village (top 20)
$complaintsByVillage = [];
$q4 = "SELECT v.name AS village, COUNT(*) AS cnt FROM complaints c JOIN villages v ON c.village_id = v.id GROUP BY c.village_id ORDER BY cnt DESC LIMIT 20";
$r4 = $conn->query($q4);
if ($r4) while ($row = $r4->fetch_assoc()) $complaintsByVillage[] = $row;

// Complaints trend last 30 days
$complaintTrend = [];
$q5 = "SELECT DATE(created_at) AS day, COUNT(*) AS cnt FROM complaints WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) GROUP BY day ORDER BY day";
$r5 = $conn->query($q5);
if ($r5) while ($row = $r5->fetch_assoc()) $complaintTrend[] = $row;

// Emergencies trend last 30 days (all emergencies)
$allEmergencyTrend = [];
$q6 = "SELECT DATE(created_at) AS day, COUNT(*) AS cnt FROM emergencies WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) GROUP BY day ORDER BY day";
$r6 = $conn->query($q6);
if ($r6) while ($row = $r6->fetch_assoc()) $allEmergencyTrend[] = $row;

// Additional analytics for KPLB HQ
// Emergencies by type
$emergenciesByType = [];
$q_type = "SELECT IFNULL(type,'Unknown') AS type, COUNT(*) AS cnt FROM emergencies GROUP BY type ORDER BY cnt DESC";
$r_type = $conn->query($q_type);
if ($r_type) while ($row = $r_type->fetch_assoc()) $emergenciesByType[] = $row;

// Complaints by status
$complaintsByStatus = [];
$q_status = "SELECT IFNULL(status,'unknown') AS status, COUNT(*) AS cnt FROM complaints GROUP BY status ORDER BY cnt DESC";
$r_status = $conn->query($q_status);
if ($r_status) while ($row = $r_status->fetch_assoc()) $complaintsByStatus[] = $row;

// Emergencies by village (top 20)
$emergenciesByVillage = [];
$q_ev = "SELECT v.name AS village, COUNT(*) AS cnt FROM emergencies e JOIN villages v ON e.village_id=v.id GROUP BY e.village_id ORDER BY cnt DESC LIMIT 20";
$r_ev = $conn->query($q_ev);
if ($r_ev) while ($row = $r_ev->fetch_assoc()) $emergenciesByVillage[] = $row;

// Monthly (12 months) trend for complaints and emergencies
$monthlyComplaints = [];
$q_mc = "SELECT DATE_FORMAT(created_at, '%Y-%m') AS month, COUNT(*) AS cnt FROM complaints WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH) GROUP BY month ORDER BY month";
$r_mc = $conn->query($q_mc);
if ($r_mc) while ($row = $r_mc->fetch_assoc()) $monthlyComplaints[] = $row;

$monthlyEmergencies = [];
$q_me = "SELECT DATE_FORMAT(created_at, '%Y-%m') AS month, COUNT(*) AS cnt FROM emergencies WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH) GROUP BY month ORDER BY month";
$r_me = $conn->query($q_me);
if ($r_me) while ($row = $r_me->fetch_assoc()) $monthlyEmergencies[] = $row;

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<div class="container-fluid">
  <h3>KPLB HQ — District Analytics</h3>
  <!-- Removed empty district/status/30-day charts -->

  <div class="row">
    <div class="col-md-6">
      <div class="card mb-3">
        <div class="card-header">Complaints by Village (Top 20)</div>
        <div class="card-body">
          <canvas id="complaintsVillageChart" height="260"></canvas>
        </div>
      </div>
    </div>
    <div class="col-md-6">
      <div class="card mb-3">
        <div class="card-header">30-day Complaints vs Emergencies</div>
        <div class="card-body">
          <canvas id="combinedTrendChart" height="260"></canvas>
        </div>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-md-6">
      <div class="card mb-3">
        <div class="card-header">Emergencies by Type</div>
        <div class="card-body">
          <canvas id="emergByTypeChart" height="260"></canvas>
        </div>
      </div>
    </div>
    <div class="col-md-6">
      <div class="card mb-3">
        <div class="card-header">Complaints by Status</div>
        <div class="card-body">
          <canvas id="complaintsStatusChart" height="260"></canvas>
        </div>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-md-6">
      <div class="card mb-3">
        <div class="card-header">Emergencies by Village (Top 20)</div>
        <div class="card-body">
          <canvas id="emergVillageChart" height="260"></canvas>
        </div>
      </div>
    </div>
    <div class="col-md-6">
      <div class="card mb-3">
        <div class="card-header">12-Month Complaints vs Emergencies</div>
        <div class="card-body">
          <canvas id="monthlyTrendChart" height="260"></canvas>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
  const complaintTrend = <?php echo json_encode($complaintTrend); ?>;
  const allEmergencyTrend = <?php echo json_encode($allEmergencyTrend); ?>;
  const complaintsByVillage = <?php echo json_encode($complaintsByVillage); ?>;
  // Complaints by village (bar)
  const cvLabels = complaintsByVillage.map(x => x.village);
  const cvData = complaintsByVillage.map(x => parseInt(x.cnt,10));
  new Chart(document.getElementById('complaintsVillageChart'), {
    type: 'bar',
    data: { labels: cvLabels, datasets: [{ label: 'Complaints', data: cvData, backgroundColor: 'rgba(75,192,192,0.7)' }] },
    options: { responsive:true, plugins:{legend:{display:false}}, scales:{x:{ticks:{maxRotation:45,minRotation:45}}} }
  });

  // Combined trend: complaints vs emergencies
  // Build unified labels (last 30 days) and map counts
  const daysSet = new Set();
  complaintTrend.forEach(r => daysSet.add(r.day));
  allEmergencyTrend.forEach(r => daysSet.add(r.day));
  const allDays = Array.from(daysSet).sort();
  const compMap = Object.fromEntries(complaintTrend.map(r => [r.day, parseInt(r.cnt,10)]));
  const emMap = Object.fromEntries(allEmergencyTrend.map(r => [r.day, parseInt(r.cnt,10)]));
  const compVals = allDays.map(d => compMap[d] || 0);
  const emVals = allDays.map(d => emMap[d] || 0);

  new Chart(document.getElementById('combinedTrendChart'), {
    type: 'line',
    data: { labels: allDays, datasets: [
      { label: 'Complaints', data: compVals, borderColor: 'rgba(54,162,235,0.9)', tension:0.2, fill:false },
      { label: 'Emergencies', data: emVals, borderColor: 'rgba(255,159,64,0.9)', tension:0.2, fill:false }
    ] },
    options: { responsive:true }
  });

  // Additional datasets from server
  const emergenciesByType = <?php echo json_encode($emergenciesByType); ?>;
  const complaintsByStatus = <?php echo json_encode($complaintsByStatus); ?>;
  const emergenciesByVillage = <?php echo json_encode($emergenciesByVillage); ?>;
  const monthlyComplaints = <?php echo json_encode($monthlyComplaints); ?>;
  const monthlyEmergencies = <?php echo json_encode($monthlyEmergencies); ?>;

  // Emergencies by Type (bar)
  const typeLabels = emergenciesByType.map(r => r.type);
  const typeData = emergenciesByType.map(r => parseInt(r.cnt,10));
  new Chart(document.getElementById('emergByTypeChart'), {
    type: 'bar',
    data: { labels: typeLabels, datasets: [{ label: 'Emergencies', data: typeData, backgroundColor: 'rgba(255,99,132,0.7)'}] },
    options: { responsive:true, plugins:{legend:{display:false}} }
  });

  // Complaints by Status (doughnut)
  const statusLabels = complaintsByStatus.map(r => r.status);
  const statusData = complaintsByStatus.map(r => parseInt(r.cnt,10));
  new Chart(document.getElementById('complaintsStatusChart'), {
    type: 'doughnut',
    data: { labels: statusLabels, datasets: [{ data: statusData, backgroundColor: ['#ff6384','#36a2eb','#ffcd56','#4bc0c0','#9966ff'] }] },
    options: { responsive:true }
  });

  // Emergencies by Village (bar)
  const evLabels = emergenciesByVillage.map(r => r.village);
  const evData = emergenciesByVillage.map(r => parseInt(r.cnt,10));
  new Chart(document.getElementById('emergVillageChart'), {
    type: 'bar',
    data: { labels: evLabels, datasets: [{ label: 'Emergencies', data: evData, backgroundColor: 'rgba(75,192,192,0.7)'}] },
    options: { responsive:true, plugins:{legend:{display:false}}, scales:{x:{ticks:{maxRotation:45,minRotation:45}}} }
  });

  // Monthly 12-month trend (line) - align months
  const monthsSet = new Set();
  monthlyComplaints.forEach(r => monthsSet.add(r.month));
  monthlyEmergencies.forEach(r => monthsSet.add(r.month));
  const months = Array.from(monthsSet).sort();
  const mcMap = Object.fromEntries(monthlyComplaints.map(r => [r.month, parseInt(r.cnt,10)]));
  const meMap = Object.fromEntries(monthlyEmergencies.map(r => [r.month, parseInt(r.cnt,10)]));
  const mcVals = months.map(m => mcMap[m] || 0);
  const meVals = months.map(m => meMap[m] || 0);
  new Chart(document.getElementById('monthlyTrendChart'), {
    type: 'line',
    data: { labels: months, datasets: [
      { label: 'Complaints', data: mcVals, borderColor: 'rgba(54,162,235,0.9)', tension:0.2, fill:false },
      { label: 'Emergencies', data: meVals, borderColor: 'rgba(255,159,64,0.9)', tension:0.2, fill:false }
    ] },
    options: { responsive:true }
  });
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
