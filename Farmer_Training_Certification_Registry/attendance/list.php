<?php
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/rbac.php';
requireRole(['admin','trainer','staff']);
$trainingId = (int)($_GET['training_id'] ?? 0);
$dateFrom = trim($_GET['from'] ?? '');
$dateTo = trim($_GET['to'] ?? '');
$params = [];
$sql = 'SELECT a.id, a.attended_at, a.method, t.title AS training_title, fu.first_name AS f_first, fu.last_name AS f_last, su.first_name AS s_first, su.last_name AS s_last FROM attendance a JOIN trainings t ON a.training_id = t.id JOIN users fu ON a.farmer_user_id = fu.id LEFT JOIN users su ON a.scanner_user_id = su.id';
$conds = [];
if ($trainingId) { $conds[] = 'a.training_id = ?'; $params[] = $trainingId; }
if ($dateFrom !== '') { $conds[] = 'a.attended_at >= ?'; $params[] = $dateFrom.' 00:00:00'; }
if ($dateTo !== '') { $conds[] = 'a.attended_at <= ?'; $params[] = $dateTo.' 23:59:59'; }
if ($conds) { $sql .= ' WHERE '.implode(' AND ', $conds); }
$sql .= ' ORDER BY a.attended_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();
$trainings = $pdo->query('SELECT id, title FROM trainings ORDER BY start_date DESC')->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Attendance Records</title>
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
<div class="page-header">
<div class="h4 mb-0">Attendance Records</div>
<div class="mt-2"><a class="btn btn-light" href="/Farmer_Training_Certification_Registry/dashboard.php">Back to Dashboard</a>
<a class="btn btn-outline-light ms-2" href="/Farmer_Training_Certification_Registry/attendance/export_csv.php?training_id=<?php echo (int)$trainingId; ?>&from=<?php echo urlencode($dateFrom); ?>&to=<?php echo urlencode($dateTo); ?>">Export CSV</a></div>
</div>
<form method="get" class="row g-2 mb-3">
<div class="col-md-4">
<select name="training_id" class="form-select">
<option value="0">All Trainings</option>
<?php foreach ($trainings as $t): ?>
<option value="<?php echo (int)$t['id']; ?>" <?php echo $trainingId===(int)$t['id']?'selected':''; ?>><?php echo htmlspecialchars($t['title']); ?></option>
<?php endforeach; ?>
</select>
</div>
<div class="col-md-3"><input type="date" name="from" class="form-control" value="<?php echo htmlspecialchars($dateFrom); ?>" placeholder="From"></div>
<div class="col-md-3"><input type="date" name="to" class="form-control" value="<?php echo htmlspecialchars($dateTo); ?>" placeholder="To"></div>
<div class="col-md-2"><button class="btn btn-success w-100">Filter</button></div>
</form>
<div class="table-responsive">
<table class="table table-striped">
<thead><tr><th>Training</th><th>Farmer</th><th>Method</th><th>Scanner</th><th>Time</th></tr></thead>
<tbody>
<?php foreach ($rows as $r): ?>
<tr>
<td><?php echo htmlspecialchars($r['training_title']); ?></td>
<td><?php echo htmlspecialchars($r['f_first'].' '.$r['f_last']); ?></td>
<td><?php echo htmlspecialchars($r['method']); ?></td>
<td><?php echo htmlspecialchars(($r['s_first'] ?? '').' '.($r['s_last'] ?? '')); ?></td>
<td><?php echo htmlspecialchars($r['attended_at']); ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<?php if (!$rows): ?><div class="text-muted">No records found</div><?php endif; ?>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
