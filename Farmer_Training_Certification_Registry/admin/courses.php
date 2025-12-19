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

// Safe schema updates
try {
  // courses.published
  $col = $pdo->prepare("SELECT COUNT(*) AS c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'courses' AND COLUMN_NAME = 'published'");
  $col->execute();
  if ((int)($col->fetch()['c'] ?? 0) === 0) {
    $pdo->exec("ALTER TABLE courses ADD COLUMN published TINYINT(1) NOT NULL DEFAULT 1");
  }
} catch (Throwable $e) { /* ignore */ }

try {
  // modules.quiz_form_url
  $col = $pdo->prepare("SELECT COUNT(*) AS c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'modules' AND COLUMN_NAME = 'quiz_form_url'");
  $col->execute();
  if ((int)($col->fetch()['c'] ?? 0) === 0) {
    $pdo->exec("ALTER TABLE modules ADD COLUMN quiz_form_url VARCHAR(500) NULL");
  }
} catch (Throwable $e) { /* ignore */ }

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

function uploadThumbnail(array $file): ?string {
  if (empty($file['name'])) return null;
  if ($file['error'] !== UPLOAD_ERR_OK) return null;
  $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
  $allowed = ['jpg','jpeg','png','webp'];
  if (!in_array($ext, $allowed, true)) return null;
  $dir = __DIR__.'/../uploads/courses_thumbs';
  if (!is_dir($dir)) { @mkdir($dir, 0775, true); }
  $name = uniqid('thumb_', true).'.'.$ext;
  $dest = $dir.'/'.$name;
  if (!move_uploaded_file($file['tmp_name'], $dest)) return null;
  return '/Farmer_Training_Certification_Registry/uploads/courses_thumbs/'.$name;
}

// Actions
$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'create_course') {
  $title = trim($_POST['title'] ?? '');
  $description = trim($_POST['description'] ?? '');
  $published = isset($_POST['published']) ? 1 : 0;
  if ($title === '') { $errors[] = 'Title is required.'; }
  $thumb = uploadThumbnail($_FILES['thumbnail'] ?? []);
  if (!$errors) {
    $stmt = $pdo->prepare('INSERT INTO courses (title, description, thumbnail, published, created_at) VALUES (?,?,?,?,NOW())');
    $stmt->execute([$title, $description, $thumb, $published]);
    $messages[] = 'Course created.';
  }
}

if ($action === 'update_course') {
  $courseId = (int)($_POST['course_id'] ?? 0);
  $title = trim($_POST['title'] ?? '');
  $description = trim($_POST['description'] ?? '');
  $published = isset($_POST['published']) ? 1 : 0;
  if ($courseId <= 0) { $errors[] = 'Invalid course.'; }
  if ($title === '') { $errors[] = 'Title is required.'; }
  if (!$errors) {
    $thumb = uploadThumbnail($_FILES['thumbnail'] ?? []);
    if ($thumb) {
      $stmt = $pdo->prepare('UPDATE courses SET title = ?, description = ?, thumbnail = ?, published = ? WHERE id = ?');
      $stmt->execute([$title, $description, $thumb, $published, $courseId]);
    } else {
      $stmt = $pdo->prepare('UPDATE courses SET title = ?, description = ?, published = ? WHERE id = ?');
      $stmt->execute([$title, $description, $published, $courseId]);
    }
    $messages[] = 'Course updated.';
  }
}

if ($action === 'delete_course') {
  $courseId = (int)($_POST['course_id'] ?? 0);
  if ($courseId > 0) {
    $pdo->prepare('DELETE FROM courses WHERE id = ?')->execute([$courseId]);
    $messages[] = 'Course deleted.';
  }
}

