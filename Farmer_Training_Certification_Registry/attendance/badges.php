<?php
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/rbac.php';
requireRole(['admin','trainer','staff']);
$trainingId = (int)($_GET['training_id'] ?? 0);
if (!$trainingId) { http_response_code(400); echo 'Bad request'; exit; }
$tstmt = $pdo->prepare('SELECT id, title FROM trainings WHERE id = ?');
$tstmt->execute([$trainingId]);
$t = $tstmt->fetch();
if (!$t) { http_response_code(404); echo 'Not found'; exit; }
$stmt = $pdo->prepare('SELECT e.farmer_user_id, u.first_name, u.last_name FROM enrollments e JOIN users u ON e.farmer_user_id = u.id WHERE e.training_id = ? AND e.status = "approved" ORDER BY u.last_name, u.first_name');
$stmt->execute([$trainingId]);
$rows = $stmt->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>QR Badges</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<link href="/Farmer_Training_Certification_Registry/assets/css/app.css" rel="stylesheet">
<style>
.badge-card{width:280px;border:1px solid #ddd;border-radius:8px;padding:12px;margin:8px;display:inline-block;vertical-align:top}
.badge-name{font-weight:600;margin-bottom:8px}
.grid{display:flex;flex-wrap:wrap}
@media print {.no-print{display:none} .badge-card{page-break-inside:avoid}}
</style>
</head>
<body>
<div class="container py-4">
<div class="page-header no-print">
<div class="h5 mb-0">QR Badges • <?php echo htmlspecialchars($t['title']); ?></div>
<div class="mt-2"><a class="btn btn-light" href="/Farmer_Training_Certification_Registry/enrollments/participants.php?training_id=<?php echo (int)$trainingId; ?>">Back</a>
<button class="btn btn-outline-light ms-2" onclick="window.print()">Print</button></div>
</div>
<div class="grid" id="grid"></div>
</div>
<script src="https://cdn.jsdelivr.net/npm/qrcode@1.5.3/build/qrcode.min.js"></script>
<script>
const trainingId = <?php echo (int)$trainingId; ?>;
const participants = <?php echo json_encode(array_map(function($r){return ['id'=>(int)$r['farmer_user_id'],'name'=>$r['first_name'].' '.$r['last_name']];}, $rows)); ?>;
const grid = document.getElementById('grid');
participants.forEach(p=>{
  const card = document.createElement('div');
  card.className = 'badge-card';
  const name = document.createElement('div');
  name.className = 'badge-name';
  name.textContent = p.name;
  const canvas = document.createElement('canvas');
  card.appendChild(name);
  card.appendChild(canvas);
  grid.appendChild(card);
  const payload = `ATTEND:${trainingId}:${p.id}`;
  QRCode.toCanvas(canvas, payload, {width:240, margin:1}, function(){});
});
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
