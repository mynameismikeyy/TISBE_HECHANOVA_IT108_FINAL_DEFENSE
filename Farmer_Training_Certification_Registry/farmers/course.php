<?php
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/rbac.php';
requireRole(['farmer']);
$userId = (int)($_SESSION['user_id'] ?? 0);

// Ensure minimal schema (same as catalog)
try {
  $col = $pdo->prepare("SELECT COUNT(*) AS c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'modules' AND COLUMN_NAME = 'quiz_form_url'");
  $col->execute();
  if ((int)($col->fetch()['c'] ?? 0) === 0) {
    $pdo->exec("ALTER TABLE modules ADD COLUMN quiz_form_url VARCHAR(500) NULL");
  }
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

$courseId = (int)($_GET['course_id'] ?? 0);
if ($courseId <= 0) { header('Location: /Farmer_Training_Certification_Registry/farmers/courses.php'); exit; }

// Ensure enrollment exists for user (soft enroll on open)
$pdo->prepare('INSERT IGNORE INTO course_enrollments (course_id, user_id) VALUES (?,?)')->execute([$courseId, $userId]);

// Load course and modules
$cStmt = $pdo->prepare('SELECT * FROM courses WHERE id = ?');
$cStmt->execute([$courseId]);
$course = $cStmt->fetch();
if (!$course) { header('Location: /Farmer_Training_Certification_Registry/farmers/courses.php'); exit; }

$mStmt = $pdo->prepare('SELECT * FROM modules WHERE course_id = ? ORDER BY order_number, id');
$mStmt->execute([$courseId]);
$modules = $mStmt->fetchAll();
$totalModules = count($modules);

// Handle actions
$messages = [];
$errors = [];

if (($_POST['action'] ?? '') === 'mark_complete') {
  $moduleId = (int)($_POST['module_id'] ?? 0);
  // Sanity: verify module belongs to course
  $ok = false;
  foreach ($modules as $m) { if ((int)$m['id'] === $moduleId) { $ok = true; break; } }
  if ($ok) {
    // Upsert user_progress
    $sel = $pdo->prepare('SELECT id FROM user_progress WHERE user_id = ? AND course_id = ? AND module_id = ?');
    $sel->execute([$userId, $courseId, $moduleId]);
    $row = $sel->fetch();
    if ($row) {
      $pdo->prepare('UPDATE user_progress SET completed = 1, completed_at = NOW() WHERE id = ?')->execute([(int)$row['id']]);
    } else {
      $pdo->prepare('INSERT INTO user_progress (user_id, module_id, course_id, completed, completed_at) VALUES (?,?,?,?,NOW())')->execute([$userId, $moduleId, $courseId, 1]);
    }
    $messages[] = 'Module marked as complete.';
  }
}

// Progress calc and enrollment progress update
$doneStmt = $pdo->prepare('SELECT COUNT(*) AS c FROM user_progress WHERE user_id = ? AND course_id = ? AND completed = 1');
$doneStmt->execute([$userId, $courseId]);
$completed = (int)($doneStmt->fetch()['c'] ?? 0);
$percent = $totalModules > 0 ? (int)floor(($completed / $totalModules) * 100) : 0;
$pdo->prepare('UPDATE course_enrollments SET progress = ?, status = CASE WHEN ? = 100 THEN "completed" ELSE status END WHERE user_id = ? AND course_id = ?')->execute([$percent, $percent, $userId, $courseId]);

// Determine current module
$currentModuleId = (int)($_GET['module_id'] ?? 0);
if ($currentModuleId <= 0 && $modules) { $currentModuleId = (int)$modules[0]['id']; }
$current = null; $idx = -1;
foreach ($modules as $i => $m) { if ((int)$m['id'] === $currentModuleId) { $current = $m; $idx = $i; break; } }
$prevId = ($idx > 0) ? (int)$modules[$idx-1]['id'] : 0;
$nextId = ($idx >= 0 && $idx < $totalModules-1) ? (int)$modules[$idx+1]['id'] : 0;

function statusIcon(PDO $pdo, int $userId, int $courseId, int $moduleId): string {
  $s = $pdo->prepare('SELECT completed FROM user_progress WHERE user_id = ? AND course_id = ? AND module_id = ?');
  $s->execute([$userId, $courseId, $moduleId]);
  $row = $s->fetch();
  if ($row && (int)$row['completed'] === 1) return '✅';
  return '🔄';
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars($course['title'] ?? 'Course') ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<link href="/Farmer_Training_Certification_Registry/assets/css/app.css" rel="stylesheet">
<style>
.page-header{background:linear-gradient(135deg,#2e7d32 0%,#66bb6a 60%,#a5d6a7 100%);color:#fff;border-radius:12px;padding:20px;margin-top:16px}
.card{border:none;border-radius:16px;box-shadow:0 8px 20px rgba(46,125,50,0.1)}
.embed-wrapper{position:relative;padding-top:56.25%;border-radius:12px;overflow:hidden;background:#eef6ee}
.embed-wrapper iframe{position:absolute;top:0;left:0;width:100%;height:100%;border:0}
.module-link{display:flex;align-items:center;justify-content:space-between;padding:8px 10px;border-radius:8px;text-decoration:none;color:inherit}
.module-link.active{background:#e8f5e9}
.progress-small{height:8px}
</style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
  <div class="container">
    <a class="navbar-brand" href="/Farmer_Training_Certification_Registry/farmers/index.php">Farmer Training Center</a>
    <div class="d-flex">
      <a class="btn btn-light me-2" href="/Farmer_Training_Certification_Registry/farmers/courses.php">Courses</a>
      <a class="btn btn-outline-light" href="/Farmer_Training_Certification_Registry/auth/logout.php">Logout</a>
    </div>
  </div>
</nav>
<div class="container py-4">
  <div class="page-header d-flex align-items-center justify-content-between">
    <div>
      <div class="h5 mb-0"><?= htmlspecialchars($course['title'] ?? 'Course') ?></div>
      <?php if (!empty($course['description'])): ?><div class="small opacity-75"><?= htmlspecialchars(mb_strimwidth($course['description'],0,120,'…')) ?></div><?php endif; ?>
    </div>
    <div style="min-width:220px">
      <div class="progress progress-small">
        <div class="progress-bar bg-success" style="width: <?= (int)$percent ?>%"></div>
      </div>
      <div class="small text-end text-muted mt-1"><?= (int)$completed ?>/<?= (int)$totalModules ?> completed</div>
    </div>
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

  <div class="row g-3 mt-1">
    <div class="col-md-3">
      <div class="card">
        <div class="card-body">
          <div class="fw-semibold mb-2">Modules</div>
          <?php if (!$modules): ?>
            <div class="text-muted">No modules yet.</div>
          <?php else: ?>
            <div class="list-group list-group-flush">
              <?php foreach ($modules as $m): ?>
                <?php $active = ((int)$m['id'] === $currentModuleId); ?>
                <a class="list-group-item module-link <?= $active?'active':'' ?>" href="/Farmer_Training_Certification_Registry/farmers/course.php?course_id=<?= (int)$courseId ?>&module_id=<?= (int)$m['id'] ?>">
                  <span class="me-2"><?= htmlspecialchars(mb_strimwidth($m['title'] ?: 'Module', 0, 40, '…')) ?></span>
                  <span><?= statusIcon($pdo, $userId, $courseId, (int)$m['id']) ?></span>
                </a>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <div class="col-md-9">
      <div class="card">
        <div class="card-body">
          <?php if (!$current): ?>
            <div class="text-muted">Select a module from the left.</div>
          <?php else: ?>
            <div class="h6 mb-2"><?= htmlspecialchars($current['title'] ?: 'Module') ?></div>
            <div class="embed-wrapper mb-3">
              <?php if (!empty($current['ppt_file'])): ?>
                <iframe src="<?= htmlspecialchars($current['ppt_file']) ?>" allowfullscreen loading="lazy"></iframe>
              <?php else: ?>
                <div class="d-flex align-items-center justify-content-center h-100 text-muted">No Slides URL set for this module.</div>
              <?php endif; ?>
            </div>
            <div class="d-flex flex-wrap">
              <form method="post" class="me-2 mb-2">
                <input type="hidden" name="action" value="mark_complete">
                <input type="hidden" name="module_id" value="<?= (int)$currentModuleId ?>">
                <button class="btn btn-success">Mark Complete</button>
              </form>
              <?php if (!empty($current['quiz_form_url'])): ?>
                <a class="btn btn-outline-success me-2 mb-2" target="_blank" rel="noopener" href="<?= htmlspecialchars($current['quiz_form_url']) ?>">Take Quiz</a>
              <?php else: ?>
                <button class="btn btn-outline-secondary me-2 mb-2" disabled>No Quiz</button>
              <?php endif; ?>
              <?php if ($prevId): ?>
                <a class="btn btn-light me-2 mb-2" href="/Farmer_Training_Certification_Registry/farmers/course.php?course_id=<?= (int)$courseId ?>&module_id=<?= (int)$prevId ?>">Previous</a>
              <?php endif; ?>
              <?php if ($nextId): ?>
                <a class="btn btn-light mb-2" href="/Farmer_Training_Certification_Registry/farmers/course.php?course_id=<?= (int)$courseId ?>&module_id=<?= (int)$nextId ?>">Next</a>
              <?php endif; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
