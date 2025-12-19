<?php
require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/rbac.php';
require_once __DIR__ . '/../app/audit.php';
require_once __DIR__ . '/../app/csrf.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    http_response_code(404);
    echo 'Not found';
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM trainings WHERE id = ?');
$stmt->execute([$id]);
$t = $stmt->fetch();
if (!$t) {
    http_response_code(404);
    echo 'Not found';
    exit;
}

$roles = $_SESSION['roles'] ?? [];
$message = '';
$message_type = 'danger'; // Default message type

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $message = 'Invalid request';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'delete' && in_array('admin', $roles, true)) {
            $cnt = function (string $sql) use ($pdo, $id): int {
                $s = $pdo->prepare($sql);
                $s->execute([$id]);
                $r = $s->fetch();
                return (int)($r['c'] ?? 0);
            };
            $enCount = $cnt('SELECT COUNT(*) AS c FROM enrollments WHERE training_id = ?');
            $atCount = $cnt('SELECT COUNT(*) AS c FROM attendance WHERE training_id = ?');
            $matCount = $cnt('SELECT COUNT(*) AS c FROM materials WHERE training_id = ?');
            $certCount = $cnt('SELECT COUNT(*) AS c FROM certificates WHERE training_id = ?');
            if (($enCount + $atCount + $matCount + $certCount) > 0) {
                $message = 'Cannot delete: linked records exist (enrollments, attendance, materials, or certificates).';
            } else {
                $delMap = $pdo->prepare('DELETE FROM training_trainers WHERE training_id = ?');
                $delMap->execute([$id]);
                $del = $pdo->prepare('DELETE FROM trainings WHERE id = ?');
                $del->execute([$id]);
                logAction($pdo, (int)$_SESSION['user_id'], 'training_deleted', 'training', $id, 'title=' . $t['title']);
                header('Location: /Farmer_Training_Certification_Registry/trainings/index.php');
                exit;
            }
        } elseif ($action === 'apply' && in_array('farmer', $roles, true)) {
            $userId = (int)$_SESSION['user_id'];
            $exists = $pdo->prepare('SELECT id, status FROM enrollments WHERE training_id = ? AND farmer_user_id = ?');
            $exists->execute([$id, $userId]);
            $row = $exists->fetch();
            if ($row) {
                $js_alert = 'You already have an application with status: ' . $row['status'];
            } else {
                $insert = $pdo->prepare('INSERT INTO enrollments (training_id, farmer_user_id, status, applied_at) VALUES (?, ?, "pending", NOW())');
                $insert->execute([$id, $userId]);
                $message = 'Application submitted successfully!';
                $message_type = 'success';
                logAction($pdo, $userId, 'enrollment_applied', 'enrollment', $pdo->lastInsertId(), 'training_id=' . $id);
            }
        } elseif ($action === 'apply' || $action === 'delete') {
            $message = 'Permission denied.';
        }
    }
}

$trainers = $pdo->prepare('SELECT u.first_name, u.last_name FROM training_trainers tt JOIN users u ON tt.trainer_user_id = u.id WHERE tt.training_id = ?');
$trainers->execute([$id]);
$trainerRows = $trainers->fetchAll();

$materials = $pdo->prepare('SELECT title, file_path, uploaded_at FROM materials WHERE training_id = ? ORDER BY uploaded_at DESC');
$materials->execute([$id]);
$materialRows = $materials->fetchAll();

