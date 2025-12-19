<?php
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/rbac.php';
require_once __DIR__.'/../app/audit.php';
require_once __DIR__.'/../app/csrf.php';
requireRole(['admin','trainer','staff']);
$trainingId = (int)($_GET['training_id'] ?? 0);
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) { $message = 'Invalid request'; goto render; }
    $materialId = (int)($_POST['material_id'] ?? 0);
    if ($materialId) {
        $sel = $pdo->prepare('SELECT id, training_id, title, file_path FROM materials WHERE id = ?');
        $sel->execute([$materialId]);
        $mat = $sel->fetch();
        if ($mat) {
            $del = $pdo->prepare('DELETE FROM materials WHERE id = ?');
            $del->execute([$materialId]);
            $message = 'Material deleted';
            $basename = basename($mat['file_path'] ?? '');
            $fs = __DIR__.'/../uploads/materials/'.$basename;
            if ($basename && file_exists($fs)) { @unlink($fs); }
            logAction($pdo, (int)$_SESSION['user_id'], 'material_deleted', 'training', (int)$mat['training_id'], 'title='.$mat['title']);
            if (!$trainingId) $trainingId = (int)$mat['training_id'];
        }
    }
}
$params = [];
$sql = 'SELECT m.id, m.training_id, m.title, m.file_path, m.file_type, m.uploaded_at, u.first_name, u.last_name, t.title AS training_title FROM materials m JOIN users u ON m.uploaded_by = u.id JOIN trainings t ON m.training_id = t.id';
if ($trainingId) { $sql .= ' WHERE m.training_id = ?'; $params[] = $trainingId; }
$sql .= ' ORDER BY m.uploaded_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Manage Materials</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<link href="/Farmer_Training_Certification_Registry/assets/css/app.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
<div class="container">
<a class="navbar-brand" href="/Farmer_Training_Certification_Registry/dashboard.php">Farming Training Center</a>
<div class="d-flex">
<a class="btn btn-light me-2" href="/Farmer_Training_Certification_Registry/trainings/<?php echo $trainingId? 'view.php?id='.$trainingId: 'index.php'; ?>">Back</a>
<a class="btn btn-outline-light" href="/Farmer_Training_Certification_Registry/auth/logout.php">Logout</a>
</div>
</div>
</nav>
<div class="container py-4">
<div class="d-flex justify-content-between align-items-center mb-3">
<h1 class="h4 mb-0">Materials</h1>
<a class="btn btn-success" href="/Farmer_Training_Certification_Registry/materials/upload.php<?php echo $trainingId? '?training_id='.$trainingId: ''; ?>">Upload</a>
</div>
<?php if ($message): ?><div class="alert alert-info"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
<div class="table-responsive">
<table class="table table-striped">
<thead>
<tr><th>Training</th><th>Title</th><th>Type</th><th>Uploaded</th><th>By</th><th>Actions</th></tr>
</thead>
<tbody>
<?php foreach ($rows as $r): ?>
<tr>
<td><?php echo htmlspecialchars($r['training_title']); ?></td>
<td><a href="<?php echo htmlspecialchars($r['file_path']); ?>" target="_blank"><?php echo htmlspecialchars($r['title']); ?></a></td>
<td><?php echo htmlspecialchars($r['file_type'] ?? ''); ?></td>
<td><?php echo htmlspecialchars($r['uploaded_at']); ?></td>
<td><?php echo htmlspecialchars($r['first_name'].' '.$r['last_name']); ?></td>
<td>
<form method="post" onsubmit="return confirm('Delete this material?');" class="d-inline">
<input type="hidden" name="_csrf" value="<?php echo csrf_token(); ?>">
<input type="hidden" name="material_id" value="<?php echo (int)$r['id']; ?>">
<button class="btn btn-sm btn-outline-danger">Delete</button>
</form>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
<?php render: ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
