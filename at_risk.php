<?php
session_start();
require_once '../config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'teacher'){
    header('Location: ../login.php');
    exit();
}

// Get total lessons available
$total_lessons = $pdo->query("SELECT COUNT(*) FROM lessons")->fetchColumn();

// Get all students with their quiz average and lesson completion
$stmt = $pdo->query("
    SELECT 
        u.id,
        u.full_name,
        u.username,
        u.created_at,
        COALESCE(ROUND(AVG((qa.score / qa.total_questions) * 100)), 0) as quiz_avg,
        COUNT(DISTINCT qa.id) as total_attempts,
        COUNT(DISTINCT lc.lesson_id) as lessons_completed
    FROM users u
    LEFT JOIN quiz_attempts qa ON qa.student_id = u.id
    LEFT JOIN lesson_completions lc ON lc.student_id = u.id
    WHERE u.role = 'student'
    GROUP BY u.id, u.full_name, u.username, u.created_at
    ORDER BY quiz_avg ASC
");
$students = $stmt->fetchAll();

// Separate at-risk from safe students
$at_risk = [];
$safe = [];

foreach($students as $s){
    $lesson_percent = $total_lessons > 0 ? round(($s['lessons_completed'] / $total_lessons) * 100) : 0;
    $s['lesson_percent'] = $lesson_percent;

    if($s['quiz_avg'] < 30 && $lesson_percent < 30){
        $at_risk[] = $s;
    } else {
        $safe[] = $s;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>At-Risk Students - Project Star LGS</title>
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:Arial, sans-serif; }
body { display:flex; min-height:100vh; background-color:#f0f2f5; }

/* SIDEBAR */
.sidebar { width:260px; background-color:#333333; min-height:100vh; position:fixed; top:0; left:0; display:flex; flex-direction:column; z-index:100; }
.sidebar-logo { padding:25px 20px; border-bottom:1px solid #444; text-align:center; }
.sidebar-logo img { width:160px; }
.sidebar-user { padding:20px; border-bottom:1px solid #444; }
.sidebar-user p { color:#aaa; font-size:11px; text-transform:uppercase; letter-spacing:1px; margin-bottom:5px; }
.sidebar-user h3 { color:white; font-size:15px; margin-bottom:8px; }
.sidebar-user span { background-color:#F47920; color:white; font-size:11px; padding:2px 8px; border-radius:10px; }
.sidebar-datetime { padding:20px; border-bottom:1px solid #444; }
.sidebar-datetime p { color:#aaa; font-size:11px; text-transform:uppercase; letter-spacing:1px; margin-bottom:10px; }
.sidebar-datetime .date { color:white; font-size:13px; margin-bottom:8px; display:flex; align-items:center; gap:8px; }
.sidebar-datetime .time { color:#F47920; font-size:22px; font-weight:bold; letter-spacing:2px; }
.sidebar-spacer { flex:1; }
.sidebar-logout { padding:20px; border-top:1px solid #444; }
.sidebar-logout a { display:block; text-align:center; background-color:#F47920; color:white; padding:10px; border-radius:6px; text-decoration:none; font-size:14px; transition:background-color .3s; }
.sidebar-logout a:hover { background-color:#2EAD4B; }

/* MAIN */
.main { margin-left:260px; flex:1; display:flex; flex-direction:column; }
.topbar { background-color:white; padding:15px 30px; display:flex; justify-content:space-between; align-items:center; box-shadow:0 2px 8px rgba(0,0,0,0.08); }
.topbar h1 { font-size:20px; color:#333333; }
.back-link { color:#F47920; text-decoration:none; font-size:14px; font-weight:bold; }
.back-link:hover { color:#2EAD4B; }

.content { padding:30px; }

/* SUMMARY */
.summary-grid {
    display:grid;
    grid-template-columns:repeat(3, 1fr);
    gap:20px;
    margin-bottom:30px;
}

.summary-card {
    border-radius:16px;
    padding:25px;
    text-align:center;
    box-shadow:0 4px 12px rgba(0,0,0,0.08);
    color:white;
}

.summary-card.red { background: linear-gradient(135deg, #dc3545, #b02a37); }
.summary-card.green { background: linear-gradient(135deg, #2EAD4B, #239a3f); }
.summary-card.orange { background: linear-gradient(135deg, #F47920, #e06010); }

.summary-card h3 { font-size:42px; font-weight:bold; margin-bottom:8px; }
.summary-card p { font-size:13px; opacity:0.9; text-transform:uppercase; letter-spacing:0.5px; font-weight:bold; }

/* ALERT BANNER */
.alert-banner {
    background-color:#fff3cd;
    border:2px solid #ffc107;
    border-radius:12px;
    padding:16px 22px;
    margin-bottom:25px;
    display:flex;
    align-items:center;
    gap:12px;
    font-size:14px;
    color:#856404;
    font-weight:bold;
}

/* SECTION TITLE */
.section-title {
    font-size:16px;
    font-weight:bold;
    color:#333333;
    margin-bottom:15px;
    padding-bottom:8px;
    display:flex;
    align-items:center;
    gap:8px;
}

.section-title.red { border-bottom:2px solid #dc3545; }
.section-title.green { border-bottom:2px solid #2EAD4B; }

/* STUDENT CARDS */
.students-grid {
    display:grid;
    grid-template-columns:repeat(3, 1fr);
    gap:18px;
    margin-bottom:35px;
}

.student-card {
    background-color:white;
    border-radius:12px;
    padding:22px;
    box-shadow:0 4px 12px rgba(0,0,0,0.07);
    border-top:4px solid #ddd;
    transition:transform .2s;
}

.student-card:hover { transform:translateY(-3px); }
.student-card.at-risk { border-top-color:#dc3545; }
.student-card.safe { border-top-color:#2EAD4B; }

.student-card-header {
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:15px;
}

.student-name {
    font-size:15px;
    font-weight:bold;
    color:#333333;
}

.risk-badge {
    font-size:11px;
    font-weight:bold;
    padding:4px 10px;
    border-radius:20px;
}

.risk-badge.at-risk { background-color:#f8d7da; color:#721c24; }
.risk-badge.safe { background-color:#D6F0DD; color:#1a6b30; }

.metric-row {
    margin-bottom:12px;
}

.metric-label {
    font-size:12px;
    color:#999;
    font-weight:bold;
    text-transform:uppercase;
    letter-spacing:0.5px;
    margin-bottom:5px;
}

.metric-value {
    font-size:15px;
    font-weight:bold;
    color:#333333;
    margin-bottom:5px;
}

.mini-bar {
    background-color:#f0f2f5;
    border-radius:10px;
    height:6px;
    overflow:hidden;
}

.mini-bar-fill {
    height:6px;
    border-radius:10px;
}

.mini-bar-fill.red { background-color:#dc3545; }
.mini-bar-fill.orange { background-color:#F47920; }
.mini-bar-fill.green { background-color:#2EAD4B; }

.no-risk {
    grid-column: 1 / -1;
    text-align:center;
    padding:40px;
    background-color:white;
    border-radius:12px;
    box-shadow:0 4px 12px rgba(0,0,0,0.07);
}

.no-risk .icon { font-size:48px; display:block; margin-bottom:12px; }
.no-risk h3 { font-size:18px; color:#2EAD4B; font-weight:bold; margin-bottom:8px; }
.no-risk p { font-size:14px; color:#999; }
</style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-logo"><img src="../assets/images/logo.png" alt="Project Star LGS"></div>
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
    <div class="sidebar-logout"><a href="../logout.php">🔓 Logout</a></div>
</div>

<div class="main">
    <div class="topbar">
        <h1>⚠️ At-Risk Students</h1>
        <a href="dashboard.php" class="back-link">← Back to Dashboard</a>
    </div>

    <div class="content">

        <!-- SUMMARY -->
        <div class="summary-grid">
            <div class="summary-card red">
                <h3><?php echo count($at_risk); ?></h3>
                <p>At-Risk Students</p>
            </div>
            <div class="summary-card green">
                <h3><?php echo count($safe); ?></h3>
                <p>On Track</p>
            </div>
            <div class="summary-card orange">
                <h3><?php echo count($students); ?></h3>
                <p>Total Students</p>
            </div>
        </div>

        <?php if(count($at_risk) > 0): ?>
        <div class="alert-banner">
            ⚠️ <?php echo count($at_risk); ?> student(s) flagged as at-risk — quiz average below 30% AND lesson completion below 30%. Immediate attention recommended.
        </div>
        <?php endif; ?>

        <!-- AT RISK STUDENTS -->
        <p class="section-title red">🚨 At-Risk Students</p>
        <div class="students-grid">
            <?php if(count($at_risk) > 0): ?>
                <?php foreach($at_risk as $s): ?>
                    <div class="student-card at-risk">
                        <div class="student-card-header">
                            <span class="student-name">👤 <?php echo $s['full_name']; ?></span>
                            <span class="risk-badge at-risk">⚠️ At Risk</span>
                        </div>
                        <div class="metric-row">
                            <div class="metric-label">Quiz Average</div>
                            <div class="metric-value"><?php echo $s['quiz_avg']; ?>%</div>
                            <div class="mini-bar">
                                <div class="mini-bar-fill red" style="width:<?php echo $s['quiz_avg']; ?>%"></div>
                            </div>
                        </div>
                        <div class="metric-row">
                            <div class="metric-label">Lesson Completion</div>
                            <div class="metric-value"><?php echo $s['lesson_percent']; ?>% (<?php echo $s['lessons_completed']; ?>/<?php echo $total_lessons; ?> lessons)</div>
                            <div class="mini-bar">
                                <div class="mini-bar-fill orange" style="width:<?php echo $s['lesson_percent']; ?>%"></div>
                            </div>
                        </div>
                        <div class="metric-row">
                            <div class="metric-label">Quiz Attempts</div>
                            <div class="metric-value"><?php echo $s['total_attempts']; ?> attempt(s)</div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-risk">
                    <span class="icon">🎉</span>
                    <h3>No At-Risk Students!</h3>
                    <p>All students are currently performing above the at-risk threshold.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- ON TRACK STUDENTS -->
        <p class="section-title green">✅ Students On Track</p>
        <div class="students-grid">
            <?php if(count($safe) > 0): ?>
                <?php foreach($safe as $s): ?>
                    <div class="student-card safe">
                        <div class="student-card-header">
                            <span class="student-name">👤 <?php echo $s['full_name']; ?></span>
                            <span class="risk-badge safe">✅ On Track</span>
                        </div>
                        <div class="metric-row">
                            <div class="metric-label">Quiz Average</div>
                            <div class="metric-value"><?php echo $s['quiz_avg']; ?>%</div>
                            <div class="mini-bar">
                                <div class="mini-bar-fill green" style="width:<?php echo $s['quiz_avg']; ?>%"></div>
                            </div>
                        </div>
                        <div class="metric-row">
                            <div class="metric-label">Lesson Completion</div>
                            <div class="metric-value"><?php echo $s['lesson_percent']; ?>% (<?php echo $s['lessons_completed']; ?>/<?php echo $total_lessons; ?> lessons)</div>
                            <div class="mini-bar">
                                <div class="mini-bar-fill green" style="width:<?php echo $s['lesson_percent']; ?>%"></div>
                            </div>
                        </div>
                        <div class="metric-row">
                            <div class="metric-label">Quiz Attempts</div>
                            <div class="metric-value"><?php echo $s['total_attempts']; ?> attempt(s)</div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-risk">
                    <span class="icon">📊</span>
                    <h3>No data yet</h3>
                    <p>Students need to take quizzes and complete lessons first.</p>
                </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<script>
function updateDateTime() {
    const now = new Date();
    const dateOptions = { weekday:'long', year:'numeric', month:'long', day:'numeric' };
    document.getElementById('current-date').textContent = now.toLocaleDateString('en-GB', dateOptions);
    const h = String(now.getHours()).padStart(2,'0');
    const m = String(now.getMinutes()).padStart(2,'0');
    const s = String(now.getSeconds()).padStart(2,'0');
    document.getElementById('current-time').textContent = `${h}:${m}:${s}`;
}
updateDateTime();
setInterval(updateDateTime, 1000);
</script>

</body>
</html>