if ($action === 'add_module') {
  $courseId = (int)($_POST['course_id'] ?? 0);
  $title = trim($_POST['title'] ?? '');
  $slides = trim($_POST['ppt_file'] ?? '');
  $form = trim($_POST['quiz_form_url'] ?? '');
  $order = (int)($_POST['order_number'] ?? 0);
  if ($courseId <= 0 || $title === '') { $errors[] = 'Module title is required.'; }
  if (!$errors) {
    if ($order <= 0) {
      $m = $pdo->prepare('SELECT COALESCE(MAX(order_number),0)+1 AS next FROM modules WHERE course_id = ?');
      $m->execute([$courseId]);
      $order = (int)($m->fetch()['next'] ?? 1);
    }
    $stmt = $pdo->prepare('INSERT INTO modules (course_id, title, ppt_file, quiz_form_url, order_number) VALUES (?,?,?,?,?)');
    $stmt->execute([$courseId, $title, $slides, $form, $order]);
    $messages[] = 'Module added.';
  }
}

if ($action === 'update_module') {
  $moduleId = (int)($_POST['module_id'] ?? 0);
  $title = trim($_POST['title'] ?? '');
  $slides = trim($_POST['ppt_file'] ?? '');
  $form = trim($_POST['quiz_form_url'] ?? '');
  $order = (int)($_POST['order_number'] ?? 1);
  if ($moduleId <= 0 || $title === '') { $errors[] = 'Invalid module.'; }
  if (!$errors) {
    $stmt = $pdo->prepare('UPDATE modules SET title = ?, ppt_file = ?, quiz_form_url = ?, order_number = ? WHERE id = ?');
    $stmt->execute([$title, $slides, $form, $order, $moduleId]);
    $messages[] = 'Module updated.';
  }
}

if ($action === 'delete_module') {
  $moduleId = (int)($_POST['module_id'] ?? 0);
  if ($moduleId > 0) {
    $pdo->prepare('DELETE FROM modules WHERE id = ?')->execute([$moduleId]);
    $messages[] = 'Module deleted.';
  }
}

// Fetch courses
$q = trim($_GET['q'] ?? '');
$params = [];
$sql = 'SELECT * FROM courses';
if ($q !== '') { $sql .= ' WHERE title LIKE ?'; $params[] = '%'.$q.'%'; }
$sql .= ' ORDER BY created_at DESC';
$cStmt = $pdo->prepare($sql);
$cStmt->execute($params);
$courses = $cStmt->fetchAll();

