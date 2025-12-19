<?php
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/rbac.php';
requireRole(['admin','staff']);
$roleFilter = trim($_GET['role'] ?? '');
$activeFilter = trim($_GET['active'] ?? '');
$sql = 'SELECT u.id, u.email, u.first_name, u.last_name, u.is_active FROM users u';
if ($roleFilter !== '') { $sql .= ' JOIN user_roles ur ON ur.user_id = u.id JOIN roles r ON r.id = ur.role_id'; }
$conds = [];$params = [];
if ($roleFilter !== '') { $conds[] = 'r.name = ?'; $params[] = $roleFilter; }
if ($activeFilter !== '') { $conds[] = 'u.is_active = ?'; $params[] = $activeFilter === 'yes' ? 1 : 0; }
if ($conds) { $sql .= ' WHERE '.implode(' AND ', $conds); }
$sql .= ' ORDER BY u.created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();
function rolesOf(PDO $pdo, int $uid): array { $s=$pdo->prepare('SELECT r.name FROM user_roles ur JOIN roles r ON ur.role_id=r.id WHERE ur.user_id=?'); $s->execute([$uid]); return array_map(fn($row)=>$row['name'],$s->fetchAll()); }
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Users</title>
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
<div class="page-header"><div class="h4 mb-0">Users</div></div>
<form class="row g-2 mb-3" method="get">
<div class="col-md-4">
<label class="form-label">Role</label>
<select class="form-select" name="role">
<option value="">All</option>
<option value="farmer" <?php echo $roleFilter==='farmer'?'selected':''; ?>>Farmer</option>
<option value="trainer" <?php echo $roleFilter==='trainer'?'selected':''; ?>>Trainer</option>
<option value="admin" <?php echo $roleFilter==='admin'?'selected':''; ?>>Admin</option>
<option value="staff" <?php echo $roleFilter==='staff'?'selected':''; ?>>Staff</option>
</select>
</div>
<div class="col-md-4">
<label class="form-label">Active</label>
<select class="form-select" name="active">
<option value="">All</option>
<option value="yes" <?php echo $activeFilter==='yes'?'selected':''; ?>>Yes</option>
<option value="no" <?php echo $activeFilter==='no'?'selected':''; ?>>No</option>
</select>
</div>
<div class="col-md-4 align-self-end">
<button class="btn btn-success">Filter</button>
<a class="btn btn-outline-secondary" href="/Farmer_Training_Certification_Registry/users/index.php">Reset</a>
</div>
</form>
<div class="table-responsive">
<table class="table table-striped">
<thead><tr><th>Name</th><th>Email</th><th>Active</th><th>Roles</th><th>Actions</th></tr></thead>
<tbody>
<?php foreach ($users as $u): $rs = rolesOf($pdo, (int)$u['id']); ?>
<tr>
<td><?php echo htmlspecialchars($u['last_name'].', '.$u['first_name']); ?></td>
<td><?php echo htmlspecialchars($u['email']); ?></td>
<td><span class="badge bg-<?php echo $u['is_active']?'success':'secondary'; ?>"><?php echo $u['is_active']?'Yes':'No'; ?></span></td>
<td><?php echo htmlspecialchars(implode(', ', $rs)); ?></td>
<td>
<a class="btn btn-sm btn-outline-success" href="/Farmer_Training_Certification_Registry/users/manage_roles.php?id=<?php echo (int)$u['id']; ?>">Manage Roles</a>
<a class="btn btn-sm btn-outline-secondary" href="/Farmer_Training_Certification_Registry/users/toggle_active.php?id=<?php echo (int)$u['id']; ?>">Toggle Active</a>
<a class="btn btn-sm btn-outline-primary ms-1" href="/Farmer_Training_Certification_Registry/users/edit.php?id=<?php echo (int)$u['id']; ?>">Edit Profile</a>
</td>
<tr>
<?php endforeach; ?>
</tbody>
</table>
<div class="mt-2"><a class="btn btn-outline-success" href="/Farmer_Training_Certification_Registry/trainers/index.php">Trainers Directory</a></div>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
