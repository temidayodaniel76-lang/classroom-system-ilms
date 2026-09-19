<?php
 
$host     = "sql105.infinityfree.com";
$dbname   = "if0_42960255_classroom_db";
$username = "if0_42960255";
$password = "Monte001negro01";
 
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}
 
?>
