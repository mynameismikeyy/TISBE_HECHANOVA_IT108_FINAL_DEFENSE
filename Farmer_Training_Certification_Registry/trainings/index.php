<?php
require_once __DIR__.'/../app/bootstrap.php';
$roles = $_SESSION['roles'] ?? [];
// Admin-authored, published trainings grouped by type
$fishStmt = $pdo->query('SELECT t.id, t.title, t.start_date, t.end_date FROM trainings t JOIN user_roles ur ON t.created_by = ur.user_id JOIN roles r ON ur.role_id = r.id WHERE r.name = "admin" AND t.is_published = 1 AND t.type = "fishery" ORDER BY t.start_date DESC');
$fishTrainings = $fishStmt->fetchAll();
$cropStmt = $pdo->query('SELECT t.id, t.title, t.start_date, t.end_date FROM trainings t JOIN user_roles ur ON t.created_by = ur.user_id JOIN roles r ON ur.role_id = r.id WHERE r.name = "admin" AND t.is_published = 1 AND t.type = "crop" ORDER BY t.start_date DESC');
$cropTrainings = $cropStmt->fetchAll();
$livStmt = $pdo->query('SELECT t.id, t.title, t.start_date, t.end_date FROM trainings t JOIN user_roles ur ON t.created_by = ur.user_id JOIN roles r ON ur.role_id = r.id WHERE r.name = "admin" AND t.is_published = 1 AND t.type = "livestock" ORDER BY t.start_date DESC');
$livTrainings = $livStmt->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Trainings</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<link href="/Farmer_Training_Certification_Registry/assets/css/app.css" rel="stylesheet">
<style>
.category-card{
    min-height: 300px;
    padding: 0;
    border: none;
    width: 100%;
    max-width: 350px;
    padding: 0;
    overflow: hidden;
    position: relative;
    border-radius: 14px;
    border: 2px solid #e6f0e6;
    box-shadow: 0 8px 18px rgba(46,125,50,0.15);
    margin: 1rem;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    display: flex;
    flex-direction: column;
    justify-content: flex-end;}
.category-card:hover{transform:translateY(-5px);box-shadow:0 12px 24px rgba(46,125,50,0.2);}
.category-card .card-body{
    padding: 20px;
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
    flex-grow: 1;}
.card-img-container {
    position: relative;
    width: 100%;
    height: 100%;
    border-radius: 12px;
    overflow: hidden;
}

.card-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.3s ease;
}

.title-overlay {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    background: linear-gradient(to top, rgba(0,0,0,0.7) 0%, rgba(0,0,0,0.4) 60%, transparent 100%);
    padding: 1.5rem 1rem 0.75rem;
    color: white;
    text-align: center;
}

.title-overlay a {
    color: white;
    font-size: 1.2rem;
    font-weight: 600;
    text-shadow: 0 1px 3px rgba(0,0,0,0.5);
    display: block;
    transition: transform 0.2s ease;
}

.category-card:hover .title-overlay a {
    transform: translateY(-3px);
}

.category-card:hover .card-img {
    transform: scale(1.03);
}
@media (max-width:767.98px){ .category-card{min-height:100px;aspect-ratio:2.2/1} .category-card .title{font-size:0.95rem} }
.category-row { 
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 3rem;
    margin: 4rem 0;
}

/* Ensure each card column has proper width and spacing */
.category-col {
    flex: 0 0 auto;
    width: 350px;
    margin: 1.5rem;
}
</style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
<div class="container">
<a class="navbar-brand" href="/Farmer_Training_Certification_Registry/dashboard.php">Farming Training Center</a>
<div class="d-flex">
<a class="btn btn-light me-2" href="/Farmer_Training_Certification_Registry/dashboard.php">Dashboard</a>
<a class="btn btn-outline-light" href="/Farmer_Training_Certification_Registry/auth/<?php echo isset($_SESSION['user_id']) ? 'logout.php' : 'login.php'; ?>"><?php echo isset($_SESSION['user_id']) ? 'Logout' : 'Login'; ?></a>
</div>
</div>
</nav>
<div class="container py-5">
<div class="page-header">
  <div class="h4 mb-0">Trainings</div>
  <?php if (in_array('admin',$roles,true)||in_array('trainer',$roles,true)||in_array('staff',$roles,true)): ?>
  <div class="mt-2"><a class="btn btn-light" href="/Farmer_Training_Certification_Registry/dashboard.php">Back to Dashboard</a>
  <a class="btn btn-outline-light ms-2" href="/Farmer_Training_Certification_Registry/trainings/create.php">Create Training</a></div>
  <?php endif; ?>
</div>
<div class="py-5">
<div class="category-row">
  <div class="category-col">
    <div class="card h-100 category-card">
      <div class="card-img-container">
        <img src="/Farmer_Training_Certification_Registry/assets/training/fish.jpeg" class="card-img" alt="Fisheries and Marine">
        <div class="title-overlay">
          <a class="text-decoration-none" href="/Farmer_Training_Certification_Registry/trainings/fishery.php">Fisheries and Marines</a>
        </div>
      </div>
    </div>
  </div>
  <div class="category-col">
    <div class="card h-100 category-card">
      <div class="card-img-container">
        <img src="/Farmer_Training_Certification_Registry/assets/training/crop.jpg" class="card-img" alt="Crops">
        <div class="title-overlay">
          <a class="text-decoration-none" href="/Farmer_Training_Certification_Registry/trainings/crops.php">Crops</a>
        </div>
      </div>
    </div>
  </div>
  <div class="category-col">
    <div class="card h-100 category-card">
      <div class="card-img-container">
        <img src="/Farmer_Training_Certification_Registry/assets/training/livestock.jpg" class="card-img" alt="Livestock and Poultry">
        <div class="title-overlay">
          <a class="text-decoration-none" href="/Farmer_Training_Certification_Registry/trainings/livestock.php">Livestock and Poultry</a>
        </div>
      </div>
    </div>
  </div>
</div>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
