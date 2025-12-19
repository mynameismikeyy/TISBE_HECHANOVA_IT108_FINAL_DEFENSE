<?php
require_once __DIR__.'/../app/bootstrap.php';
$uuid = $_GET['uuid'] ?? '';
if ($uuid === '') { http_response_code(404); echo 'Certificate not found.'; exit; }

// Ensure table exists (Phase 1 safeguard)
try {
  $pdo->exec("CREATE TABLE IF NOT EXISTS course_certificates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    certificate_uuid CHAR(36) NOT NULL,
    course_id INT NOT NULL,
    user_id INT NOT NULL,
    status ENUM('issued','revoked') DEFAULT 'issued',
    completion_date DATE NOT NULL,
    pdf_path VARCHAR(255) DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY (certificate_uuid),
    KEY (course_id),
    KEY (user_id),
    CONSTRAINT cc_course_fk FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    CONSTRAINT cc_user_fk FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
} catch (Throwable $e) { /* ignore */ }

$stmt = $pdo->prepare('SELECT cc.*, c.title AS course_title, u.first_name, u.last_name FROM course_certificates cc JOIN courses c ON cc.course_id = c.id JOIN users u ON cc.user_id = u.id WHERE cc.certificate_uuid = ?');
$stmt->execute([$uuid]);
$row = $stmt->fetch();
if (!$row) { http_response_code(404); echo 'Certificate not found.'; exit; }
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Course Certificate</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<style>
body{background:#f7faf7;font-family:'Poppins',sans-serif}
.certificate{background:#fff;border-radius:16px;padding:30px;box-shadow:0 8px 20px rgba(46,125,50,0.1)}
.header{background:linear-gradient(135deg,#2e7d32 0%,#66bb6a 60%,#a5d6a7 100%);color:#fff;border-radius:12px;padding:16px;text-align:center;margin-bottom:16px}
</style>
</head>
<body>
<div class="container py-4">
  <div class="certificate">
    <div class="header"><div class="h5 mb-0">Certificate of Completion</div></div>
    <p>This is to certify that</p>
    <h3 class="fw-bold"><?= htmlspecialchars(($row['first_name'] ?? '').' '.($row['last_name'] ?? '')) ?></h3>
    <p>has successfully completed the course</p>
    <h4 class="text-success fw-semibold mb-3">“<?= htmlspecialchars($row['course_title'] ?? '') ?>”</h4>
    <p>Completion Date: <strong><?= htmlspecialchars($row['completion_date'] ?? '') ?></strong></p>
    <p>Certificate ID: <code><?= htmlspecialchars($row['certificate_uuid'] ?? '') ?></code></p>
    <div class="mt-3">
      <?php if (!empty($row['pdf_path'])): ?>
        <a class="btn btn-success" href="<?= htmlspecialchars($row['pdf_path']) ?>" target="_blank" rel="noopener">Download PDF</a>
      <?php else: ?>
        <button class="btn btn-outline-secondary" disabled>PDF not available</button>
      <?php endif; ?>
      <a class="btn btn-outline-success ms-2" href="/Farmer_Training_Certification_Registry/farmers/courses.php">Back to Courses</a>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
