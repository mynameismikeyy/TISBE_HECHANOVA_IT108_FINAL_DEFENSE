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

// Safeguards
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
} catch (Throwable $e) { /* ignore */ }

$messages = [];
$errors = [];

$courseId = (int)($_GET['course_id'] ?? 0);

// Actions: toggle module completion, set quiz passed, reset
$action = $_POST['action'] ?? '';
if ($action === 'toggle_complete') {
  $userId = (int)($_POST['user_id'] ?? 0);
  $courseId = (int)($_POST['course_id'] ?? 0);
  $moduleId = (int)($_POST['module_id'] ?? 0);
  if ($userId && $courseId && $moduleId) {
    $s = $pdo->prepare('SELECT id, completed FROM user_progress WHERE user_id = ? AND course_id = ? AND module_id = ?');
    $s->execute([$userId, $courseId, $moduleId]);
    $row = $s->fetch();
    if ($row) {
      $new = ((int)$row['completed'] === 1) ? 0 : 1;
      $pdo->prepare('UPDATE user_progress SET completed = ?, completed_at = CASE WHEN ?=1 THEN NOW() ELSE NULL END WHERE id = ?')->execute([$new, $new, (int)$row['id']]);
    } else {
      $pdo->prepare('INSERT INTO user_progress (user_id, module_id, course_id, completed, completed_at) VALUES (?,?,?,?, NOW())')->execute([$userId, $moduleId, $courseId, 1]);
    }
    $messages[] = 'Module completion toggled.';
  }
}

if ($action === 'mark_quiz') {
  $userId = (int)($_POST['user_id'] ?? 0);
  $courseId = (int)($_POST['course_id'] ?? 0);
  $moduleId = (int)($_POST['module_id'] ?? 0);
  $passed = (int)($_POST['passed'] ?? 0);
  if ($userId && $courseId && $moduleId) {
    $s = $pdo->prepare('SELECT id FROM user_progress WHERE user_id = ? AND course_id = ? AND module_id = ?');
    $s->execute([$userId, $courseId, $moduleId]);
    $row = $s->fetch();
    if ($row) {
      $pdo->prepare('UPDATE user_progress SET score = ? WHERE id = ?')->execute([$passed ? 1.00 : 0.00, (int)$row['id']]);
    } else {
      $pdo->prepare('INSERT INTO user_progress (user_id, module_id, course_id, completed, completed_at, score) VALUES (?,?,?,?, NOW(), ?)')->execute([$userId, $moduleId, $courseId, 0, $passed ? 1.00 : 0.00]);
    }
    $messages[] = 'Quiz status updated.';
  }
}

// Recompute enrollment progress when course selected
if ($courseId) {
  // total modules
  $t = $pdo->prepare('SELECT COUNT(*) AS c FROM modules WHERE course_id = ?');
  $t->execute([$courseId]);
  $total = (int)($t->fetch()['c'] ?? 0);
  if ($total > 0) {
    // for each enrolled user, update progress
    $e = $pdo->prepare('SELECT user_id FROM course_enrollments WHERE course_id = ?');
    $e->execute([$courseId]);
    foreach ($e->fetchAll() as $r) {
      $uid = (int)$r['user_id'];
      $d = $pdo->prepare('SELECT COUNT(*) AS c FROM user_progress WHERE user_id = ? AND course_id = ? AND completed = 1');
      $d->execute([$uid, $courseId]);
      $done = (int)($d->fetch()['c'] ?? 0);
      $percent = (int)floor(($done / $total) * 100);
      $pdo->prepare('UPDATE course_enrollments SET progress = ?, status = CASE WHEN ? = 100 THEN "completed" ELSE status END WHERE course_id = ? AND user_id = ?')->execute([$percent, $percent, $courseId, $uid]);
    }
  }
}

