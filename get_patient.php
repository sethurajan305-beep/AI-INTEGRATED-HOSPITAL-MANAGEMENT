<?php
session_start();
include("../connection.php");

$pid = isset($_GET['pid']) ? intval($_GET['pid']) : 0;
if ($pid <= 0) { echo json_encode(['success'=>false]); exit; }

$stmt = $database->prepare("SELECT pname, pdob, pemail, IFNULL(bloodgroup,'') AS bloodgroup, IFNULL(bp,'') AS bp FROM patient WHERE pid=? LIMIT 1");
$stmt->bind_param("i", $pid);
$stmt->execute();
$r = $stmt->get_result()->fetch_assoc();
if (!$r) { echo json_encode(['success'=>false]); exit; }

// compute age from pdob if available
$age = null;
if (!empty($r['pdob']) && $r['pdob'] != '0000-00-00') {
    $dob = new DateTime($r['pdob']);
    $now = new DateTime();
    $age = $now->diff($dob)->y;
}

echo json_encode([
    'success' => true,
    'name' => $r['pname'],
    'pemail' => $r['pemail'],
    'age' => $age,
    'bloodgroup' => $r['bloodgroup'],
    'bp' => $r['bp']
]);
