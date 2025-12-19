<?php
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/rbac.php';
requireRole(['farmer']);
$userId = (int)($_SESSION['user_id'] ?? 0);

// Ensure minimal schema needed for Phase 1
try {
  // Add quiz_form_url to modules if missing
  $col = $pdo->prepare("SELECT COUNT(*) AS c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'modules' AND COLUMN_NAME = 'quiz_form_url'");
  $col->execute();
  $exists = (int)($col->fetch()['c'] ?? 0);
  if ($exists === 0) {
    $pdo->exec("ALTER TABLE modules ADD COLUMN quiz_form_url VARCHAR(500) NULL");
  }
} catch (Throwable $e) { /* ignore for runtime safety */ }

try {
  $pdo->exec("CREATE TABLE IF NOT EXISTS course_enrollments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT NOT NULL,
    user_id INT NOT NULL,
    status ENUM('enrolled','completed','dropped') DEFAULT 'enrolled',
    progress DECIMAL(5,2) DEFAULT 0.00,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_course_user (course_id, user_id),
    KEY (user_id),
    CONSTRAINT ce_course_fk FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    CONSTRAINT ce_user_fk FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
} catch (Throwable $e) { /* ignore for runtime safety */ }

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
} catch (Throwable $e) { /* ignore for runtime safety */ }

$messages = [];
$errors = [];

// Handle enrollment
if (($_POST['action'] ?? '') === 'enroll') {
  $courseId = (int)($_POST['course_id'] ?? 0);
  if ($courseId > 0) {
    try {
      $pdo->prepare('INSERT IGNORE INTO course_enrollments (course_id, user_id) VALUES (?,?)')->execute([$courseId, $userId]);
      $messages[] = 'Enrolled successfully.';
    } catch (Throwable $e) {
      $errors[] = 'Failed to enroll.';
    }
  }
}

// Search/filter
$q = trim($_GET['q'] ?? '');
$mine = isset($_GET['mine']) && $_GET['mine'] === '1';

// Fetch courses with module counts
$params = [];
$sql = "SELECT c.*, (SELECT COUNT(*) FROM modules m WHERE m.course_id = c.id) AS module_count FROM courses c";
$w = [];
if ($q !== '') { $w[] = 'c.title LIKE ?'; $params[] = '%'.$q.'%'; }
if ($mine) {
  $w[] = 'EXISTS (SELECT 1 FROM course_enrollments ce WHERE ce.course_id = c.id AND ce.user_id = ?)';
  $params[] = $userId;
}
if ($w) { $sql .= ' WHERE '.implode(' AND ', $w); }
$sql .= ' ORDER BY c.created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$courses = $stmt->fetchAll();

// Helper: get user progress for a course
function getCourseProgress(PDO $pdo, int $courseId, int $userId): array {
  $t = $pdo->prepare('SELECT COUNT(*) AS c FROM modules WHERE course_id = ?');
  $t->execute([$courseId]);
  $total = (int)($t->fetch()['c'] ?? 0);
  if ($total === 0) return ['completed'=>0,'total'=>0,'percent'=>0];
  $c = $pdo->prepare('SELECT COUNT(*) AS c FROM user_progress WHERE user_id = ? AND course_id = ? AND completed = 1');
  $c->execute([$userId, $courseId]);
  $done = (int)($c->fetch()['c'] ?? 0);
  $percent = (int)floor(($done / $total) * 100);
  return ['completed'=>$done,'total'=>$total,'percent'=>$percent];
}

