<?php
session_start();
require_once '../config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'teacher'){
    header('Location: ../login.php');
    exit();
}

// Get all skill categories
$cats = $pdo->query("SELECT * FROM skill_categories ORDER BY name")->fetchAll();

// Get all students
$students = $pdo->query("SELECT * FROM users WHERE role='student' ORDER BY full_name")->fetchAll();

// Build performance data: for each student, get average score per category
$performance_data = [];
foreach($students as $student){
    $performance_data[$student['id']] = [
        'name' => $student['full_name'],
        'scores' => []
    ];
    foreach($cats as $cat){
        $stmt = $pdo->prepare("
            SELECT AVG((qa.score / qa.total_questions) * 100) as avg_score
            FROM quiz_attempts qa
            JOIN quizzes q ON q.id = qa.quiz_id
            WHERE qa.student_id = ? AND q.category_id = ?
        ");
        $stmt->execute([$student['id'], $cat['id']]);
        $avg = $stmt->fetchColumn();
        $performance_data[$student['id']]['scores'][$cat['name']] = $avg ? round($avg) : 0;
    }
}

// Class average per category
$class_averages = [];
foreach($cats as $cat){
    $stmt = $pdo->prepare("
        SELECT AVG((qa.score / qa.total_questions) * 100) as avg_score
        FROM quiz_attempts qa
        JOIN quizzes q ON q.id = qa.quiz_id
        WHERE q.category_id = ?
    ");
    $stmt->execute([$cat['id']]);
    $avg = $stmt->fetchColumn();
    $class_averages[$cat['name']] = $avg ? round($avg) : 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Skills Dashboard - Project Star LGS</title>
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

.section-title {
    font-size:17px;
    font-weight:bold;
    color:#333333;
    margin-bottom:18px;
    padding-bottom:8px;
    border-bottom:2px solid #F47920;
}

/* CLASS OVERVIEW CARD */
.overview-card {
    background-color:white;
    border-radius:16px;
    padding:25px 30px;
    box-shadow:0 4px 15px rgba(0,0,0,0.08);
    margin-bottom:30px;
}

.overview-card h2 {
    font-size:16px;
    font-weight:bold;
    color:#333;
    margin-bottom:20px;
    padding-bottom:8px;
    border-bottom:2px solid #2EAD4B;
}

/* STUDENT CARDS */
.students-grid {
    display:grid;
    grid-template-columns:repeat(2, 1fr);
    gap:20px;
    margin-bottom:30px;
}

.student-card {
    background-color:white;
    border-radius:16px;
    padding:25px;
    box-shadow:0 4px 15px rgba(0,0,0,0.08);
}

.student-card-header {
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:18px;
}

.student-name {
    font-size:15px;
    font-weight:bold;
    color:#333333;
}

.student-badge {
    background-color:#D6F0DD;
    color:#1a6b30;
    font-size:11px;
    font-weight:bold;
    padding:3px 10px;
    border-radius:20px;
}

canvas {
    width:100% !important;
    max-height:200px;
}

.no-data {
    text-align:center;
    padding:60px 30px;
    background-color:white;
    border-radius:16px;
    box-shadow:0 4px 15px rgba(0,0,0,0.08);
    color:#999;
}

.no-data .empty-icon { font-size:64px; display:block; margin-bottom:15px; }
.no-data h3 { font-size:18px; color:#333; margin-bottom:10px; }
.no-data p { font-size:14px; }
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
        <h1>📊 Skills Performance Dashboard</h1>
        <a href="dashboard.php" class="back-link">← Back to Dashboard</a>
    </div>

    <div class="content">

        <?php if(count($cats) == 0): ?>
            <div class="no-data">
                <span class="empty-icon">🏷️</span>
                <h3>No Skill Categories Yet</h3>
                <p>Go to <a href="skill_categories.php" style="color:#F47920;">Skill Categories</a> to create some first.</p>
            </div>

        <?php elseif(count($students) == 0): ?>
            <div class="no-data">
                <span class="empty-icon">👥</span>
                <h3>No Students Yet</h3>
                <p>No students have registered in the system yet.</p>
            </div>

        <?php else: ?>

            <!-- CLASS OVERVIEW CHART -->
            <div class="overview-card">
                <h2>📈 Class Average Performance by Skill Category</h2>
                <canvas id="classChart"></canvas>
            </div>

            <!-- INDIVIDUAL STUDENT CHARTS -->
            <p class="section-title">👨‍🎓 Individual Student Performance</p>
            <div class="students-grid">
                <?php foreach($students as $student): ?>
                    <div class="student-card">
                        <div class="student-card-header">
                            <span class="student-name">👤 <?php echo $student['full_name']; ?></span>
                            <span class="student-badge">Student</span>
                        </div>
                        <canvas id="chart_<?php echo $student['id']; ?>"></canvas>
                    </div>
                <?php endforeach; ?>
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

// Chart colors
const COLORS = [
    '#F47920', '#2EAD4B', '#333333', '#e06010',
    '#1a6b30', '#555555', '#FF6384', '#36A2EB'
];

// Category labels from PHP
const categoryLabels = <?php echo json_encode(array_column($cats, 'name')); ?>;

// Class averages
const classAverages = <?php echo json_encode(array_values($class_averages)); ?>;

// Draw class overview chart
function drawBarChart(canvasId, labels, data, title) {
    const canvas = document.getElementById(canvasId);
    if(!canvas) return;

    const ctx = canvas.getContext('2d');
    const width = canvas.offsetWidth;
    const height = 200;
    canvas.width = width;
    canvas.height = height;

    const padding = { top:20, right:20, bottom:50, left:50 };
    const chartWidth = width - padding.left - padding.right;
    const chartHeight = height - padding.top - padding.bottom;
    const barWidth = Math.min(60, (chartWidth / labels.length) - 15);
    const gap = (chartWidth / labels.length);

    ctx.clearRect(0, 0, width, height);

    // Background
    ctx.fillStyle = '#fafafa';
    ctx.fillRect(0, 0, width, height);

    // Draw grid lines
    ctx.strokeStyle = '#e0e0e0';
    ctx.lineWidth = 1;
    for(let i = 0; i <= 5; i++){
        const y = padding.top + (chartHeight / 5) * i;
        ctx.beginPath();
        ctx.moveTo(padding.left, y);
        ctx.lineTo(padding.left + chartWidth, y);
        ctx.stroke();

        // Y axis labels
        ctx.fillStyle = '#999';
        ctx.font = '11px Arial';
        ctx.textAlign = 'right';
        ctx.fillText((100 - i * 20) + '%', padding.left - 5, y + 4);
    }

    // Draw bars
    labels.forEach((label, i) => {
        const value = data[i] || 0;
        const barHeight = (value / 100) * chartHeight;
        const x = padding.left + gap * i + (gap - barWidth) / 2;
        const y = padding.top + chartHeight - barHeight;

        // Bar shadow
        ctx.fillStyle = 'rgba(0,0,0,0.05)';
        ctx.fillRect(x + 3, y + 3, barWidth, barHeight);

        // Bar
        ctx.fillStyle = COLORS[i % COLORS.length];
        ctx.fillRect(x, y, barWidth, barHeight);

        // Value label on top of bar
        ctx.fillStyle = '#333';
        ctx.font = 'bold 12px Arial';
        ctx.textAlign = 'center';
        ctx.fillText(value + '%', x + barWidth / 2, y - 5);

        // Category label below bar
        ctx.fillStyle = '#555';
        ctx.font = '11px Arial';
        ctx.textAlign = 'center';

        // Wrap long labels
        const words = label.split(' ');
        if(words.length > 1 && label.length > 10){
            ctx.fillText(words[0], x + barWidth / 2, padding.top + chartHeight + 18);
            ctx.fillText(words.slice(1).join(' '), x + barWidth / 2, padding.top + chartHeight + 30);
        } else {
            ctx.fillText(label, x + barWidth / 2, padding.top + chartHeight + 18);
        }
    });

    // Y axis line
    ctx.strokeStyle = '#ccc';
    ctx.lineWidth = 2;
    ctx.beginPath();
    ctx.moveTo(padding.left, padding.top);
    ctx.lineTo(padding.left, padding.top + chartHeight);
    ctx.stroke();

    // X axis line
    ctx.beginPath();
    ctx.moveTo(padding.left, padding.top + chartHeight);
    ctx.lineTo(padding.left + chartWidth, padding.top + chartHeight);
    ctx.stroke();
}

// Draw class chart
drawBarChart('classChart', categoryLabels, classAverages);

// Draw individual student charts
<?php foreach($students as $student): ?>
    drawBarChart(
        'chart_<?php echo $student['id']; ?>',
        categoryLabels,
        <?php echo json_encode(array_values($performance_data[$student['id']]['scores'])); ?>
    );
<?php endforeach; ?>

// Redraw on window resize
window.addEventListener('resize', function(){
    drawBarChart('classChart', categoryLabels, classAverages);
    <?php foreach($students as $student): ?>
        drawBarChart(
            'chart_<?php echo $student['id']; ?>',
            categoryLabels,
            <?php echo json_encode(array_values($performance_data[$student['id']]['scores'])); ?>
        );
    <?php endforeach; ?>
});
</script>

</body>
</html>