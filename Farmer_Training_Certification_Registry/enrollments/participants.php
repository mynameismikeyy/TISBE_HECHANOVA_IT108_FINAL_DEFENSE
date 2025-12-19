<?php
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/rbac.php';
require_once __DIR__.'/../app/audit.php';
require_once __DIR__.'/../app/csrf.php';
requireRole(['admin','trainer','staff']);
$trainingId = (int)($_GET['training_id'] ?? 0);
if (!$trainingId) { http_response_code(400); echo 'Bad request'; exit; }
$tstmt = $pdo->prepare('SELECT id, title, start_date, end_date FROM trainings WHERE id = ?');
$tstmt->execute([$trainingId]);
$training = $tstmt->fetch();
if (!$training) { http_response_code(404); echo 'Not found'; exit; }
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) { $message = 'Invalid request'; }
    else {
        $enrollmentId = (int)($_POST['enrollment_id'] ?? 0);
        if ($enrollmentId) {
            $upd = $pdo->prepare('UPDATE enrollments SET status = "completed" WHERE id = ? AND training_id = ? AND status = "approved"');
            $upd->execute([$enrollmentId, $trainingId]);
            if ($upd->rowCount() > 0) {
                $message = 'Marked as completed';
                logAction($pdo, (int)$_SESSION['user_id'], 'enrollment_completed', 'enrollment', $enrollmentId, 'training_id='.$trainingId);
            } else {
                $message = 'Unable to mark completed (ensure status approved)';
            }
        }
    }
}
$stmt = $pdo->prepare('SELECT e.id, e.farmer_user_id, e.status, u.first_name, u.last_name, e.applied_at FROM enrollments e JOIN users u ON e.farmer_user_id = u.id WHERE e.training_id = ? AND e.status IN ("approved","completed","failed") ORDER BY e.applied_at DESC');
$stmt->execute([$trainingId]);
$rows = $stmt->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Participants</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<link href="/Farmer_Training_Certification_Registry/assets/css/app.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
<div class="container">
<a class="navbar-brand" href="/Farmer_Training_Certification_Registry/index.php">Registry</a>
<div class="d-flex">
<a class="btn btn-light me-2" href="/Farmer_Training_Certification_Registry/trainings/view.php?id=<?php echo (int)$trainingId; ?>">Back to Training</a>
<a class="btn btn-outline-light" href="/Farmer_Training_Certification_Registry/auth/logout.php">Logout</a>
</div>
</div>
</nav>
<div class="container py-4">
<div class="page-header">
<div class="h4 mb-0">Participants • <?php echo htmlspecialchars($training['title']); ?></div>
<div class="mt-2"><a class="btn btn-light" href="/Farmer_Training_Certification_Registry/trainings/view.php?id=<?php echo (int)$trainingId; ?>">Back</a>
<a class="btn btn-outline-light ms-2" href="/Farmer_Training_Certification_Registry/attendance/badges.php?training_id=<?php echo (int)$trainingId; ?>">Print QR Badges</a></div>
</div>
<?php if ($message): ?><div class="alert alert-info"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
<div class="table-responsive">
<table class="table table-striped">
<thead><tr><th>Farmer</th><th>Status</th><th>Applied</th><th>Actions</th></tr></thead>
<tbody>
<?php foreach ($rows as $r): ?>
<tr>
<td><?php echo htmlspecialchars($r['first_name'].' '.$r['last_name']); ?></td>
<td><span class="badge bg-<?php echo $r['status']==='completed'?'success':($r['status']==='approved'?'secondary':'danger'); ?>"><?php echo htmlspecialchars($r['status']); ?></span></td>
<td><?php echo htmlspecialchars($r['applied_at']); ?></td>
<td>
<?php if ($r['status']==='approved'): ?>
<form method="post" class="d-inline">
<input type="hidden" name="_csrf" value="<?php echo csrf_token(); ?>">
<input type="hidden" name="enrollment_id" value="<?php echo (int)$r['id']; ?>">
<button class="btn btn-sm btn-success">Mark Completed</button>
</form>
<?php endif; ?>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
