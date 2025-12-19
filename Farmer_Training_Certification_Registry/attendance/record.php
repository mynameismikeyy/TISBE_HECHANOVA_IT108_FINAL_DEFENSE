<?php
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/rbac.php';
require_once __DIR__.'/../app/csrf.php';
require_once __DIR__.'/../app/audit.php';
requireRole(['trainer','staff','admin']);
$message = '';
$messageType = 'success';
$selectedTrainingId = (int)($_GET['training_id'] ?? 0);

// Fetch trainings for the selection dropdown
$today_for_training_select = date('Y-m-d');
$allTrainingsStmt = $pdo->prepare('SELECT id, title FROM trainings WHERE start_date <= ? AND end_date >= ? ORDER BY start_date DESC');
$allTrainingsStmt->execute([$today_for_training_select, $today_for_training_select]);
$allTrainings = $allTrainingsStmt->fetchAll();

$selectedTraining = null; $isUpcoming = false; $isOngoing = false; $isEnded = false; $today = date('Y-m-d');
if ($selectedTrainingId) {
    $trow = $pdo->prepare('SELECT id, title, start_date, end_date FROM trainings WHERE id = ?');
    $trow->execute([$selectedTrainingId]);
    $selectedTraining = $trow->fetch();
    if ($selectedTraining) {
        $isUpcoming = ($selectedTraining['start_date'] > $today);
        $isEnded = ($selectedTraining['end_date'] < $today);
        $isOngoing = ($selectedTraining['start_date'] <= $today && $selectedTraining['end_date'] >= $today);
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) { $message = 'Invalid request'; $messageType = 'danger'; }
    $trainingId = (int)($_POST['training_id'] ?? 0);
    $farmerId = (int)($_POST['farmer_user_id'] ?? 0);
    $override = ($_POST['override'] ?? '') === '1';
    $overrideReason = trim($_POST['override_reason'] ?? '');
    $canOverride = hasRole('admin');
    if (!$message && $trainingId) {
        $trow = $pdo->prepare('SELECT start_date, end_date FROM trainings WHERE id = ?');
        $trow->execute([$trainingId]);
        $tr = $trow->fetch();
        if ($tr) {
            $upcoming = ($tr['start_date'] > $today);
            $ended = ($tr['end_date'] < $today);
            $ongoing = ($tr['start_date'] <= $today && $tr['end_date'] >= $today);
            if (!$ongoing) {
                if (!($canOverride && $override && $overrideReason !== '')) {
                    $message = 'Training is not ongoing. Recording blocked';
                    $messageType = 'warning';
                }
            }
        }
    }
    if (!$message && $trainingId && $farmerId) {
        $check = $pdo->prepare('SELECT id FROM enrollments WHERE training_id = ? AND farmer_user_id = ? AND status = "approved"');
        $check->execute([$trainingId, $farmerId]);
        if ($check->fetch()) {
            $exists = $pdo->prepare('SELECT id FROM attendance WHERE training_id = ? AND farmer_user_id = ? AND DATE(attended_at) = CURDATE()');
            $exists->execute([$trainingId, $farmerId]);
            if ($exists->fetch()) {
                $message = 'Attendance already recorded today';
                $messageType = 'warning';
            } else {
                $method = ($canOverride && $override) ? 'manual_override' : 'manual';
                $stmt = $pdo->prepare('INSERT INTO attendance (training_id, farmer_user_id, attended_at, method, scanner_user_id) VALUES (?, ?, NOW(), ?, ?)');
                $stmt->execute([$trainingId, $farmerId, $method, (int)$_SESSION['user_id']]);
                $message = 'Attendance recorded';
                $messageType = 'success';
                $extra = 'training_id='.$trainingId.',farmer_user_id='.$farmerId.($method==='manual_override' ? ',override_reason='.preg_replace('/[,\\n\\r]/',' ',$overrideReason) : '');
                logAction($pdo, (int)$_SESSION['user_id'], 'attendance_recorded', 'attendance', null, $extra);
            }
        } else {
            $message = 'Farmer is not approved for this training';
            $messageType = 'danger';
        }
    }
}
$farmers = [];
if ($selectedTrainingId) {
    $farmersStmt = $pdo->prepare('SELECT u.id, u.first_name, u.last_name, EXISTS(SELECT 1 FROM attendance a WHERE a.training_id = e.training_id AND a.farmer_user_id = e.farmer_user_id AND DATE(a.attended_at) = CURDATE()) AS attended_today FROM enrollments e JOIN users u ON e.farmer_user_id = u.id WHERE e.training_id = ? AND e.status IN ("approved","completed") ORDER BY u.last_name');
    $farmersStmt->execute([$selectedTrainingId]);
    $farmers = $farmersStmt->fetchAll();
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Record Attendance</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<link href="/Farmer_Training_Certification_Registry/assets/css/app.css" rel="stylesheet">
<style>
#ovr.form-check-input { border: 2px solid #000 !important; }
#ovr.form-check-input:focus { box-shadow: none; }
</style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
<div class="container">
<a class="navbar-brand" href="/Farmer_Training_Certification_Registry/dashboard.php">Farming Training Center</a>
<div class="d-flex">
<a class="btn btn-light me-2" href="/Farmer_Training_Certification_Registry/dashboard.php">Dashboard</a>
<a class="btn btn-outline-light" href="/Farmer_Training_Certification_Registry/auth/logout.php">Logout</a>
</div>
</div>
</nav>
<div class="container py-4">
<div class="page-header"><div class="h4 mb-0">Record Attendance</div></div>
<?php if ($message): ?><div class="alert alert-<?php echo htmlspecialchars($messageType); ?>"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>

<form method="GET" action="record.php" class="row g-3 mb-4 align-items-end">
    <div class="col-md-6">
        <label for="training-select" class="form-label">1. Select Training</label>
        <select id="training-select" name="training_id" class="form-select" onchange="this.form.submit()">
            <option value="">-- Choose a Training --</option>
            <?php foreach ($allTrainings as $training): ?>
                <option value="<?php echo $training['id']; ?>" <?php echo ($selectedTrainingId == $training['id']) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($training['title']); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
</form>

<?php if ($selectedTraining): ?>
<div class="alert alert-<?php echo $isOngoing?'success':($isUpcoming?'info':'secondary'); ?>">
  <div><strong>Training:</strong> <?php echo htmlspecialchars($selectedTraining['title']); ?></div>
  <div><strong>Schedule:</strong> <?php echo htmlspecialchars($selectedTraining['start_date']); ?> to <?php echo htmlspecialchars($selectedTraining['end_date']); ?></div>
  <div><strong>Status:</strong> <?php echo $isOngoing?'Ongoing':($isUpcoming?'Upcoming':($isEnded?'Ended':'Unknown')); ?></div>
</div>
<?php endif; ?>
<form method="post" class="row g-3 align-items-end">
    <input type="hidden" name="_csrf" value="<?php echo csrf_token(); ?>">
    <input type="hidden" name="training_id" value="<?php echo $selectedTrainingId; ?>">
    <input type="hidden" name="farmer_user_id" id="farmer-user-id-hidden">

    <div class="col-md-6">
        <label for="farmer-search" class="form-label">Farmer</label>
        <div class="position-relative">
            <input class="form-control" id="farmer-search" placeholder="Type to search..." required autocomplete="off" <?php echo $selectedTrainingId ? '' : 'disabled'; ?>>
            <div id="farmer-results" class="list-group position-absolute w-100" style="z-index: 1000; display: none;"></div>
        </div>
    </div>

    <div class="col-auto">
        <button class="btn btn-success" type="submit" <?php echo ($selectedTraining && !$isOngoing && !hasRole('admin')) ? 'disabled' : ''; ?>>Record</button>
    </div>

    <?php if ($selectedTraining && !$isOngoing && hasRole('admin')): ?>
    <div class="col-12 mt-3">
        <div class="alert alert-warning">Training is not ongoing. Admin override is required to record.</div>
        <div class="row g-2 align-items-center mb-2">
          <div class="col-auto">
            <input type="checkbox" name="override" value="1" class="form-check-input" id="ovr">
            <label for="ovr" class="form-check-label">Allow post-schedule recording</label>
          </div>
          <div class="col">
            <input type="text" name="override_reason" class="form-control" placeholder="Reason (required for override)">
          </div>
        </div>
    </div>
    <?php endif; ?>
</form>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const farmers = <?php echo json_encode($farmers); ?>;
    const searchInput = document.getElementById('farmer-search');
    const hiddenInput = document.getElementById('farmer-user-id-hidden');
    const resultsContainer = document.getElementById('farmer-results');
    const form = document.querySelector('form');

    searchInput.addEventListener('input', function(e) {
        const query = e.target.value.toLowerCase();
        resultsContainer.innerHTML = '';
        hiddenInput.value = '';

        if (query.length < 1) {
            resultsContainer.style.display = 'none';
            return;
        }

        const filteredFarmers = farmers.filter(farmer => 
            farmer.first_name.toLowerCase().includes(query) || 
            farmer.last_name.toLowerCase().includes(query)
        );

        if (filteredFarmers.length > 0) {
            resultsContainer.style.display = 'block';
        } else {
            resultsContainer.style.display = 'none';
        }

        filteredFarmers.forEach(farmer => {
            const item = document.createElement('a');
            item.href = '#';
            item.classList.add('list-group-item', 'list-group-item-action');
            
            let text = `${farmer.first_name} ${farmer.last_name}`;
            if (parseInt(farmer.attended_today) === 1) {
                text += ' — Recorded today';
                item.classList.add('disabled');
            }
            
            item.textContent = text;
            item.dataset.id = farmer.id;
            item.dataset.name = `${farmer.first_name} ${farmer.last_name}`;

            item.addEventListener('click', function(evt) {
                evt.preventDefault();
                if (parseInt(farmer.attended_today) === 1) return;

                searchInput.value = evt.target.dataset.name;
                hiddenInput.value = evt.target.dataset.id;
                resultsContainer.innerHTML = '';
                resultsContainer.style.display = 'none';
            });

            resultsContainer.appendChild(item);
        });
    });

    document.addEventListener('click', function(e) {
        if (!e.target.closest('.position-relative')) {
            resultsContainer.innerHTML = '';
            resultsContainer.style.display = 'none';
        }
    });

    form.addEventListener('submit', function(e) {
        if (searchInput.value && !hiddenInput.value) {
            let isValid = false;
            for(const farmer of farmers) {
                const fullName = `${farmer.first_name} ${farmer.last_name}`;
                if(searchInput.value === fullName) {
                    hiddenInput.value = farmer.id;
                    isValid = true;
                    break;
                }
            }

            if (!isValid) {
                alert('Please select a valid farmer from the list.');
                e.preventDefault();
            }
        }
    });
});
</script>
</body>
</html>