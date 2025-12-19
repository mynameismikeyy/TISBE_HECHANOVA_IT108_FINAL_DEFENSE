<?php
declare(strict_types=1);
function hasRole(string $role): bool {
    return isset($_SESSION['roles']) && in_array($role, $_SESSION['roles'], true);
}
function requireAuth(): void {
    if (!isAuthenticated()) {
        header('Location: /Farmer_Training_Certification_Registry/auth/login.php');
        exit;
    }
}
function requireRole(array $roles): void {
    requireAuth();
    foreach ($roles as $r) {
        if (hasRole($r)) return;
    }
    http_response_code(403);
    echo 'Forbidden';
    exit;
}
