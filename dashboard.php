<?php
session_start();
require_once '../config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'teacher'){
    header('Location: ../login.php');
    exit();
}

$total_students = $pdo->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();
$total_lessons = $pdo->query("SELECT COUNT(*) FROM lessons")->fetchColumn();
$total_quizzes = $pdo->query("SELECT COUNT(*) FROM quizzes")->fetchColumn();
$active_today = $pdo->query("SELECT COUNT(DISTINCT user_id) FROM activity_log WHERE DATE(logged_at) = CURDATE()")->fetchColumn();?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard - Project Star LGS</title>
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
            background-color: #333333;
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
            border-bottom: 1px solid #444;
            text-align: center;
        }

        .sidebar-logo img {
            width: 160px;
        }

        .sidebar-user {
            padding: 20px;
            border-bottom: 1px solid #444;
        }

        .sidebar-user p {
            color: #aaa;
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
            border-bottom: 1px solid #444;
        }

        .sidebar-datetime p {
            color: #aaa;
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

        .sidebar-spacer {
            flex: 1;
        }

        .sidebar-logout {
            padding: 20px;
            border-top: 1px solid #444;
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

        .sidebar-logout a:hover {
            background-color: #2EAD4B;
        }

        /* MAIN CONTENT */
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
            font-size: 20px;
            color: #333333;
        }

        .topbar .welcome {
            color: #999;
            font-size: 13px;
        }

        .content {
            padding: 30px;
        }

        /* STATS CARDS */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 35px;
        }

        .stat-card {
            background-color: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.07);
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .stat-icon {
            width: 55px;
            height: 55px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }

        .stat-icon.orange { background-color: #FEE8D6; }
        .stat-icon.green  { background-color: #D6F0DD; }

        .stat-info h3 {
            font-size: 28px;
            color: #333333;
            font-weight: bold;
        }

        .stat-info p {
            font-size: 12px;
            color: #999;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* ACTION CARDS */
        .section-title {
            font-size: 16px;
            font-weight: bold;
            color: #333333;
            margin-bottom: 15px;
            padding-bottom: 8px;
            border-bottom: 2px solid #F47920;
        }

        .actions-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-bottom: 35px;
        }

        .action-card {
            background-color: white;
            border-radius: 12px;
            padding: 25px 15px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.07);
            text-align: center;
            text-decoration: none;
            transition: all 0.3s;
            border-bottom: 4px solid transparent;
        }

        .action-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.12);
        }

        .action-card h3 {
            font-size: 13px;
            font-weight: bold;
            color: #333333;
        }

        .action-card.orange { border-bottom-color: #F47920; }
        .action-card.green  { border-bottom-color: #2EAD4B; }

        .action-card.orange .card-icon-bg {
            background-color: #FEE8D6;
            width: 65px;
            height: 65px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 12px;
            font-size: 30px;
        }

        .action-card.green .card-icon-bg {
            background-color: #D6F0DD;
            width: 65px;
            height: 65px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 12px;
            font-size: 30px;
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
        <span>Teacher</span>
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

<!-- MAIN CONTENT -->
<div class="main">
    <div class="topbar">
        <h1>Teacher Command Centre</h1>
        <span class="welcome">Welcome back, <?php echo $_SESSION['full_name']; ?>!</span>
    </div>

    <div class="content">

        <!-- STATS -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon orange">👨‍🎓</div>
                <div class="stat-info">
                    <h3><?php echo $total_students; ?></h3>
                    <p>Total Students</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green">📚</div>
                <div class="stat-info">
                    <h3><?php echo $total_lessons; ?></h3>
                    <p>Lessons Uploaded</p>
                </div>
            </div>
            <div class="stat-card">
    <div class="stat-icon orange">📝</div>
    <div class="stat-info">
        <h3><?php echo $total_quizzes; ?></h3>
        <p>Quizzes Created</p>
    </div>
</div>
<div class="stat-card">
    <div class="stat-icon green">✅</div>
    <div class="stat-info">
        <h3><?php echo $active_today; ?></h3>
        <p>Active Today</p>
    </div>
</div>
        </div>

        <!-- CONTENT ACTIONS -->
        <p class="section-title">📁 Content Management</p>
        <div class="actions-grid">
            <a href="upload_lesson.php" class="action-card orange">
                <div class="card-icon-bg">📚</div>
                <h3>Upload Lesson</h3>
            </a>
            <a href="upload_lesson.php" class="action-card green">
                <div class="card-icon-bg">🎬</div>
                <h3>Upload Video</h3>
            </a>
            <a href="create_quiz.php" class="action-card orange">
    <div class="card-icon-bg">📝</div>
    <h3>Create Quiz</h3>
</a>

<a href="manage_quizzes.php" class="action-card green">
    <div class="card-icon-bg">✏️</div>
    <h3>Manage Quizzes</h3>
</a>
            <a href="view_all_content.php" class="action-card green">
    <div class="card-icon-bg">📋</div>
    <h3>View All Content</h3>
</a>
<a href="skill_categories.php" class="action-card orange">
    <div class="card-icon-bg">🏷️</div>
    <h3>Skill Categories</h3>
</a>
        </div>

        <!-- MONITORING ACTIONS -->
        <p class="section-title">📡 Monitoring</p>
        <div class="actions-grid">
            <a href="view_students.php" class="action-card orange">
                <div class="card-icon-bg">👥</div>
                <h3>Student Activity</h3>
            </a>
            <a href="skills_dashboard.php" class="action-card green">
    <div class="card-icon-bg">📊</div>
    <h3>Skills Dashboard</h3>
</a>
           <a href="quiz_scores.php" class="action-card green">
    <div class="card-icon-bg">🏆</div>
    <h3>Quiz Scores</h3>
</a>
            <a href="at_risk.php" class="action-card orange">
                <div class="card-icon-bg">⚠️</div>
                <h3>At-Risk Students</h3>
            </a>
           <a href="manage_classes.php" class="action-card green">
    <div class="card-icon-bg">🏫</div>
    <h3>Manage Classes</h3>
</a>
        </div>

    </div>
</div>

<script>
    function updateDateTime() {
        const now = new Date();

        const dateOptions = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
        document.getElementById('current-date').textContent = now.toLocaleDateString('en-GB', dateOptions);

        const hours = String(now.getHours()).padStart(2, '0');
        const minutes = String(now.getMinutes()).padStart(2, '0');
        const seconds = String(now.getSeconds()).padStart(2, '0');
        document.getElementById('current-time').textContent = `${hours}:${minutes}:${seconds}`;
    }

    updateDateTime();
    setInterval(updateDateTime, 1000);
</script>

</body>
</html>