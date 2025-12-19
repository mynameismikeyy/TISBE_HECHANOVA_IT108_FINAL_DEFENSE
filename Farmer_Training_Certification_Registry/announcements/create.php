<?php
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/rbac.php';
require_once __DIR__.'/../app/audit.php';
require_once __DIR__.'/../app/csrf.php';
requireRole(['admin','trainer','staff']);
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) { $error = 'Invalid request'; }
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $audience = $_POST['audience'] ?? 'all';
    if (!$error && $title && $content && in_array($audience, ['public','farmers','trainers','all'], true)) {
        $stmt = $pdo->prepare('INSERT INTO announcements (title, content, audience, published_by) VALUES (?, ?, ?, ?)');
        $stmt->execute([$title, $content, $audience, (int)$_SESSION['user_id']]);
        logAction($pdo, (int)$_SESSION['user_id'], 'announcement_published', 'announcement', null, 'audience='.$audience);
        header('Location: /Farmer_Training_Certification_Registry/announcements/index.php');
        exit;
    } else {
        $error = 'Please fill required fields';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Publish Announcement</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<link href="/Farmer_Training_Certification_Registry/assets/css/app.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
<div class="container">
<a class="navbar-brand" href="/Farmer_Training_Certification_Registry/index.php">Registry</a>
<div class="d-flex">
<a class="btn btn-light me-2" href="/Farmer_Training_Certification_Registry/announcements/index.php">Back</a>
<a class="btn btn-outline-light" href="/Farmer_Training_Certification_Registry/auth/logout.php">Logout</a>
</div>
</div>
</nav>
<div class="container py-4">
<div class="page-header"><div class="h4 mb-0">Publish Announcement</div></div>
<?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
<form method="post" class="row g-3">
<input type="hidden" name="_csrf" value="<?php echo csrf_token(); ?>">
<div class="col-md-8">
<label class="form-label">Title</label>
<input type="text" name="title" class="form-control" required>
</div>
<div class="col-md-4">
<label class="form-label">Audience</label>
<select name="audience" class="form-select" required>
<option value="all">All</option>
<option value="public">Public</option>
<option value="farmers">Farmers</option>
<option value="trainers">Trainers</option>
</select>
</div>
<div class="col-md-12">
<label class="form-label">Content</label>
<textarea name="content" class="form-control" rows="6" required></textarea>
</div>
<div class="col-12">
<button class="btn btn-success" type="submit">Publish</button>
</div>
</form>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
