<?php
session_start();
require_once '../config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'teacher'){
    header('Location: ../login.php');
    exit();
}

// Get all students with their stats
$stmt = $pdo->query("
    SELECT 
        u.id, u.full_name, u.username, u.created_at,
        COALESCE(ROUND(AVG((qa.score / qa.total_questions) * 100)), 0) as quiz_avg,
        COUNT(DISTINCT qa.id) as total_attempts,
        COUNT(DISTINCT lc.lesson_id) as lessons_completed
    FROM users u
    LEFT JOIN quiz_attempts qa ON qa.student_id = u.id
    LEFT JOIN lesson_completions lc ON lc.student_id = u.id
    WHERE u.role = 'student'
    GROUP BY u.id, u.full_name, u.username, u.created_at
    ORDER BY u.full_name ASC
");
$students = $stmt->fetchAll();

$total_lessons = $pdo->query("SELECT COUNT(*) FROM lessons")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>View Students - Project Star LGS</title>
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

.success-msg {
    background-color:#D6F0DD;
    color:#1a6b30;
    padding:14px 20px;
    border-radius:10px;
    margin-bottom:22px;
    font-size:14px;
    font-weight:bold;
}

.section-title {
    font-size:16px;
    font-weight:bold;
    color:#333333;
    margin-bottom:18px;
    padding-bottom:8px;
    border-bottom:2px solid #F47920;
}

.students-grid {
    display:grid;
    grid-template-columns:repeat(3, 1fr);
    gap:20px;
}

.student-card {
    background-color:white;
    border-radius:14px;
    padding:22px;
    box-shadow:0 4px 12px rgba(0,0,0,0.07);
    transition:transform .2s;
    border-top:4px solid #2EAD4B;
}

.student-card:hover { transform:translateY(-3px); }

.student-header {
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

.student-username {
    font-size:12px;
    color:#999;
    margin-top:3px;
}

.metric-row {
    margin-bottom:10px;
}

.metric-label {
    font-size:11px;
    color:#999;
    font-weight:bold;
    text-transform:uppercase;
    letter-spacing:0.5px;
    margin-bottom:4px;
}

.metric-value {
    font-size:14px;
    font-weight:bold;
    color:#333333;
    margin-bottom:4px;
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

.mini-bar-fill.green { background-color:#2EAD4B; }
.mini-bar-fill.orange { background-color:#F47920; }
.mini-bar-fill.red { background-color:#dc3545; }

.card-actions {
    display:flex;
    gap:10px;
    margin-top:18px;
}

.btn-report {
    flex:1;
    display:block;
    text-align:center;
    background: linear-gradient(135deg, #F47920, #e06010);
    color:white;
    padding:10px;
    border-radius:8px;
    text-decoration:none;
    font-size:13px;
    font-weight:bold;
    transition:all .3s;
}

.btn-report:hover { background: linear-gradient(135deg, #2EAD4B, #239a3f); }

.btn-skills {
    flex:1;
    display:block;
    text-align:center;
    background-color:#f0f2f5;
    color:#333;
    padding:10px;
    border-radius:8px;
    text-decoration:none;
    font-size:13px;
    font-weight:bold;
    transition:all .3s;
}

.btn-skills:hover { background-color:#e0e0e0; }

.no-students {
    grid-column:1/-1;
    text-align:center;
    padding:50px;
    background-color:white;
    border-radius:12px;
    box-shadow:0 4px 12px rgba(0,0,0,0.07);
    color:#999;
}

.no-students .icon { font-size:48px; display:block; margin-bottom:15px; }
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
        <h1>👥 Student Activity</h1>
        <a href="dashboard.php" class="back-link">← Back to Dashboard</a>
    </div>

    <div class="content">

        <?php if(isset($_GET['report_sent'])): ?>
            <div class="success-msg">
                ✅ Report successfully sent to <?php echo htmlspecialchars($_GET['student']); ?>! They can now download it from their dashboard.
            </div>
        <?php endif; ?>

        <p class="section-title">👨‍🎓 All Students (<?php echo count($students); ?>)</p>

        <div class="students-grid">
            <?php if(count($students) > 0): ?>
                <?php foreach($students as $s):
                    $lesson_percent = $total_lessons > 0 ? round(($s['lessons_completed'] / $total_lessons) * 100) : 0;
                    $quiz_color = $s['quiz_avg'] >= 80 ? 'green' : ($s['quiz_avg'] >= 50 ? 'orange' : 'red');
                    $lesson_color = $lesson_percent >= 80 ? 'green' : ($lesson_percent >= 50 ? 'orange' : 'red');
                ?>
                    <div class="student-card">
                        <div class="student-header">
                            <div>
                                <div class="student-name">👤 <?php echo $s['full_name']; ?></div>
                                <div class="student-username">@<?php echo $s['username']; ?></div>
                            </div>
                        </div>

                        <div class="metric-row">
                            <div class="metric-label">Quiz Average</div>
                            <div class="metric-value"><?php echo $s['quiz_avg']; ?>% (<?php echo $s['total_attempts']; ?> attempts)</div>
                            <div class="mini-bar">
                                <div class="mini-bar-fill <?php echo $quiz_color; ?>" style="width:<?php echo $s['quiz_avg']; ?>%"></div>
                            </div>
                        </div>

                        <div class="metric-row">
                            <div class="metric-label">Lesson Completion</div>
                            <div class="metric-value"><?php echo $lesson_percent; ?>% (<?php echo $s['lessons_completed']; ?>/<?php echo $total_lessons; ?>)</div>
                            <div class="mini-bar">
                                <div class="mini-bar-fill <?php echo $lesson_color; ?>" style="width:<?php echo $lesson_percent; ?>%"></div>
                            </div>
                        </div>

                        <div class="card-actions">
                            <a href="generate_report.php?student_id=<?php echo $s['id']; ?>"
                               class="btn-report"
                               onclick="return confirm('Generate and send a performance report to <?php echo $s['full_name']; ?>?')">
                               📄 Send Report
                            </a>
                            <a href="skills_dashboard.php" class="btn-skills">📊 Skills</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-students">
                    <span class="icon">👥</span>
                    <p>No students registered yet.</p>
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