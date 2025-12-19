<?php
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/rbac.php';
require_once __DIR__.'/../app/audit.php';
requireRole(['admin','staff']);
$id = (int)($_GET['id'] ?? 0);
if ($id) {
    $stmt = $pdo->prepare('SELECT is_active FROM users WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if ($row) {
        $new = $row['is_active'] ? 0 : 1;
        $upd = $pdo->prepare('UPDATE users SET is_active = ? WHERE id = ?');
        $upd->execute([$new, $id]);
        logAction($pdo, (int)$_SESSION['user_id'], $new ? 'user_activated' : 'user_deactivated', 'user', $id, null);
    }
}
header('Location: /Farmer_Training_Certification_Registry/users/index.php');
