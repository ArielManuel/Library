<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "library_db";  // ← DITO TAYO BABALIK

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Connection Failed: " . $conn->connect_error);
}
?>
