<?php
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/rbac.php';
require_once __DIR__.'/../app/audit.php';
require_once __DIR__.'/../app/csrf.php';
requireRole(['admin','trainer','staff']);
$message = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) { $error = 'Invalid request'; }
    $ownerId = (int)($_POST['owner_user_id'] ?? 0);
    $ownerType = $_POST['owner_type'] ?? '';
    $title = trim($_POST['title'] ?? '');
    if ($ownerId && in_array($ownerType, ['farmer','trainer'], true) && $title && isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
        $allowed = ['application/pdf','image/png','image/jpeg'];
        $mime = $_FILES['file']['type'] ?? '';
        if (!in_array($mime, $allowed, true)) { $error = 'Unsupported file type'; }
        if (!$error) {
            $baseDir = __DIR__.'/../uploads/documents';
            if (!is_dir($baseDir)) { mkdir($baseDir, 0777, true); }
            $ext = pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION);
            $fname = bin2hex(random_bytes(8)).($ext?'.'.$ext:'');
            $destFs = $baseDir.'/'.$fname;
            if (move_uploaded_file($_FILES['file']['tmp_name'], $destFs)) {
                $webPath = '/Farmer_Training_Certification_Registry/uploads/documents/'.$fname;
                $stmt = $pdo->prepare('INSERT INTO documents (owner_user_id, owner_type, title, file_path, uploaded_by) VALUES (?, ?, ?, ?, ?)');
                $stmt->execute([$ownerId, $ownerType, $title, $webPath, (int)$_SESSION['user_id']]);
                $message = 'Document uploaded';
                logAction($pdo, (int)$_SESSION['user_id'], 'document_uploaded', 'user', $ownerId, 'owner_type='.$ownerType.',title='.$title);
            } else {
                $error = 'Failed to save file';
            }
        }
    } else {
        $error = 'Please fill required fields and choose a file';
    }
}
$farmers = $pdo->query('SELECT u.id, u.first_name, u.last_name FROM users u JOIN user_roles ur ON u.id = ur.user_id JOIN roles r ON ur.role_id = r.id WHERE r.name = "farmer" AND u.is_active = 1 ORDER BY u.last_name')->fetchAll();
$trainers = $pdo->query('SELECT u.id, u.first_name, u.last_name FROM users u JOIN user_roles ur ON u.id = ur.user_id JOIN roles r ON ur.role_id = r.id WHERE r.name = "trainer" AND u.is_active = 1 ORDER BY u.last_name')->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Upload Document</title>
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
<h1 class="h4 mb-3">Upload Document</h1>
<?php if ($message): ?><div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
<form method="post" enctype="multipart/form-data" class="row g-3">
<input type="hidden" name="_csrf" value="<?php echo csrf_token(); ?>">
<div class="col-md-6">
<label class="form-label">Owner Type</label>
<select name="owner_type" class="form-select" required>
<option value="">Select type</option>
<option value="farmer">Farmer</option>
<option value="trainer">Trainer</option>
</select>
</div>
<div class="col-md-6">
<label class="form-label">Title</label>
<input type="text" name="title" class="form-control" required>
</div>
<div class="col-md-6">
<label class="form-label">Farmer</label>
<select name="owner_user_id" class="form-select">
<option value="">Select farmer</option>
<?php foreach ($farmers as $f): ?>
<option value="<?php echo (int)$f['id']; ?>"><?php echo htmlspecialchars($f['last_name'].', '.$f['first_name']); ?></option>
<?php endforeach; ?>
</select>
</div>
<div class="col-md-6">
<label class="form-label">Trainer</label>
<select name="owner_user_id" class="form-select">
<option value="">Select trainer</option>
<?php foreach ($trainers as $t): ?>
<option value="<?php echo (int)$t['id']; ?>"><?php echo htmlspecialchars($t['last_name'].', '.$t['first_name']); ?></option>
<?php endforeach; ?>
</select>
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
