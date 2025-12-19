<?php
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/rbac.php';
require_once __DIR__.'/../app/audit.php';
require_once __DIR__.'/../app/csrf.php';
requireRole(['trainer','admin']);
function uuidv4(): string {
    $data = random_bytes(16);
    $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
    $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) { $message = 'Invalid request'; }
    $trainingId = (int)($_POST['training_id'] ?? 0);
    $farmerId = (int)($_POST['farmer_user_id'] ?? 0);
    $completionDate = $_POST['completion_date'] ?? '';
    if (!$message && $trainingId && $farmerId && $completionDate) {
        $check = $pdo->prepare('SELECT id FROM enrollments WHERE training_id = ? AND farmer_user_id = ? AND status = "completed"');
        $check->execute([$trainingId, $farmerId]);
        if ($check->fetch()) {
            $uuid = uuidv4();
            $pdfPath = '/certificates/files/'.$uuid.'.pdf';
            $qrPayload = '/Farmer_Training_Certification_Registry/certificates/verify.php?uuid='.$uuid;
            $stmt = $pdo->prepare('INSERT INTO certificates (certificate_uuid, training_id, farmer_user_id, trainer_user_id, completion_date, pdf_path, qr_payload, status) VALUES (?, ?, ?, ?, ?, ?, ?, "issued")');
            $stmt->execute([$uuid, $trainingId, $farmerId, (int)$_SESSION['user_id'], $completionDate, $pdfPath, $qrPayload]);
            $message = 'Certificate issued with UUID: '.$uuid;
            logAction($pdo, (int)$_SESSION['user_id'], 'certificate_issued', 'certificate', null, 'uuid='.$uuid.',training_id='.$trainingId.',farmer_user_id='.$farmerId);
        } else {
            $message = 'Farmer is not approved for this training';
        }
    }
}
$trainings = $pdo->query('SELECT id, title FROM trainings ORDER BY start_date DESC')->fetchAll();
$farmers = $pdo->query('SELECT u.id, u.first_name, u.last_name FROM users u JOIN user_roles ur ON u.id = ur.user_id JOIN roles r ON ur.role_id = r.id WHERE r.name = "farmer" AND u.is_active = 1 ORDER BY u.last_name')->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Issue Certificate</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<link href="/Farmer_Training_Certification_Registry/assets/css/app.css" rel="stylesheet">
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
<div class="page-header"><div class="h4 mb-0">Issue Certificate</div></div>
<?php if ($message): ?><div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
<form method="post" class="row g-3">
<input type="hidden" name="_csrf" value="<?php echo csrf_token(); ?>">
<input type="hidden" name="training_id" id="training-id-hidden">
<div class="col-md-6">
    <label for="training-search" class="form-label">Training</label>
    <div class="position-relative">
        <input class="form-control" id="training-search" placeholder="Type to search for a training..." required autocomplete="off">
        <div id="training-results" class="list-group position-absolute w-100" style="z-index: 1000; display: none;"></div>
    </div>
</div>
<div class="col-md-6">
    <label for="farmer-search" class="form-label">Farmer</label>
    <div class="position-relative">
        <input type="hidden" name="farmer_user_id" id="farmer-id-hidden">
        <input class="form-control" id="farmer-search" placeholder="Type to search for a farmer..." required autocomplete="off">
        <div id="farmer-results" class="list-group position-absolute w-100" style="z-index: 1000; display: none;"></div>
    </div>
</div>
<div class="col-md-4">
<label class="form-label">Completion Date</label>
<input type="date" name="completion_date" class="form-control" required>
</div>
<div class="col-12">
<button class="btn btn-success" type="submit">Issue</button>
</div>
</form>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Trainings search
    const trainings = <?php echo json_encode($trainings); ?>;
    const trainingSearchInput = document.getElementById('training-search');
    const trainingHiddenInput = document.getElementById('training-id-hidden');
    const trainingResultsContainer = document.getElementById('training-results');
    
    // Farmers search
    const farmers = <?php echo json_encode($farmers); ?>;
    const farmerSearchInput = document.getElementById('farmer-search');
    const farmerHiddenInput = document.getElementById('farmer-id-hidden');
    const farmerResultsContainer = document.getElementById('farmer-results');

    const form = document.querySelector('form');

    function setupSearch(searchInput, hiddenInput, resultsContainer, data, displayField, secondaryField) {
        searchInput.addEventListener('input', function(e) {
            const query = e.target.value.toLowerCase();
            resultsContainer.innerHTML = '';
            hiddenInput.value = '';

            if (query.length < 1) {
                resultsContainer.style.display = 'none';
                return;
            }

            const filteredData = data.filter(item => {
                const main = item[displayField] ? item[displayField].toLowerCase().includes(query) : false;
                const second = secondaryField && item[secondaryField] ? item[secondaryField].toLowerCase().includes(query) : false;
                return main || second;
            });

            if (filteredData.length > 0) {
                resultsContainer.style.display = 'block';
            } else {
                resultsContainer.style.display = 'none';
            }

            filteredData.forEach(item => {
                const a = document.createElement('a');
                a.href = '#';
                a.classList.add('list-group-item', 'list-group-item-action');
                
                let text = item[displayField];
                if (secondaryField && item[secondaryField]) {
                    text += ` ${item[secondaryField]}`;
                }

                a.textContent = text;
                a.dataset.id = item.id;

                a.addEventListener('click', function(evt) {
                    evt.preventDefault();
                    searchInput.value = text;
                    hiddenInput.value = item.id;
                    resultsContainer.innerHTML = '';
                    resultsContainer.style.display = 'none';
                });

                resultsContainer.appendChild(a);
            });
        });
    }

    setupSearch(trainingSearchInput, trainingHiddenInput, trainingResultsContainer, trainings, 'title');
    setupSearch(farmerSearchInput, farmerHiddenInput, farmerResultsContainer, farmers, 'first_name', 'last_name');

    document.addEventListener('click', function(e) {
        if (!e.target.closest('.position-relative')) {
            trainingResultsContainer.style.display = 'none';
            farmerResultsContainer.style.display = 'none';
        }
    });

    form.addEventListener('submit', function(e) {
        // Validation for training
        if (trainingSearchInput.value && !trainingHiddenInput.value) {
            let isValid = trainings.some(t => {
                if (trainingSearchInput.value === t.title) {
                    trainingHiddenInput.value = t.id;
                    return true;
                }
                return false;
            });
            if (!isValid) {
                alert('Please select a valid training from the list.');
                e.preventDefault();
                return;
            }
        }
        
        // Validation for farmer
        if (farmerSearchInput.value && !farmerHiddenInput.value) {
            let isValid = farmers.some(f => {
                const fullName = `${f.first_name} ${f.last_name}`;
                if (farmerSearchInput.value === fullName) {
                    farmerHiddenInput.value = f.id;
                    return true;
                }
                return false;
            });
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