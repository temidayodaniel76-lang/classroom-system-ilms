<?php
session_start();
require_once '../config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student'){
    header('Location: ../login.php');
    exit();
}

$stmt = $pdo->query("SELECT * FROM lessons ORDER BY created_at DESC");
$lessons = $stmt->fetchAll();

// Get completed lessons count for this student
$completed_count = $pdo->prepare("SELECT COUNT(*) FROM lesson_completions WHERE student_id = ?");
$completed_count->execute([$_SESSION['user_id']]);
$completed_count = $completed_count->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Lessons - Project Star LGS</title>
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

        /* HERO BANNER */
        .hero {
            background: linear-gradient(135deg, #1a6b30, #2EAD4B);
            padding: 40px 30px;
            color: white;
            position: relative;
            overflow: hidden;
        }

        .hero::before {
            content: '📚';
            position: absolute;
            right: 40px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 100px;
            opacity: 0.15;
        }

        .hero h1 {
            font-size: 28px;
            font-weight: bold;
            margin-bottom: 8px;
        }

        .hero p {
            font-size: 15px;
            opacity: 0.85;
            margin-bottom: 20px;
        }

        .hero-stats {
            display: flex;
            gap: 25px;
        }

        .hero-stat {
            background-color: rgba(255,255,255,0.15);
            padding: 10px 20px;
            border-radius: 8px;
            text-align: center;
        }

        .hero-stat h3 {
            font-size: 22px;
            font-weight: bold;
        }

        .hero-stat p {
            font-size: 11px;
            opacity: 0.85;
            margin-bottom: 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            font-size: 13px;
            margin-bottom: 15px;
            transition: color 0.3s;
        }

        .back-link:hover { color: white; }

        /* CONTENT */
        .content {
            padding: 30px;
        }

        .section-title {
            font-size: 18px;
            font-weight: bold;
            color: #333333;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 3px solid #2EAD4B;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* LESSONS GRID */
        .lessons-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 25px;
        }

        .lesson-card {
            background-color: white;
            border-radius: 16px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            overflow: hidden;
            transition: all 0.3s;
        }

        .lesson-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 25px rgba(0,0,0,0.12);
        }

        .lesson-card-top {
            background: linear-gradient(135deg, #1a6b30, #2EAD4B);
            padding: 25px 20px;
            position: relative;
            overflow: hidden;
        }

        .lesson-card-top::after {
            content: '📖';
            position: absolute;
            right: 15px;
            bottom: -5px;
            font-size: 50px;
            opacity: 0.2;
        }

        .lesson-card-top .subject-badge {
            display: inline-block;
            background-color: #F47920;
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            margin-bottom: 10px;
        }

        .lesson-card-top h3 {
            color: white;
            font-size: 17px;
            font-weight: bold;
            line-height: 1.4;
        }

        .lesson-card-body {
            padding: 20px;
        }

        .lesson-meta {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 15px;
        }

        .lesson-meta span {
            font-size: 13px;
            color: #777;
            font-weight: bold;
        }

        .lesson-preview {
            font-size: 14px;
            color: #555;
            line-height: 1.6;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .open-btn {
            display: block;
            text-align: center;
            background: linear-gradient(135deg, #F47920, #e06010);
            color: white;
            padding: 12px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 14px;
            font-weight: bold;
            transition: all 0.3s;
        }

        .open-btn:hover {
            background: linear-gradient(135deg, #2EAD4B, #239a3f);
            transform: scale(1.02);
        }

        /* NO LESSONS */
        .no-lessons {
            grid-column: 1 / -1;
            text-align: center;
            padding: 60px 30px;
            background-color: white;
            border-radius: 16px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }

        .no-lessons .empty-icon {
            font-size: 64px;
            margin-bottom: 20px;
            display: block;
        }

        .no-lessons h3 {
            font-size: 20px;
            color: #333333;
            font-weight: bold;
            margin-bottom: 10px;
        }

        .no-lessons p {
            font-size: 14px;
            color: #777;
            font-weight: 500;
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

    <!-- HERO BANNER -->
   <div class="hero">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
        <h1>My Lessons 📚</h1>
        <a href="dashboard.php" class="back-link">← Back to Dashboard</a>
    </div>
    <p>Select a lesson below to start learning. Take your time and read carefully!</p>
    <div class="hero-stats">
        <div class="hero-stat">
            <h3><?php echo count($lessons); ?></h3>
            <p>Available</p>
        </div>
        <div class="hero-stat">
            <h3><?php echo $completed_count; ?></h3>
            <p>Completed</p>
        </div>
    </div>
</div>
    <!-- CONTENT -->
    <div class="content">
        <p class="section-title">📖 All Lessons</p>

        <div class="lessons-grid">
            <?php if(count($lessons) > 0): ?>
                <?php foreach($lessons as $lesson): ?>
                    <div class="lesson-card">
                        <div class="lesson-card-top">
                            <span class="subject-badge"><?php echo $lesson['subject']; ?></span>
                            <h3><?php echo $lesson['title']; ?></h3>
                        </div>
                        <div class="lesson-card-body">
                            <div class="lesson-meta">
                                <span>📅 <?php echo date('M d, Y', strtotime($lesson['created_at'])); ?></span>
                            </div>
                            <p class="lesson-preview">
                                <?php echo substr($lesson['content'], 0, 100) . '...'; ?>
                            </p>
                            <a href="view_lesson.php?id=<?php echo $lesson['id']; ?>" class="open-btn">
                                Open Lesson →
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-lessons">
                    <span class="empty-icon">📭</span>
                    <h3>No Lessons Available Yet</h3>
                    <p>Your teacher has not uploaded any lessons yet. Check back soon!</p>
                </div>
            <?php endif; ?>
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