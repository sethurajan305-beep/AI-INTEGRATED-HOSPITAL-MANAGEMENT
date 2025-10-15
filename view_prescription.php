<?php
include("../connection.php");
$id = $_GET['id'];

$query = "SELECT p.appointmentdate, d.docname 
          FROM prescriptions p 
          JOIN doctor d ON p.docid = d.docid 
          WHERE p.id = ?";
$stmt = $database->prepare($query);
$stmt->bind_param("i", $id);
$stmt->execute();
$pres = $stmt->get_result()->fetch_assoc();

$query2 = "SELECT medicine, quantity, duration FROM prescription_details WHERE prescriptionid = ?";
$stmt2 = $database->prepare($query2);
$stmt2->bind_param("i", $id);
$stmt2->execute();
$result = $stmt2->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Prescription Details</title>
    <style>
        body { font-family: Arial; background-color: #f9fafb; padding: 20px; }
        table { width: 70%; margin: auto; border-collapse: collapse; }
        th, td { border: 1px solid #ccc; padding: 10px; text-align: center; }
        th { background-color: #0a74da; color: white; }
        h3, p { text-align: center; }
    </style>
</head>
<body>
    <h3>Doctor: <?= htmlspecialchars($pres['docname']); ?></h3>
    <p>Date: <?= htmlspecialchars($pres['appointmentdate']); ?></p>
    <table>
        <tr>
            <th>Medicine</th>
            <th>Quantity</th>
            <th>Duration</th>
        </tr>
        <?php while ($row = $result->fetch_assoc()) { ?>
            <tr>
                <td><?= htmlspecialchars($row['medicine']); ?></td>
                <td><?= htmlspecialchars($row['quantity']); ?></td>
                <td><?= htmlspecialchars($row['duration']); ?></td>
            </tr>
        <?php } ?>
    </table>
</body>
</html>
