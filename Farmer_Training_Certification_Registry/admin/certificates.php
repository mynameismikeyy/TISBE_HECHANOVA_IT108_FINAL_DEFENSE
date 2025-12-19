<?php
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/rbac.php';
requireAuth();
$roles = $_SESSION['roles'] ?? [];
if (!(in_array('admin',$roles,true) || in_array('staff',$roles,true))) {
  header('Location: /Farmer_Training_Certification_Registry/dashboard.php');
  exit;
}

// Ensure table exists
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

$messages = [];
$errors = [];

function uuidv4(): string {
  $data = random_bytes(16);
  $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
  $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
  return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

$action = $_POST['action'] ?? '';
if ($action === 'issue') {
  $courseId = (int)($_POST['course_id'] ?? 0);
  $userId = (int)($_POST['user_id'] ?? 0);
  $date = trim($_POST['completion_date'] ?? '');
  if ($courseId && $userId && $date) {
    $uuid = uuidv4();
    $stmt = $pdo->prepare('INSERT INTO course_certificates (certificate_uuid, course_id, user_id, completion_date) VALUES (?,?,?,?)');
    $stmt->execute([$uuid, $courseId, $userId, $date]);
    $messages[] = 'Certificate issued.';
  } else {
    $errors[] = 'All fields are required.';
  }
}
if ($action === 'revoke') {
  $id = (int)($_POST['id'] ?? 0);
  if ($id) {
    $pdo->prepare("UPDATE course_certificates SET status='revoked' WHERE id = ?")->execute([$id]);
    $messages[] = 'Certificate revoked.';
  }
}

// Data for forms
$courses = $pdo->query('SELECT id, title FROM courses ORDER BY created_at DESC')->fetchAll();
$users = $pdo->query('SELECT id, first_name, last_name FROM users WHERE is_active = 1 ORDER BY last_name, first_name')->fetchAll();

// List certificates
$list = $pdo->query('SELECT cc.*, c.title AS course_title, u.first_name, u.last_name FROM course_certificates cc JOIN courses c ON c.id = cc.course_id JOIN users u ON u.id = cc.user_id ORDER BY cc.created_at DESC')->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin • Course Certificates</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<link href="/Farmer_Training_Certification_Registry/assets/css/app.css" rel="stylesheet">
<style>
.page-header{background:linear-gradient(135deg,#2e7d32 0%,#66bb6a 60%,#a5d6a7 100%);color:#fff;border-radius:12px;padding:20px;margin-top:16px}
</style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
  <div class="container">
    <a class="navbar-brand" href="/Farmer_Training_Certification_Registry/dashboard.php">Registry • Admin</a>
    <div class="d-flex">
      <a class="btn btn-light me-2" href="/Farmer_Training_Certification_Registry/dashboard.php">Dashboard</a>
      <a class="btn btn-outline-light" href="/Farmer_Training_Certification_Registry/auth/logout.php">Logout</a>
    </div>
  </div>
</nav>
<div class="container py-4">
  <div class="page-header"><div class="h5 mb-0">Course Certificates</div></div>

  <?php if ($errors): ?><div class="alert alert-danger mt-3"><ul class="mb-0"><?php foreach($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <?php if ($messages): ?><div class="alert alert-success mt-3"><ul class="mb-0"><?php foreach($messages as $m): ?><li><?= htmlspecialchars($m) ?></li><?php endforeach; ?></ul></div><?php endif; ?>

  <div class="card mt-3">
    <div class="card-body">
      <div class="h6 mb-2">Issue Certificate</div>
      <form method="post" class="row g-2 align-items-end">
        <input type="hidden" name="action" value="issue">
        <div class="col-md-4">
          <label class="form-label">Course</label>
          <select class="form-select" name="course_id" required>
            <option value="">Select…</option>
            <?php foreach ($courses as $c): ?>
              <option value="<?= (int)$c['id'] ?>"><?= htmlspecialchars($c['title'] ?? ('#'.(int)$c['id'])) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">User</label>
          <select class="form-select" name="user_id" required>
            <option value="">Select…</option>
            <?php foreach ($users as $u): ?>
              <option value="<?= (int)$u['id'] ?>"><?= htmlspecialchars(($u['last_name'] ?? '').', '.($u['first_name'] ?? '')) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">Completion Date</label>
          <input class="form-control" type="date" name="completion_date" required>
        </div>
        <div class="col-md-1">
          <button class="btn btn-success w-100" type="submit">Issue</button>
        </div>
      </form>
    </div>
  </div>

  <div class="card mt-3">
    <div class="card-body">
      <div class="h6 mb-2">Issued Certificates</div>
      <?php if (!$list): ?>
        <div class="text-muted">No course certificates yet.</div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-sm align-middle">
            <thead><tr><th>Certificate ID</th><th>Course</th><th>User</th><th>Status</th><th>Completion</th><th>Actions</th></tr></thead>
            <tbody>
              <?php foreach ($list as $r): ?>
                <tr>
                  <td><code><?= htmlspecialchars($r['certificate_uuid']) ?></code></td>
                  <td><?= htmlspecialchars($r['course_title'] ?? '') ?></td>
                  <td><?= htmlspecialchars(($r['last_name'] ?? '').', '.($r['first_name'] ?? '')) ?></td>
                  <td><span class="badge bg-<?= ($r['status']==='issued')?'success':'secondary' ?>"><?= htmlspecialchars($r['status']) ?></span></td>
                  <td><?= htmlspecialchars($r['completion_date'] ?? '') ?></td>
                  <td>
                    <a class="btn btn-sm btn-outline-success" target="_blank" href="/Farmer_Training_Certification_Registry/certificates/course.php?uuid=<?= urlencode($r['certificate_uuid']) ?>">Open</a>
                    <?php if ($r['status'] === 'issued'): ?>
                    <form method="post" class="d-inline" onsubmit="return confirm('Revoke this certificate?')">
                      <input type="hidden" name="action" value="revoke">
                      <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                      <button class="btn btn-sm btn-outline-danger" type="submit">Revoke</button>
                    </form>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
