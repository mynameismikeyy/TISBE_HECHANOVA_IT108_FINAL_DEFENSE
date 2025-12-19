<?php
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/rbac.php';
require_once __DIR__.'/../app/audit.php';
require_once __DIR__.'/../app/csrf.php';
header('Content-Type: application/json');
requireRole(['admin','trainer','staff']);
$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data) || !isset($data['_csrf']) || !hash_equals($_SESSION['_csrf'] ?? '', $data['_csrf'])) {
    echo json_encode(['ok'=>false,'message'=>'Invalid request']);
    exit;
}
$payload = trim($data['payload'] ?? '');
if ($payload === '' || strpos($payload, 'ATTEND:') !== 0) {
    echo json_encode(['ok'=>false,'message'=>'Invalid payload']);
    exit;
}
$parts = explode(':', $payload);
if (count($parts) !== 3) { echo json_encode(['ok'=>false,'message'=>'Bad payload']); exit; }
$trainingId = (int)$parts[1];
$farmerId = (int)$parts[2];
if (!$trainingId || !$farmerId) { echo json_encode(['ok'=>false,'message'=>'Missing ids']); exit; }
$check = $pdo->prepare('SELECT id FROM enrollments WHERE training_id = ? AND farmer_user_id = ? AND status = "approved"');
$check->execute([$trainingId, $farmerId]);
if (!$check->fetch()) { echo json_encode(['ok'=>false,'message'=>'Enrollment not approved']); exit; }
$dupe = $pdo->prepare('SELECT id FROM attendance WHERE training_id = ? AND farmer_user_id = ? AND attended_at >= (NOW() - INTERVAL 5 MINUTE)');
$dupe->execute([$trainingId, $farmerId]);
if ($dupe->fetch()) { echo json_encode(['ok'=>true,'message'=>'Already recorded recently']); exit; }
$ins = $pdo->prepare('INSERT INTO attendance (training_id, farmer_user_id, attended_at, method, scanner_user_id) VALUES (?, ?, NOW(), "qr", ?)');
$ins->execute([$trainingId, $farmerId, (int)$_SESSION['user_id']]);
logAction($pdo, (int)$_SESSION['user_id'], 'attendance_recorded', 'attendance', null, 'method=qr,training_id='.$trainingId.',farmer_user_id='.$farmerId);
echo json_encode(['ok'=>true,'message'=>'Attendance recorded']);
