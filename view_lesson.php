<?php
session_start();
require_once '../config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student'){
    header('Location: ../login.php');
    exit();
}

$student_id = $_SESSION['user_id'];

if(!isset($_GET['id'])){
    header('Location: lessons.php');
    exit();
}

$id = $_GET['id'];
$stmt = $pdo->prepare("SELECT * FROM lessons WHERE id = ?");
$stmt->execute([$id]);
$lesson = $stmt->fetch();

if(!$lesson){
    header('Location: lessons.php');
    exit();
}

// Handle Mark as Completed
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['mark_completed'])){
    $check = $pdo->prepare("SELECT id FROM lesson_completions WHERE student_id = ? AND lesson_id = ?");
    $check->execute([$student_id, $id]);

    if(!$check->fetch()){
        $complete = $pdo->prepare("INSERT INTO lesson_completions (student_id, lesson_id) VALUES (?, ?)");
        $complete->execute([$student_id, $id]);

        $log = $pdo->prepare("INSERT INTO activity_log (user_id, action, description) VALUES (?, 'lesson_completed', ?)");
        $log->execute([$student_id, $_SESSION['full_name'] . ' completed lesson: ' . $lesson['title']]);
    }

    header('Location: view_lesson.php?id=' . $id . '&completed=1');
    exit();
}

