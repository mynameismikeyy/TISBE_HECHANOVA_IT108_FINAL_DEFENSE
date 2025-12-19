<?php
declare(strict_types=1);
function logAction(PDO $pdo, ?int $userId, string $action, string $entity, ?int $entityId, ?string $details = null): void {
    $stmt = $pdo->prepare('INSERT INTO audit_logs (user_id, action, entity, entity_id, details) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$userId, $action, $entity, $entityId, $details]);
}
