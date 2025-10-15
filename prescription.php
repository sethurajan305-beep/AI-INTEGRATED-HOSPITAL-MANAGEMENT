<?php
include("../connection.php");
session_start();

$patientid = $_SESSION['pid']; // patient logged in

// Fetch prescriptions
$query = "SELECT p.id, p.appointmentdate, d.docname 
          FROM prescriptions p 
          JOIN doctor d ON p.docid = d.docid 
          WHERE p.patientid = ?";
$stmt = $database->prepare($query);
$stmt->bind_param("i", $patientid);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Prescriptions</title>
    <style>
        body { font-family: Arial; background-color: #f8f9fa; padding: 30px; }
        h2 { text-align: center; }
        table { width: 90%; margin: auto; border-collapse: collapse; }
        th, td { border: 1px solid #ccc; padding: 10px; text-align: center; }
        th { background-color: #0a74da; color: white; }
        a.view-btn {
            background: #2ecc71;
            color: white;
            padding: 6px 12px;
            border-radius: 6px;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <h2>💊 My Prescriptions</h2>
    <table>
        <tr>
            <th>Doctor Name</th>
            <th>Date</th>
            <th>View</th>
        </tr>
        <?php while ($row = $result->fetch_assoc()) { ?>
            <tr>
                <td><?= htmlspecialchars($row['docname']); ?></td>
                <td><?= htmlspecialchars($row['appointmentdate']); ?></td>
                <td><a class="view-btn" href="view_prescription.php?id=<?= $row['id']; ?>">View</a></td>
            </tr>
        <?php } ?>
    </table>
</body>
</html>
