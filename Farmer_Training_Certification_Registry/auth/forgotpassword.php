<?php
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/csrf.php';
$error = null; $message = null; $errors = []; $values = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) { $error = 'Invalid request'; }
    $values['email'] = trim($_POST['email'] ?? '');
    if (!$error) {
        if ($values['email'] === '') { $errors['email'] = 'Email is required.'; }
        elseif (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) { $errors['email'] = 'Enter a valid email address.'; }
        if (!$errors) {
            $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
            $stmt->execute([$values['email']]);
            $exists = (bool)$stmt->fetch();
            if ($exists) {
                $message = 'Email found. Please contact admin to complete reset.';
            } else {
                $errors['email'] = 'No account found for this email.';
            }
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Forgot Password</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<style>
body { font-family: 'Poppins', sans-serif; }
.auth-wrap { min-height: 100vh; display: grid; grid-template-columns: 1.1fr 1fr; }
.hero { position: relative; background: linear-gradient(135deg,#2e7d32 0%,#66bb6a 60%,#a5d6a7 100%); color: #fff; padding: 48px; display:flex; flex-direction:column; justify-content:center; align-items:center; text-align:center; }
.brand { display:flex; align-items:center; gap:10px; font-weight:600; font-size:22px; }
.badge-leaf { width:36px; height:36px; border-radius:50%; background: rgba(255,255,255,0.2); display:flex; align-items:center; justify-content:center; }
.card-wrap { display:flex; align-items:center; justify-content:center; padding:48px; background:#f7faf7; }
.form-card { width:100%; max-width:520px; border: none; border-radius:16px; box-shadow: 0 12px 30px rgba(46,125,50,0.15); }
.form-card .card-body { padding:28px; }
.btn-success { background-color:#2e7d32; border-color:#2e7d32; }
.btn-success:hover { background-color:#256728; border-color:#256728; }
@media (max-width: 992px) { .auth-wrap { grid-template-columns: 1fr; } .card-wrap { padding:24px; } .hero { padding:32px; } }
</style>
</head>
<body class="bg-light">
<div class="auth-wrap">
<div class="hero">
<div class="brand"><div class="badge-leaf">🌱</div><div>Farmer Training Registry</div></div>
<h1>Forgot your password?</h1>
<p>Enter your email to check if an account exists.</p>
</div>
<div class="card-wrap">
<div class="card form-card">
<div class="card-body">
<h1 class="h5 mb-3">Check Email</h1>
<?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
<?php if ($message): ?><div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
<form method="post">
<input type="hidden" name="_csrf" value="<?php echo csrf_token(); ?>">
<div class="mb-3">
<label class="form-label">Email</label>
<input type="email" name="email" class="form-control <?php echo isset($errors['email'])?'is-invalid':''; ?>" value="<?php echo htmlspecialchars($values['email'] ?? ''); ?>" required>
<div class="invalid-feedback"><?php echo $errors['email'] ?? ''; ?></div>
</div>
<button type="submit" class="btn btn-success w-100">Check</button>
</form>
<div class="mt-3 text-center"><a href="/Farmer_Training_Certification_Registry/auth/login.php">Back to login</a></div>
</div>
</div>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

