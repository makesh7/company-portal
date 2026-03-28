<?php
$host = "localhost";
$user = "root";      // XAMPP default
$pass = "";          // XAMPP default
$dbname = "company_portal";

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Database Connection failed: " . $conn->connect_error);
}
?>