// Fetch dropdown lists
$courses = $pdo->query('SELECT id, title FROM courses ORDER BY created_at DESC')->fetchAll();
$students = [];
$modules = [];
$grid = [];
if ($courseId) {
  $s = $pdo->prepare('SELECT ce.user_id, u.first_name, u.last_name, ce.progress, ce.status FROM course_enrollments ce JOIN users u ON u.id = ce.user_id WHERE ce.course_id = ? ORDER BY u.last_name, u.first_name');
  $s->execute([$courseId]);
  $students = $s->fetchAll();
  $m = $pdo->prepare('SELECT * FROM modules WHERE course_id = ? ORDER BY order_number, id');
  $m->execute([$courseId]);
  $modules = $m->fetchAll();
  if ($students && $modules) {
    $inUsers = implode(',', array_fill(0, count($students), '?'));
    $userIds = array_map(fn($r) => (int)$r['user_id'], $students);
    $p = $pdo->prepare("SELECT user_id, module_id, completed, score FROM user_progress WHERE course_id = ? AND user_id IN ($inUsers)");
    $p->execute(array_merge([$courseId], $userIds));
    foreach ($p->fetchAll() as $row) {
      $grid[(int)$row['user_id']][(int)$row['module_id']] = $row;
    }
  }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin • Progress</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<link href="/Farmer_Training_Certification_Registry/assets/css/app.css" rel="stylesheet">
<style>
.page-header{background:linear-gradient(135deg,#2e7d32 0%,#66bb6a 60%,#a5d6a7 100%);color:#fff;border-radius:12px;padding:20px;margin-top:16px}
.badge-sm{font-size:.7rem}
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
  <div class="page-header d-flex justify-content-between align-items-center">
    <div class="h5 mb-0">Student Progress</div>
    <form method="get" class="d-flex">
      <select class="form-select me-2" name="course_id">
        <option value="">Select course…</option>
        <?php foreach ($courses as $c): ?>
          <option value="<?= (int)$c['id'] ?>" <?= $courseId===(int)$c['id']?'selected':'' ?>><?= htmlspecialchars($c['title'] ?? ('#'.(int)$c['id'])) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-outline-light" type="submit">Load</button>
    </form>
  </div>

  <?php if ($errors): ?><div class="alert alert-danger mt-3"><ul class="mb-0"><?php foreach($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <?php if ($messages): ?><div class="alert alert-success mt-3"><ul class="mb-0"><?php foreach($messages as $m): ?><li><?= htmlspecialchars($m) ?></li><?php endforeach; ?></ul></div><?php endif; ?>

  <?php if ($courseId && $students && $modules): ?>
    <div class="table-responsive mt-2">
      <table class="table table-sm align-middle">
        <thead>
          <tr>
            <th>Student</th>
            <?php foreach ($modules as $m): ?>
              <th><?= htmlspecialchars(mb_strimwidth($m['title'] ?: 'Module',0,16,'…')) ?></th>
            <?php endforeach; ?>
            <th>Progress</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($students as $s): $uid=(int)$s['user_id']; ?>
            <tr>
              <td><?= htmlspecialchars(($s['last_name'] ?? '').', '.($s['first_name'] ?? '')) ?></td>
              <?php foreach ($modules as $m): $mid=(int)$m['id']; $cell=$grid[$uid][$mid] ?? null; $done = $cell && (int)$cell['completed']===1; $passed = $cell && (float)$cell['score']>=1; ?>
                <td>
                  <form method="post" class="d-inline">
                    <input type="hidden" name="action" value="toggle_complete">
                    <input type="hidden" name="course_id" value="<?= (int)$courseId ?>">
                    <input type="hidden" name="user_id" value="<?= $uid ?>">
                    <input type="hidden" name="module_id" value="<?= $mid ?>">
                    <button class="btn btn-sm <?= $done?'btn-success':'btn-outline-secondary' ?>" title="Toggle complete">✅</button>
                  </form>
                  <form method="post" class="d-inline">
                    <input type="hidden" name="action" value="mark_quiz">
                    <input type="hidden" name="course_id" value="<?= (int)$courseId ?>">
                    <input type="hidden" name="user_id" value="<?= $uid ?>">
                    <input type="hidden" name="module_id" value="<?= $mid ?>">
                    <input type="hidden" name="passed" value="<?= $passed?0:1 ?>">
                    <button class="btn btn-sm <?= $passed?'btn-primary':'btn-outline-primary' ?>" title="Toggle quiz passed">Quiz</button>
                  </form>
                </td>
              <?php endforeach; ?>
              <td>
                <span class="badge bg-success badge-sm"><?= (int)$s['progress'] ?>%</span>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php elseif ($courseId): ?>
    <div class="text-muted mt-3">No students or modules for this course.</div>
  <?php endif; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
