<?php
session_start();
require_once 'config.php';

$error = '';
$success = '';

// Get all classes for dropdown
$classes_stmt = $pdo->query("SELECT * FROM classes ORDER BY name");
$classes = $classes_stmt->fetchAll();

if($_SERVER['REQUEST_METHOD'] == 'POST'){
    $full_name    = trim($_POST['full_name']);
    $username     = trim($_POST['username']);
    $password     = $_POST['password'];
    $confirm_pass = $_POST['confirm_password'];
    $class_id     = intval($_POST['class_id']);

    if(empty($full_name) || empty($username) || empty($password) || empty($class_id)){
        $error = "All fields are required.";
    } elseif($password !== $confirm_pass){
        $error = "Passwords do not match.";
    } elseif(strlen($password) < 6){
        $error = "Password must be at least 6 characters.";
    } else {
        // Check username not taken
        $check = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $check->execute([$username]);
        if($check->fetch()){
            $error = "That username is already taken. Please choose another.";
        } else {
            // Create student account
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (full_name, username, password, role, class_id) VALUES (?, ?, ?, 'student', ?)");
            $stmt->execute([$full_name, $username, $hashed, $class_id]);
            $success = "Account created successfully! You can now login.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Student Registration - Project Star LGS</title>
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:Arial, sans-serif; }

body {
    background: linear-gradient(135deg, #1a6b30, #2EAD4B);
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

.divider { border:none; border-top:2px solid #2EAD4B; margin-bottom:20px; }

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

input, select {
    width: 100%;
    padding: 12px 15px;
    border: 2px solid #e0e0e0;
    border-radius: 8px;
    font-size: 14px;
    transition: border 0.3s;
    color: #333;
}

input:focus, select:focus { border-color: #2EAD4B; outline: none; }

.btn-register {
    width: 100%;
    padding: 13px;
    background-color: #2EAD4B;
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 16px;
    font-weight: bold;
    cursor: pointer;
    transition: background-color 0.3s;
    margin-top: 5px;
}

.btn-register:hover { background-color: #F47920; }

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
    color: #2EAD4B;
    font-weight: bold;
    text-decoration: none;
}

.login-link a:hover { color: #F47920; }

.hint { font-size: 11px; color: #999; margin-top: 5px; }

.no-classes-msg {
    background-color: #fff3cd;
    color: #856404;
    padding: 12px;
    border-radius: 8px;
    margin-bottom: 18px;
    font-size: 13px;
    font-weight: bold;
}
</style>
</head>
<body>
<div class="register-box">
    <img src="assets/images/logo.png" alt="Project Star LGS" class="logo">
    <p class="tagline">Enabling Innovative Community</p>
    <hr class="divider">
    <p class="page-title">👨‍🎓 Student Registration</p>

    <?php if($error): ?>
        <div class="error-msg">⚠️ <?php echo $error; ?></div>
    <?php endif; ?>

    <?php if($success): ?>
        <div class="success-msg">✅ <?php echo $success; ?></div>
        <p class="login-link"><a href="login.php">← Click here to Login</a></p>
    <?php else: ?>

    <?php if(count($classes) == 0): ?>
        <div class="no-classes-msg">
            ⚠️ No classes have been created yet. Please ask your teacher to set up your class first.
        </div>
        <p class="login-link"><a href="login.php">← Back to Login</a></p>
    <?php else: ?>

    <form method="POST">
        <div class="form-group">
            <label>Full Name</label>
            <input type="text" name="full_name" placeholder="e.g. Emeka Okonkwo" required>
        </div>
        <div class="form-group">
            <label>Username</label>
            <input type="text" name="username" placeholder="Choose a username" required>
            <p class="hint">No spaces allowed. e.g. emeka_jss1</p>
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
            <label>Select Your Class</label>
            <select name="class_id" required>
                <option value="">-- Select your class --</option>
                <?php foreach($classes as $class): ?>
                    <option value="<?php echo $class['id']; ?>">
                        <?php echo $class['name']; ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <p class="hint">Select the class your teacher assigned you to</p>
        </div>
        <button type="submit" class="btn-register">Create Student Account</button>
    </form>

    <p class="login-link">Already have an account? <a href="login.php">Login here</a></p>

    <?php endif; ?>
    <?php endif; ?>

</div>
</body>
</html>