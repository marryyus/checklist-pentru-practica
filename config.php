<?php

$host = 'localhost';
$db   = 'restaurant_checklist';
$user = 'root';      
$pass = '';          

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die('Nu se poate conecta brat: ' . $conn->connect_error);
}

$conn->set_charset('utf8mb4');
