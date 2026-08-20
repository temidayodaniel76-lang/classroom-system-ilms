<?php
session_start();
require_once '../config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student'){
    header('Location: ../login.php');
    exit();
}

$student_id = $_SESSION['user_id'];
$class_id   = $_SESSION['class_id'] ?? null;
$full_name  = $_SESSION['full_name'];

// Total lessons available for this class
$total_lessons_stmt = $pdo->prepare("SELECT COUNT(*) FROM lessons WHERE class_id = ?");
$total_lessons_stmt->execute([$class_id]);
$total_lessons = $total_lessons_stmt->fetchColumn();

// Lessons completed by this student
$completed_stmt = $pdo->prepare("SELECT COUNT(*) FROM lesson_completions WHERE student_id = ?");
$completed_stmt->execute([$student_id]);
$completed_lessons = $completed_stmt->fetchColumn();

// Quiz average for this student
$quiz_stmt = $pdo->prepare("SELECT AVG((score/total_questions)*100) FROM quiz_attempts WHERE student_id = ?");
$quiz_stmt->execute([$student_id]);
$quiz_avg = round($quiz_stmt->fetchColumn());

// Completion percentage
$completion_percent = $total_lessons > 0 ? round(($completed_lessons / $total_lessons) * 100) : 0;

// Most recent lesson for this class
$recent_stmt = $pdo->prepare("SELECT * FROM lessons WHERE class_id = ? ORDER BY created_at DESC LIMIT 1");
$recent_stmt->execute([$class_id]);
$recent_lesson = $recent_stmt->fetch();

// Check for unread reports
$report_stmt = $pdo->prepare("SELECT * FROM student_reports WHERE student_id = ? AND is_read = 0 ORDER BY sent_at DESC LIMIT 1");
$report_stmt->execute([$student_id]);
$latest_report = $report_stmt->fetch();

