<?php
$host = "localhost";
$user = "root";
$pass = "pedrigalako12";
$db = "attention_tracker";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}
?>