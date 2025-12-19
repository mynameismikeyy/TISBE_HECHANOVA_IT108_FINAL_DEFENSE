<?php
require_once __DIR__.'/../app/bootstrap.php';
$roles = $_SESSION['roles'] ?? [];
$audiences = ['all','public'];
if (in_array('farmer',$roles,true)) $audiences[] = 'farmers';
if (in_array('trainer',$roles,true)) $audiences[] = 'trainers';
$placeholders = implode(',', array_fill(0, count($audiences), '?'));
$stmt = $pdo->prepare('SELECT a.title, a.content, a.published_at, u.first_name, u.last_name FROM announcements a JOIN users u ON a.published_by = u.id WHERE a.audience IN ('.$placeholders.') ORDER BY a.published_at DESC');
$stmt->execute($audiences);
$rows = $stmt->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Announcements</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<link href="/Farmer_Training_Certification_Registry/assets/css/app.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
<div class="container">
<a class="navbar-brand" href="/Farmer_Training_Certification_Registry/dashboard.php">Farming Training Center</a>
<div class="d-flex">
<a class="btn btn-light me-2" href="/Farmer_Training_Certification_Registry/dashboard.php">Dashboard</a>
<a class="btn btn-outline-light" href="/Farmer_Training_Certification_Registry/auth/<?php echo isset($_SESSION['user_id']) ? 'logout.php' : 'login.php'; ?>"><?php echo isset($_SESSION['user_id']) ? 'Logout' : 'Login'; ?></a>
</div>
</div>
</nav>
<div class="container py-4">
<div class="page-header">
<div class="h4 mb-0">Announcements</div>
<?php if (in_array('admin',$roles,true)||in_array('trainer',$roles,true)||in_array('staff',$roles,true)): ?>
<div class="mt-2"><a class="btn btn-light" href="/Farmer_Training_Certification_Registry/dashboard.php">Back to Dashboard</a>
<a class="btn btn-outline-light ms-2" href="/Farmer_Training_Certification_Registry/announcements/create.php">Publish</a></div>
<?php endif; ?>
</div>
<?php if (!$rows): ?><div class="text-muted">No announcements</div><?php endif; ?>
<?php foreach ($rows as $a): ?>
<div class="card mb-3">
<div class="card-body">
<h5 class="card-title mb-1"><?php echo htmlspecialchars($a['title']); ?></h5>
<small class="text-muted">By <?php echo htmlspecialchars($a['first_name'].' '.$a['last_name']); ?> • <?php echo htmlspecialchars($a['published_at']); ?></small>
<div class="mt-2"><?php echo nl2br(htmlspecialchars($a['content'])); ?></div>
</div>
</div>
<?php endforeach; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
