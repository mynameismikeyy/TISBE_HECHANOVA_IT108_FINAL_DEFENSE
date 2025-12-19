<?php
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/rbac.php';
requireRole(['farmer']);
$authenticated = true;
$roles = $_SESSION['roles'] ?? [];
$userId = (int)($_SESSION['user_id'] ?? 0);
$uStmt = $pdo->prepare('SELECT barangay FROM users WHERE id = ?');
$uStmt->execute([$userId]);
$userRow = $uStmt->fetch();
$userBarangay = $userRow['barangay'] ?? '';
$appsStmt = $pdo->prepare('SELECT e.id, e.training_id, e.status, e.applied_at, t.title FROM enrollments e JOIN trainings t ON e.training_id = t.id WHERE e.farmer_user_id = ? ORDER BY e.applied_at DESC LIMIT 10');
$appsStmt->execute([$userId]);
$applications = $appsStmt->fetchAll();
$certStmt = $pdo->prepare('SELECT c.certificate_uuid, c.status, c.completion_date, t.title FROM certificates c JOIN trainings t ON c.training_id = t.id WHERE c.farmer_user_id = ? ORDER BY c.created_at DESC LIMIT 10');
$certStmt->execute([$userId]);
$certificates = $certStmt->fetchAll();
$tStmt = $pdo->prepare('SELECT id, title, type, start_date, end_date, location, barangay FROM trainings WHERE is_published = 1 AND barangay = ? ORDER BY start_date DESC LIMIT 8');
$tStmt->execute([$userBarangay]);
$trainings = $tStmt->fetchAll();
if (!$trainings) {
  $tAll = $pdo->query('SELECT id, title, type, start_date, end_date, location, barangay FROM trainings WHERE is_published = 1 ORDER BY start_date DESC LIMIT 8');
  $trainings = $tAll->fetchAll();
}
$annStmt = $pdo->query('SELECT id, title, published_at FROM announcements ORDER BY published_at DESC LIMIT 5');
$announcements = $annStmt->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>For Farmers</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
<link href="/Farmer_Training_Certification_Registry/assets/css/app.css" rel="stylesheet">
<style>
.hero{background:linear-gradient(135deg,#2e7d32 0%,#66bb6a 60%,#a5d6a7 100%);color:#fff;border-radius:12px;padding:28px;margin-top:16px}
.btn-success{background-color:#2e7d32;border-color:#2e7d32}
.btn-success:hover{background-color:#256728;border-color:#256728}
.btn-outline-success{border-color:#2e7d32;color:#2e7d32}
.btn-outline-success:hover{background-color:#2e7d32;color:#fff}
</style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
<div class="container">
<a class="navbar-brand" href="/Farmer_Training_Certification_Registry/farmers/index.php">Farmer Training Center</a>
<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#farmNav"><span class="navbar-toggler-icon"></span></button>
<div id="farmNav" class="collapse navbar-collapse justify-content-end">
  <ul class="navbar-nav mb-2 mb-lg-0 align-items-lg-center me-2">
    <li class="nav-item"><a class="nav-link active" href="/Farmer_Training_Certification_Registry/farmers/index.php">Home</a></li>
    <li class="nav-item"><a class="nav-link" href="/Farmer_Training_Certification_Registry/farmers/calendar.php">Dashboard</a></li>
    <li class="nav-item"><a class="nav-link" href="/Farmer_Training_Certification_Registry/announcements/index.php">Announcements</a></li>
    <li class="nav-item"><a class="nav-link" href="/Farmer_Training_Certification_Registry/trainings/index.php">Trainings</a></li>
  </ul>
  <div class="d-flex align-items-center ms-lg-3">
    <div class="dropdown">
      <a class="btn btn-outline-light d-flex align-items-center justify-content-center" href="#" id="userMenuFarm" data-bs-toggle="dropdown" aria-expanded="false" style="width:40px;height:40px;border-radius:50%"><i class="bi bi-person-circle"></i></a>
      <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userMenuFarm">
        <li><a class="dropdown-item" href="/Farmer_Training_Certification_Registry/profile/edit.php">Edit Profile</a></li>
        <li><hr class="dropdown-divider"></li>
        <li><a class="dropdown-item" href="/Farmer_Training_Certification_Registry/auth/logout.php">Logout</a></li>
      </ul>
    </div>
  </div>
</div>
</div>
</nav>
<div class="container py-4">
<div class="row g-3 mt-3">
  <div class="col-md-12">
    <div class="card h-100">
      <div class="card-body">
        <div class="fw-semibold mb-2">Available Trainings</div>
        <?php if (!$trainings): ?>
          <div class="text-muted">No published trainings</div>
        <?php else: ?>
        <div class="table-responsive">
          <table class="table table-sm">
            <thead><tr><th>Title</th><th>Type</th><th>Schedule</th><th>Location</th><th>Barangay</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($trainings as $t): ?>
              <tr>
                <td><?php echo htmlspecialchars($t['title']); ?></td>
                <td><?php echo htmlspecialchars($t['type']); ?></td>
                <td><?php echo htmlspecialchars($t['start_date']); ?> to <?php echo htmlspecialchars($t['end_date']); ?></td>
                <td><?php echo htmlspecialchars($t['location'] ?? ''); ?></td>
                <td><?php echo htmlspecialchars($t['barangay'] ?? ''); ?></td>
                <td class="text-end">
                  <a class="btn btn-sm btn-outline-success" href="/Farmer_Training_Certification_Registry/trainings/view.php?id=<?php echo (int)$t['id']; ?>">View</a>
                  <a class="btn btn-sm btn-success ms-1" href="/Farmer_Training_Certification_Registry/enrollments/apply.php?training_id=<?php echo (int)$t['id']; ?>">Apply</a>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <div class="col-md-6">
    <div class="card h-100">
      <div class="card-body">
        <div class="fw-semibold mb-2">My Applications</div>
        <?php if (!$applications): ?>
          <div class="text-muted">No applications yet</div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-sm">
              <thead><tr><th>Training</th><th>Status</th><th>Applied</th><th></th></tr></thead>
              <tbody>
              <?php foreach ($applications as $a): ?>
                <tr>
                  <td><?php echo htmlspecialchars($a['title']); ?></td>
                  <td><span class="badge bg-<?php echo $a['status']==='approved'?'success':($a['status']==='denied'?'danger':($a['status']==='completed'?'primary':'secondary')); ?>"><?php echo htmlspecialchars($a['status']); ?></span></td>
                  <td><?php echo htmlspecialchars($a['applied_at']); ?></td>
                  <td><a class="btn btn-sm btn-outline-success" href="/Farmer_Training_Certification_Registry/trainings/view.php?id=<?php echo (int)$a['training_id']; ?>">View</a></td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <div class="col-md-6">
    <div class="card h-100">
      <div class="card-body">
        <div class="fw-semibold mb-2">My Certificates</div>
        <?php if (!$certificates): ?>
          <div class="text-muted">No certificates yet</div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-sm">
              <thead><tr><th>Training</th><th>Completion</th><th>Status</th><th></th></tr></thead>
              <tbody>
              <?php foreach ($certificates as $c): ?>
                <tr>
                  <td><?php echo htmlspecialchars($c['title']); ?></td>
                  <td><?php echo htmlspecialchars($c['completion_date']); ?></td>
                  <td><span class="badge bg-<?php echo $c['status']==='issued'?'success':($c['status']==='revoked'?'danger':'secondary'); ?>"><?php echo htmlspecialchars($c['status']); ?></span></td>
                  <td><a class="btn btn-sm btn-outline-success" href="/Farmer_Training_Certification_Registry/certificates/show.php?uuid=<?php echo urlencode($c['certificate_uuid']); ?>">View</a></td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<div class="row gy-3 gx-4 mt-3">
  <div class="col-md-6">
    <div class="card h-100">
      <div class="card-body">
        <div class="fw-semibold mb-2">Announcements</div>
        <?php if (!$announcements): ?>
          <div class="text-muted">No announcements</div>
        <?php else: ?>
          <ul class="list-group list-group-flush">
          <?php foreach ($announcements as $an): ?>
            <li class="list-group-item d-flex justify-content-between align-items-center">
              <div class="me-2"><?php echo htmlspecialchars($an['title']); ?></div>
              <small class="text-muted"><?php echo htmlspecialchars($an['published_at'] ?? ''); ?></small>
            </li>
          <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
