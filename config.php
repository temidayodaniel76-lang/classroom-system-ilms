<?php

$host     = "shinkansen.proxy.rlwy.net";
$port     = "15572";
$dbname   = "railway";
$username = "root";
$password = "FJnqCkWdQqZzOJbFbpPGqYqCQhqFzkWz";

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

?>
