<?php
$servername = "localhost";  // ✅ Use localhost instead of db
$username = "root";  
$password = "";              // ✅ Keep empty if you didn’t set a password in XAMPP
$dbname = "edoc"; 

$database = new mysqli($servername, $username, $password, $dbname);

if ($database->connect_error) {
    die("Connection failed: " . $database->connect_error);
}
?>
