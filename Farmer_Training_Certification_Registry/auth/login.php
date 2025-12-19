<?php
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/csrf.php';
$hasUsers = (int)$pdo->query('SELECT COUNT(*) AS c FROM users')->fetch()['c'] > 0;
$error = null;
// slideshow images from local uploads/slides
$slides = [];
// Prefer assets/slides; fall back to uploads/slides only if assets is empty
$assetFs = __DIR__.'/../assets/slides';
$assetWeb = '../assets/slides/';
$uploadFs = __DIR__.'/../uploads/slides';
$uploadWeb = '../uploads/slides/';
if (is_dir($assetFs)) {
    $files = array_filter(scandir($assetFs), function($f){ return $f !== '.' && $f !== '..'; });
    sort($files);
    foreach ($files as $f) {
        if (preg_match('/\.(jpg|jpeg|png|webp)$/i', $f)) { $slides[] = $assetWeb.$f; }
    }
}
if (!$slides && is_dir($uploadFs)) {
    $files = array_filter(scandir($uploadFs), function($f){ return $f !== '.' && $f !== '..'; });
    sort($files);
    foreach ($files as $f) {
        if (preg_match('/\.(jpg|jpeg|png|webp)$/i', $f)) { $slides[] = $uploadWeb.$f; }
    }
}
if (!$slides) {
    $urls = [
        'https://images.unsplash.com/photo-1500932263932-458d87318714?auto=format&fit=crop&w=1400&q=60',
        'https://images.unsplash.com/photo-1517638851339-66f02f0f0a0e?auto=format&fit=crop&w=1400&q=60',
        'https://images.unsplash.com/photo-1504215680853-94dba0f06b3a?auto=format&fit=crop&w=1400&q=60',
    ];
    foreach ($urls as $u) {
        $d = @file_get_contents($u);
        if ($d !== false) { $slides[] = 'data:image/jpeg;base64,'.base64_encode($d); }
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) { $error = 'Invalid request'; }
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    if (!$error && $email && $password && login($pdo, $email, $password)) {
        $roles = $_SESSION['roles'] ?? [];
        if (in_array('admin',$roles,true) || in_array('staff',$roles,true)) {
            header('Location: /Farmer_Training_Certification_Registry/dashboard.php');
        } elseif (in_array('trainer',$roles,true)) {
            header('Location: /Farmer_Training_Certification_Registry/trainers/home.php');
        } elseif (in_array('farmer',$roles,true)) {
            header('Location: /Farmer_Training_Certification_Registry/farmers/index.php');
        } else {
            header('Location: /Farmer_Training_Certification_Registry/dashboard.php');
        }
        exit;
    } else {
        $error = 'Invalid credentials';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<style>
body { font-family: 'Poppins', sans-serif; }
.auth-wrap { min-height: 100vh; display: grid; grid-template-columns: 1.1fr 1fr; }
.hero { position: relative; background: linear-gradient(135deg,#2e7d32 0%,#66bb6a 60%,#a5d6a7 100%); color: #fff; padding: 48px; display:flex; flex-direction:column; justify-content:center; align-items:center; text-align:center; }
.hero .brand, .hero h1, .hero p { position: relative; z-index: 2; }
.slideshow { position:absolute; inset:0; z-index:1; pointer-events:none; }
.slide { position:absolute; inset:0; background-size:cover; background-position:center; opacity:0; transition: opacity 1s ease; }
.slide.active { opacity:0.5; }
.brand { display:flex; align-items:center; gap:10px; font-weight:600; font-size:22px; }
.badge-leaf { width:36px; height:36px; border-radius:50%; background: rgba(255,255,255,0.2); display:flex; align-items:center; justify-content:center; }
.hero h1 { font-weight:600; margin-top:24px; }
.hero p { max-width: 520px; font-weight:300; }
.leafs { position:absolute; inset:0; pointer-events:none; opacity:0.15; }
.leafs::before { content:""; position:absolute; width:300px; height:300px; right:10%; top:10%; background: radial-gradient(circle at 30% 30%, #ffffff 0%, transparent 35%), radial-gradient(circle at 70% 40%, #ffffff 0%, transparent 35%), radial-gradient(circle at 50% 70%, #ffffff 0%, transparent 35%); filter: blur(10px); }
.card-wrap { display:flex; align-items:center; justify-content:center; padding:48px; background:#f7faf7; }
.login-card { width:100%; max-width:420px; border: none; border-radius:16px; box-shadow: 0 12px 30px rgba(46,125,50,0.15); }
.login-card .card-body { padding:28px; }
.title { font-weight:600; }
.input-with-toggle { position:relative; }
.input-with-toggle input { padding-right:60px; }
.toggle { position:absolute; right:12px; top:auto; bottom:8px; transform: none; cursor:pointer; color:#6c757d; }
.btn-success { background-color:#2e7d32; border-color:#2e7d32; }
.btn-success:hover { background-color:#256728; border-color:#256728; }
.links a { text-decoration:none; }
@media (max-width: 992px) { .auth-wrap { grid-template-columns: 1fr; } .card-wrap { padding:24px; } .hero { padding:32px; } }
</style>
</head>
<body>
<div class="auth-wrap">
<div class="hero">
<div id="slideshow" class="slideshow"></div>
<div class="brand"><div class="badge-leaf">🌱</div><div>Farmer Training Registry</div></div>
<h1>Grow skills. Strengthen harvests.</h1>
<p>Access trainings, attendance, and certificates that help farmers and trainers cultivate knowledge and empower communities.</p>
<div class="leafs"></div>
</div>
<div class="card-wrap">
<div class="card login-card">
<div class="card-body">
<div class="title h5 mb-3">Sign in</div>
<?php if ($error): ?>
<div class="alert alert-danger"><?php echo $error; ?></div>
<?php endif; ?>
<form method="post">
<input type="hidden" name="_csrf" value="<?php echo csrf_token(); ?>">
<div class="mb-3">
<label class="form-label">Email</label>
<input type="email" name="email" class="form-control" required>
</div>
<div class="mb-3 input-with-toggle">
<label class="form-label">Password</label>
<input type="password" id="password" name="password" class="form-control" required>
<span class="toggle" id="togglePass">Show</span>
</div>
<button type="submit" class="btn btn-success w-100">Login</button>
</form>
<div class="mt-2 text-center"><a class="btn btn-outline-success btn-sm" href="/Farmer_Training_Certification_Registry/auth/forgotpassword.php">Forgot password</a></div>
<div class="mt-2 text-center"><a class="btn btn-outline-success btn-sm" href="/Farmer_Training_Certification_Registry/auth/register.php">Register</a></div>
</div>
</div>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
var tp=document.getElementById('togglePass');
var p=document.getElementById('password');
if(tp&&p){tp.addEventListener('click',function(){if(p.type==='password'){p.type='text';tp.textContent='Hide';}else{p.type='password';tp.textContent='Show';}});} 
var ss=document.getElementById('slideshow');
var imgs=<?php echo json_encode($slides); ?>;
if(ss && imgs && imgs.length){
  var slides=[]; imgs.forEach(function(u){var d=document.createElement('div'); d.className='slide'; d.style.backgroundImage='url('+u+')'; ss.appendChild(d); slides.push(d);});
  var i=0; function show(n){slides.forEach(function(s,idx){s.classList.toggle('active', idx===n);});}
  show(0); setInterval(function(){i=(i+1)%slides.length; show(i);}, 5000);
}
</script>
</body>
</html>
