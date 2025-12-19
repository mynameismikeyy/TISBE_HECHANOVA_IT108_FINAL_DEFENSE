<?php
require_once __DIR__ . '/../app/bootstrap.php';
$roles = $_SESSION['roles'] ?? [];

// Handle search parameter
$search = $_GET['search'] ?? '';

// Handle sort parameter
$sort = $_GET['sort'] ?? 'newest';
$sortOptions = [
    'newest' => 't.start_date DESC',
    'oldest' => 't.start_date ASC',
    'recently_updated' => 't.updated_at DESC',
    'upcoming' => 'CASE WHEN t.start_date >= CURDATE() THEN 0 ELSE 1 END, t.start_date ASC'
];

// Default to newest if invalid sort option is provided
$orderBy = $sortOptions[$sort] ?? $sortOptions['newest'];

// Base query - only select updated_at if we're sorting by it
$selectFields = 't.id, t.title, t.start_date, t.end_date, t.location, t.barangay';

// If sorting by recently_updated, we need to check if the column exists first
if ($sort === 'recently_updated') {
    try {
        $checkColumn = $pdo->query("SHOW COLUMNS FROM trainings LIKE 'updated_at'");
        if ($checkColumn->rowCount() > 0) {
            $selectFields .= ', t.updated_at';
        } else {
            // If updated_at doesn't exist, fall back to start_date for this sort
            $orderBy = 't.start_date DESC';
        }
    } catch (Exception $e) {
        // In case of any error, fall back to start_date
        $orderBy = 't.start_date DESC';
    }
}

$query = "SELECT $selectFields 
          FROM trainings t 
          JOIN user_roles ur ON t.created_by = ur.user_id 
          JOIN roles r ON ur.role_id = r.id 
          WHERE r.name = 'admin' AND t.is_published = 1 AND t.type = 'livestock'";

$params = [];
if (!empty($search)) {
    $query .= " AND (t.title LIKE :search_title OR t.location LIKE :search_location OR t.barangay LIKE :search_barangay)";
    $searchValue = '%' . $search . '%';
    $params[':search_title'] = $searchValue;
    $params[':search_location'] = $searchValue;
    $params[':search_barangay'] = $searchValue;
}

$query .= " ORDER BY $orderBy";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$rows = $stmt->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Livestock and Poultry Trainings</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<link href="/Farmer_Training_Certification_Registry/assets/css/app.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
<div class="container">
<a class="navbar-brand" href="/Farmer_Training_Certification_Registry/dashboard.php">Farming Training Center</a>
<div class="d-flex">
<a class="btn btn-light me-2" href="/Farmer_Training_Certification_Registry/trainings/index.php">Trainings</a>
<a class="btn btn-outline-light" href="/Farmer_Training_Certification_Registry/auth/<?php echo isset($_SESSION['user_id']) ? 'logout.php' : 'login.php'; ?>"><?php echo isset($_SESSION['user_id']) ? 'Logout' : 'Login'; ?></a>
</div>
</div>
</nav>
<div class="container py-4">
<div class="d-flex justify-content-between align-items-center mb-3">
    <div class="h4 mb-0">Livestock and Poultry</div>
    <div class="d-flex">
        <form class="d-flex me-2" role="search">
            <input class="form-control me-2" type="search" name="search" placeholder="Search trainings" aria-label="Search" value="<?php echo htmlspecialchars($search); ?>">
            <button class="btn btn-outline-success" type="submit">Search</button>
        </form>
        <div class="dropdown">
            <button class="btn btn-outline-success dropdown-toggle" type="button" id="sortDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                Sort by: <?php 
                    $sortLabels = [
                        'newest' => 'Newest First',
                        'oldest' => 'Oldest First',
                        'recently_updated' => 'Recently Updated',
                        'upcoming' => 'Upcoming Events'
                    ];
                    echo htmlspecialchars($sortLabels[$sort] ?? 'Sort by');
                ?>
            </button>
            <ul class="dropdown-menu" aria-labelledby="sortDropdown">
                <li><a class="dropdown-item <?php echo $sort === 'newest' ? 'active' : ''; ?>" href="?sort=newest&search=<?php echo urlencode($search); ?>">Newest First</a></li>
                <li><a class="dropdown-item <?php echo $sort === 'oldest' ? 'active' : ''; ?>" href="?sort=oldest&search=<?php echo urlencode($search); ?>">Oldest First</a></li>
                <li><a class="dropdown-item <?php echo $sort === 'recently_updated' ? 'active' : ''; ?>" href="?sort=recently_updated&search=<?php echo urlencode($search); ?>">Recently Updated</a></li>
                <li><a class="dropdown-item <?php echo $sort === 'upcoming' ? 'active' : ''; ?>" href="?sort=upcoming&search=<?php echo urlencode($search); ?>">Upcoming Events</a></li>
            </ul>
        </div>
    </div>
</div>
<?php if (!$rows): ?>
    <div class="text-center text-muted">
        <h5>No trainings found for "<?php echo htmlspecialchars($search); ?>"</h5>
        <p>Try searching for something else.</p>
    </div>
<?php else: ?>
<div class="row g-3">
<?php foreach ($rows as $t): ?>
<div class="col-md-6">
<div class="card h-100"><div class="card-body">
<div class="d-flex justify-content-between align-items-start">
<h5 class="card-title mb-1"><?php echo htmlspecialchars($t['title']); ?></h5>
</div>
<div class="text-muted mb-2"><?php echo htmlspecialchars($t['location'] ?? ''); ?> • <?php echo htmlspecialchars($t['barangay'] ?? ''); ?></div>
<div><?php echo htmlspecialchars($t['start_date']); ?> to <?php echo htmlspecialchars($t['end_date']); ?></div>
<div class="mt-3 d-flex gap-2">
<a class="btn btn-outline-success" href="/Farmer_Training_Certification_Registry/trainings/view.php?id=<?php echo (int)$t['id']; ?>">View</a>
<?php if (isset($_SESSION['user_id']) && in_array('farmer',$roles,true)): ?>
<a class="btn btn-success" href="/Farmer_Training_Certification_Registry/enrollments/apply.php?training_id=<?php echo (int)$t['id']; ?>">Apply</a>
<?php endif; ?>
</div>
</div></div>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
<script>
// Initialize dropdowns
document.addEventListener('DOMContentLoaded', function() {
    var dropdownElementList = [].slice.call(document.querySelectorAll('.dropdown-toggle'));
    var dropdownList = dropdownElementList.map(function (dropdownToggleEl) {
        return new bootstrap.Dropdown(dropdownToggleEl);
    });
});
</script>
</body>
</html>