<?php
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/rbac.php';
require_once __DIR__.'/../app/csrf.php';
requireRole(['admin','trainer','staff']);
$csrf = csrf_token();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>QR Attendance Scanner</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<link href="/Farmer_Training_Certification_Registry/assets/css/app.css" rel="stylesheet">
<style>
#preview{width:100%;max-width:640px;background:#000;border-radius:6px}
</style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
<div class="container">
<a class="navbar-brand" href="/Farmer_Training_Certification_Registry/index.php">Registry</a>
<div class="d-flex">
<a class="btn btn-light me-2" href="/Farmer_Training_Certification_Registry/attendance/list.php">Attendance</a>
<a class="btn btn-outline-light" href="/Farmer_Training_Certification_Registry/auth/logout.php">Logout</a>
</div>
</div>
</nav>
<div class="container py-4">
<h1 class="h4 mb-3">QR Attendance Scanner</h1>
<div class="mb-3 text-muted">Scan a QR with payload format: ATTEND:&lt;training_id&gt;:&lt;farmer_user_id&gt;</div>
<video id="preview" playsinline></video>
<div id="status" class="mt-3"></div>
<div class="mt-4">
<label class="form-label">Manual payload</label>
<div class="input-group">
<input id="manualPayload" type="text" class="form-control" placeholder="ATTEND:1:123">
<button id="submitManual" class="btn btn-success">Submit</button>
 </div>
</div>
</div>
<script>
const csrf = <?php echo json_encode($csrf); ?>;
async function submitPayload(payload){
  const s = document.getElementById('status');
  s.textContent = 'Submitting…';
  try{
    const res = await fetch('/Farmer_Training_Certification_Registry/attendance/qr_submit.php',{
      method:'POST',
      headers:{'Content-Type':'application/json'},
      body: JSON.stringify({payload, _csrf: csrf})
    });
    const data = await res.json();
    s.textContent = data.message || 'Done';
  }catch(e){ s.textContent = 'Network error'; }
}
document.getElementById('submitManual').addEventListener('click',()=>{
  const p = document.getElementById('manualPayload').value.trim();
  if(p) submitPayload(p);
});
</script>
<script type="module">
import QrScanner from 'https://unpkg.com/qr-scanner@1.4.2/qr-scanner.min.js';
QrScanner.WORKER_PATH = 'https://unpkg.com/qr-scanner@1.4.2/qr-scanner-worker.min.js';
const video = document.getElementById('preview');
const scanner = new QrScanner(video, result => {
  scanner.pause();
  submitPayload(result);
  setTimeout(()=>scanner.start(), 1200);
});
scanner.start().catch(()=>{
  document.getElementById('status').textContent = 'Camera access denied';
});
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
