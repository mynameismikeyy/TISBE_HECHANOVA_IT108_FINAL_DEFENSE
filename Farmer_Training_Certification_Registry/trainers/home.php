<?php
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/rbac.php';
requireRole(['trainer','admin','staff']);
$authenticated = true;
$roles = $_SESSION['roles'] ?? [];
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>For Trainers</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<link href="/Farmer_Training_Certification_Registry/assets/css/app.css" rel="stylesheet">
<style>
.hero{background:linear-gradient(135deg,#2e7d32 0%,#66bb6a 60%,#a5d6a7 100%);color:#fff;border-radius:12px;padding:28px;margin-top:16px}
.btn-success{background-color:#2e7d32;border-color:#2e7d32}
.btn-success:hover{background-color:#256728;border-color:#256728}
.btn-outline-success{border-color:#2e7d32;color:#2e7d32}
.btn-outline-success:hover{background-color:#2e7d32;color:#fff}
</style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
<div class="container">
<a class="navbar-brand" href="/Farmer_Training_Certification_Registry/index.php">Registry</a>
<div class="d-flex">
<a class="btn btn-light me-2" href="/Farmer_Training_Certification_Registry/announcements/index.php">Announcements</a>
<a class="btn btn-outline-light" href="/Farmer_Training_Certification_Registry/auth/<?php echo $authenticated?'logout.php':'login.php'; ?>"><?php echo $authenticated?'Logout':'Login'; ?></a>
</div>
</div>
</nav>
<div class="container py-4">
<div class="hero">
<div class="h4 mb-1">For Trainers</div>
<div class="opacity-75">Create trainings, manage enrollments and attendance, and issue certificates.</div>
</div>
<div class="row g-3 mt-3">
<div class="col-md-4"><div class="card h-100"><div class="card-body">
<div class="fw-semibold mb-2">Trainings</div>
<div class="text-muted mb-3">Create, publish, and edit training programs.</div>
<a class="btn btn-success w-100" href="/Farmer_Training_Certification_Registry/trainings/index.php">Open</a>
<a class="btn btn-outline-success w-100 mt-2" href="/Farmer_Training_Certification_Registry/trainings/create.php">Create Training</a>
</div></div></div>
<div class="col-md-4"><div class="card h-100"><div class="card-body">
<div class="fw-semibold mb-2">Enrollments</div>
<div class="text-muted mb-3">Approve applications and mark completion.</div>
<a class="btn btn-outline-success w-100" href="/Farmer_Training_Certification_Registry/enrollments/manage.php">Manage</a>
</div></div></div>
<div class="col-md-4"><div class="card h-100"><div class="card-body">
<div class="fw-semibold mb-2">Attendance</div>
<div class="text-muted mb-3">Record attendance manually or via QR.</div>
<a class="btn btn-outline-success w-100" href="/Farmer_Training_Certification_Registry/attendance/record.php">Record</a>
</div></div></div>
<div class="col-md-4"><div class="card h-100"><div class="card-body">
<div class="fw-semibold mb-2">Certificates</div>
<div class="text-muted mb-3">Issue and manage certificates.</div>
<a class="btn btn-outline-success w-100" href="/Farmer_Training_Certification_Registry/certificates/issue.php">Issue</a>
<a class="btn btn-outline-success w-100 mt-2" href="/Farmer_Training_Certification_Registry/certificates/manage.php">Manage Status</a>
</div></div></div>
<div class="col-md-4"><div class="card h-100"><div class="card-body">
<div class="fw-semibold mb-2">Materials</div>
<div class="text-muted mb-3">Upload and manage training materials.</div>
<a class="btn btn-outline-success w-100" href="/Farmer_Training_Certification_Registry/materials/upload.php">Upload</a>
<a class="btn btn-outline-success w-100 mt-2" href="/Farmer_Training_Certification_Registry/materials/manage.php">Manage</a>
</div></div></div>
<div class="col-md-4"><div class="card h-100"><div class="card-body">
<div class="fw-semibold mb-2">Announcements</div>
<div class="text-muted mb-3">Publish updates for trainees.</div>
<a class="btn btn-outline-success w-100" href="/Farmer_Training_Certification_Registry/announcements/create.php">Publish</a>
<a class="btn btn-outline-success w-100 mt-2" href="/Farmer_Training_Certification_Registry/announcements/manage.php">Manage</a>
</div></div></div>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
