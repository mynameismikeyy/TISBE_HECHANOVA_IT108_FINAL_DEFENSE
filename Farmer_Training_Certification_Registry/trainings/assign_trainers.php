<?php
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/rbac.php';
require_once __DIR__.'/../app/audit.php';
require_once __DIR__.'/../app/csrf.php';
requireRole(['admin','trainer','staff']);
$trainingId = (int)($_GET['training_id'] ?? 0);
if (!$trainingId) { http_response_code(404); echo 'Not found'; exit; }
$tstmt = $pdo->prepare('SELECT id, title FROM trainings WHERE id = ?');
$tstmt->execute([$trainingId]);
$training = $tstmt->fetch();
if (!$training) { http_response_code(404); echo 'Not found'; exit; }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) { goto render; }
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $trainerId = (int)($_POST['trainer_user_id'] ?? 0);
        if ($trainerId) {
            $ins = $pdo->prepare('INSERT IGNORE INTO training_trainers (training_id, trainer_user_id) VALUES (?, ?)');
            $ins->execute([$trainingId, $trainerId]);
            logAction($pdo, (int)$_SESSION['user_id'], 'trainer_assigned', 'training', $trainingId, 'trainer_user_id='.$trainerId);
        }
    } elseif ($action === 'remove') {
        $trainerId = (int)($_POST['trainer_user_id'] ?? 0);
        if ($trainerId) {
            $del = $pdo->prepare('DELETE FROM training_trainers WHERE training_id = ? AND trainer_user_id = ?');
            $del->execute([$trainingId, $trainerId]);
            logAction($pdo, (int)$_SESSION['user_id'], 'trainer_removed', 'training', $trainingId, 'trainer_user_id='.$trainerId);
        }
    }
}
$assigned = $pdo->prepare('SELECT u.id, u.first_name, u.last_name FROM training_trainers tt JOIN users u ON tt.trainer_user_id = u.id WHERE tt.training_id = ? ORDER BY u.last_name');
$assigned->execute([$trainingId]);
$assignedRows = $assigned->fetchAll();
$trainers = $pdo->query('SELECT u.id, u.first_name, u.last_name FROM users u JOIN user_roles ur ON u.id = ur.user_id JOIN roles r ON ur.role_id = r.id WHERE r.name = "trainer" AND u.is_active = 1 ORDER BY u.last_name')->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Assign Trainers</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<link href="/Farmer_Training_Certification_Registry/assets/css/app.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
<div class="container">
<a class="navbar-brand" href="/Farmer_Training_Certification_Registry/index.php">Registry</a>
<div class="d-flex">
<a class="btn btn-light me-2" href="/Farmer_Training_Certification_Registry/trainings/view.php?id=<?php echo $trainingId; ?>">Back</a>
<a class="btn btn-outline-light" href="/Farmer_Training_Certification_Registry/auth/logout.php">Logout</a>
</div>
</div>
</nav>
<div class="container py-4">
<div class="page-header"><div class="h4 mb-0">Assign Trainers • <?php echo htmlspecialchars($training['title']); ?></div></div>
<div class="row g-3">
<div class="col-md-6">
<div class="card">
<div class="card-body">
<h5 class="card-title">Currently Assigned</h5>
<?php if (!$assignedRows): ?><div class="text-muted">None</div><?php endif; ?>
<?php foreach ($assignedRows as $a): ?>
<div class="d-flex justify-content-between align-items-center border-bottom py-2">
<div><?php echo htmlspecialchars($a['last_name'].', '.$a['first_name']); ?></div>
<form method="post">
<input type="hidden" name="_csrf" value="<?php echo csrf_token(); ?>">
<input type="hidden" name="trainer_user_id" value="<?php echo (int)$a['id']; ?>">
<button name="action" value="remove" class="btn btn-sm btn-outline-danger">Remove</button>
</form>
</div>
<?php endforeach; ?>
</div>
</div>
</div>
<div class="col-md-6">
<div class="card">
<div class="card-body">
<h5 class="card-title">Add Trainer</h5>
<form method="post" class="row g-2">
<input type="hidden" name="_csrf" value="<?php echo csrf_token(); ?>">
<div class="col-8">
<select name="trainer_user_id" class="form-select" required>
<option value="">Select trainer</option>
<?php foreach ($trainers as $tr): ?>
<option value="<?php echo (int)$tr['id']; ?>"><?php echo htmlspecialchars($tr['last_name'].', '.$tr['first_name']); ?></option>
<?php endforeach; ?>
</select>
</div>
<div class="col-4">
<button name="action" value="add" class="btn btn-success w-100">Assign</button>
</div>
</form>
</div>
</div>
</div>
</div>
<?php render: ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
