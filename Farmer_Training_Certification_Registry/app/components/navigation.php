<?php
// Navigation helper functions
function getDashboardUrl($roles) {
    if (in_array('admin', $roles, true) || in_array('staff', $roles, true)) {
        return '/Farmer_Training_Certification_Registry/dashboard.php';
    } elseif (in_array('trainer', $roles, true)) {
        return '/Farmer_Training_Certification_Registry/trainers/home.php';
    } else {
        return '/Farmer_Training_Certification_Registry/farmers/index.php';
    }
}

// Main navigation function
function renderNavbar($currentPage = '') {
    $roles = $_SESSION['roles'] ?? [];
    $dashboardUrl = getDashboardUrl($roles);
    
    // Add Font Awesome if not already included
    static $fontAwesomeIncluded = false;
    if (!$fontAwesomeIncluded) {
        echo '<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">';
        $fontAwesomeIncluded = true;
    }
    ?>
    <nav class="navbar navbar-expand-lg navbar-dark bg-success">
        <div class="container">
            <a class="navbar-brand" href="<?php echo $dashboardUrl; ?>">
                <i class="fas fa-leaf me-2"></i>Registry
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link <?php echo $currentPage === 'dashboard' ? 'active' : ''; ?>" 
                           href="<?php echo $dashboardUrl; ?>">
                            Dashboard
                        </a>
                    </li>
                    <?php if (in_array('admin', $roles, true) || in_array('staff', $roles, true)): ?>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $currentPage === 'trainings' ? 'active' : ''; ?>" 
                           href="/Farmer_Training_Certification_Registry/trainings/index.php">
                            Trainings
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $currentPage === 'trainers' ? 'active' : ''; ?>" 
                           href="/Farmer_Training_Certification_Registry/trainers/index.php">
                            Trainers
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
                <div class="d-flex">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <a class="btn btn-outline-light" 
                           href="/Farmer_Training_Certification_Registry/auth/logout.php">
                            <i class="fas fa-sign-out-alt me-1"></i>Logout
                        </a>
                    <?php else: ?>
                        <a class="btn btn-outline-light" 
                           href="/Farmer_Training_Certification_Registry/auth/login.php">
                            <i class="fas fa-sign-in-alt me-1"></i>Login
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>
    <?php
}
?>
