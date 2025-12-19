<?php
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/rbac.php';
requireRole(['admin']);
$entity = trim($_GET['entity'] ?? '');
$action = trim($_GET['action'] ?? '');
$params = [];
$sql = 'SELECT a.id, a.user_id, a.action, a.entity, a.entity_id, a.details, a.created_at, u.first_name, u.last_name FROM audit_logs a LEFT JOIN users u ON a.user_id = u.id';
$conds = [];
if ($entity !== '') { $conds[] = 'a.entity = ?'; $params[] = $entity; }
if ($action !== '') { $conds[] = 'a.action = ?'; $params[] = $action; }
if ($conds) { $sql .= ' WHERE '.implode(' AND ', $conds); }
$sql .= ' ORDER BY a.created_at DESC LIMIT 200';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Audit Logs</title>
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
<div class="page-header">
<div class="h4 mb-0">Audit Logs</div>
<div class="mt-2"><a class="btn btn-light" href="/Farmer_Training_Certification_Registry/dashboard.php">Back to Dashboard</a></div>
</div>
<div class="d-flex justify-content-between align-items-center mb-3">
<form method="get" class="d-flex gap-2">
<input class="form-control" name="entity" placeholder="Entity" value="<?php echo htmlspecialchars($entity); ?>">
<input class="form-control" name="action" placeholder="Action" value="<?php echo htmlspecialchars($action); ?>">
<button class="btn btn-outline-success" type="submit">Filter</button>
</form>
</div>
<div class="table-responsive">
<table class="table table-striped">
<thead><tr><th>Time</th><th>User</th><th>Action</th><th>Entity</th><th>Entity ID</th><th>Details</th></tr></thead>
<tbody>
<?php foreach ($rows as $r): ?>
<tr>
<td><?php echo htmlspecialchars($r['created_at']); ?></td>
<td><?php echo htmlspecialchars(($r['first_name'] ?? '').' '.($r['last_name'] ?? '')); ?></td>
<td><?php echo htmlspecialchars($r['action']); ?></td>
<td><?php echo htmlspecialchars($r['entity']); ?></td>
<td><?php echo htmlspecialchars((string)$r['entity_id']); ?></td>
<td><?php echo htmlspecialchars($r['details'] ?? ''); ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
