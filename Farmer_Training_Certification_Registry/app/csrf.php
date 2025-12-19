<?php
declare(strict_types=1);
function csrf_token(): string {
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['_csrf'];
}
function verify_csrf(): bool {
    return isset($_POST['_csrf']) && isset($_SESSION['_csrf']) && hash_equals($_SESSION['_csrf'], $_POST['_csrf']);
}
