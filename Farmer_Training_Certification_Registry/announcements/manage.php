<?php
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/rbac.php';
require_once __DIR__.'/../app/audit.php';
require_once __DIR__.'/../app/csrf.php';
requireRole(['admin','trainer','staff']);
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) { $message = 'Invalid request'; goto render; }
    $announcementId = (int)($_POST['announcement_id'] ?? 0);
    if ($announcementId) {
        $sel = $pdo->prepare('SELECT id, title, audience FROM announcements WHERE id = ?');
        $sel->execute([$announcementId]);
        $a = $sel->fetch();
        if ($a) {
            $del = $pdo->prepare('DELETE FROM announcements WHERE id = ?');
            $del->execute([$announcementId]);
            $message = 'Announcement deleted';
            logAction($pdo, (int)$_SESSION['user_id'], 'announcement_deleted', 'announcement', $announcementId, 'audience='.$a['audience'].',title='.$a['title']);
        }
    }
}
$stmt = $pdo->query('SELECT a.id, a.title, a.audience, a.published_at, u.first_name, u.last_name FROM announcements a JOIN users u ON a.published_by = u.id ORDER BY a.published_at DESC');
$rows = $stmt->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Manage Announcements</title>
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
<div class="d-flex justify-content-between align-items-center mb-3">
<h1 class="h4 mb-0">Manage Announcements</h1>
<a class="btn btn-success" href="/Farmer_Training_Certification_Registry/announcements/create.php">Publish</a>
</div>
<?php if ($message): ?><div class="alert alert-info"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
<div class="table-responsive">
<table class="table table-striped">
<thead><tr><th>Title</th><th>Audience</th><th>Published</th><th>By</th><th>Actions</th></tr></thead>
<tbody>
<?php foreach ($rows as $a): ?>
<tr>
<td><?php echo htmlspecialchars($a['title']); ?></td>
<td><?php echo htmlspecialchars($a['audience']); ?></td>
<td><?php echo htmlspecialchars($a['published_at']); ?></td>
<td><?php echo htmlspecialchars($a['first_name'].' '.$a['last_name']); ?></td>
<td>
<form method="post" onsubmit="return confirm('Delete this announcement?');" class="d-inline">
<input type="hidden" name="_csrf" value="<?php echo csrf_token(); ?>">
<input type="hidden" name="announcement_id" value="<?php echo (int)$a['id']; ?>">
<button class="btn btn-sm btn-outline-danger">Delete</button>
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
