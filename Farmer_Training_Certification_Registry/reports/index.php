<?php
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/rbac.php';
requireRole(['admin','staff']);

$trainTypeRows = $pdo->query('SELECT type, COUNT(*) AS c FROM trainings GROUP BY type ORDER BY type')->fetchAll();
$trainTypeLabels = array_map(fn($r) => $r['type'], $trainTypeRows);
$trainTypeValues = array_map(fn($r) => (int)$r['c'], $trainTypeRows);

$enrollRows = $pdo->query('SELECT status, COUNT(*) AS c FROM enrollments GROUP BY status ORDER BY status')->fetchAll();
$enrollLabels = array_map(fn($r) => $r['status'], $enrollRows);
$enrollValues = array_map(fn($r) => (int)$r['c'], $enrollRows);

$certRows = $pdo->query("SELECT DATE_FORMAT(created_at,'%Y-%m') AS ym, COUNT(*) AS c FROM certificates WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH) GROUP BY ym ORDER BY ym")->fetchAll();
$certMap = [];
foreach ($certRows as $r) { $certMap[$r['ym']] = (int)$r['c']; }
$certLabels = [];
$certValues = [];
for ($i = 11; $i >= 0; $i--) {
    $label = date('Y-m', strtotime("-{$i} months"));
    $certLabels[] = $label;
    $certValues[] = $certMap[$label] ?? 0;
}

$attRows = $pdo->query("SELECT DATE(attended_at) AS d, COUNT(*) AS c FROM attendance WHERE attended_at >= DATE_SUB(CURDATE(), INTERVAL 14 DAY) GROUP BY d ORDER BY d")->fetchAll();
$attMap = [];
foreach ($attRows as $r) { $attMap[$r['d']] = (int)$r['c']; }
$attLabels = [];
$attValues = [];
for ($i = 13; $i >= 0; $i--) {
    $label = date('Y-m-d', strtotime("-{$i} days"));
    $attLabels[] = $label;
    $attValues[] = $attMap[$label] ?? 0;
}

$userSexRows = $pdo->query("SELECT COALESCE(sex,'unknown') AS sx, COUNT(*) AS c FROM users WHERE is_active = 1 GROUP BY sx ORDER BY sx")->fetchAll();
$userSexLabels = array_map(fn($r) => $r['sx'], $userSexRows);
$userSexValues = array_map(fn($r) => (int)$r['c'], $userSexRows);

$enrollSexRows = $pdo->query("SELECT COALESCE(u.sex,'unknown') AS sx, COUNT(*) AS c FROM enrollments e JOIN users u ON e.farmer_user_id = u.id WHERE e.status IN ('approved','completed') GROUP BY sx ORDER BY sx")->fetchAll();
$enrollSexLabels = array_map(fn($r) => $r['sx'], $enrollSexRows);
$enrollSexValues = array_map(fn($r) => (int)$r['c'], $enrollSexRows);
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Reports</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<link href="/Farmer_Training_Certification_Registry/assets/css/app.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
<div class="container">
<a class="navbar-brand" href="/Farmer_Training_Certification_Registry/dashboard.php">Registry</a>
<div class="d-flex">
<a class="btn btn-light me-2" href="/Farmer_Training_Certification_Registry/dashboard.php">Dashboard</a>
<a class="btn btn-outline-light" href="/Farmer_Training_Certification_Registry/auth/logout.php">Logout</a>
</div>
</div>
</nav>
<div class="container py-4">
<div class="page-header"><div class="h4 mb-0">Reports</div><div class="small opacity-75">Visual insights for trainings, enrollments, attendance, and certificates.</div></div>

<div class="row g-3 mt-3">
  <div class="col-md-6">
    <div class="card h-100">
      <div class="card-body">
        <div class="fw-semibold mb-2">Trainings by Type</div>
        <canvas id="trainingsByType"></canvas>
      </div>
    </div>
  </div>
  <div class="col-md-6">
    <div class="card h-100">
      <div class="card-body">
        <div class="fw-semibold mb-2">Enrollment Status</div>
        <canvas id="enrollmentStatus"></canvas>
      </div>
    </div>
  </div>
