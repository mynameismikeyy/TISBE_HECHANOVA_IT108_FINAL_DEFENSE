<?php
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/rbac.php';
require_once __DIR__.'/../app/audit.php';
require_once __DIR__.'/../app/csrf.php';
requireRole(['trainer','admin']);
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) { $message = 'Invalid request'; }
    $id = (int)($_POST['certificate_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if (!$message && $id && in_array($action, ['revoke','issue','expire'], true)) {
        $status = $action === 'revoke' ? 'revoked' : ($action === 'expire' ? 'expired' : 'issued');
        $stmt = $pdo->prepare('UPDATE certificates SET status = ? WHERE id = ?');
        $stmt->execute([$status, $id]);
        $message = 'Status updated to '.$status;
        logAction($pdo, (int)$_SESSION['user_id'], 'certificate_status_'.$status, 'certificate', $id, null);
    }
}
$stmt = $pdo->query('SELECT c.id, c.certificate_uuid, c.status, c.completion_date, t.title AS training_title, u.first_name, u.last_name FROM certificates c JOIN trainings t ON c.training_id = t.id JOIN users u ON c.farmer_user_id = u.id ORDER BY c.created_at DESC');
$rows = $stmt->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Manage Certificates</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<link href="/Farmer_Training_Certification_Registry/assets/css/app.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
<div class="container">
<a class="navbar-brand" href="/Farmer_Training_Certification_Registry/dashboard.php">Farming Training Center</a>
<div class="d-flex">
<a class="btn btn-light me-2" href="/Farmer_Training_Certification_Registry/dashboard.php">Dashboard</a>
<a class="btn btn-outline-light" href="/Farmer_Training_Certification_Registry/auth/logout.php">Logout</a>
</div>
</div>
</nav>
<div class="container py-4">
<h1 class="h4 mb-3">Manage Certificates</h1>
<div class="mb-3">
<a class="btn btn-success" href="/Farmer_Training_Certification_Registry/certificates/bulk_issue.php">Bulk Issue</a>
</div>
<?php if ($message): ?><div class="alert alert-info"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
<div class="table-responsive">
<table class="table table-striped">
<thead><tr><th>UUID</th><th>Holder</th><th>Training</th><th>Completion</th><th>Status</th><th>Actions</th></tr></thead>
<tbody>
<?php foreach ($rows as $r): ?>
<tr>
<td>
<div><?php echo htmlspecialchars($r['certificate_uuid']); ?></div>
<div><a class="btn btn-sm btn-outline-secondary mt-1" href="/Farmer_Training_Certification_Registry/certificates/show.php?uuid=<?php echo urlencode($r['certificate_uuid']); ?>">View</a></div>
</td>
<td><?php echo htmlspecialchars($r['first_name'].' '.$r['last_name']); ?></td>
<td><?php echo htmlspecialchars($r['training_title']); ?></td>
<td><?php echo htmlspecialchars($r['completion_date']); ?></td>
<td><span class="badge bg-<?php echo $r['status']==='issued'?'success':($r['status']==='revoked'?'danger':'secondary'); ?>"><?php echo htmlspecialchars($r['status']); ?></span></td>
<td>
<form method="post" class="d-inline" action="/Farmer_Training_Certification_Registry/certificates/manage.php">
<input type="hidden" name="_csrf" value="<?php echo csrf_token(); ?>">
<input type="hidden" name="certificate_id" value="<?php echo (int)$r['id']; ?>">
<button name="action" value="issue" class="btn btn-sm btn-success" <?php echo $r['status']==='issued'?'disabled':''; ?>>Issue</button>
<button name="action" value="revoke" class="btn btn-sm btn-outline-danger" <?php echo $r['status']==='revoked'?'disabled':''; ?>>Revoke</button>
<button name="action" value="expire" class="btn btn-sm btn-outline-secondary" <?php echo $r['status']==='expired'?'disabled':''; ?>>Expire</button>
</form>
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