// REAL STREAK COUNTER
$streak_stmt = $pdo->prepare("
    SELECT DISTINCT DATE(logged_at) as activity_date
    FROM activity_log
    WHERE user_id = ?
    ORDER BY activity_date DESC
");
$streak_stmt->execute([$student_id]);
$streak_dates = $streak_stmt->fetchAll(PDO::FETCH_COLUMN);

$streak = 0;
if(!empty($streak_dates)){
    $today     = date('Y-m-d');
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    if($streak_dates[0] == $today || $streak_dates[0] == $yesterday){
        $check = new DateTime($streak_dates[0]);
        foreach($streak_dates as $d){
            $activity_day = new DateTime($d);
            if($activity_day == $check){ $streak++; $check->modify('-1 day'); }
            else { break; }
        }
    }
}
if($streak == 0)       $streak_message = "Log in and complete a lesson or quiz to start your streak!";
elseif($streak == 1)   $streak_message = "Great start! Come back tomorrow to keep it going.";
elseif($streak < 7)    $streak_message = "You're on a roll! Keep it up every day.";
else                   $streak_message = "Incredible! You're a learning machine! 🏆";

// WEEKLY SCORE BREAKDOWN
$cs_stmt = $pdo->prepare("SELECT id FROM class_students WHERE student_name = ? AND class_id = ?");
$cs_stmt->execute([$full_name, $class_id]);
$cs_row = $cs_stmt->fetch();

$score_data = [];

if($cs_row){
    $cs_id = $cs_row['id'];
    $scores_stmt = $pdo->prepare("
        SELECT ws.week_label, ws.score, ws.total,
               sc.name AS category_name,
               u.full_name AS teacher_name
        FROM weekly_scores ws
        JOIN skill_categories sc ON ws.category_id = sc.id
        JOIN class_students cs   ON ws.student_id  = cs.id
        LEFT JOIN users u        ON ws.created_by  = u.id
        WHERE cs.id = ?
        ORDER BY sc.name ASC, ws.week_label ASC
    ");
    $scores_stmt->execute([$cs_id]);
    $all_scores = $scores_stmt->fetchAll();

    foreach($all_scores as $row){
        $cat  = $row['category_name'];
        $week = $row['week_label'];
        if(!isset($score_data[$cat])) $score_data[$cat] = [];
        $score_data[$cat][$week] = [
            'score'        => $row['score'],
            'total'        => $row['total'],
            'teacher_name' => $row['teacher_name']
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - Project Star LGS</title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; font-family:Arial, sans-serif; }
        body { display:flex; min-height:100vh; background-color:#f0f2f5; }
        .sidebar { width:260px; background-color:#1a6b30; min-height:100vh; position:fixed; top:0; left:0; display:flex; flex-direction:column; z-index:100; }
        .sidebar-logo { padding:25px 20px; border-bottom:1px solid #2a8040; text-align:center; }
        .sidebar-logo img { width:160px; }
        .sidebar-user { padding:20px; border-bottom:1px solid #2a8040; }
        .sidebar-user p { color:#a8d5b5; font-size:11px; text-transform:uppercase; letter-spacing:1px; margin-bottom:5px; }
        .sidebar-user h3 { color:white; font-size:15px; margin-bottom:8px; }
        .sidebar-user span { background-color:#F47920; color:white; font-size:11px; padding:2px 8px; border-radius:10px; }
        .sidebar-datetime { padding:20px; border-bottom:1px solid #2a8040; }
        .sidebar-datetime p { color:#a8d5b5; font-size:11px; text-transform:uppercase; letter-spacing:1px; margin-bottom:10px; }
        .sidebar-datetime .date { color:white; font-size:13px; margin-bottom:8px; display:flex; align-items:center; gap:8px; }
        .sidebar-datetime .time { color:#F47920; font-size:22px; font-weight:bold; letter-spacing:2px; }
        .sidebar-spacer { flex:1; }
        .sidebar-logout { padding:20px; border-top:1px solid #2a8040; }
        .sidebar-logout a { display:block; text-align:center; background-color:#F47920; color:white; padding:10px; border-radius:6px; text-decoration:none; font-size:14px; transition:background-color .3s; }
        .sidebar-logout a:hover { background-color:#e06010; }
        .main { margin-left:260px; flex:1; display:flex; flex-direction:column; }
        .topbar { background-color:white; padding:20px 30px; box-shadow:0 2px 8px rgba(0,0,0,0.08); }
        .greeting { font-size:22px; font-weight:bold; color:#333333; margin-bottom:4px; }
        .greeting span { color:#F47920; }
        .greeting-sub { font-size:13px; color:#999; }
        .content { padding:30px; }
        .stats-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:20px; margin-bottom:25px; }
        .stat-card { border-radius:16px; padding:30px 20px; text-align:center; box-shadow:0 6px 18px rgba(0,0,0,0.08); transition:transform .3s; }
        .stat-card:hover { transform:translateY(-4px); }
        .stat-card.green  { background:linear-gradient(135deg,#2EAD4B,#239a3f); color:white; }
        .stat-card.orange { background:linear-gradient(135deg,#F47920,#e06010); color:white; }
        .stat-card.dark   { background:linear-gradient(135deg,#333333,#555555); color:white; }
        .stat-card .stat-emoji { font-size:36px; margin-bottom:12px; display:block; }
        .stat-card h3 { font-size:38px; font-weight:bold; margin-bottom:6px; }
        .stat-card p  { font-size:13px; opacity:.9; text-transform:uppercase; letter-spacing:.5px; font-weight:bold; }
        .streak-card { background:linear-gradient(135deg,#F47920,#e06010); border-radius:12px; padding:22px 25px; box-shadow:0 4px 12px rgba(244,121,32,.3); display:flex; align-items:center; gap:15px; color:white; margin-bottom:25px; }
        .streak-icon { font-size:40px; }
        .streak-info h3 { font-size:20px; font-weight:bold; margin-bottom:3px; }
        .streak-info p  { font-size:13px; opacity:.85; }
        .streak-number  { font-size:48px; font-weight:bold; margin-left:auto; opacity:.25; }
        .report-banner { background:linear-gradient(135deg,#2EAD4B,#239a3f); border-radius:12px; padding:20px 25px; margin-bottom:25px; display:flex; justify-content:space-between; align-items:center; box-shadow:0 4px 12px rgba(46,173,75,.3); }
        .report-banner-text p     { color:white; font-size:13px; opacity:.85; margin-bottom:4px; text-transform:uppercase; letter-spacing:.5px; }
        .report-banner-text h3    { color:white; font-size:16px; font-weight:bold; margin-bottom:4px; }
        .report-banner-text small { color:white; font-size:12px; opacity:.75; }
        .report-download-btn { background-color:white; color:#2EAD4B; padding:10px 20px; border-radius:8px; text-decoration:none; font-size:14px; font-weight:bold; white-space:nowrap; transition:all .3s; }
        .report-download-btn:hover { background-color:#F47920; color:white; }
        .section-title { font-size:16px; font-weight:bold; color:#333333; margin-bottom:15px; padding-bottom:8px; border-bottom:2px solid #2EAD4B; }
        .recent-lesson-card { background-color:white; border-radius:12px; padding:25px; box-shadow:0 4px 12px rgba(0,0,0,.07); display:flex; justify-content:space-between; align-items:center; margin-bottom:25px; border-left:5px solid #2EAD4B; }
        .recent-lesson-info h3 { font-size:16px; color:#333333; font-weight:bold; margin-bottom:5px; }
        .recent-lesson-info p  { font-size:13px; color:#999; }
        .recent-lesson-info .subject-badge { display:inline-block; background-color:#F47920; color:white; padding:3px 10px; border-radius:20px; font-size:12px; font-weight:bold; margin-bottom:8px; }
        .recent-lesson-btn { background-color:#2EAD4B; color:white; padding:10px 20px; border-radius:8px; text-decoration:none; font-size:14px; font-weight:bold; transition:background-color .3s; white-space:nowrap; }
        .recent-lesson-btn:hover { background-color:#F47920; }
        .actions-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:15px; margin-bottom:25px; }
        .action-card { background-color:white; border-radius:12px; padding:25px 15px; box-shadow:0 4px 12px rgba(0,0,0,.07); text-align:center; text-decoration:none; transition:all .3s; border-bottom:4px solid transparent; }
        .action-card:hover { transform:translateY(-4px); box-shadow:0 8px 20px rgba(0,0,0,.12); }
        .action-card h3 { font-size:13px; font-weight:bold; color:#333333; }
        .action-card.green-card  { border-bottom-color:#2EAD4B; }
        .action-card.orange-card { border-bottom-color:#F47920; }
        .card-icon-bg-green  { background-color:#D6F0DD; width:65px; height:65px; border-radius:50%; display:flex; align-items:center; justify-content:center; margin:0 auto 12px; font-size:30px; }
        .card-icon-bg-orange { background-color:#FEE8D6; width:65px; height:65px; border-radius:50%; display:flex; align-items:center; justify-content:center; margin:0 auto 12px; font-size:30px; }
        .progress-card { background-color:white; border-radius:12px; padding:25px; box-shadow:0 4px 12px rgba(0,0,0,.07); margin-bottom:25px; }
        .progress-card h2 { font-size:16px; font-weight:bold; color:#333333; margin-bottom:20px; padding-bottom:8px; border-bottom:2px solid #F47920; }
        .progress-item { margin-bottom:20px; }
        .progress-item-header { display:flex; justify-content:space-between; margin-bottom:8px; }
        .progress-item-header span { font-size:13px; color:#555; font-weight:bold; }
        .progress-item-header .percent { color:#F47920; font-weight:bold; }
        .progress-bar-container { background-color:#f0f2f5; border-radius:10px; height:10px; }
        .progress-bar { height:10px; border-radius:10px; transition:width 1s ease; }
        .progress-bar.green  { background-color:#2EAD4B; }
        .progress-bar.orange { background-color:#F47920; }
        /* SCORE BREAKDOWN */
        .subject-score-card { background:white; border-radius:14px; box-shadow:0 4px 12px rgba(0,0,0,.07); overflow:hidden; margin-bottom:20px; }
        .subject-score-header { background:linear-gradient(135deg,#1a6b30,#2EAD4B); padding:16px 22px; display:flex; justify-content:space-between; align-items:center; }
        .subject-score-header h3 { color:white; font-size:15px; font-weight:bold; }
        .subject-score-header .term-total { background:rgba(255,255,255,.2); color:white; padding:5px 14px; border-radius:20px; font-size:13px; font-weight:bold; }
        .score-table { width:100%; border-collapse:collapse; }
        .score-table th { background:#f8f9fa; padding:11px 16px; text-align:left; font-size:12px; color:#999; text-transform:uppercase; letter-spacing:.5px; border-bottom:2px solid #eee; }
        .score-table td { padding:12px 16px; font-size:14px; color:#333; border-bottom:1px solid #f0f2f5; }
        .score-table tr:last-child td { border-bottom:none; }
        .score-table tr:hover td { background:#fafafa; }
        .score-pill { display:inline-block; padding:4px 12px; border-radius:20px; font-size:13px; font-weight:bold; }
        .score-pill.good { background:#D6F0DD; color:#1a6b30; }
        .score-pill.mid  { background:#FEE8D6; color:#F47920; }
        .score-pill.low  { background:#f8d7da; color:#721c24; }
        .no-scores-box { background:white; border-radius:14px; box-shadow:0 4px 12px rgba(0,0,0,.07); padding:40px 30px; text-align:center; }
        .no-scores-box .ns-icon { font-size:48px; display:block; margin-bottom:12px; }
        .no-scores-box p { font-size:14px; color:#999; }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-logo"><img src="../assets/images/logo.png" alt="Project Star LGS"></div>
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
    <div class="sidebar-logout"><a href="../logout.php">🔓 Logout</a></div>
</div>

<div class="main">
    <div class="topbar">
        <div class="greeting" id="greeting-text">Hello, <span><?php echo $_SESSION['full_name']; ?>!</span></div>
        <div class="greeting-sub">Here is your learning summary for today.</div>
    </div>

    <div class="content">

        <div class="stats-grid">
            <div class="stat-card green">
                <span class="stat-emoji">📚</span>
                <h3><?php echo $total_lessons; ?></h3>
                <p>Lessons Available</p>
            </div>
            <div class="stat-card orange">
                <span class="stat-emoji">✅</span>
                <h3><?php echo $completed_lessons; ?></h3>
                <p>Lessons Completed</p>
            </div>
            <div class="stat-card dark">
                <span class="stat-emoji">📊</span>
                <h3><?php echo $quiz_avg ? $quiz_avg . '%' : '0%'; ?></h3>
                <p>Quiz Average</p>
            </div>
        </div>

        <div class="streak-card">
            <div class="streak-icon">🔥</div>
            <div class="streak-info">
                <h3><?php echo $streak; ?> Day<?php echo $streak == 1 ? '' : 's'; ?> Streak<?php echo $streak > 0 ? '!' : ''; ?></h3>
                <p><?php echo $streak_message; ?></p>
            </div>
            <div class="streak-number"><?php echo $streak; ?></div>
        </div>

        <?php if($latest_report): ?>
        <div class="report-banner" id="report-banner">
            <div class="report-banner-text">
                <p>📄 New Report Available</p>
                <h3>Your teacher has sent you a performance report!</h3>
                <small>Sent on <?php echo date('M d, Y', strtotime($latest_report['sent_at'])); ?></small>
            </div>
            <div style="display:flex; gap:10px; align-items:center;">
                <a href="my_reports.php" class="report-download-btn">📥 Download Report</a>
                <a href="dismiss_report.php?id=<?php echo $latest_report['id']; ?>"
                   class="report-download-btn"
                   style="background-color:rgba(255,255,255,0.2); color:white;"
                   onclick="document.getElementById('report-banner').style.display='none'; return false;">✕ Dismiss</a>
            </div>
        </div>
        <?php endif; ?>

        <?php if($recent_lesson): ?>
        <p class="section-title">📖 Continue Learning</p>
        <div class="recent-lesson-card">
            <div class="recent-lesson-info">
                <span class="subject-badge"><?php echo $recent_lesson['subject']; ?></span>
                <h3><?php echo $recent_lesson['title']; ?></h3>
                <p>📅 <?php echo date('M d, Y', strtotime($recent_lesson['created_at'])); ?></p>
            </div>
            <a href="view_lesson.php?id=<?php echo $recent_lesson['id']; ?>" class="recent-lesson-btn">Open Lesson →</a>
        </div>
        <?php endif; ?>

        <p class="section-title">🚀 What would you like to do?</p>
        <div class="actions-grid">
            <a href="lessons.php" class="action-card green-card">
                <div class="card-icon-bg-green">📚</div>
                <h3>View Lessons</h3>
            </a>
            <a href="videos.php" class="action-card orange-card">
                <div class="card-icon-bg-orange">🎬</div>
                <h3>Watch Videos</h3>
            </a>
            <a href="quizzes.php" class="action-card green-card">
                <div class="card-icon-bg-green">✏️</div>
                <h3>Take a Quiz</h3>
            </a>
            <a href="my_reports.php" class="action-card orange-card">
                <div class="card-icon-bg-orange">📋</div>
                <h3>My Results</h3>
            </a>
        </div>

        <div class="progress-card">
            <h2>📈 My Progress</h2>
            <div class="progress-item">
                <div class="progress-item-header">
                    <span>Overall Lesson Completion</span>
                    <span class="percent"><?php echo $completion_percent; ?>%</span>
                </div>
                <div class="progress-bar-container">
                    <div class="progress-bar green" style="width:<?php echo $completion_percent; ?>%"></div>
                </div>
            </div>
            <div class="progress-item">
                <div class="progress-item-header">
                    <span>Quiz Performance</span>
                    <span class="percent"><?php echo $quiz_avg ? $quiz_avg . '%' : '0%'; ?></span>
                </div>
                <div class="progress-bar-container">
                    <div class="progress-bar orange" style="width:<?php echo $quiz_avg ? $quiz_avg : 0; ?>%"></div>
                </div>
            </div>
        </div>

        <!-- WEEKLY SCORE BREAKDOWN -->
        <p class="section-title">📝 My Weekly Scores by Subject</p>

        <?php if(!empty($score_data)): ?>
            <?php foreach($score_data as $category => $weeks):
                $total_score = array_sum(array_column($weeks, 'score'));
                $total_max   = array_sum(array_column($weeks, 'total'));
                $term_pct    = $total_max > 0 ? round(($total_score / $total_max) * 100) : 0;
            ?>
            <div class="subject-score-card">
                <div class="subject-score-header">
                    <h3>🎯 <?php echo htmlspecialchars($category); ?></h3>
                    <span class="term-total">Term Total: <?php echo $term_pct; ?>%</span>
                </div>
                <table class="score-table">
                    <thead>
                        <tr>
                            <th>Week</th>
                            <th>Score</th>
                            <th>Out Of</th>
                            <th>Percentage</th>
                            <th>Teacher</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($weeks as $week_label => $entry):
                            $pct = $entry['total'] > 0 ? round(($entry['score'] / $entry['total']) * 100) : 0;
                            $pill_class = $pct >= 60 ? 'good' : ($pct >= 40 ? 'mid' : 'low');
                        ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($week_label); ?></strong></td>
                            <td><?php echo $entry['score']; ?></td>
                            <td><?php echo $entry['total']; ?></td>
                            <td><span class="score-pill <?php echo $pill_class; ?>"><?php echo $pct; ?>%</span></td>
                            <td><?php echo htmlspecialchars($entry['teacher_name'] ?? '—'); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endforeach; ?>

        <?php else: ?>
            <div class="no-scores-box">
                <span class="ns-icon">📋</span>
                <p>No weekly scores recorded yet. Your teacher will enter scores here after each assessment.</p>
            </div>
        <?php endif; ?>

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

function setGreeting() {
    const hour = new Date().getHours();
    const name = "<?php echo $_SESSION['full_name']; ?>";
    let greeting = '';
    if(hour < 12)      greeting = '🌅 Good Morning';
    else if(hour < 17) greeting = '☀️ Good Afternoon';
    else               greeting = '🌙 Good Evening';
    document.getElementById('greeting-text').innerHTML = `${greeting}, <span style="color:#F47920">${name}!</span>`;
}
setGreeting();
</script>
</body>
</html>