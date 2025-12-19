<?php
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/rbac.php';
requireRole(['farmer']);
$calTrainings = $pdo->query('SELECT id, title, start_date, end_date FROM trainings WHERE is_published = 1')->fetchAll();
$calAnnouncements = $pdo->query('SELECT id, title, published_at FROM announcements ORDER BY published_at DESC LIMIT 100')->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Farmer Calendar</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<style>
body { font-family: 'Poppins', sans-serif; background:#f7faf7; }
.calendar { border:none; border-radius:16px; box-shadow:0 8px 20px rgba(46,125,50,0.1); }
.cal-header { display:flex; align-items:center; justify-content:space-between; }
.cal-title { font-weight:600; }
.cal-grid { display:grid; grid-template-columns:repeat(7,1fr); gap:6px; }
.cal-cell { background:#fff; border:1px solid #e6f0e6; border-radius:8px; min-height:90px; padding:6px; }
.cal-cell .day { font-weight:600; color:#6c757d; }
.cal-event { display:block; margin-top:4px; font-size:12px; padding:2px 6px; border-radius:8px; background:#e8f5e9; color:#1b5e20; text-decoration:none; }
.cal-event.announcement { background:#e3f2fd; color:#0d47a1; }
</style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
<div class="container">
<a class="navbar-brand" href="/Farmer_Training_Certification_Registry/farmers/index.php">Farming Training Center</a>
<div class="d-flex">
<button class="btn btn-light me-2" onclick="window.history.back()">
    <i class="bi bi-arrow-left me-1"></i>Back
</button>
<a class="btn btn-outline-light" href="/Farmer_Training_Certification_Registry/auth/logout.php">Logout</a>
</div>
</div>
</nav>
<div class="container py-4">
  <div class="mb-3">
    <h1 class="h3 mb-2">farmer Training Certification registry</h1>
    <nav class="navbar navbar-expand bg-white border rounded px-3">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item"><a class="nav-link" href="/Farmer_Training_Certification_Registry/farmers/index.php">Home</a></li>
        <li class="nav-item"><a class="nav-link active" href="/Farmer_Training_Certification_Registry/farmers/calendar.php">Dashboard</a></li>
        <li class="nav-item"><a class="nav-link" href="/Farmer_Training_Certification_Registry/announcements/index.php">Events</a></li>
        <li class="nav-item"><a class="nav-link" href="/Farmer_Training_Certification_Registry/trainings/index.php">Courses</a></li>
      </ul>
    </nav>
  </div>
  <div class="card calendar">
    <div class="card-body">
      <div class="cal-header mb-2">
        <div class="cal-title" id="calMonth"></div>
        <div>
          <button class="btn btn-sm btn-outline-success me-2" id="prevMonth">Prev</button>
          <button class="btn btn-sm btn-outline-success" id="nextMonth">Next</button>
        </div>
      </div>
      <div class="text-muted mb-2">Sun • Mon • Tue • Wed • Thu • Fri • Sat</div>
      <div id="calGrid" class="cal-grid"></div>
      <div class="mt-3">
        <div class="fw-semibold mb-1">Selected Day</div>
        <div id="calList" class="list-group"></div>
      </div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const trainings = <?php echo json_encode($calTrainings); ?>;
const announcements = <?php echo json_encode($calAnnouncements); ?>;
let current = new Date();
function fmtYmd(d){const y=d.getFullYear();const m=('0'+(d.getMonth()+1)).slice(-2);const day=('0'+d.getDate()).slice(-2);return `${y}-${m}-${day}`}
function rangeDates(s,e){const res=[];const sd=new Date(s);const ed=new Date(e||s);for(let d=new Date(sd); d<=ed; d.setDate(d.getDate()+1)){res.push(fmtYmd(d));}return res}
const eventsByDate = {};
trainings.forEach(t=>{rangeDates(t.start_date,t.end_date).forEach(d=>{(eventsByDate[d]=eventsByDate[d]||[]).push({type:'training',title:t.title,id:t.id});})});
announcements.forEach(a=>{const d=(a.published_at||'').slice(0,10);if(d){(eventsByDate[d]=eventsByDate[d]||[]).push({type:'announcement',title:a.title,id:a.id});}});
function render(){const year=current.getFullYear();const month=current.getMonth();const first=new Date(year,month,1);const last=new Date(year,month+1,0);document.getElementById('calMonth').textContent=current.toLocaleString(undefined,{month:'long',year:'numeric'});const grid=document.getElementById('calGrid');grid.innerHTML='';const startPad=first.getDay();for(let i=0;i<startPad;i++){const cell=document.createElement('div');cell.className='cal-cell';grid.appendChild(cell);}for(let day=1;day<=last.getDate();day++){const dateStr=`${year}-${('0'+(month+1)).slice(-2)}-${('0'+day).slice(-2)}`;const cell=document.createElement('div');cell.className='cal-cell';const dEl=document.createElement('div');dEl.className='day';dEl.textContent=day;cell.appendChild(dEl);const evs=eventsByDate[dateStr]||[];evs.slice(0,3).forEach(ev=>{const a=document.createElement('a');a.className='cal-event'+(ev.type==='announcement'?' announcement':'');a.href= ev.type==='training'? '/Farmer_Training_Certification_Registry/trainings/view.php?id='+ev.id : '/Farmer_Training_Certification_Registry/announcements/index.php';a.textContent=ev.title;cell.appendChild(a);});cell.addEventListener('click',()=>renderList(dateStr));grid.appendChild(cell);}renderList(fmtYmd(new Date()));}
function renderList(dateStr){const list=document.getElementById('calList');list.innerHTML='';const evs=eventsByDate[dateStr]||[];if(!evs.length){const empty=document.createElement('div');empty.className='list-group-item';empty.textContent='No events';list.appendChild(empty);return;}evs.forEach(ev=>{const item=document.createElement('a');item.className='list-group-item list-group-item-action';item.href= ev.type==='training'? '/Farmer_Training_Certification_Registry/trainings/view.php?id='+ev.id : '/Farmer_Training_Certification_Registry/announcements/index.php';item.textContent=ev.title;list.appendChild(item);});}
document.getElementById('prevMonth').addEventListener('click',()=>{current.setMonth(current.getMonth()-1);render();});
document.getElementById('nextMonth').addEventListener('click',()=>{current.setMonth(current.getMonth()+1);render();});
render();
</script>
</body>
</html>
