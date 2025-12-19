<?php
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/rbac.php';
require_once __DIR__.'/../app/audit.php';
require_once __DIR__.'/../app/csrf.php';

$stmt = $pdo->query('SELECT u.id, u.first_name, u.last_name, tr.qualification FROM users u JOIN user_roles ur ON u.id = ur.user_id JOIN roles r ON ur.role_id = r.id LEFT JOIN trainers tr ON tr.user_id = u.id WHERE r.name = "trainer" AND u.is_active = 1 ORDER BY u.last_name');
$rows = $stmt->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Trainers</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<link href="/Farmer_Training_Certification_Registry/assets/css/app.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
<div class="container">
<a class="navbar-brand" href="/Farmer_Training_Certification_Registry/dashboard.php">Farming Training Center</a>
<div class="d-flex">
<a class="btn btn-light me-2" href="/Farmer_Training_Certification_Registry/dashboard.php">Back</a>
<a class="btn btn-outline-light" href="/Farmer_Training_Certification_Registry/auth/logout.php">Logout</a>
</div>
</div>
</nav>
<div class="container py-4">
<div class="page-header"><div class="h4 mb-0">Trainers</div></div>
<div class="list-group">
<?php foreach ($rows as $r): ?>
<div class="list-group-item">
<div class="d-flex justify-content-between align-items-center gap-3">
<div class="me-3">
<div class="fw-bold"><?php echo htmlspecialchars($r['last_name'].', '.$r['first_name']); ?></div>
<div class="text-muted">Qualification: <?php echo htmlspecialchars($r['qualification'] ?? ''); ?></div>
</div>
<a class="btn btn-sm btn-outline-success ms-auto" href="/Farmer_Training_Certification_Registry/documents/upload.php">Upload Document</a>
</div>
</div>
<?php endforeach; ?>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
