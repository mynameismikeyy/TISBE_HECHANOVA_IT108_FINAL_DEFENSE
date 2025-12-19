    <?php
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/rbac.php';
require_once __DIR__.'/../app/audit.php';
require_once __DIR__.'/../app/csrf.php';
requireRole(['admin','trainer','staff']);
$trainingId = (int)($_GET['training_id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) { goto render; }
    $enrollmentId = (int)($_POST['enrollment_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($enrollmentId && in_array($action, ['approve','deny','complete'], true)) {
        if ($action === 'complete') {
            $stmt = $pdo->prepare('UPDATE enrollments SET status = "completed" WHERE id = ? AND status = "approved"');
            $stmt->execute([$enrollmentId]);
            if ($stmt->rowCount() > 0) {
                logAction($pdo, (int)$_SESSION['user_id'], 'enrollment_completed', 'enrollment', $enrollmentId, null);
            }
        } else {
            $status = $action === 'approve' ? 'approved' : 'denied';
            $stmt = $pdo->prepare('UPDATE enrollments SET status = ?, approved_by = ?, approved_at = NOW() WHERE id = ?');
            $stmt->execute([$status, (int)$_SESSION['user_id'], $enrollmentId]);
            logAction($pdo, (int)$_SESSION['user_id'], $status, 'enrollment', $enrollmentId, null);
        }
    }
}

$search = $_GET['search'] ?? '';
$params = [];
$sql = 'SELECT e.id, e.training_id, e.farmer_user_id, e.status, e.applied_at, u.first_name, u.last_name, t.title 
        FROM enrollments e 
        JOIN users u ON e.farmer_user_id = u.id 
        JOIN trainings t ON e.training_id = t.id 
        WHERE e.status IN ("pending","approved","denied")';

if ($trainingId) { 
    $sql .= ' AND e.training_id = ?'; 
    $params[] = $trainingId; 
}

if ($search) {
    $sql .= ' AND (u.first_name LIKE ? OR u.last_name LIKE ? OR t.title LIKE ?)';
    $searchTerm = "%{$search}%";
    $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm]);
}

$sql .= ' ORDER BY COALESCE(e.approved_at, e.applied_at) DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Manage Enrollments</title>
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
<a class="btn btn-outline-light" href=\"/Farmer_Training_Certification_Registry/auth/logout.php\">Logout</a>
</div>
</div>
</nav>
<div class=\"container py-4\">
<h1 class=\"h4 mb-3\">Manage Enrollments</h1>

<div class="row">
    <div class="col-md-6">
        <form method="get" action="" class="mb-3">
            <?php if ($trainingId): ?>
                <input type="hidden" name="training_id" value="<?php echo htmlspecialchars($trainingId); ?>">
            <?php endif; ?>
            <div class="input-group">
                <input type="text" name="search" class="form-control" placeholder="Search by farmer or training..." value="<?php echo htmlspecialchars($search); ?>">
                <button class="btn btn-success" type="submit">Search</button>
            </div>
        </form>
    </div>
</div>

<div class=\"table-responsive\">
<table class=\"table table-striped\">
<thead>
<tr>
<th>Training</th><th>Farmer</th><th>Status</th><th>Applied</th><th>Actions</th>
</tr>
</thead>
<tbody>
<?php foreach ($rows as $r): ?>
<tr>
<td><?php echo htmlspecialchars($r['title']); ?></td>
<td><?php echo htmlspecialchars($r['first_name'].' '.$r['last_name']); ?></td>
<td><span class="badge bg-<?php echo $r['status']==='approved'?'success':($r['status']==='denied'?'danger':'secondary'); ?>"><?php echo htmlspecialchars($r['status']); ?></span></td>
<td><?php echo htmlspecialchars($r['applied_at']); ?></td>
<td>
<form method="post" class="d-inline">
<input type="hidden" name="_csrf" value="<?php echo csrf_token(); ?>">
<input type="hidden" name="enrollment_id" value="<?php echo (int)$r['id']; ?>">
<button name="action" value="approve" class="btn btn-sm btn-success" <?php echo $r['status']==='approved'?'disabled':''; ?>>Approve</button>
<button name="action" value="deny" class="btn btn-sm btn-outline-danger" <?php echo $r['status']==='denied'?'disabled':''; ?>>Deny</button>
<button name="action" value="complete" class="btn btn-sm btn-primary" <?php echo $r['status']!=='approved'?'disabled':''; ?>>Complete</button>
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