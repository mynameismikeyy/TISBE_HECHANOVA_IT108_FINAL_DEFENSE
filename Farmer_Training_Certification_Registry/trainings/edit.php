<?php
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/rbac.php';
require_once __DIR__.'/../app/csrf.php';
requireRole(['admin','trainer','staff']);
$id = (int)($_GET['id'] ?? 0);
if (!$id) { http_response_code(404); echo 'Not found'; exit; }
$stmt = $pdo->prepare('SELECT * FROM trainings WHERE id = ?');
$stmt->execute([$id]);
$training = $stmt->fetch();
if (!$training) { http_response_code(404); echo 'Not found'; exit; }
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
        $upd = $pdo->prepare('UPDATE trainings SET title = ?, type = ?, description = ?, requirements = ?, start_date = ?, end_date = ?, location = ?, barangay = ?, capacity = ?, is_published = ? WHERE id = ?');
        $upd->execute([$title, $type, $description, $requirements, $start_date, $end_date, $location, $barangay, $capacity ?: null, $is_published, $id]);
        header('Location: /Farmer_Training_Certification_Registry/trainings/view.php?id='.$id);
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
<title>Edit Training</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<link href="/Farmer_Training_Certification_Registry/assets/css/app.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
<div class="container">
<a class="navbar-brand" href="/Farmer_Training_Certification_Registry/index.php">Registry</a>
<div class="d-flex">
<a class="btn btn-light me-2" href="/Farmer_Training_Certification_Registry/trainings/view.php?id=<?php echo $id; ?>">Back</a>
<a class="btn btn-outline-light" href="/Farmer_Training_Certification_Registry/auth/logout.php">Logout</a>
</div>
</div>
</nav>
<div class="container py-4">
<div class="page-header"><div class="h4 mb-0">Edit Training</div></div>
<?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
<form method="post" class="row g-3">
<input type="hidden" name="_csrf" value="<?php echo csrf_token(); ?>">
<div class="col-md-6">
<label class="form-label">Title</label>
<input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($training['title']); ?>" required>
</div>
<div class="col-md-6">
<label class="form-label">Type</label>
<select name="type" class="form-select" required>
<?php foreach ($types as $t): ?>
<option value="<?php echo $t; ?>" <?php echo $training['type']===$t?'selected':''; ?>><?php echo ucfirst($t); ?></option>
<?php endforeach; ?>
</select>
</div>
<div class="col-md-6">
<label class="form-label">Start Date</label>
<input type="date" name="start_date" class="form-control" value="<?php echo htmlspecialchars($training['start_date']); ?>" required>
</div>
<div class="col-md-6">
<label class="form-label">End Date</label>
<input type="date" name="end_date" class="form-control" value="<?php echo htmlspecialchars($training['end_date']); ?>" required>
</div>
<div class="col-md-6">
<label class="form-label">Location</label>
<input type="text" name="location" class="form-control" value="<?php echo htmlspecialchars($training['location'] ?? ''); ?>">
</div>
<div class="col-md-6">
<label class="form-label">Barangay</label>
<input type="text" name="barangay" class="form-control" value="<?php echo htmlspecialchars($training['barangay'] ?? ''); ?>">
</div>
<div class="col-md-12">
<label class="form-label">Description</label>
<textarea name="description" class="form-control" rows="3"><?php echo htmlspecialchars($training['description'] ?? ''); ?></textarea>
</div>
<div class="col-md-12">
<label class="form-label">Requirements</label>
<textarea name="requirements" class="form-control" rows="3"><?php echo htmlspecialchars($training['requirements'] ?? ''); ?></textarea>
</div>
<div class="col-md-4">
<label class="form-label">Capacity</label>
<input type="number" name="capacity" class="form-control" min="0" value="<?php echo htmlspecialchars((string)$training['capacity']); ?>">
</div>
<div class="col-md-4 form-check mt-4">
<input type="checkbox" class="form-check-input" id="published" name="is_published" <?php echo $training['is_published']? 'checked':''; ?>>
<label class="form-check-label" for="published">Published</label>
</div>
<div class="col-12">
<button class="btn btn-success" type="submit">Save</button>
</div>
</form>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
