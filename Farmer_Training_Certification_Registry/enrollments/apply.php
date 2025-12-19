<?php
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/rbac.php';
require_once __DIR__.'/../app/csrf.php';
requireAuth();
requireRole(['farmer']);
$trainingId = (int)($_GET['training_id'] ?? ($_POST['training_id'] ?? 0));
$message = '';
if ($trainingId <= 0) { http_response_code(400); echo 'Bad request'; exit; }
$stmt = $pdo->prepare('SELECT id, title, is_published FROM trainings WHERE id = ?');
$stmt->execute([$trainingId]);
$training = $stmt->fetch();
if (!$training || (!$training['is_published'])) { http_response_code(404); echo 'Not found'; exit; }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) { $message = 'Invalid request'; }
    else {
        $userId = (int)$_SESSION['user_id'];
        $exists = $pdo->prepare('SELECT id, status FROM enrollments WHERE training_id = ? AND farmer_user_id = ?');
        $exists->execute([$trainingId, $userId]);
        $row = $exists->fetch();
        if ($row) { $message = 'You already have an application with status: '.$row['status']; }
        else {
            $insert = $pdo->prepare('INSERT INTO enrollments (training_id, farmer_user_id, status) VALUES (?, ?, "pending")');
            $insert->execute([$trainingId, $userId]);
            $message = 'Application submitted';
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Apply Enrollment</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<link href="/Farmer_Training_Certification_Registry/assets/css/app.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
<div class="container">
<a class="navbar-brand" href="/Farmer_Training_Certification_Registry/index.php">Registry</a>
<div class="d-flex">
<a class="btn btn-light me-2" href="/Farmer_Training_Certification_Registry/trainings/index.php">Back to Trainings</a>
<a class="btn btn-outline-light" href="/Farmer_Training_Certification_Registry/auth/logout.php">Logout</a>
</div>
</div>
</nav>
<div class="container py-4">
<h1 class="h4 mb-3">Apply to <?php echo htmlspecialchars($training['title']); ?></h1>
<?php if ($message): ?><div class="alert alert-info"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
<?php if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $message==='Invalid request'): ?>
<form method="post" class="mt-3">
<input type="hidden" name="_csrf" value="<?php echo csrf_token(); ?>">
<input type="hidden" name="training_id" value="<?php echo (int)$trainingId; ?>">
<button class="btn btn-success" type="submit">Confirm Apply</button>
</form>
<?php endif; ?>
<a class="btn btn-outline-success mt-3" href="/Farmer_Training_Certification_Registry/dashboard.php">Go to Dashboard</a>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