// Prefetch enrollment statuses for efficiency
$enrollMap = [];
if ($courses) {
  $ids = array_map(fn($r) => (int)$r['id'], $courses);
  $in = implode(',', array_fill(0, count($ids), '?'));
  $e = $pdo->prepare("SELECT course_id, status, progress FROM course_enrollments WHERE user_id = ? AND course_id IN ($in)");
  $e->execute(array_merge([$userId], $ids));
  foreach ($e->fetchAll() as $row) { $enrollMap[(int)$row['course_id']] = $row; }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Courses</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<link href="/Farmer_Training_Certification_Registry/assets/css/app.css" rel="stylesheet">
<style>
.page-header{background:linear-gradient(135deg,#2e7d32 0%,#66bb6a 60%,#a5d6a7 100%);color:#fff;border-radius:12px;padding:20px;margin-top:16px}
.card{border:none;border-radius:16px;box-shadow:0 8px 20px rgba(46,125,50,0.1)}
.course-thumb{width:100%;height:140px;object-fit:cover;border-radius:12px}
</style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
  <div class="container">
    <a class="navbar-brand" href="/Farmer_Training_Certification_Registry/farmers/index.php">Farmer Training Center</a>
    <div class="d-flex">
      <a class="btn btn-light me-2" href="/Farmer_Training_Certification_Registry/farmers/index.php">Home</a>
      <a class="btn btn-outline-light" href="/Farmer_Training_Certification_Registry/auth/logout.php">Logout</a>
    </div>
  </div>
</nav>
<div class="container py-4">
  <div class="page-header d-flex align-items-center justify-content-between">
    <div class="h5 mb-0">Browse Courses</div>
    <form class="d-flex" method="get">
      <input type="text" class="form-control me-2" name="q" placeholder="Search courses" value="<?= htmlspecialchars($q) ?>">
      <div class="form-check form-check-inline me-2">
        <input class="form-check-input" type="checkbox" id="mine" name="mine" value="1" <?= $mine?'checked':'' ?>>
        <label class="form-check-label" for="mine">My Courses</label>
      </div>
      <button class="btn btn-outline-light" type="submit">Filter</button>
    </form>
  </div>

  <?php if ($errors): ?>
    <div class="alert alert-danger mt-3">
      <ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
    </div>
  <?php endif; ?>
  <?php if ($messages): ?>
    <div class="alert alert-success mt-3">
      <ul class="mb-0"><?php foreach ($messages as $m): ?><li><?= htmlspecialchars($m) ?></li><?php endforeach; ?></ul>
    </div>
  <?php endif; ?>

  <?php if (!$courses): ?>
    <div class="text-muted mt-3">No courses available.</div>
  <?php else: ?>
    <div class="row g-3 mt-2">
      <?php foreach ($courses as $c): ?>
        <?php $progress = getCourseProgress($pdo, (int)$c['id'], $userId); ?>
        <div class="col-12 col-md-6 col-lg-4">
          <div class="card h-100">
            <div class="card-body">
              <?php if (!empty($c['thumbnail'])): ?>
                <img class="course-thumb mb-2" src="<?= htmlspecialchars($c['thumbnail']) ?>" alt="thumbnail">
              <?php endif; ?>
              <div class="h6 mb-1"><?= htmlspecialchars($c['title'] ?? 'Untitled Course') ?></div>
              <?php if (!empty($c['description'])): ?>
                <div class="text-muted small mb-2"><?= htmlspecialchars(mb_strimwidth($c['description'],0,140,'…')) ?></div>
              <?php endif; ?>
              <div class="mb-2">
                <div class="progress" style="height:8px">
                  <div class="progress-bar bg-success" role="progressbar" style="width: <?= (int)$progress['percent'] ?>%" aria-valuenow="<?= (int)$progress['percent'] ?>" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
                <div class="small text-muted mt-1"><?= (int)$progress['completed'] ?> / <?= (int)$progress['total'] ?> modules completed</div>
              </div>
              <div class="d-flex">
                <?php $isEnrolled = isset($enrollMap[(int)$c['id']]); ?>
                <?php if (!$isEnrolled): ?>
                  <form method="post" class="me-2">
                    <input type="hidden" name="action" value="enroll">
                    <input type="hidden" name="course_id" value="<?= (int)$c['id'] ?>">
                    <button class="btn btn-success">Enroll</button>
                  </form>
                <?php endif; ?>
                <a class="btn btn-outline-success" href="/Farmer_Training_Certification_Registry/farmers/course.php?course_id=<?= (int)$c['id'] ?>"><?= $isEnrolled ? 'Continue' : 'Preview' ?></a>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