$manageId = (int)($_GET['manage'] ?? 0);
$manageCourse = null; $modules = [];
if ($manageId > 0) {
  $s = $pdo->prepare('SELECT * FROM courses WHERE id = ?');
  $s->execute([$manageId]);
  $manageCourse = $s->fetch();
  if ($manageCourse) {
    $m = $pdo->prepare('SELECT * FROM modules WHERE course_id = ? ORDER BY order_number, id');
    $m->execute([$manageId]);
    $modules = $m->fetchAll();
  }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin • Courses</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<link href="/Farmer_Training_Certification_Registry/assets/css/app.css" rel="stylesheet">
<style>
.page-header{background:linear-gradient(135deg,#2e7d32 0%,#66bb6a 60%,#a5d6a7 100%);color:#fff;border-radius:12px;padding:20px;margin-top:16px}
.card{border:none;border-radius:16px;box-shadow:0 8px 20px rgba(46,125,50,0.1)}
.badge-pub{font-size:.75rem}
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
    <div class="h5 mb-0">Manage Courses</div>
    <form class="d-flex" method="get">
      <input class="form-control me-2" type="text" name="q" placeholder="Search" value="<?= htmlspecialchars($q) ?>">
      <button class="btn btn-outline-light" type="submit">Search</button>
    </form>
  </div>

  <?php if ($errors): ?>
    <div class="alert alert-danger mt-3"><ul class="mb-0"><?php foreach($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul></div>
  <?php endif; ?>
  <?php if ($messages): ?>
    <div class="alert alert-success mt-3"><ul class="mb-0"><?php foreach($messages as $m): ?><li><?= htmlspecialchars($m) ?></li><?php endforeach; ?></ul></div>
  <?php endif; ?>

  <div class="row g-3 mt-2">
    <div class="col-lg-5">
      <div class="card">
        <div class="card-body">
          <div class="h6 mb-3">Create Course</div>
          <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="action" value="create_course">
            <div class="mb-2">
              <label class="form-label">Title</label>
              <input class="form-control" name="title" required>
            </div>
            <div class="mb-2">
              <label class="form-label">Description</label>
              <textarea class="form-control" name="description" rows="3"></textarea>
            </div>
            <div class="mb-2">
              <label class="form-label">Thumbnail (jpg/png/webp)</label>
              <input class="form-control" type="file" name="thumbnail" accept="image/*">
            </div>
            <div class="form-check mb-2">
              <input class="form-check-input" type="checkbox" id="pub1" name="published" checked>
              <label class="form-check-label" for="pub1">Published</label>
            </div>
            <button class="btn btn-success" type="submit">Save</button>
          </form>
        </div>
      </div>
      <?php if ($manageCourse): ?>
      <div class="card mt-3">
        <div class="card-body">
          <div class="h6 mb-3">Edit Course</div>
          <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="action" value="update_course">
            <input type="hidden" name="course_id" value="<?= (int)$manageCourse['id'] ?>">
            <div class="mb-2">
              <label class="form-label">Title</label>
              <input class="form-control" name="title" value="<?= htmlspecialchars($manageCourse['title'] ?? '') ?>" required>
            </div>
            <div class="mb-2">
              <label class="form-label">Description</label>
              <textarea class="form-control" name="description" rows="3"><?= htmlspecialchars($manageCourse['description'] ?? '') ?></textarea>
            </div>
            <div class="mb-2">
              <label class="form-label">Thumbnail (optional)</label>
              <input class="form-control" type="file" name="thumbnail" accept="image/*">
            </div>
            <div class="form-check mb-2">
              <input class="form-check-input" type="checkbox" id="pub2" name="published" <?= ((int)($manageCourse['published'] ?? 1) === 1)?'checked':'' ?> >
              <label class="form-check-label" for="pub2">Published</label>
            </div>
            <div class="d-flex">
              <button class="btn btn-success me-2" type="submit">Update</button>
            </div>
          </form>
          <form method="post" class="mt-2" onsubmit="return confirm('Delete this course?')">
            <input type="hidden" name="action" value="delete_course">
            <input type="hidden" name="course_id" value="<?= (int)$manageCourse['id'] ?>">
            <button class="btn btn-outline-danger" type="submit">Delete Course</button>
          </form>
        </div>
      </div>
      <?php endif; ?>
    </div>

    <div class="col-lg-7">
      <div class="card">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <div class="h6 mb-0">All Courses</div>
          </div>
          <?php if (!$courses): ?>
            <div class="text-muted">No courses yet.</div>
          <?php else: ?>
            <div class="list-group list-group-flush">
              <?php foreach ($courses as $c): ?>
                <div class="list-group-item">
                  <div class="d-flex justify-content-between align-items-center">
                    <div class="me-2">
                      <div class="fw-semibold"><?= htmlspecialchars($c['title'] ?? 'Untitled') ?><?php if ((int)($c['published'] ?? 1) !== 1): ?> <span class="badge bg-secondary badge-pub">Unpublished</span><?php endif; ?></div>
                      <?php if (!empty($c['description'])): ?><div class="small text-muted"><?= htmlspecialchars(mb_strimwidth($c['description'],0,100,'…')) ?></div><?php endif; ?>
                    </div>
                    <div class="d-flex align-items-center">
                      <a class="btn btn-outline-success me-2" href="/Farmer_Training_Certification_Registry/admin/courses.php?manage=<?= (int)$c['id'] ?>">Manage</a>
                      <a class="btn btn-success" href="/Farmer_Training_Certification_Registry/farmers/course.php?course_id=<?= (int)$c['id'] ?>" target="_blank">Open</a>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <?php if ($manageCourse): ?>
      <div class="card mt-3">
        <div class="card-body">
          <div class="h6 mb-2">Modules • <?= htmlspecialchars($manageCourse['title'] ?? '') ?></div>
          <form method="post" class="mb-3">
            <input type="hidden" name="action" value="add_module">
            <input type="hidden" name="course_id" value="<?= (int)$manageCourse['id'] ?>">
            <div class="row g-2 align-items-end">
              <div class="col-md-4">
                <label class="form-label">Title</label>
                <input class="form-control" name="title" required>
              </div>
              <div class="col-md-4">
                <label class="form-label">Google Slides (embed URL)</label>
                <input class="form-control" name="ppt_file" placeholder="https://docs.google.com/presentation/.../embed" required>
              </div>
              <div class="col-md-3">
                <label class="form-label">Google Form (URL)</label>
                <input class="form-control" name="quiz_form_url" placeholder="https://forms.gle/...">
              </div>
              <div class="col-md-1">
                <label class="form-label">#</label>
                <input class="form-control" name="order_number" type="number" min="1" placeholder="auto">
              </div>
            </div>
            <button class="btn btn-success mt-2" type="submit">Add Module</button>
          </form>

          <?php if (!$modules): ?>
            <div class="text-muted">No modules yet.</div>
          <?php else: ?>
            <div class="table-responsive">
              <table class="table table-sm align-middle">
                <thead><tr><th style="width:40px">#</th><th>Title</th><th>Slides URL</th><th>Form URL</th><th style="width:200px"></th></tr></thead>
                <tbody>
                <?php foreach ($modules as $m): ?>
                  <tr>
                    <td><?= (int)($m['order_number'] ?? 0) ?></td>
                    <td><?= htmlspecialchars($m['title'] ?? '') ?></td>
                    <td class="text-truncate" style="max-width:220px;"><a href="<?= htmlspecialchars($m['ppt_file'] ?? '') ?>" target="_blank" rel="noopener">Slides</a></td>
                    <td class="text-truncate" style="max-width:220px;"><?php if (!empty($m['quiz_form_url'])): ?><a href="<?= htmlspecialchars($m['quiz_form_url']) ?>" target="_blank" rel="noopener">Form</a><?php endif; ?></td>
                    <td>
                      <button class="btn btn-sm btn-outline-success" type="button" data-bs-toggle="collapse" data-bs-target="#edit_m<?= (int)$m['id'] ?>">Edit</button>
                      <form method="post" class="d-inline" onsubmit="return confirm('Delete module?')">
                        <input type="hidden" name="action" value="delete_module">
                        <input type="hidden" name="module_id" value="<?= (int)$m['id'] ?>">
                        <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                      </form>
                    </td>
                  </tr>
                  <tr class="collapse" id="edit_m<?= (int)$m['id'] ?>">
                    <td colspan="5">
                      <form method="post">
                        <input type="hidden" name="action" value="update_module">
                        <input type="hidden" name="module_id" value="<?= (int)$m['id'] ?>">
                        <div class="row g-2">
                          <div class="col-md-4"><input class="form-control" name="title" value="<?= htmlspecialchars($m['title'] ?? '') ?>" required></div>
                          <div class="col-md-4"><input class="form-control" name="ppt_file" value="<?= htmlspecialchars($m['ppt_file'] ?? '') ?>" required></div>
                          <div class="col-md-3"><input class="form-control" name="quiz_form_url" value="<?= htmlspecialchars($m['quiz_form_url'] ?? '') ?>"></div>
                          <div class="col-md-1"><input class="form-control" type="number" name="order_number" min="1" value="<?= (int)($m['order_number'] ?? 1) ?>"></div>
                        </div>
                        <button class="btn btn-success btn-sm mt-2" type="submit">Save</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
