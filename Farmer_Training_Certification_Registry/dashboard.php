<?php
require_once __DIR__.'/app/bootstrap.php';
require_once __DIR__.'/app/auth.php';
require_once __DIR__.'/app/rbac.php';
requireAuth();
$roles = $_SESSION['roles'] ?? [];
if (!(in_array('admin',$roles,true) || in_array('staff',$roles,true))) {
    if (in_array('trainer',$roles,true)) {
        header('Location: /Farmer_Training_Certification_Registry/trainers/home.php');
        exit;
    }
    header('Location: /Farmer_Training_Certification_Registry/farmers/index.php');
    exit;
}
// metrics
$totalTrainings = (int)$pdo->query('SELECT COUNT(*) AS c FROM trainings')->fetch()['c'];
$publishedTrainings = (int)$pdo->query('SELECT COUNT(*) AS c FROM trainings WHERE is_published = 1')->fetch()['c'];
$pendingEnrollments = (int)$pdo->query("SELECT COUNT(*) AS c FROM enrollments WHERE status = 'pending'")->fetch()['c'];
$approvedEnrollments = (int)$pdo->query("SELECT COUNT(*) AS c FROM enrollments WHERE status = 'approved'")->fetch()['c'];
$completedEnrollments = (int)$pdo->query("SELECT COUNT(*) AS c FROM enrollments WHERE status = 'completed'")->fetch()['c'];
$attendanceToday = (int)$pdo->query('SELECT COUNT(*) AS c FROM attendance WHERE DATE(attended_at) = CURDATE()')->fetch()['c'];
$issuedCertificates = (int)$pdo->query("SELECT COUNT(*) AS c FROM certificates WHERE status = 'issued'")->fetch()['c'];
$upcoming = $pdo->query('SELECT id, title, start_date FROM trainings WHERE start_date >= CURDATE() ORDER BY start_date ASC LIMIT 3')->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Dashboard</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<style>
body { font-family: 'Poppins', sans-serif; background:#f7faf7; }
.page-header { background: linear-gradient(135deg,#2e7d32 0%,#66bb6a 60%,#a5d6a7 100%); color:#fff; border-radius:12px; padding:20px; margin-top:16px; }
.stat-card { border:none; border-radius:16px; box-shadow:0 10px 24px rgba(46,125,50,0.12); }
.stat-card .card-body { padding:20px; }
.stat-title { color:#6c757d; font-weight:500; }
.stat-value { font-weight:700; font-size:28px; }
.module-card { border:none; border-radius:16px; box-shadow:0 8px 20px rgba(46,125,50,0.1); }
.module-card .card-body { padding:22px; }
.list-item { border-bottom:1px solid #e6f0e6; padding:10px 0; }
.btn-success { background-color:#2e7d32; border-color:#2e7d32; }
.btn-success:hover { background-color:#256728; border-color:#256728; }
.btn-outline-success { border-color:#2e7d32; color:#2e7d32; }
.btn-outline-success:hover { background-color:#2e7d32; color:#fff; }
</style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
<div class="container">
<a class="navbar-brand" href="/Farmer_Training_Certification_Registry/dashboard.php">Farming Training Center</a>
<div class="d-flex">
<a class="btn btn-light me-2" href="/Farmer_Training_Certification_Registry/certificates/verify.php">Verify</a>
<a class="btn btn-outline-light" href="/Farmer_Training_Certification_Registry/auth/logout.php">Logout</a>
</div>
</div>
</nav>
<div class="container py-4">
  <div class="page-header">
    <div class="h4 mb-0">Welcome <?php echo htmlspecialchars($_SESSION['user_name'] ?? ''); ?></div>
    <div class="small opacity-75">Here are your latest stats and quick actions.</div>
  </div>
  <div class="row g-3 mt-3 mb-3">
    <div class="col-md-2">
      <div class="card stat-card"><div class="card-body"><div class="stat-title">Trainings</div><div class="stat-value"><?php echo $totalTrainings; ?></div><div><span class="badge bg-success">Published <?php echo $publishedTrainings; ?></span></div></div></div>
    </div>
    <div class="col-md-2">
      <div class="card stat-card"><div class="card-body"><div class="stat-title">Enrollments</div><div class="fw-bold">Pending <?php echo $pendingEnrollments; ?></div><div class="fw-bold">Approved <?php echo $approvedEnrollments; ?></div><div class="fw-bold">Completed <?php echo $completedEnrollments; ?></div></div></div>
    </div>
    <div class="col-md-2">
      <div class="card stat-card"><div class="card-body"><div class="stat-title">Attendance Today</div><div class="stat-value"><?php echo $attendanceToday; ?></div></div></div>
    </div>
    <div class="col-md-2">
      <div class="card stat-card"><div class="card-body"><div class="stat-title">Certificates Issued</div><div class="stat-value"><?php echo $issuedCertificates; ?></div></div></div>
    </div>
    <div class="col-md-4">
      <div class="card stat-card"><div class="card-body">
        <div class="stat-title mb-2">Upcoming Trainings</div>
        <?php if ($upcoming): ?>
        <?php foreach ($upcoming as $u): ?>
        <div class="d-flex justify-content-between align-items-center list-item">
          <div class="me-2 fw-semibold"><?php echo htmlspecialchars($u['title']); ?></div>
          <div class="text-muted small"><?php echo htmlspecialchars($u['start_date']); ?></div>
          <a class="btn btn-sm btn-outline-success" href="/Farmer_Training_Certification_Registry/trainings/view.php?id=<?php echo (int)$u['id']; ?>">View</a>
        </div>
        <?php endforeach; ?>
        <?php else: ?>
        <div class="text-muted">No upcoming trainings</div>
        <?php endif; ?>
      </div></div>
    </div>
  </div>
<div class="row g-3">
<div class="col-md-3">
<div class="card module-card h-100">
<div class="card-body">
<h5 class="card-title">Trainings</h5>
<p class="card-text">Manage or view trainings.</p>
<a class="btn btn-success w-100" href="/Farmer_Training_Certification_Registry/trainings/index.php">Open</a>
</div>
</div>
</div>
<div class="col-md-3">
<div class="card module-card h-100">
<div class="card-body">
<h5 class="card-title">Enrollments</h5>
<p class="card-text">Approve applications and track status.</p>
<a class="btn btn-success w-100" href="/Farmer_Training_Certification_Registry/enrollments/manage.php">Open</a>
</div>
</div>
</div>
<div class="col-md-3">
<div class="card module-card h-100">
<div class="card-body">
<h5 class="card-title">Attendance</h5>
<p class="card-text">Record attendance.</p>
<a class="btn btn-success w-100" href="/Farmer_Training_Certification_Registry/attendance/record.php">Open</a>
<a class="btn btn-success w-100 mt-2" href="/Farmer_Training_Certification_Registry/attendance/list.php">View Records</a>
</div>
</div>
</div>
<div class="col-md-3">
<div class="card module-card h-100">
<div class="card-body">
<h5 class="card-title">Certificates</h5>
<p class="card-text">Issue and manage certificates.</p>
<a class="btn btn-success w-100" href="/Farmer_Training_Certification_Registry/certificates/issue.php">Open</a>
<a class="btn btn-success w-100 mt-2" href="/Farmer_Training_Certification_Registry/certificates/manage.php">Manage Status</a>
</div>
</div>
</div>
<div class="col-md-3">
<div class="card module-card h-100">
<div class="card-body">
<h5 class="card-title">Announcements</h5>
<p class="card-text">Publish updates for users.</p>
<a class="btn btn-success w-100" href="/Farmer_Training_Certification_Registry/announcements/index.php">Open</a>
</div>
</div>
</div>
<div class="col-md-3">
<div class="card module-card h-100">
<div class="card-body">
<h5 class="card-title">Materials</h5>
<p class="card-text">Upload training materials.</p>
<a class="btn btn-success w-100" href="/Farmer_Training_Certification_Registry/materials/upload.php">Upload</a>
<a class="btn btn_success w-100 mt-2 btn-success" href="/Farmer_Training_Certification_Registry/materials/manage.php">Manage</a>
</div>
</div>
</div>
<div class="col-md-3">
<div class="card module-card h-100">
<div class="card-body">
<h5 class="card-title">Users</h5>
<p class="card-text">User accounts and roles.</p>
<a class="btn btn-success w-100" href="/Farmer_Training_Certification_Registry/trainers/index.php">Trainers</a>
<a class="btn btn-success w-100 mt-2" href="/Farmer_Training_Certification_Registry/users/index.php">Manage Users</a>
</div>
</div>
</div>
<div class="col-md-3">
<div class="card module-card h-100">
<div class="card-body">
<h5 class="card-title">Audit Logs</h5>
<p class="card-text">Recent system actions.</p>
<a class="btn btn-success w-100" href="/Farmer_Training_Certification_Registry/audit/logs.php">Open</a>
</div>
</div>
</div>
<div class="col-md-3">
<div class="card module-card h-100">
<div class="card-body">
<h5 class="card-title">Reports</h5>
<p class="card-text">Charts and analytics.</p>
<a class="btn btn-success w-100" href="/Farmer_Training_Certification_Registry/reports/index.php">Open</a>
</div>
</div>
</div>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// No calendar script; dashboard simplified per request
</script>
</body>
</html>
