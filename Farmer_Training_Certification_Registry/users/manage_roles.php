<?php
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/rbac.php';
require_once __DIR__.'/../app/audit.php';
requireRole(['admin','staff']);
$id = (int)($_GET['id'] ?? 0);
if (!$id) { http_response_code(404); echo 'Not found'; exit; }
$user = $pdo->prepare('SELECT id, first_name, last_name, email FROM users WHERE id = ?');
$user->execute([$id]);
$u = $user->fetch();
if (!$u) { http_response_code(404); echo 'Not found'; exit; }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $roleId = (int)($_POST['role_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($roleId && in_array($action, ['add','remove'], true)) {
        if ($action === 'add') {
            $stmt = $pdo->prepare('INSERT IGNORE INTO user_roles (user_id, role_id) VALUES (?, ?)');
            $stmt->execute([$id, $roleId]);
            logAction($pdo, (int)$_SESSION['user_id'], 'role_assigned', 'user', $id, 'role_id='.$roleId);
        } else {
            $stmt = $pdo->prepare('DELETE FROM user_roles WHERE user_id = ? AND role_id = ?');
            $stmt->execute([$id, $roleId]);
            logAction($pdo, (int)$_SESSION['user_id'], 'role_removed', 'user', $id, 'role_id='.$roleId);
        }
    }
}
$roles = $pdo->query('SELECT id, name FROM roles ORDER BY name')->fetchAll();
$assigned = $pdo->prepare('SELECT role_id FROM user_roles WHERE user_id = ?');
$assigned->execute([$id]);
$assignedIds = array_map(fn($r)=> (int)$r['role_id'], $assigned->fetchAll());
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Manage Roles</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<link href="/Farmer_Training_Certification_Registry/assets/css/app.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
<div class="container">
<a class="navbar-brand" href="/Farmer_Training_Certification_Registry/index.php">Registry</a>
<div class="d-flex">
<a class="btn btn-light me-2" href="/Farmer_Training_Certification_Registry/users/index.php">Back</a>
<a class="btn btn-outline-light" href="/Farmer_Training_Certification_Registry/auth/logout.php">Logout</a>
</div>
</div>
</nav>
<div class="container py-4">
<div class="page-header"><div class="h4 mb-0">Manage Roles • <?php echo htmlspecialchars($u['last_name'].', '.$u['first_name']); ?></div></div>
<div class="row g-3">
<?php foreach ($roles as $r): $has = in_array((int)$r['id'], $assignedIds, true); ?>
<div class="col-md-4">
<div class="card h-100">
<div class="card-body">
<div class="d-flex justify-content-between align-items-center">
<div><?php echo htmlspecialchars($r['name']); ?></div>
<form method="post">
<input type="hidden" name="role_id" value="<?php echo (int)$r['id']; ?>">
<?php if ($has): ?>
<button name="action" value="remove" class="btn btn-sm btn-outline-danger">Remove</button>
<?php else: ?>
<button name="action" value="add" class="btn btn-sm btn-success">Assign</button>
<?php endif; ?>
</form>
</div>
</div>
</div>
</div>
<?php endforeach; ?>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
