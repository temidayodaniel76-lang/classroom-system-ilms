<?php
session_start();
require_once 'config.php';

$error = '';
$success = '';

if($_SERVER['REQUEST_METHOD'] == 'POST'){
    $full_name    = trim($_POST['full_name']);
    $username     = trim($_POST['username']);
    $password     = $_POST['password'];
    $confirm_pass = $_POST['confirm_password'];
    $invite_code  = strtoupper(trim($_POST['invite_code']));

    if(empty($full_name) || empty($username) || empty($password) || empty($invite_code)){
        $error = "All fields are required.";
    } elseif($password !== $confirm_pass){
        $error = "Passwords do not match.";
    } elseif(strlen($password) < 6){
        $error = "Password must be at least 6 characters.";
    } else {
        // Check invite code
        $code_stmt = $pdo->prepare("SELECT * FROM invite_codes WHERE code = ? AND used = 0");
        $code_stmt->execute([$invite_code]);
        $code = $code_stmt->fetch();

        if(!$code){
            $error = "Invalid or already used invite code.";
        } else {
            // Check username not taken
            $check = $pdo->prepare("SELECT id FROM users WHERE username = ?");
            $check->execute([$username]);
            if($check->fetch()){
                $error = "That username is already taken. Please choose another.";
            } else {
                // Create teacher account
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (full_name, username, password, role) VALUES (?, ?, ?, 'teacher')");
                $stmt->execute([$full_name, $username, $hashed]);
                $new_teacher_id = $pdo->lastInsertId();

                // Mark invite code as used
                $upd = $pdo->prepare("UPDATE invite_codes SET used = 1, used_by = ? WHERE id = ?");
                $upd->execute([$new_teacher_id, $code['id']]);

                $success = "Account created successfully! You can now login.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Teacher Registration - Project Star LGS</title>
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

.register-box {
    background-color: white;
    padding: 40px;
    border-radius: 16px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.2);
    width: 450px;
    text-align: center;
}

.logo { width: 200px; margin-bottom: 10px; }

.tagline {
    font-size: 13px;
    color: #2EAD4B;
    margin-bottom: 20px;
    font-style: italic;
}

.divider { border:none; border-top:2px solid #F47920; margin-bottom:20px; }

.page-title {
    font-size: 18px;
    font-weight: bold;
    color: #333333;
    margin-bottom: 20px;
}

.form-group {
    margin-bottom: 18px;
    text-align: left;
}

label {
    display: block;
    margin-bottom: 6px;
    color: #333333;
    font-size: 13px;
    font-weight: bold;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

input {
    width: 100%;
    padding: 12px 15px;
    border: 2px solid #e0e0e0;
    border-radius: 8px;
    font-size: 14px;
    transition: border 0.3s;
    color: #333;
}

input:focus { border-color: #F47920; outline: none; }

.invite-input {
    text-transform: uppercase;
    letter-spacing: 3px;
    font-weight: bold;
    font-size: 16px;
    text-align: center;
}

.btn-register {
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
    margin-top: 5px;
}

.btn-register:hover { background-color: #2EAD4B; }

.error-msg {
    background-color: #f8d7da;
    color: #721c24;
    padding: 12px;
    border-radius: 8px;
    margin-bottom: 18px;
    font-size: 13px;
    font-weight: bold;
}

.success-msg {
    background-color: #D6F0DD;
    color: #1a6b30;
    padding: 12px;
    border-radius: 8px;
    margin-bottom: 18px;
    font-size: 13px;
    font-weight: bold;
}

.login-link {
    margin-top: 18px;
    font-size: 13px;
    color: #999;
}

.login-link a {
    color: #F47920;
    font-weight: bold;
    text-decoration: none;
}

.login-link a:hover { color: #2EAD4B; }

.hint {
    font-size: 11px;
    color: #999;
    margin-top: 5px;
}
</style>
</head>
<body>
<div class="register-box">
    <img src="assets/images/logo.png" alt="Project Star LGS" class="logo">
    <p class="tagline">Enabling Innovative Community</p>
    <hr class="divider">
    <p class="page-title">👨‍🏫 Teacher Registration</p>

    <?php if($error): ?>
        <div class="error-msg">⚠️ <?php echo $error; ?></div>
    <?php endif; ?>

    <?php if($success): ?>
        <div class="success-msg">✅ <?php echo $success; ?></div>
        <p class="login-link"><a href="login.php">← Click here to Login</a></p>
    <?php else: ?>

    <form method="POST">
        <div class="form-group">
            <label>Full Name</label>
            <input type="text" name="full_name" placeholder="e.g. Mrs. Adebayo Fatima" required>
        </div>
        <div class="form-group">
            <label>Username</label>
            <input type="text" name="username" placeholder="Choose a username" required>
            <p class="hint">No spaces allowed. e.g. teacher_fatima</p>
        </div>
        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" placeholder="At least 6 characters" required>
        </div>
        <div class="form-group">
            <label>Confirm Password</label>
            <input type="password" name="confirm_password" placeholder="Repeat your password" required>
        </div>
        <div class="form-group">
            <label>Invite Code</label>
            <input type="text" name="invite_code" class="invite-input" placeholder="XXXXXXXX" maxlength="8" required>
            <p class="hint">Get this code from your administrator</p>
        </div>
        <button type="submit" class="btn-register">Create Teacher Account</button>
    </form>

    <p class="login-link">Already have an account? <a href="login.php">Login here</a></p>

    <?php endif; ?>
</div>
</body>
</html>