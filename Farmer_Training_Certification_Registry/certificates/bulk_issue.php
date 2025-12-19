<?php
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/rbac.php';
require_once __DIR__.'/../app/audit.php';
require_once __DIR__.'/../app/csrf.php';
requireRole(['trainer','admin']);
function uuidv4(): string {
    $data = random_bytes(16);
    $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
    $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}
$message = '';
$details = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) { $message = 'Invalid request'; }
    $trainingId = (int)($_POST['training_id'] ?? 0);
    $completionDate = trim($_POST['completion_date'] ?? '');
    if (!$message && $trainingId && $completionDate) {
        $enrs = $pdo->prepare("SELECT e.farmer_user_id FROM enrollments e WHERE e.training_id = ? AND e.status = 'completed'");
        $enrs->execute([$trainingId]);
        $rows = $enrs->fetchAll();
        $issued = 0; $skipped = 0;
        foreach ($rows as $r) {
            $farmerId = (int)$r['farmer_user_id'];
            $exists = $pdo->prepare('SELECT id FROM certificates WHERE training_id = ? AND farmer_user_id = ? AND status = "issued"');
            $exists->execute([$trainingId, $farmerId]);
            if ($exists->fetch()) { $skipped++; continue; }
            $uuid = uuidv4();
            $pdfPath = '/certificates/files/'.$uuid.'.pdf';
            $qrPayload = '/Farmer_Training_Certification_Registry/certificates/verify.php?uuid='.$uuid;
            $ins = $pdo->prepare('INSERT INTO certificates (certificate_uuid, training_id, farmer_user_id, trainer_user_id, completion_date, pdf_path, qr_payload, status) VALUES (?, ?, ?, ?, ?, ?, ?, "issued")');
            $ins->execute([$uuid, $trainingId, $farmerId, (int)$_SESSION['user_id'], $completionDate, $pdfPath, $qrPayload]);
            $issued++;
            logAction($pdo, (int)$_SESSION['user_id'], 'certificate_issued_bulk', 'certificate', null, 'uuid='.$uuid.',training_id='.$trainingId.',farmer_user_id='.$farmerId);
        }
        $message = 'Bulk issuance complete: issued '.$issued.', skipped '.$skipped;
    }
}
$trainings = $pdo->query('SELECT id, title FROM trainings ORDER BY start_date DESC')->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Bulk Issue Certificates</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<link href="/Farmer_Training_Certification_Registry/assets/css/app.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
<div class="container">
<a class="navbar-brand" href="/Farmer_Training_Certification_Registry/index.php">Registry</a>
<div class="d-flex">
<a class="btn btn-light me-2" href="/Farmer_Training_Certification_Registry/certificates/manage.php">Manage Certificates</a>
<a class="btn btn-outline-light" href="/Farmer_Training_Certification_Registry/auth/logout.php">Logout</a>
</div>
</div>
</nav>
<div class="container py-4">
<div class="page-header"><div class="h4 mb-0">Bulk Issue Certificates</div></div>
<?php if ($message): ?><div class="alert alert-info"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
<form method="post" class="row g-3">
<input type="hidden" name="_csrf" value="<?php echo csrf_token(); ?>">
<div class="col-md-6">
<label class="form-label">Training</label>
<select name="training_id" class="form-select" required>
<option value="">Select training</option>
<?php foreach ($trainings as $t): ?>
<option value="<?php echo (int)$t['id']; ?>"><?php echo htmlspecialchars($t['title']); ?></option>
<?php endforeach; ?>
</select>
</div>
<div class="col-md-4">
<label class="form-label">Completion Date</label>
<input type="date" name="completion_date" class="form-control" required>
</div>
<div class="col-12">
<button class="btn btn-success" type="submit">Issue All Completed</button>
</div>
</form>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