$enrollmentStatus = null;
if (isset($_SESSION['user_id']) && in_array('farmer', $roles, true)) {
    $stmt = $pdo->prepare('SELECT status FROM enrollments WHERE training_id = ? AND farmer_user_id = ?');
    $stmt->execute([$id, (int)$_SESSION['user_id']]);
    $result = $stmt->fetch();
    if ($result) {
        $enrollmentStatus = $result['status'];
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Training Details</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<link href="/Farmer_Training_Certification_Registry/assets/css/app.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
<div class="container">
<a class="navbar-brand" href="/Farmer_Training_Certification_Registry/farmers/index.php">Farming Training Center</a>
<div class="d-flex">
<a class="btn btn-light me-2" href="/Farmer_Training_Certification_Registry/trainings/index.php">Back</a>
<a class="btn btn-outline-light" href="/Farmer_Training_Certification_Registry/auth/<?php echo isset($_SESSION['user_id']) ? 'logout.php' : 'login.php'; ?>"><?php echo isset($_SESSION['user_id']) ? 'Logout' : 'Login'; ?></a>
</div>
</div>
</nav>
<div class="container py-4">
<?php if ($message): ?>
<div class="alert alert-<?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>
<div class="d-flex justify-content-between align-items-start mb-3">
<div>
<h1 class="h4 mb-1"><?php echo htmlspecialchars($t['title']); ?></h1>
<div class="text-muted"><?php echo htmlspecialchars($t['type']); ?> • <?php echo htmlspecialchars($t['location'] ?? ''); ?> • <?php echo htmlspecialchars($t['barangay'] ?? ''); ?></div>
</div>
<span class="badge bg-<?php echo $t['is_published'] ? 'success' : 'secondary'; ?>"><?php echo $t['is_published'] ? 'Published' : 'Draft'; ?></span>
</div>
<div class="row g-3">
<div class="col-md-8">
<div class="card">
<div class="card-body">
<div><strong>Schedule:</strong> <?php echo htmlspecialchars($t['start_date']); ?> to <?php echo htmlspecialchars($t['end_date']); ?></div>
<div class="mt-2"><strong>Description:</strong><br><?php echo nl2br(htmlspecialchars($t['description'] ?? '')); ?></div>
<div class="mt-2"><strong>Requirements:</strong><br><?php echo nl2br(htmlspecialchars($t['requirements'] ?? '')); ?></div>
</div>
</div>
<div class="card mt-3">
<div class="card-body">
<h5 class="card-title">Materials</h5>
<?php if (!$materialRows): ?>
<div class="text-muted">No materials uploaded</div>
<?php else: foreach ($materialRows as $m): ?>
<div class="d-flex justify-content-between align-items-center border-bottom py-2">
<div>
<div><?php echo htmlspecialchars($m['title']); ?></div>
<small class="text-muted">Uploaded: <?php echo htmlspecialchars($m['uploaded_at']); ?></small>
</div>
<a class="btn btn-sm btn-outline-success" href="/Farmer_Training_Certification_Registry/<?php echo htmlspecialchars($m['file_path']); ?>" target="_blank">Open</a>
</div>
<?php endforeach; endif; ?>
</div>
</div>
</div>
<div class="col-md-4">
<div class="card">
<div class="card-body">
<h5 class="card-title">Trainers</h5>
<?php if (!$trainerRows): ?>
<div class="text-muted">No trainers assigned</div>
<?php else: foreach ($trainerRows as $tr): ?>
<div><?php echo htmlspecialchars($tr['first_name'] . ' ' . $tr['last_name']); ?></div>
<?php endforeach; endif; ?>
</div>
</div>
<div class="card mt-3">
<div class="card-body">
<?php if (isset($_SESSION['user_id']) && in_array('farmer', $roles, true) && $t['is_published']): ?>
    <?php if ($enrollmentStatus): ?>
        <button type="button" class="btn btn-secondary w-100" disabled>
            Applied (<?php echo htmlspecialchars(ucfirst($enrollmentStatus)); ?>)
        </button>
    <?php else: ?>
        <button type="button" class="btn btn-success w-100" data-bs-toggle="modal" data-bs-target="#applyModal">Apply</button>
    <?php endif; ?>
<?php endif; ?>
<?php if (in_array('admin', $roles, true) || in_array('trainer', $roles, true) || in_array('staff', $roles, true)): ?>
<a class="btn btn-outline-secondary w-100 mb-2" href="/Farmer_Training_Certification_Registry/trainings/edit.php?id=<?php echo $t['id']; ?>">Edit</a>
<a class="btn btn-outline-secondary w-100 mb-2" href="/Farmer_Training_Certification_Registry/trainings/assign_trainers.php?training_id=<?php echo $t['id']; ?>">Assign Trainers</a>
<a class="btn btn-outline-secondary w-100" href="/Farmer_Training_Certification_Registry/materials/upload.php?training_id=<?php echo $t['id']; ?>">Upload Materials</a>
<a class="btn btn-outline-secondary w-100 mt-2" href="/Farmer_Training_Certification_Registry/materials/manage.php?training_id=<?php echo $t['id']; ?>">Manage Materials</a>
<a class="btn btn-outline-secondary w-100 mt-2" href="/Farmer_Training_Certification_Registry/attendance/list.php?training_id=<?php echo $t['id']; ?>">Attendance Records</a>
<a class="btn btn-outline-secondary w-100 mt-2" href="/Farmer_Training_Certification_Registry/enrollments/participants.php?training_id=<?php echo $t['id']; ?>">Participants</a>
<a class="btn btn-outline-secondary w-100 mt-2" href="/Farmer_Training_Certification_Registry/attendance/badges.php?training_id=<?php echo $t['id']; ?>">QR Badges</a>
<?php if (in_array('admin', $roles, true)): ?>
<form method="post" class="mt-3" onsubmit="return confirm('Delete this training? This cannot be undone.');">
<input type="hidden" name="_csrf" value="<?php echo csrf_token(); ?>">
<input type="hidden" name="action" value="delete">
<button type="submit" class="btn btn-danger w-100">Delete Training</button>
</form>
<?php endif; ?>
<?php endif; ?>
</div>
</div>
</div>
</div>
</div>

<!-- Apply Modal -->
<div class="modal fade" id="applyModal" tabindex="-1" aria-labelledby="applyModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="applyModalLabel">Apply to <?php echo htmlspecialchars($t['title']); ?></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <p>You are about to apply for this training. Do you want to proceed?</p>
      </div>
      <div class="modal-footer">
        <form method="post">
            <input type="hidden" name="_csrf" value="<?php echo csrf_token(); ?>">
            <input type="hidden" name="action" value="apply">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-success">Confirm Apply</button>
        </form>
      </div>
    </div>
  </div>
</div>

<?php if (isset($js_alert)): ?>
<script>
    alert('<?php echo addslashes($js_alert); ?>');
</script>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>