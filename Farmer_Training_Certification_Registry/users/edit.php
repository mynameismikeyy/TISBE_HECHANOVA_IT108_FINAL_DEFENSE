<?php
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/rbac.php';
require_once __DIR__.'/../app/csrf.php';
requireRole(['admin','staff']);
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) { http_response_code(400); echo 'Invalid user id'; exit; }
$stmt = $pdo->prepare('SELECT id, email, first_name, last_name, phone, sex, birth_date, barangay, purok, city_town, province FROM users WHERE id = ?');
$stmt->execute([$id]);
$user = $stmt->fetch();
if (!$user) { http_response_code(404); echo 'User not found'; exit; }
$values = $user; $errors = []; $message = null; $error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) { $error = 'Invalid request.'; }
    $values['first_name'] = trim($_POST['first_name'] ?? '');
    $values['last_name'] = trim($_POST['last_name'] ?? '');
    $values['email'] = trim($_POST['email'] ?? '');
    $values['phone'] = trim($_POST['phone'] ?? '');
    $values['sex'] = strtolower(trim($_POST['sex'] ?? ''));
    $values['birth_date'] = trim($_POST['birth_date'] ?? '');
    $values['barangay'] = trim($_POST['barangay'] ?? '');
    $values['purok'] = trim($_POST['purok'] ?? '');
    $values['city_town'] = trim($_POST['city_town'] ?? '');
    $values['province'] = trim($_POST['province'] ?? '');
    if (!$error) {
        if ($values['first_name'] === '') { $errors['first_name'] = 'First name is required.'; }
        if ($values['last_name'] === '') { $errors['last_name'] = 'Last name is required.'; }
        if ($values['email'] === '') { $errors['email'] = 'Email is required.'; }
        elseif (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) { $errors['email'] = 'Invalid email.'; }
        if ($values['sex'] !== '' && !in_array($values['sex'], ['male','female','other'], true)) { $errors['sex'] = 'Invalid selection.'; }
        if ($values['birth_date'] !== '') {
            $dt = DateTime::createFromFormat('Y-m-d', $values['birth_date']);
            if (!$dt || $dt->format('Y-m-d') !== $values['birth_date']) { $errors['birth_date'] = 'Invalid date.'; }
        }
        if ($values['barangay'] === '') { $errors['barangay'] = 'Barangay is required.'; }
        if ($values['purok'] === '') { $errors['purok'] = 'Purok is required.'; }
        if ($values['city_town'] === '') { $errors['city_town'] = 'City/Town is required.'; }
        if ($values['province'] === '') { $errors['province'] = 'Province is required.'; }
        if (!$errors) {
            $exists = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id <> ?');
            $exists->execute([$values['email'], $id]);
            if ($exists->fetch()) { $errors['email'] = 'Email already in use.'; }
        }
    }
    if (!$error && !$errors) {
        $upd = $pdo->prepare('UPDATE users SET email=?, first_name=?, last_name=?, phone=?, sex=?, birth_date=?, barangay=?, purok=?, city_town=?, province=? WHERE id=?');
        $upd->execute([$values['email'], $values['first_name'], $values['last_name'], ($values['phone'] !== '' ? $values['phone'] : null), ($values['sex'] !== '' ? $values['sex'] : null), ($values['birth_date'] !== '' ? $values['birth_date'] : null), $values['barangay'], $values['purok'], $values['city_town'], $values['province'], $id]);
        $fullAddress = trim('Purok '.$values['purok'].', Barangay '.$values['barangay'].', '.$values['city_town'].', '.$values['province']);
        $pdo->prepare('UPDATE farmers SET address=? WHERE user_id=?')->execute([($fullAddress !== '' ? $fullAddress : null), $id]);
        $message = 'Profile updated successfully';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Edit User</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<link href="/Farmer_Training_Certification_Registry/assets/css/app.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
  <div class="container">
    <a class="navbar-brand" href="/Farmer_Training_Certification_Registry/dashboard.php">Registry</a>
    <div class="d-flex">
      <a class="btn btn-light me-2" href="/Farmer_Training_Certification_Registry/users/index.php">Users</a>
      <a class="btn btn-outline-light" href="/Farmer_Training_Certification_Registry/auth/logout.php">Logout</a>
    </div>
  </div>
</nav>
<div class="container py-4">
  <div class="page-header"><div class="h4 mb-0">Edit User</div><div class="small opacity-75">Update account and address details</div></div>
  <?php if ($error): ?><div class="alert alert-danger mt-3"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
  <?php if ($message): ?><div class="alert alert-success mt-3"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
  <div class="card border-0 shadow-sm mt-3">
    <div class="card-body">
      <form method="post">
        <input type="hidden" name="_csrf" value="<?php echo csrf_token(); ?>">
        <div class="row g-3">
          <div class="col-md-6"><label class="form-label">First Name</label><input class="form-control <?php echo isset($errors['first_name'])?'is-invalid':''; ?>" name="first_name" value="<?php echo htmlspecialchars($values['first_name'] ?? ''); ?>" required><div class="invalid-feedback"><?php echo $errors['first_name'] ?? ''; ?></div></div>
          <div class="col-md-6"><label class="form-label">Last Name</label><input class="form-control <?php echo isset($errors['last_name'])?'is-invalid':''; ?>" name="last_name" value="<?php echo htmlspecialchars($values['last_name'] ?? ''); ?>" required><div class="invalid-feedback"><?php echo $errors['last_name'] ?? ''; ?></div></div>
          <div class="col-md-6"><label class="form-label">Email</label><input type="email" class="form-control <?php echo isset($errors['email'])?'is-invalid':''; ?>" name="email" value="<?php echo htmlspecialchars($values['email'] ?? ''); ?>" required><div class="invalid-feedback"><?php echo $errors['email'] ?? ''; ?></div></div>
          <div class="col-md-6"><label class="form-label">Phone</label><input class="form-control" name="phone" value="<?php echo htmlspecialchars($values['phone'] ?? ''); ?>" placeholder="Optional"></div>
          <div class="col-md-6"><label class="form-label">Sex</label>
            <select class="form-select <?php echo isset($errors['sex'])?'is-invalid':''; ?>" name="sex">
              <option value="">Select</option>
              <option value="male" <?php echo (($values['sex'] ?? '')==='male')?'selected':''; ?>>Male</option>
              <option value="female" <?php echo (($values['sex'] ?? '')==='female')?'selected':''; ?>>Female</option>
              <option value="other" <?php echo (($values['sex'] ?? '')==='other')?'selected':''; ?>>Other</option>
            </select>
            <div class="invalid-feedback"><?php echo $errors['sex'] ?? ''; ?></div>
          </div>
          <div class="col-md-6"><label class="form-label">Birth Date</label><input type="date" class="form-control <?php echo isset($errors['birth_date'])?'is-invalid':''; ?>" name="birth_date" value="<?php echo htmlspecialchars($values['birth_date'] ?? ''); ?>"><div class="invalid-feedback"><?php echo $errors['birth_date'] ?? ''; ?></div></div>
          <div class="col-md-6"><label class="form-label">Purok</label><input class="form-control <?php echo isset($errors['purok'])?'is-invalid':''; ?>" name="purok" value="<?php echo htmlspecialchars($values['purok'] ?? ''); ?>" required><div class="invalid-feedback"><?php echo $errors['purok'] ?? ''; ?></div></div>
          <div class="col-md-6"><label class="form-label">Barangay</label><input class="form-control <?php echo isset($errors['barangay'])?'is-invalid':''; ?>" name="barangay" value="<?php echo htmlspecialchars($values['barangay'] ?? ''); ?>" required><div class="invalid-feedback"><?php echo $errors['barangay'] ?? ''; ?></div></div>
          <div class="col-md-6"><label class="form-label">City/Town</label><input class="form-control <?php echo isset($errors['city_town'])?'is-invalid':''; ?>" name="city_town" value="<?php echo htmlspecialchars($values['city_town'] ?? ''); ?>" required><div class="invalid-feedback"><?php echo $errors['city_town'] ?? ''; ?></div></div>
          <div class="col-md-6"><label class="form-label">Province</label><input class="form-control <?php echo isset($errors['province'])?'is-invalid':''; ?>" name="province" value="<?php echo htmlspecialchars($values['province'] ?? ''); ?>" required><div class="invalid-feedback"><?php echo $errors['province'] ?? ''; ?></div></div>
          <div class="col-12"><button class="btn btn-success">Save Changes</button> <a class="btn btn-outline-secondary" href="/Farmer_Training_Certification_Registry/users/index.php">Back</a></div>
        </div>
      </form>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
