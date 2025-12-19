<?php
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/rbac.php';
require_once __DIR__.'/../app/csrf.php';
requireRole(['admin','trainer','staff']);
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) { $error = 'Invalid request'; }
    $title = trim($_POST['title'] ?? '');
    $type = $_POST['type'] ?? '';
    $description = trim($_POST['description'] ?? '');
    $requirements = trim($_POST['requirements'] ?? '');
    $start_date = $_POST['start_date'] ?? '';
    $end_date = $_POST['end_date'] ?? '';
    $location = trim($_POST['location'] ?? '');
    $barangay = trim($_POST['barangay'] ?? '');
    $capacity = (int)($_POST['capacity'] ?? 0);
    $is_published = isset($_POST['is_published']) ? 1 : 0;
    if (!$error && $title && $type && $start_date && $end_date) {
        $stmt = $pdo->prepare('INSERT INTO trainings (title, type, description, requirements, start_date, end_date, location, barangay, capacity, created_by, is_published) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$title, $type, $description, $requirements, $start_date, $end_date, $location, $barangay, $capacity ?: null, (int)$_SESSION['user_id'], $is_published]);
        header('Location: /Farmer_Training_Certification_Registry/trainings/index.php');
        exit;
    } else {
        $error = 'Please fill required fields';
    }
}
$types = ['crop','livestock','organic','fishery','agri-tech','other'];
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Create Training</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<link href="/Farmer_Training_Certification_Registry/assets/css/app.css" rel="stylesheet">
<style>
.form-control, .form-select, textarea { border-color:#000 !important; }
.form-check-input { border-color:#000 !important; }
</style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
<div class="container">
<a class="navbar-brand" href="/Farmer_Training_Certification_Registry/index.php">Registry</a>
<div class="d-flex">
<a class="btn btn-light me-2" href="/Farmer_Training_Certification_Registry/trainings/index.php">Back</a>
<a class="btn btn-outline-light" href="/Farmer_Training_Certification_Registry/auth/logout.php">Logout</a>
</div>
</div>
</nav>
<div class="container py-4">
<div class="page-header"><div class="h4 mb-0">Create Training</div></div>
<?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
<form method="post" class="row g-3">
<input type="hidden" name="_csrf" value="<?php echo csrf_token(); ?>">
<div class="col-md-6">
<label class="form-label">Title</label>
<input type="text" name="title" class="form-control" required>
</div>
<div class="col-md-6">
<label class="form-label">Type</label>
<select name="type" class="form-select" required>
<option value="">Select type</option>
<?php foreach ($types as $t): ?>
<option value="<?php echo $t; ?>"><?php echo ucfirst($t); ?></option>
<?php endforeach; ?>
</select>
</div>
<div class="col-md-6">
<label class="form-label">Start Date</label>
<input type="date" name="start_date" class="form-control" required>
</div>
<div class="col-md-6">
<label class="form-label">End Date</label>
<input type="date" name="end_date" class="form-control" required>
</div>
<div class="col-md-6">
<label class="form-label">Location</label>
<input type="text" name="location" class="form-control">
</div>
<div class="col-md-6">
<label class="form-label">Barangay</label>
<input type="text" name="barangay" class="form-control">
</div>
<div class="col-md-12">
<label class="form-label">Description</label>
<textarea name="description" class="form-control" rows="3"></textarea>
</div>
<div class="col-md-12">
<label class="form-label">Requirements</label>
<textarea name="requirements" class="form-control" rows="3"></textarea>
</div>
<div class="col-md-4">
<label class="form-label">Capacity</label>
<input type="number" name="capacity" class="form-control" min="0">
</div>
<div class="col-md-4 form-check mt-4">
<input type="checkbox" class="form-check-input" id="published" name="is_published">
<label class="form-check-label" for="published">Published</label>
</div>
<div class="col-12">
<button class="btn btn-success" type="submit">Create</button>
</div>
</form>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
