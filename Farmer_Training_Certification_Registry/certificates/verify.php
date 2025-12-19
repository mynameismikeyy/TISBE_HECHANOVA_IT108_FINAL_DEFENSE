<?php
require_once __DIR__.'/../app/bootstrap.php';
$result = null;
$uuid = '';
$uuid = trim($_POST['uuid'] ?? ($_GET['uuid'] ?? ''));
if ($uuid !== '') {
    $stmt = $pdo->prepare('SELECT c.certificate_uuid, c.status, c.completion_date, t.title AS training_title, u.first_name, u.last_name FROM certificates c JOIN trainings t ON c.training_id = t.id JOIN users u ON c.farmer_user_id = u.id WHERE c.certificate_uuid = ?');
    $stmt->execute([$uuid]);
    $result = $stmt->fetch();
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Verify Certificate</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<link href="/Farmer_Training_Certification_Registry/assets/css/app.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
<div class="container">
<a class="navbar-brand" href="/Farmer_Training_Certification_Registry/index.php">Registry</a>
</div>
</nav>
<div class="container py-4">
<div class="page-header">
<div class="h4 mb-0">Verify Certificate</div>
<div class="mt-2"><a class="btn btn-light" href="/Farmer_Training_Certification_Registry/">Back to Home</a></div>
</div>
<form method="post" class="row g-3">
<div class="col-md-8">
<input type="text" name="uuid" class="form-control" placeholder="Enter certificate UUID" value="<?php echo htmlspecialchars($uuid); ?>" required>
</div>
<div class="col-md-4">
<button class="btn btn-success w-100" type="submit">Verify</button>
</div>
</form>
<?php if ($result): ?>
<div class="mt-4">
<div class="alert alert-<?php echo $result['status'] === 'issued' ? 'success' : 'warning'; ?>">
<div class="fw-bold">Status: <?php echo htmlspecialchars($result['status']); ?></div>
<div>Holder: <?php echo htmlspecialchars($result['first_name'].' '.$result['last_name']); ?></div>
<div>Training: <?php echo htmlspecialchars($result['training_title']); ?></div>
<div>Completion Date: <?php echo htmlspecialchars($result['completion_date']); ?></div>
</div>
</div>
<?php elseif ($_SERVER['REQUEST_METHOD'] === 'POST' || isset($_GET['uuid'])): ?>
<div class="mt-4 alert alert-danger">Certificate not found</div>
<?php endif; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
