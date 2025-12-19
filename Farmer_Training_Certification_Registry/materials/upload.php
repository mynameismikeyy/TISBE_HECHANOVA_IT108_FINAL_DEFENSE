<?php
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/rbac.php';
require_once __DIR__.'/../app/audit.php';
require_once __DIR__.'/../app/csrf.php';
requireRole(['admin','trainer','staff']);
$prefTrainingId = (int)($_GET['training_id'] ?? 0);
$message = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) { $error = 'Invalid request'; }
    $trainingId = (int)($_POST['training_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    if (!$error && $trainingId && $title && isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
        $tstmt = $pdo->prepare('SELECT id FROM trainings WHERE id = ?');
        $tstmt->execute([$trainingId]);
        if (!$tstmt->fetch()) { $error = 'Invalid training'; }
        $allowed = ['application/pdf','application/vnd.openxmlformats-officedocument.wordprocessingml.document','application/msword','application/vnd.openxmlformats-officedocument.presentationml.presentation','application/vnd.ms-powerpoint','image/png','image/jpeg'];
        $mime = $_FILES['file']['type'] ?? '';
        if (!$error && !in_array($mime, $allowed, true)) { $error = 'Unsupported file type'; }
        if (!$error) {
            $baseDir = __DIR__.'/../uploads/materials';
            if (!is_dir($baseDir)) { mkdir($baseDir, 0777, true); }
            $ext = pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION);
            $fname = bin2hex(random_bytes(8)).($ext?'.'.$ext:'');
            $destFs = $baseDir.'/'.$fname;
            if (move_uploaded_file($_FILES['file']['tmp_name'], $destFs)) {
                $webPath = '/Farmer_Training_Certification_Registry/uploads/materials/'.$fname;
                $stmt = $pdo->prepare('INSERT INTO materials (training_id, title, file_path, file_type, uploaded_by) VALUES (?, ?, ?, ?, ?)');
                $stmt->execute([$trainingId, $title, $webPath, $mime ?: null, (int)$_SESSION['user_id']]);
                $message = 'Material uploaded';
                $prefTrainingId = $trainingId;
                logAction($pdo, (int)$_SESSION['user_id'], 'material_uploaded', 'training', $trainingId, 'title='.$title);
            } else {
                $error = 'Failed to save file';
            }
        }
    } else {
        $error = 'Please fill required fields and choose a file';
    }
}
$trainings = $pdo->query('SELECT id, title FROM trainings ORDER BY start_date DESC')->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Upload Materials</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<link href="/Farmer_Training_Certification_Registry/assets/css/app.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
<div class="container">
<a class="navbar-brand" href="/Farmer_Training_Certification_Registry/dashboard.php">Farming Training Center</a>
<div class="d-flex">
<a class="btn btn-light me-2" href="/Farmer_Training_Certification_Registry/trainings/index.php">Trainings</a>
<a class="btn btn-outline-light" href="/Farmer_Training_Certification_Registry/auth/logout.php">Logout</a>
</div>
</div>
</nav>
<div class="container py-4">
<h1 class="h4 mb-3">Upload Materials</h1>
<?php if ($message): ?><div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
<form method="post" enctype="multipart/form-data" class="row g-3">
<input type="hidden" name="_csrf" value="<?php echo csrf_token(); ?>">
<div class="col-md-6">
<label class="form-label">Training</label>
<select name="training_id" class="form-select" required>
<option value="">Select training</option>
<?php foreach ($trainings as $t): ?>
<option value="<?php echo (int)$t['id']; ?>" <?php echo $prefTrainingId===(int)$t['id']?'selected':''; ?>><?php echo htmlspecialchars($t['title']); ?></option>
<?php endforeach; ?>
</select>
</div>
<div class="col-md-6">
<label class="form-label">Title</label>
<input type="text" name="title" class="form-control" required>
</div>
<div class="col-md-6">
<label class="form-label">File</label>
<input type="file" name="file" class="form-control" required>
</div>
<div class="col-12">
<button class="btn btn-success" type="submit">Upload</button>
</div>
</form>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
