<?php
session_start();
require_once 'config.php';

$error = '';

if($_SERVER['REQUEST_METHOD'] == 'POST'){
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if($user && password_verify($password, $user['password'])){
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['username']  = $user['username'];
        $_SESSION['role']      = $user['role'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['class_id']  = $user['class_id'];

        // Log the login activity
        $log = $pdo->prepare("INSERT INTO activity_log (user_id, action, description) VALUES (?, 'login', ?)");
        $log->execute([$user['id'], $user['full_name'] . ' logged in as ' . $user['role']]);

        if($user['role'] == 'admin'){
            header('Location: admin/dashboard.php');
        } elseif($user['role'] == 'teacher'){
            header('Location: teacher/dashboard.php');
        } else {
            header('Location: student/dashboard.php');
        }
        exit();
    } else {
        $error = "Invalid username or password!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Project Star LGS - Login</title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; font-family:Arial, sans-serif; }

        body {
            background: linear-gradient(135deg, #F47920, #2EAD4B);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }

        .login-box {
            background-color: white;
            padding: 40px;
            border-radius: 16px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.2);
            width: 420px;
            text-align: center;
        }

        .logo { width: 220px; margin-bottom: 10px; }

        .tagline {
            font-size: 13px;
            color: #2EAD4B;
            margin-bottom: 25px;
            font-style: italic;
        }

        .divider {
            border: none;
            border-top: 2px solid #F47920;
            margin-bottom: 25px;
        }

        .form-group {
            margin-bottom: 20px;
            text-align: left;
        }

        label {
            display: block;
            margin-bottom: 6px;
            color: #333333;
            font-size: 14px;
            font-weight: bold;
        }

        input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: border 0.3s;
        }

        input:focus { border-color: #F47920; outline: none; }

        .btn-login {
            width: 100%;
            padding: 13px;
            background-color: #F47920;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        .btn-login:hover { background-color: #2EAD4B; }

        .error {
            background-color: #f8d7da;
            color: #721c24;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            font-weight: bold;
        }

        .register-links {
            margin-top: 20px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .register-links a {
            color: #F47920;
            text-decoration: none;
            font-size: 13px;
            font-weight: bold;
            transition: color 0.3s;
        }

        .register-links a:hover { color: #2EAD4B; }

        .footer-text {
            margin-top: 20px;
            font-size: 12px;
            color: #999;
        }
    </style>
</head>
<body>
<div class="login-box">
    <img src="assets/images/logo.png" alt="Project Star LGS" class="logo">
    <p class="tagline">Enabling Innovative Community</p>
    <hr class="divider">

    <?php if($error): ?>
        <div class="error">⚠️ <?php echo $error; ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label>Username</label>
            <input type="text" name="username" placeholder="Enter your username" required>
        </div>
        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" placeholder="Enter your password" required>
        </div>
        <button type="submit" class="btn-login">Login</button>
    </form>

    <div class="register-links">
        <a href="register_student.php">📚 New Student? Register Here</a>
        <a href="register_teacher.php">👨‍🏫 Teacher? Register with Invite Code</a>
    </div>

    <p class="footer-text">Project Star LGS &copy; 2026. All rights reserved.</p>
</div>
</body>
</html>