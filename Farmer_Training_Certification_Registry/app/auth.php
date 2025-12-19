<?php
declare(strict_types=1);
function findUserByEmail(PDO $pdo, string $email): ?array {
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? AND is_active = 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    return $user ?: null;
}
function getUserRoles(PDO $pdo, int $userId): array {
    $stmt = $pdo->prepare('SELECT r.name FROM user_roles ur JOIN roles r ON ur.role_id = r.id WHERE ur.user_id = ?');
    $stmt->execute([$userId]);
    return array_map(fn($row) => $row['name'], $stmt->fetchAll(PDO::FETCH_ASSOC));
}
function login(PDO $pdo, string $email, string $password): bool {
    $user = findUserByEmail($pdo, $email);
    if (!$user) return false;
    if (!password_verify($password, $user['password_hash'])) return false;
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['user_name'] = $user['first_name'].' '.$user['last_name'];
    $_SESSION['roles'] = getUserRoles($pdo, (int)$user['id']);
    return true;
}
function logout(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}
function isAuthenticated(): bool {
    return isset($_SESSION['user_id']);
}
