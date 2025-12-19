<?php
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/rbac.php';
requireAuth();
$roles = $_SESSION['roles'] ?? [];
$userId = (int)($_SESSION['user_id'] ?? 0);

// Create tables if they don't exist

$pdo->exec("CREATE TABLE IF NOT EXISTS course_quizzes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  course_id INT NOT NULL,
  question TEXT NOT NULL,
  option_a VARCHAR(500) NOT NULL,
  option_b VARCHAR(500) NOT NULL,
  option_c VARCHAR(500) NOT NULL,
  option_d VARCHAR(500) NOT NULL,
  correct_option ENUM('a','b','c','d') NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_cq_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

$pdo->exec("CREATE TABLE IF NOT EXISTS course_attempts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  course_id INT NOT NULL,
  user_id INT NOT NULL,
  score INT NOT NULL,
  total INT NOT NULL,
  passed TINYINT(1) NOT NULL DEFAULT 0,
  attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_ca_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

$errors = [];
$messages = [];

function isAdminLike(array $roles): bool {
  return in_array('admin', $roles, true) || in_array('staff', $roles, true);
}

// Handle admin actions
if (isAdminLike($roles)) {
  // Create course
  if (($_POST['action'] ?? '') === 'create_course') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($title === '') {
      $errors[] = 'Title is required.';
    }

    // First, create the course (consistent with existing schema)
    $courseId = 0;
    if (!$errors) {
      $stmt = $pdo->prepare('INSERT INTO courses (title, description, created_at) VALUES (?,?,NOW())');
      $stmt->execute([$title, $description]);
      $courseId = (int)$pdo->lastInsertId();
    }

    // Optional: handle material upload into modules table
    if ($courseId && !empty($_FILES['ppt']['name'])) {
      $allowed = ['ppt', 'pptx', 'pdf'];
      $ext = strtolower(pathinfo($_FILES['ppt']['name'], PATHINFO_EXTENSION));
      if (!in_array($ext, $allowed, true)) {
        $errors[] = 'Invalid file type. Allowed: .ppt, .pptx, .pdf';
      } elseif ($_FILES['ppt']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Upload error.';
      } else {
        $uploadDir = __DIR__.'/../uploads/courses';
        if (!is_dir($uploadDir)) { @mkdir($uploadDir, 0775, true); }
        $filename = uniqid('course_', true).'.'.$ext;
        $dest = $uploadDir.'/'.$filename;
        if (!move_uploaded_file($_FILES['ppt']['tmp_name'], $dest)) {
          $errors[] = 'Failed to move uploaded file.';
        } else {
          $webPath = '/Farmer_Training_Certification_Registry/uploads/courses/'.$filename;
          $m = $pdo->prepare('INSERT INTO modules (course_id, title, ppt_file, order_number) VALUES (?,?,?,?)');
          $m->execute([$courseId, 'Course Material', $webPath, 1]);
        }
      }
    }

    if ($courseId && !$errors) {
      $messages[] = 'Course created successfully.';
    }
  }

  // Add quiz question
  if (($_POST['action'] ?? '') === 'add_question') {
    $courseId = (int)($_POST['course_id'] ?? 0);
    $question = trim($_POST['question'] ?? '');
    $a = trim($_POST['option_a'] ?? '');
    $b = trim($_POST['option_b'] ?? '');
    $c = trim($_POST['option_c'] ?? '');
    $d = trim($_POST['option_d'] ?? '');
    $correct = $_POST['correct_option'] ?? '';

    if (!$courseId || $question === '' || $a === '' || $b === '' || $c === '' || $d === '' || !in_array($correct, ['a','b','c','d'], true)) {
      $errors[] = 'All fields are required for the question.';
    } else {
      $stmt = $pdo->prepare('INSERT INTO course_quizzes (course_id, question, option_a, option_b, option_c, option_d, correct_option) VALUES (?,?,?,?,?,?,?)');
      $stmt->execute([$courseId, $question, $a, $b, $c, $d, $correct]);
      $messages[] = 'Question added.';
    }
  }

  // Delete question
  if (($_POST['action'] ?? '') === 'delete_question') {
    $qid = (int)($_POST['question_id'] ?? 0);
    if ($qid) {
      $pdo->prepare('DELETE FROM course_quizzes WHERE id = ?')->execute([$qid]);
      $messages[] = 'Question deleted.';
    }
  }
}

// Handle learner quiz submission
if (($_POST['action'] ?? '') === 'submit_quiz') {
  $courseId = (int)($_POST['course_id'] ?? 0);
  $answers = $_POST['answers'] ?? [];
  if ($courseId) {
    $qStmt = $pdo->prepare('SELECT id, correct_option FROM course_quizzes WHERE course_id = ? ORDER BY id');
    $qStmt->execute([$courseId]);
    $questions = $qStmt->fetchAll();
    $total = count($questions);
    $score = 0;
    foreach ($questions as $q) {
      $qid = (int)$q['id'];
      $correct = $q['correct_option'];
      $given = $answers[$qid] ?? null;
      if ($given && $given === $correct) { $score++; }
    }
    $passed = $total > 0 && ($score / $total) >= 0.7 ? 1 : 0;
    $i = $pdo->prepare('INSERT INTO course_attempts (course_id, user_id, score, total, passed) VALUES (?,?,?,?,?)');
    $i->execute([$courseId, $userId, $score, $total, $passed]);
    $messages[] = 'Quiz submitted. Score: '.$score.' / '.$total.($passed ? ' (Passed)' : ' (Failed)');
  }
}

// Fetch data
$courses = $pdo->query('SELECT * FROM courses ORDER BY created_at DESC')->fetchAll();

$viewAttemptsFor = isset($_GET['view_attempts']) ? (int)$_GET['view_attempts'] : 0;
$attempts = [];
if ($viewAttemptsFor) {
  $stmt = $pdo->prepare('SELECT ca.*, u.first_name, u.last_name FROM course_attempts ca JOIN users u ON ca.user_id = u.id WHERE ca.course_id = ? ORDER BY ca.attempted_at DESC');
  $stmt->execute([$viewAttemptsFor]);
  $attempts = $stmt->fetchAll();
}

$mode = $_GET['mode'] ?? '';
$takeCourseId = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;
$takeCourse = null;
$takeQuestions = [];
$takeModules = [];
if ($mode === 'take' && $takeCourseId) {
  $s = $pdo->prepare('SELECT * FROM courses WHERE id = ?');
  $s->execute([$takeCourseId]);
  $takeCourse = $s->fetch();
  if ($takeCourse) {
    $ms = $pdo->prepare('SELECT * FROM modules WHERE course_id = ? ORDER BY order_number, id');
    $ms->execute([$takeCourseId]);
    $takeModules = $ms->fetchAll();

    $qs = $pdo->prepare('SELECT * FROM course_quizzes WHERE course_id = ? ORDER BY id');
    $qs->execute([$takeCourseId]);
    $takeQuestions = $qs->fetchAll();
  }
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
</style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
  <div class="container">
    <a class="navbar-brand" href="/Farmer_Training_Certification_Registry/dashboard.php">Registry</a>
    <div class="d-flex">
      <a class="btn btn-light me-2" href="/Farmer_Training_Certification_Registry/dashboard.php">Dashboard</a>
      <a class="btn btn-outline-light" href="/Farmer_Training_Certification_Registry/auth/logout.php">Logout</a>
    </div>
  </div>
</nav>
<div class="container py-4">
  <div class="page-header"><div class="h4 mb-0">Courses</div></div>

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

  <?php if ($mode === 'take' && $takeCourse): ?>
    <div class="card mt-3">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center">
          <div class="h5 mb-0"><?= htmlspecialchars($takeCourse['title']) ?></div>
          <a class="btn btn-outline-success" href="/Farmer_Training_Certification_Registry/courses/index.php">Back to Courses</a>
        </div>
        <p class="text-muted mt-2"><?= nl2br(htmlspecialchars($takeCourse['description'])) ?></p>
        <?php if ($takeModules): ?>
          <div class="mt-2">
            <?php foreach ($takeModules as $m): ?>
              <?php if (!empty($m['ppt_file'])): ?>
                <div class="mb-2">
                  <a class="btn btn-success" href="<?= htmlspecialchars($m['ppt_file']) ?>" target="_blank" rel="noopener">
                    <?= htmlspecialchars($m['title'] ?: 'Material') ?>
                  </a>
                </div>
              <?php endif; ?>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="text-muted">No material attached.</div>
        <?php endif; ?>

        <hr>
        <div class="h6">Quiz</div>
        <?php if (!$takeQuestions): ?>
          <div class="text-muted">No quiz available for this course.</div>
        <?php else: ?>
          <form method="post" class="mt-2">
            <input type="hidden" name="action" value="submit_quiz">
            <input type="hidden" name="course_id" value="<?= (int)$takeCourse['id'] ?>">
            <?php foreach ($takeQuestions as $idx => $q): ?>
              <div class="mb-3">
                <div class="fw-semibold mb-1">Q<?= $idx+1 ?>. <?= htmlspecialchars($q['question']) ?></div>
                <?php foreach (['a','b','c','d'] as $opt): $label = $q['option_'.$opt]; ?>
                  <div class="form-check">
                    <input class="form-check-input" type="radio" name="answers[<?= (int)$q['id'] ?>]" id="q<?= (int)$q['id'] ?>_<?= $opt ?>" value="<?= $opt ?>">
                    <label class="form-check-label" for="q<?= (int)$q['id'] ?>_<?= $opt ?>"><?= htmlspecialchars($label) ?></label>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endforeach; ?>
            <button type="submit" class="btn btn-success">Submit Quiz</button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  <?php else: ?>

    <?php if (isAdminLike($roles)): ?>
      <div class="card mt-3">
        <div class="card-body">
          <div class="h5">Create Course</div>
          <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="action" value="create_course">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label">Title</label>
                <input class="form-control" type="text" name="title" required>
              </div>
              <div class="col-md-6">
                <label class="form-label">Material (PPT/PPTX/PDF)</label>
                <input class="form-control" type="file" name="ppt" accept=".ppt,.pptx,.pdf">
              </div>
              <div class="col-12">
                <label class="form-label">Description</label>
                <textarea class="form-control" name="description" rows="3"></textarea>
              </div>
            </div>
            <button class="btn btn-success mt-3" type="submit">Save Course</button>
          </form>
        </div>
      </div>
    <?php endif; ?>

    <div class="card mt-3">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center">
          <div class="h5 mb-0">All Courses</div>
        </div>
        <?php if (!$courses): ?>
          <div class="text-muted">No courses created yet.</div>
        <?php else: ?>
          <div class="list-group list-group-flush mt-2">
            <?php foreach ($courses as $c): ?>
              <div class="list-group-item">
                <div class="d-flex justify-content-between align-items-center">
                  <div>
                    <div class="fw-bold"><?= htmlspecialchars($c['title']) ?></div>
                    <?php if (!empty($c['description'])): ?><div class="text-muted small"><?= htmlspecialchars(mb_strimwidth($c['description'],0,120,'…')) ?></div><?php endif; ?>
                    <?php
                      $mc = $pdo->prepare('SELECT COUNT(*) AS c FROM modules WHERE course_id = ?');
                      $mc->execute([ (int)$c['id'] ]);
                      $modCount = (int)($mc->fetch()['c'] ?? 0);
                    ?>
                    <?php if ($modCount > 0): ?><div class="small text-muted"><?= $modCount ?> module<?= $modCount>1?'s':'' ?> attached</div><?php endif; ?>
                  </div>
                  <div class="d-flex align-items-center">
                    <a class="btn btn-outline-success me-2" href="/Farmer_Training_Certification_Registry/courses/index.php?mode=take&course_id=<?= (int)$c['id'] ?>">Open as Learner</a>
                    <?php if (isAdminLike($roles)): ?>
                      <a class="btn btn-success me-2" href="#" data-bs-toggle="collapse" data-bs-target="#qform_<?= (int)$c['id'] ?>">Manage Quiz</a>
                      <a class="btn btn-outline-success" href="/Farmer_Training_Certification_Registry/courses/index.php?view_attempts=<?= (int)$c['id'] ?>#attempts">View Attempts</a>
                    <?php endif; ?>
                  </div>
                </div>
                <?php if (isAdminLike($roles)): ?>
                <div id="qform_<?= (int)$c['id'] ?>" class="collapse mt-3">
                  <div class="h6">Add Question</div>
                  <form method="post">
                    <input type="hidden" name="action" value="add_question">
                    <input type="hidden" name="course_id" value="<?= (int)$c['id'] ?>">
                    <div class="mb-2">
                      <label class="form-label">Question</label>
                      <textarea class="form-control" name="question" rows="2" required></textarea>
                    </div>
                    <div class="row g-2">
                      <div class="col-md-6"><input class="form-control" name="option_a" placeholder="Option A" required></div>
                      <div class="col-md-6"><input class="form-control" name="option_b" placeholder="Option B" required></div>
                      <div class="col-md-6"><input class="form-control" name="option_c" placeholder="Option C" required></div>
                      <div class="col-md-6"><input class="form-control" name="option_d" placeholder="Option D" required></div>
                    </div>
                    <div class="mt-2">
                      <label class="form-label me-2">Correct</label>
                      <?php foreach (['a','b','c','d'] as $opt): ?>
                        <div class="form-check form-check-inline">
                          <input class="form-check-input" type="radio" name="correct_option" id="correct_<?= $opt ?>_<?= (int)$c['id'] ?>" value="<?= $opt ?>" required>
                          <label class="form-check-label" for="correct_<?= $opt ?>_<?= (int)$c['id'] ?>"><?= strtoupper($opt) ?></label>
                        </div>
                      <?php endforeach; ?>
                    </div>
                    <button class="btn btn-success mt-2" type="submit">Add</button>
                  </form>

                  <?php
                  $qs = $pdo->prepare('SELECT * FROM course_quizzes WHERE course_id = ? ORDER BY id');
                  $qs->execute([$c['id']]);
                  $existing = $qs->fetchAll();
                  ?>
                  <?php if ($existing): ?>
                    <div class="mt-3">
                      <div class="fw-semibold mb-2">Existing Questions</div>
                      <?php foreach ($existing as $q): ?>
                        <div class="border rounded p-2 mb-2">
                          <div class="fw-semibold"><?= htmlspecialchars($q['question']) ?></div>
                          <div class="small">A. <?= htmlspecialchars($q['option_a']) ?> | B. <?= htmlspecialchars($q['option_b']) ?> | C. <?= htmlspecialchars($q['option_c']) ?> | D. <?= htmlspecialchars($q['option_d']) ?></div>
                          <div class="small text-muted">Correct: <?= strtoupper(htmlspecialchars($q['correct_option'])) ?></div>
                          <form method="post" class="mt-1">
                            <input type="hidden" name="action" value="delete_question">
                            <input type="hidden" name="question_id" value="<?= (int)$q['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                          </form>
                        </div>
                      <?php endforeach; ?>
                    </div>
                  <?php endif; ?>
                </div>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($viewAttemptsFor && isAdminLike($roles)): ?>
      <div id="attempts" class="card mt-3">
        <div class="card-body">
          <div class="h5 mb-2">Attempts for Course #<?= (int)$viewAttemptsFor ?></div>
          <?php if (!$attempts): ?>
            <div class="text-muted">No attempts yet.</div>
          <?php else: ?>
            <div class="table-responsive">
              <table class="table table-sm">
                <thead><tr><th>User</th><th>Score</th><th>Total</th><th>Status</th><th>Date</th></tr></thead>
                <tbody>
                <?php foreach ($attempts as $at): ?>
                  <tr>
                    <td><?= htmlspecialchars(($at['last_name'] ?? '').', '.($at['first_name'] ?? '')) ?></td>
                    <td><?= (int)$at['score'] ?></td>
                    <td><?= (int)$at['total'] ?></td>
                    <td><span class="badge bg-<?= $at['passed'] ? 'success' : 'secondary' ?>"><?= $at['passed'] ? 'Passed' : 'Failed' ?></span></td>
                    <td><?= htmlspecialchars($at['attempted_at']) ?></td>
                  </tr>
                <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>

  <?php endif; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
