<?php

$server = 'localhost';
$user   = 'root';
$pass   = '';
$db     = 'crud';

$conn = new mysqli($server, $user, $pass, $db);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");
?>
