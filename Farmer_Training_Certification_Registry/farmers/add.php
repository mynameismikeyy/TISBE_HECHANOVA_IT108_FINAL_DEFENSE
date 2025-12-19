<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../auth/middleware.php';
require_login();
if($_SERVER['REQUEST_METHOD'] === 'POST'){
$first = $_POST['first_name'];
$mi = $_POST['middle_initial'] ?? null;
$last = $_POST['last_name'];
// generate farmer_code (simple)
$farmer_code = 'F'.time();
$sql = 'INSERT INTO farmers (farmer_code, first_name, middle_initial, last_name, barangay, municipality, province, contact) VALUES (:fc,:fn,:mi,:ln,:br,:mun,:prov,:c)';
$stmt = $pdo->prepare($sql);
$stmt->execute([
':fc'=>$farmer_code,':fn'=>$first,':mi'=>$mi,':ln'=>$last,
':br'=>$_POST['barangay'],':mun'=>$_POST['municipality'],':prov'=>$_POST['province'],':c'=>$_POST['contact']
]);
header('Location: list.php');
exit;
}
?>
<!-- Simple HTML form (use bootstrap) -->