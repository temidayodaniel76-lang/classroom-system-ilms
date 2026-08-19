<?php
session_start();
require_once '../config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student'){
    header('Location: ../login.php');
    exit();
}

if(isset($_GET['id'])){
    $stmt = $pdo->prepare("UPDATE student_reports SET is_read = 1 WHERE id = ? AND student_id = ?");
    $stmt->execute([$_GET['id'], $_SESSION['user_id']]);
}

header('Location: dashboard.php');
exit();
?>