// Check if already completed
$check = $pdo->prepare("SELECT id FROM lesson_completions WHERE student_id = ? AND lesson_id = ?");
$check->execute([$student_id, $id]);
$already_completed = $check->fetch();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $lesson['title']; ?> - Project Star LGS</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            display: flex;
            min-height: 100vh;
            background-color: #f0f2f5;
        }

        /* SIDEBAR */
        .sidebar {
            width: 260px;
            background-color: #1a6b30;
            min-height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            display: flex;
            flex-direction: column;
            z-index: 100;
        }

        .sidebar-logo {
            padding: 25px 20px;
            border-bottom: 1px solid #2a8040;
            text-align: center;
        }

        .sidebar-logo img { width: 160px; }

        .sidebar-user {
            padding: 20px;
            border-bottom: 1px solid #2a8040;
        }

        .sidebar-user p {
            color: #a8d5b5;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 5px;
        }

        .sidebar-user h3 {
            color: white;
            font-size: 15px;
            margin-bottom: 8px;
        }

        .sidebar-user span {
            background-color: #F47920;
            color: white;
            font-size: 11px;
            padding: 2px 8px;
            border-radius: 10px;
        }

        .sidebar-datetime {
            padding: 20px;
            border-bottom: 1px solid #2a8040;
        }

        .sidebar-datetime p {
            color: #a8d5b5;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 10px;
        }

        .sidebar-datetime .date {
            color: white;
            font-size: 13px;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .sidebar-datetime .time {
            color: #F47920;
            font-size: 22px;
            font-weight: bold;
            letter-spacing: 2px;
        }

        .sidebar-spacer { flex: 1; }

        .sidebar-logout {
            padding: 20px;
            border-top: 1px solid #2a8040;
        }

        .sidebar-logout a {
            display: block;
            text-align: center;
            background-color: #F47920;
            color: white;
            padding: 10px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 14px;
            transition: background-color 0.3s;
        }

        .sidebar-logout a:hover { background-color: #e06010; }

        /* MAIN */
        .main {
            margin-left: 260px;
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .topbar {
            background-color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        .topbar h1 {
            font-size: 18px;
            color: #333333;
        }

        .back-link {
            color: #F47920;
            text-decoration: none;
            font-size: 14px;
            font-weight: bold;
        }

        .back-link:hover { color: #2EAD4B; }

        .content {
            padding: 30px;
            max-width: 900px;
            margin: 0 auto;
            width: 100%;
        }

        .lesson-box {
            background-color: white;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }

        .lesson-header {
            border-bottom: 3px solid #F47920;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }

        .lesson-header h1 {
            color: #333333;
            font-size: 26px;
            margin-bottom: 12px;
        }

        .lesson-meta {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .subject-badge {
            background-color: #F47920;
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: bold;
        }

        .date-badge {
            color: #999;
            font-size: 13px;
            font-weight: bold;
        }

        .lesson-content {
            color: #333333;
            font-size: 16px;
            line-height: 1.9;
            white-space: pre-wrap;
            font-weight: 500;
        }

        .file-section {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px solid #f0f2f5;
        }

        .file-section h3 {
            color: #333333;
            margin-bottom: 15px;
            font-size: 16px;
            font-weight: bold;
        }

        .download-btn {
            display: inline-block;
            background-color: #2EAD4B;
            color: white;
            padding: 10px 20px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 14px;
            font-weight: bold;
            transition: background-color 0.3s;
        }

        .download-btn:hover { background-color: #F47920; }

        .completion-section {
            margin-top: 35px;
            padding-top: 25px;
            border-top: 2px solid #f0f2f5;
            display: flex;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }

        .completed-btn {
            background-color: #F47920;
            color: white;
            padding: 12px 30px;
            border-radius: 8px;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
            border: none;
            transition: background-color 0.3s;
        }

        .completed-btn:hover { background-color: #2EAD4B; }

        .completed-tag {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background-color: #D6F0DD;
            color: #1a6b30;
            padding: 12px 25px;
            border-radius: 8px;
            font-size: 15px;
            font-weight: bold;
        }

        .success-msg {
            background-color: #D6F0DD;
            color: #1a6b30;
            padding: 12px 18px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: bold;
            margin-top: 15px;
            width: 100%;
        }
    </style>
</head>
<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <div class="sidebar-logo">
        <img src="../assets/images/logo.png" alt="Project Star LGS">
    </div>
    <div class="sidebar-user">
        <p>Logged in as</p>
        <h3><?php echo $_SESSION['full_name']; ?></h3>
        <span>Student</span>
    </div>
    <div class="sidebar-datetime">
        <p>Current Date & Time</p>
        <div class="date">📅 <span id="current-date"></span></div>
        <div class="time" id="current-time"></div>
    </div>
    <div class="sidebar-spacer"></div>
    <div class="sidebar-logout">
        <a href="../logout.php">🔓 Logout</a>
    </div>
</div>

<!-- MAIN -->
<div class="main">
    <div class="topbar">
        <h1>📖 <?php echo $lesson['title']; ?></h1>
        <a href="lessons.php" class="back-link">← Back to Lessons</a>
    </div>

    <div class="content">
        <div class="lesson-box">

            <div class="lesson-header">
                <h1><?php echo $lesson['title']; ?></h1>
                <div class="lesson-meta">
                    <span class="subject-badge"><?php echo $lesson['subject']; ?></span>
                    <span class="date-badge">📅 <?php echo date('M d, Y', strtotime($lesson['created_at'])); ?></span>
                    <?php if($already_completed): ?>
                        <span style="background-color:#D6F0DD; color:#1a6b30; padding:4px 12px; border-radius:20px; font-size:13px; font-weight:bold;">✅ Completed</span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="lesson-content">
                <?php echo nl2br(htmlspecialchars($lesson['content'])); ?>
            </div>

            <?php if($lesson['file_path']): ?>
                <div class="file-section">
                    <h3>📎 Attached File</h3>
                    <a href="../uploads/lessons/<?php echo $lesson['file_path']; ?>" class="download-btn" target="_blank">
                        Download / View File
                    </a>
                </div>
            <?php endif; ?>

            <div class="completion-section">
               <?php if($already_completed): ?>
    <span class="completed-tag">✅ Lesson Completed!</span>
<?php else: ?>
    <form method="POST">
        <input type="hidden" name="mark_completed" value="1">
        <button type="submit" class="completed-btn">✅ Mark as Completed</button>
    </form>
<?php endif; ?>
            </div>

        </div>
    </div>
</div>

<script>
    function updateDateTime() {
        const now = new Date();
        const dateOptions = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
        document.getElementById('current-date').textContent = now.toLocaleDateString('en-GB', dateOptions);
        const h = String(now.getHours()).padStart(2, '0');
        const m = String(now.getMinutes()).padStart(2, '0');
        const s = String(now.getSeconds()).padStart(2, '0');
        document.getElementById('current-time').textContent = `${h}:${m}:${s}`;
    }
    updateDateTime();
    setInterval(updateDateTime, 1000);
</script>

</body>
</html>