</div>

<div class="row g-3 mt-1">
  <div class="col-md-6">
    <div class="card h-100">
      <div class="card-body">
        <div class="fw-semibold mb-2">Certificates Issued (Monthly)</div>
        <canvas id="certificatesMonthly"></canvas>
      </div>
    </div>
  </div>
  <div class="col-md-6">
    <div class="card h-100">
      <div class="card-body">
        <div class="fw-semibold mb-2">Attendance (Last 14 Days)</div>
        <canvas id="attendanceDaily"></canvas>
      </div>
    </div>
  </div>
</div>

<div class="row g-3 mt-1">
  <div class="col-md-6">
    <div class="card h-100">
      <div class="card-body">
        <div class="fw-semibold mb-2">Active Users by Sex</div>
        <canvas id="usersBySex"></canvas>
      </div>
    </div>
  </div>
  <div class="col-md-6">
    <div class="card h-100">
      <div class="card-body">
        <div class="fw-semibold mb-2">Approved/Completed Enrollments by Sex</div>
        <canvas id="enrollmentsBySex"></canvas>
      </div>
    </div>
  </div>
 </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
const trainingsByTypeData = {
  labels: <?php echo json_encode($trainTypeLabels); ?>,
  datasets: [{ label: 'Trainings', data: <?php echo json_encode($trainTypeValues); ?>, backgroundColor: '#66bb6a' }]
};
new Chart(document.getElementById('trainingsByType'), { type: 'bar', data: trainingsByTypeData, options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } } });

const enrollmentStatusData = {
  labels: <?php echo json_encode($enrollLabels); ?>,
  datasets: [{ label: 'Enrollments', data: <?php echo json_encode($enrollValues); ?>, backgroundColor: ['#2e7d32','#66bb6a','#a5d6a7','#1b5e20','#43a047'] }]
};
new Chart(document.getElementById('enrollmentStatus'), { type: 'doughnut', data: enrollmentStatusData });

const certificatesMonthlyData = {
  labels: <?php echo json_encode($certLabels); ?>,
  datasets: [{ label: 'Certificates', data: <?php echo json_encode($certValues); ?>, borderColor: '#2e7d32', backgroundColor: 'rgba(46,125,50,0.2)', tension: 0.3 }]
};
new Chart(document.getElementById('certificatesMonthly'), { type: 'line', data: certificatesMonthlyData, options: { scales: { y: { beginAtZero: true } } } });

const attendanceDailyData = {
  labels: <?php echo json_encode($attLabels); ?>,
  datasets: [{ label: 'Attendance', data: <?php echo json_encode($attValues); ?>, borderColor: '#43a047', backgroundColor: 'rgba(67,160,71,0.2)', tension: 0.3 }]
};
new Chart(document.getElementById('attendanceDaily'), { type: 'line', data: attendanceDailyData, options: { scales: { y: { beginAtZero: true } } } });

const usersBySexData = {
  labels: <?php echo json_encode($userSexLabels); ?>,
  datasets: [{ label: 'Users', data: <?php echo json_encode($userSexValues); ?>, backgroundColor: ['#2e7d32','#66bb6a','#a5d6a7','#1b5e20'] }]
};
new Chart(document.getElementById('usersBySex'), { type: 'doughnut', data: usersBySexData });

const enrollmentsBySexData = {
  labels: <?php echo json_encode($enrollSexLabels); ?>,
  datasets: [{ label: 'Enrollments', data: <?php echo json_encode($enrollSexValues); ?>, backgroundColor: ['#43a047','#66bb6a','#a5d6a7','#2e7d32'] }]
};
new Chart(document.getElementById('enrollmentsBySex'), { type: 'pie', data: enrollmentsBySexData });
</script>
</body>
</html>
