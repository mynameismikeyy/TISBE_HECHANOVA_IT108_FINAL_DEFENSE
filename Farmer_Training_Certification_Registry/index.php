<?php
require_once __DIR__.'/app/bootstrap.php';
require_once __DIR__.'/app/auth.php';
$authenticated = isAuthenticated();
$trainingsCount = (int)$pdo->query('SELECT COUNT(*) AS c FROM trainings')->fetch()['c'];
$farmersTrained = (int)$pdo->query("SELECT COUNT(*) AS c FROM enrollments WHERE status = 'completed'")->fetch()['c'];
$barangaysServed = (int)$pdo->query('SELECT COUNT(DISTINCT barangay) AS c FROM trainings WHERE barangay IS NOT NULL AND barangay <> ""')->fetch()['c'];
$upcoming = $pdo->query('SELECT id, title, start_date, location, barangay FROM trainings WHERE is_published = 1 AND start_date >= CURDATE() ORDER BY start_date ASC LIMIT 5')->fetchAll();
$publicDir = __DIR__.'/assets/public';
$carousel = [];
if (is_dir($publicDir)) {
  $files = array_filter(scandir($publicDir), function($f){ return $f !== '.' && $f !== '..'; });
  sort($files);
  foreach ($files as $f) {
    if (preg_match('/\.(jpg|jpeg|png|webp)$/i', $f)) { $carousel[] = 'assets/public/'.$f; }
  }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Farmer Training Center</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
<link href="/Farmer_Training_Certification_Registry/assets/css/app.css" rel="stylesheet">
<style>
body{font-family:'Poppins',sans-serif;background:#f7faf7;font-size:1.1rem}
.brand-bar{background:linear-gradient(135deg,#2e7d32 0%,#66bb6a 60%,#a5d6a7 100%);color:#fff;padding:24px}
.brand-name{font-weight:700;font-size:24px;letter-spacing:.2px}
.navbar.sticky-top{box-shadow:0 8px 20px rgba(0,0,0,0.08)}
.navbar.scrolled{background:rgba(46,125,50,0.9)!important;backdrop-filter:blur(6px)}
.nav-link{font-weight:500;position:relative}
.nav-link::after{content:'';position:absolute;left:0;bottom:-3px;width:0;height:2px;background:#fff;transition:width .2s}
.nav-link:hover::after{width:100%}
.stats{display:flex;gap:32px;flex-wrap:wrap;justify-content:center}
.stat{background:#fff;border-radius:16px;padding:40px 48px;box-shadow:0 14px 32px rgba(46,125,50,0.14);transition:transform .2s,box-shadow .2s;text-align:center;font-size:2rem;line-height:1.2;min-width:280px}
.stat:hover{transform:translateY(-2px);box-shadow:0 12px 28px rgba(46,125,50,0.16)}
.partners .logos{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:24px;justify-items:center;align-items:center}
.logo-item{display:flex;align-items:center;justify-content:center;padding:12px 16px;border-radius:12px;background:#fff;box-shadow:0 6px 16px rgba(0,0,0,0.06)}
.partners img{max-width:100%;height:120px;object-fit:contain;opacity:1;transition:transform .3s,opacity .3s}
.partners img:hover{transform:scale(1.06)}
@media (min-width:576px){ .partners img{height:140px} }
@media (min-width:992px){ .partners img{height:170px} }
.social{display:flex;flex-wrap:nowrap;justify-content:flex-end;gap:16px}
.social-item{display:flex;align-items:center;justify-content:center;width:120px;height:120px;border-radius:12px;background:#fff;box-shadow:0 6px 16px rgba(0,0,0,0.06)}
.social-item i{font-size:48px;color:#2e7d32}
@media (min-width:576px){ .social-item{width:140px;height:140px} .social-item i{font-size:64px} }
@media (min-width:992px){ .social-item{width:170px;height:170px} .social-item i{font-size:84px} }
.contact-icon{display:inline-flex;align-items:center;justify-content:center;width:40px;height:40px;border-radius:50%;background:#2e7d32;color:#fff;margin-right:10px;font-size:18px;transition:transform .2s}
.contact-icon:hover{transform:translateY(-2px)}
.section-title{font-weight:700;font-size:1.35rem}
.mission{background:#fff;border-radius:16px;padding:26px;box-shadow:0 8px 20px rgba(46,125,50,0.1)}
.carousel-img{width:100vw;height:100vh;object-fit:cover;border-radius:12px}
.hero-overlay{position:absolute;left:0;top:0;width:100%;height:100%;display:flex;align-items:center;justify-content:center;pointer-events:none}
.hero-overlay .content{pointer-events:auto;background:rgba(0,0,0,0.45);color:#fff;padding:24px 28px;border-radius:12px;backdrop-filter:blur(4px) saturate(110%);box-shadow:0 12px 28px rgba(0,0,0,0.35);text-shadow:0 2px 8px rgba(0,0,0,0.6)}
.stat .counter{font-weight:700;font-size:2.6rem;margin-right:8px}
.reveal{opacity:0;transform:translateY(12px);transition:opacity .6s,transform .6s}
.reveal.show{opacity:1;transform:none}
html{scroll-behavior:smooth}
.navbar{font-size:1rem}
.stat{font-size:1.1rem}
</style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-success sticky-top">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center gap-2" href="#home"><span class="badge bg-light text-success">🌱</span><span class="brand-name">Farmer Training Center</span></a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav"><span class="navbar-toggler-icon"></span></button>
    <div id="nav" class="collapse navbar-collapse justify-content-end">
      <ul class="navbar-nav mb-2 mb-lg-0 align-items-lg-center">
        <li class="nav-item"><a class="nav-link" href="#home">Home</a></li>
        <li class="nav-item"><a class="nav-link" href="#about">About</a></li>
        <li class="nav-item"><a class="nav-link" href="#trainings">Trainings</a></li>
        <li class="nav-item"><a class="nav-link" href="#contact">Contact</a></li>
      </ul>
      <div class="d-flex align-items-center ms-lg-3">
        <a class="btn btn-outline-light btn-sm" href="/Farmer_Training_Certification_Registry/auth/login.php">Login</a>
      </div>
    </div>
  </div>
</nav>
<div id="home" class="container-fluid px-0">
  <div class="row g-0">
    <div class="col-12">
      <div id="heroCarousel" class="carousel slide position-relative" data-bs-ride="carousel" data-bs-interval="5000">
        <div class="carousel-inner">
          <?php if ($carousel): $i=0; foreach ($carousel as $img): ?>
          <div class="carousel-item <?php echo $i===0?'active':''; ?>">
            <img src="<?php echo htmlspecialchars($img); ?>" class="d-block w-100 carousel-img" alt="">
          </div>
          <?php $i++; endforeach; else: ?>
          <div class="carousel-item active"><img src="https://images.unsplash.com/photo-1517638851339-66f02f0f0a0e?auto=format&fit=crop&w=1400&q=60" class="d-block w-100 carousel-img" alt=""></div>
          <?php endif; ?>
        </div>
        <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev"><span class="carousel-control-prev-icon"></span></button>
        <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next"><span class="carousel-control-next-icon"></span></button>
        <div class="hero-overlay">
          <div class="content text-center">
            <div class="display-6 fw-bold mb-3">Grow skills. Strengthen harvests.</div>
            <a href="#trainings" class="btn btn-success btn-lg fw-semibold shadow">Explore Trainings</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<div class="container py-4">
  <div class="row g-3">
    <div class="col-12 reveal">
      <div class="stats">
        <div class="stat"><span class="counter" data-count="<?php echo $farmersTrained; ?>"></span> Farmers Trained</div>
        <div class="stat"><span class="counter" data-count="<?php echo $trainingsCount; ?>"></span> Trainings</div>
        <div class="stat"><span class="counter" data-count="95"></span>% Satisfaction Rate</div>
        <div class="stat"><span class="counter" data-count="<?php echo $barangaysServed; ?>"></span> Barangays Served</div>
      </div>
    </div>
  </div>
  <div id="about" class="row g-3 mt-4 reveal">
    <div class="col-12">
      <div class="mission">
        <div class="section-title mb-2">Our Mission & Goals</div>
        <p class="mb-0">We empower farmers, trainers, and communities through accessible, high-quality training and certification. Our programs elevate skills, strengthen livelihoods, and foster sustainable, resilient agriculture across barangays and municipalities.</p>
      </div>
    </div>
  </div>
  <div id="trainings" class="row g-3 mt-4 reveal">
    <div class="col-12">
      <div class="card">
        <div class="card-body">
          <div class="section-title mb-2">Upcoming Trainings</div>
          <?php if ($upcoming): foreach ($upcoming as $u): ?>
          <div class="d-flex justify-content-between align-items-center list-item">
            <div class="fw-semibold me-2"><?php echo htmlspecialchars($u['title']); ?></div>
            <div class="text-muted small me-2"><?php echo htmlspecialchars($u['start_date']); ?></div>
            <div class="text-muted small me-2"><?php echo htmlspecialchars($u['location'] ?? ''); ?></div>
            <div class="text-muted small me-2"><?php echo htmlspecialchars($u['barangay'] ?? ''); ?></div>
            <a class="btn btn-sm btn-outline-success" href="/Farmer_Training_Certification_Registry/trainings/view.php?id=<?php echo (int)$u['id']; ?>">View</a>
          </div>
          <?php endforeach; else: ?>
          <div class="text-muted">No upcoming trainings</div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
  <div class="row g-3 mt-4 reveal">
    <div class="col-12">
      <div class="card">
        <div class="card-body partners text-center">
          <div class="section-title mb-3">Partners & Supporters</div>
          <div class="logos">
            <div class="logo-item"><img src="/Farmer_Training_Certification_Registry/assets/logo/Department_of_Agriculture_of_the_Philippines.svg.png" alt="DA"></div>
            <div class="logo-item"><img src="/Farmer_Training_Certification_Registry/assets/logo/MAGALLANES_LOGO.png" alt="LGU"></div>
            <div class="logo-item"><img src="/Farmer_Training_Certification_Registry/assets/logo/Flag_of_Cabadbaran__Agusan_del_Norte-removebg-preview.png" alt="Barangay"></div>
            <div class="logo-item"><img src="/Farmer_Training_Certification_Registry/assets/logo/360_F_1091183481_lrB77TJUEMGmIpGZyYizS864CzsNf37J-removebg-preview.png" alt="NGO"></div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <div id="contact" class="row g-3 mt-4 reveal">
    <div class="col-12">
      <div class="card">
        <div class="card-body">
          <div class="section-title mb-2">Contact Us</div>
          <div class="row align-items-center">
            <div class="col-12 col-lg-6">
              <div class="mb-1">📍 Address: Barangay Marcos, Magallanes, Agusan del Norte</div>
              <div class="mb-1">📞 Phone: (045) 123-4567 / 0912-345-6789</div>
              <div class="mb-1">📧 Email: farmingtrainingcenter@barangay.ph</div>
              <div class="mb-1">🕒 Office Hours: Mon-Fri, 8AM-5PM</div>
            </div>
            <div class="col-12 col-lg-6">
              <div class="social mt-3 mt-lg-0">
                <a class="social-item" href="#" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
                <a class="social-item" href="#" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
                <a class="social-item" href="#" aria-label="X"><i class="bi bi-twitter-x"></i></a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
var nav=document.querySelector('.navbar');
function onScroll(){ if(window.scrollY>20){ nav.classList.add('scrolled'); } else { nav.classList.remove('scrolled'); } }
document.addEventListener('scroll', onScroll); onScroll();
var io=new IntersectionObserver(function(entries){ entries.forEach(function(e){ if(e.isIntersecting){ e.target.classList.add('show'); } }); },{threshold:0.12});
document.querySelectorAll('.reveal').forEach(function(el){ io.observe(el); });
function animateCount(el){ var target=parseInt(el.dataset.count,10)||0; var duration=1200; var startTime=null; function step(ts){ if(!startTime) startTime=ts; var progress=Math.min((ts-startTime)/duration,1); var value=Math.floor(progress*target); el.textContent=value.toLocaleString(); if(progress<1){ requestAnimationFrame(step);} } requestAnimationFrame(step); }
var coi=new IntersectionObserver(function(entries){ entries.forEach(function(e){ if(e.isIntersecting){ var el=e.target; if(!el.dataset.counted){ el.dataset.counted='1'; animateCount(el);} } }); },{threshold:0.6});
document.querySelectorAll('.counter').forEach(function(el){ coi.observe(el); });
</script>
</body>
</html>
