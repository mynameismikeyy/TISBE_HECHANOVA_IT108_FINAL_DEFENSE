<?php
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/csrf.php';
$error = null; $message = null; $errors = []; $values = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) { $error = 'Invalid request'; }
    $values['first_name'] = trim($_POST['first_name'] ?? '');
    $values['last_name'] = trim($_POST['last_name'] ?? '');
    $values['email'] = trim($_POST['email'] ?? '');
    $values['password'] = $_POST['password'] ?? '';
    $values['confirm_password'] = $_POST['confirm_password'] ?? '';
    $values['phone'] = trim($_POST['phone'] ?? '');
    $values['sex'] = strtolower(trim($_POST['sex'] ?? ''));
    $values['birth_date'] = trim($_POST['birth_date'] ?? '');
    $values['barangay'] = trim($_POST['barangay'] ?? '');
    $values['purok'] = trim($_POST['purok'] ?? '');
    $values['city_town'] = trim($_POST['city_town'] ?? '');
    $values['province'] = trim($_POST['province'] ?? '');
    if (!$error) {
        if ($values['first_name'] === '') { $errors['first_name'] = 'Please enter your first name.'; }
        if ($values['last_name'] === '') { $errors['last_name'] = 'Please enter your last name.'; }
        if ($values['email'] === '') { $errors['email'] = 'Email is required.'; }
        elseif (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) { $errors['email'] = 'Enter a valid email address.'; }
        if ($values['sex'] === '') { $errors['sex'] = 'Please select your sex.'; }
        elseif (!in_array($values['sex'], ['male','female','other'], true)) { $errors['sex'] = 'Invalid selection.'; }
        if ($values['barangay'] === '') { $errors['barangay'] = 'Barangay is required.'; }
        if ($values['purok'] === '') { $errors['purok'] = 'Purok is required.'; }
        if ($values['city_town'] === '') { $errors['city_town'] = 'City/Town is required.'; }
        if ($values['province'] === '') { $errors['province'] = 'Province is required.'; }
        if ($values['birth_date'] !== '') {
            $dt = DateTime::createFromFormat('Y-m-d', $values['birth_date']);
            if (!$dt || $dt->format('Y-m-d') !== $values['birth_date']) { $errors['birth_date'] = 'Enter a valid date.'; }
        }
        if ($values['password'] === '') { $errors['password'] = 'Password is required.'; }
        elseif (strlen($values['password']) < 8) { $errors['password'] = 'Use at least 8 characters.'; }
        if ($values['confirm_password'] === '') { $errors['confirm_password'] = 'Please confirm your password.'; }
        elseif ($values['password'] !== $values['confirm_password']) { $errors['confirm_password'] = 'Passwords do not match.'; }
        if (!$errors) {
            $exists = $pdo->prepare('SELECT id FROM users WHERE email = ?');
            $exists->execute([$values['email']]);
            if ($exists->fetch()) { $errors['email'] = 'This email is already registered.'; }
        }
    }
    if (!$error && !$errors) {
        $hash = password_hash($values['password'], PASSWORD_BCRYPT);
        $stmt = $pdo->prepare('INSERT INTO users (email, password_hash, first_name, last_name, phone, sex, birth_date, barangay, purok, city_town, province, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)');
        $stmt->execute([$values['email'], $hash, $values['first_name'], $values['last_name'], ($values['phone'] !== '' ? $values['phone'] : null), $values['sex'], ($values['birth_date'] !== '' ? $values['birth_date'] : null), $values['barangay'], $values['purok'], $values['city_town'], $values['province']]);
        $uid = (int)$pdo->lastInsertId();
        $ridStmt = $pdo->prepare('SELECT id FROM roles WHERE name = ?');
        $ridStmt->execute(['farmer']);
        $roleId = (int)($ridStmt->fetch()['id'] ?? 0);
        if ($roleId) {
            $pdo->prepare('INSERT INTO user_roles (user_id, role_id) VALUES (?, ?)')->execute([$uid, $roleId]);
        }
        $fid = 'F'.time();
        $fullAddress = trim('Purok '.$values['purok'].', Barangay '.$values['barangay'].', '.$values['city_town'].', '.$values['province']);
        $fstmt = $pdo->prepare('INSERT INTO farmers (user_id, farmer_id_code, address, farm_type, documents_path, approved_by, approved_at, status) VALUES (?, ?, ?, ?, ?, ?, NOW(), ?)');
        $fstmt->execute([$uid, $fid, ($fullAddress !== '' ? $fullAddress : null), 'other', null, null, 'approved']);
        $message = 'Registration successful. You can now login.';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Register</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<style>
body { font-family: 'Poppins', sans-serif; }
.auth-wrap { min-height: 100vh; display: grid; grid-template-columns: 1.1fr 1fr; }
.hero { position: relative; background: linear-gradient(135deg,#2e7d32 0%,#66bb6a 60%,#a5d6a7 100%); color: #fff; padding: 48px; display:flex; flex-direction:column; justify-content:center; align-items:center; text-align:center; }
.brand { display:flex; align-items:center; gap:10px; font-weight:600; font-size:22px; }
.badge-leaf { width:36px; height:36px; border-radius:50%; background: rgba(255,255,255,0.2); display:flex; align-items:center; justify-content:center; }
.hero h1 { font-weight:600; margin-top:24px; }
.hero p { max-width: 560px; font-weight:300; }
.card-wrap { display:flex; align-items:center; justify-content:center; padding:48px; background:#f7faf7; }
.form-card { width:100%; max-width:720px; border: none; border-radius:16px; box-shadow: 0 12px 30px rgba(46,125,50,0.15); }
.form-card .card-body { padding:28px; }
.h5 { font-weight:600; }
.form-label { font-weight:500; }
.btn-success { background-color:#2e7d32; border-color:#2e7d32; }
.btn-success:hover { background-color:#256728; border-color:#256728; }
@media (max-width: 992px) { .auth-wrap { grid-template-columns: 1fr; } .card-wrap { padding:24px; } .hero { padding:32px; } }
</style>
</head>
<body class="bg-light">
<div class="auth-wrap">
<div class="hero">
<div class="brand"><div class="badge-leaf">🌱</div><div>Farmer Training Registry</div></div>
<h1>Join the community.</h1>
<p>Create your account to access trainings, attendance, and certificates — empowering farmers, livestock keepers, and fishers.</p>
</div>
<div class="card-wrap">
<div class="card form-card">
<div class="card-body">
<h1 class="h5 mb-3">Farmer Registration</h1>
<?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
<?php if ($message): ?><div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
<form method="post">
<input type="hidden" name="_csrf" value="<?php echo csrf_token(); ?>">
<div class="row g-2">
<div class="col-md-6"><label class="form-label">First Name</label><input class="form-control <?php echo isset($errors['first_name'])?'is-invalid':''; ?>" name="first_name" value="<?php echo htmlspecialchars($values['first_name'] ?? ''); ?>" required><div class="invalid-feedback"><?php echo $errors['first_name'] ?? ''; ?></div></div>
<div class="col-md-6"><label class="form-label">Last Name</label><input class="form-control <?php echo isset($errors['last_name'])?'is-invalid':''; ?>" name="last_name" value="<?php echo htmlspecialchars($values['last_name'] ?? ''); ?>" required><div class="invalid-feedback"><?php echo $errors['last_name'] ?? ''; ?></div></div>
<div class="col-md-6"><label class="form-label">Email</label><input type="email" class="form-control <?php echo isset($errors['email'])?'is-invalid':''; ?>" name="email" value="<?php echo htmlspecialchars($values['email'] ?? ''); ?>" required><div class="invalid-feedback"><?php echo $errors['email'] ?? ''; ?></div></div>
<div class="col-md-6"><label class="form-label">Phone</label><input class="form-control <?php echo isset($errors['phone'])?'is-invalid':''; ?>" name="phone" value="<?php echo htmlspecialchars($values['phone'] ?? ''); ?>" placeholder="Optional"><div class="invalid-feedback"><?php echo $errors['phone'] ?? ''; ?></div></div>
<div class="col-md-6"><label class="form-label">Sex</label>
<select class="form-select <?php echo isset($errors['sex'])?'is-invalid':''; ?>" name="sex" required>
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
<div class="col-md-6"><label class="form-label">Password</label><input type="password" class="form-control <?php echo isset($errors['password'])?'is-invalid':''; ?>" name="password" required><div class="invalid-feedback"><?php echo $errors['password'] ?? ''; ?></div></div>
<div class="col-md-6"><label class="form-label">Confirm Password</label><input type="password" class="form-control <?php echo isset($errors['confirm_password'])?'is-invalid':''; ?>" name="confirm_password" required><div class="invalid-feedback"><?php echo $errors['confirm_password'] ?? ''; ?></div></div>
<div class="col-12"><button class="btn btn-success w-100">Register</button></div>
</div>
</form>
<div class="mt-3 text-center"><a href="/Farmer_Training_Certification_Registry/auth/login.php">Back to login</a></div>
</div>
</div>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
