<?php
// Database connection
$host = "localhost";
$user = "root";
$pass = "";
$db   = "bracu_platform";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
// no closing PHP tag to avoid accidental whitespace
