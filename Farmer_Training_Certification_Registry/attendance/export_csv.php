<?php
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/rbac.php';
requireRole(['admin','trainer','staff']);
$trainingId = (int)($_GET['training_id'] ?? 0);
$dateFrom = trim($_GET['from'] ?? '');
$dateTo = trim($_GET['to'] ?? '');
$params = [];
$sql = 'SELECT t.title AS training_title, fu.first_name AS f_first, fu.last_name AS f_last, a.method, a.attended_at, su.first_name AS s_first, su.last_name AS s_last FROM attendance a JOIN trainings t ON a.training_id = t.id JOIN users fu ON a.farmer_user_id = fu.id LEFT JOIN users su ON a.scanner_user_id = su.id';
$conds = [];
if ($trainingId) { $conds[] = 'a.training_id = ?'; $params[] = $trainingId; }
if ($dateFrom !== '') { $conds[] = 'a.attended_at >= ?'; $params[] = $dateFrom.' 00:00:00'; }
if ($dateTo !== '') { $conds[] = 'a.attended_at <= ?'; $params[] = $dateTo.' 23:59:59'; }
if ($conds) { $sql .= ' WHERE '.implode(' AND ', $conds); }
$sql .= ' ORDER BY a.attended_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="attendance.csv"');
$out = fopen('php://output', 'w');
fputcsv($out, ['Training','Farmer','Method','Scanner','Attended At']);
foreach ($rows as $r) {
    fputcsv($out, [
        $r['training_title'],
        $r['f_first'].' '.$r['f_last'],
        $r['method'],
        (($r['s_first'] ?? '').' '.($r['s_last'] ?? '')),
        $r['attended_at'],
    ]);
}
fclose($out);
exit;
