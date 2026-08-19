<?php
session_start();
require_once '../config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'teacher'){
    header('Location: ../login.php');
    exit();
}

// Get all classes
$classes_stmt = $pdo->prepare("SELECT * FROM classes WHERE created_by = ? ORDER BY name");
$classes_stmt->execute([$_SESSION['user_id']]);
$classes = $classes_stmt->fetchAll();

// Get all categories
$cats_stmt = $pdo->prepare("SELECT * FROM skill_categories WHERE created_by = ? ORDER BY name");
$cats_stmt->execute([$_SESSION['user_id']]);
$categories = $cats_stmt->fetchAll();

// Filter values
$filter_class = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;
$filter_category = isset($_GET['category_id']) ? intval($_GET['category_id']) : 0;
$filter_week = isset($_GET['week_label']) ? trim($_GET['week_label']) : '';
$filter_sort = isset($_GET['sort']) ? $_GET['sort'] : 'name';
$search_name = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build query
$where = ["ws.created_by = ?"];
$params = [$_SESSION['user_id']];

if($filter_class > 0){
    $where[] = "ws.class_id = ?";
    $params[] = $filter_class;
}

if($filter_category > 0){
    $where[] = "ws.category_id = ?";
    $params[] = $filter_category;
}

if(!empty($filter_week)){
    $where[] = "ws.week_label = ?";
    $params[] = $filter_week;
}

if(!empty($search_name)){
    $where[] = "cs.student_name LIKE ?";
    $params[] = '%' . $search_name . '%';
}

$order = "cs.student_name ASC";
if($filter_sort == 'highest') $order = "ws.score DESC";
if($filter_sort == 'lowest') $order = "ws.score ASC";

$query = "
    SELECT ws.*, cs.student_name, c.name as class_name, sc.name as category_name,
           ROUND((ws.score / ws.total) * 100, 1) as percentage
    FROM weekly_scores ws
    JOIN class_students cs ON cs.id = ws.student_id
    JOIN classes c ON c.id = ws.class_id
    JOIN skill_categories sc ON sc.id = ws.category_id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY $order
";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$scores = $stmt->fetchAll();

// Get all distinct week labels for filter dropdown
$weeks_stmt = $pdo->prepare("SELECT DISTINCT week_label FROM weekly_scores WHERE created_by = ? ORDER BY created_at ASC");
$weeks_stmt->execute([$_SESSION['user_id']]);
$all_weeks = $weeks_stmt->fetchAll();

// ── CHART DATA ──────────────────────────────────────────

// Per-student data: student → category → total score percentage
$student_chart_data = [];
$student_names = [];

$student_query = "
    SELECT cs.student_name, sc.name as category_name,
           SUM(ws.score) as total_scored,
           SUM(ws.total) as total_possible,
           ROUND((SUM(ws.score) / SUM(ws.total)) * 100) as avg_pct
    FROM weekly_scores ws
    JOIN class_students cs ON cs.id = ws.student_id
    JOIN skill_categories sc ON sc.id = ws.category_id
    WHERE ws.created_by = ?
";
$student_params = [$_SESSION['user_id']];

if($filter_class > 0){
    $student_query .= " AND ws.class_id = ?";
    $student_params[] = $filter_class;
}

$student_query .= " GROUP BY cs.student_name, sc.name ORDER BY cs.student_name";
$student_stmt = $pdo->prepare($student_query);
$student_stmt->execute($student_params);
$student_rows = $student_stmt->fetchAll();

foreach($student_rows as $row){
    $name = $row['student_name'];
    $cat = $row['category_name'];
    if(!in_array($name, $student_names)) $student_names[] = $name;
    $student_chart_data[$name][$cat] = $row['avg_pct'];
}

// Class-wide average per category
$class_avg_query = "
    SELECT sc.name as category_name,
           ROUND(AVG((ws.score / ws.total) * 100)) as avg_pct
    FROM weekly_scores ws
    JOIN skill_categories sc ON sc.id = ws.category_id
    WHERE ws.created_by = ?
";
$class_avg_params = [$_SESSION['user_id']];

if($filter_class > 0){
    $class_avg_query .= " AND ws.class_id = ?";
    $class_avg_params[] = $filter_class;
}

$class_avg_query .= " GROUP BY sc.name ORDER BY sc.name";
$class_avg_stmt = $pdo->prepare($class_avg_query);
$class_avg_stmt->execute($class_avg_params);
$class_avgs = $class_avg_stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Score Records - Project Star LGS</title>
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

/* FILTER BAR */
.filter-card {
    background-color:white;
    border-radius:12px;
    padding:22px 25px;
    box-shadow:0 4px 12px rgba(0,0,0,0.07);
    margin-bottom:25px;
}

.filter-card h3 {
    font-size:14px;
    font-weight:bold;
    color:#333;
    margin-bottom:15px;
    text-transform:uppercase;
    letter-spacing:0.5px;
}

.filter-row {
    display:grid;
    grid-template-columns:2fr 1fr 1fr 1fr 1fr auto;
    gap:12px;
    align-items:end;
}

.filter-group label {
    display:block;
    font-size:12px;
    font-weight:bold;
    color:#555;
    margin-bottom:5px;
    text-transform:uppercase;
    letter-spacing:0.5px;
}

.filter-group input,
.filter-group select {
    width:100%;
    padding:10px 12px;
    border:2px solid #e0e0e0;
    border-radius:8px;
    font-size:13px;
    color:#333;
    transition:border .3s;
}

.filter-group input:focus,
.filter-group select:focus { border-color:#F47920; outline:none; }

.filter-btn {
    background-color:#F47920;
    color:white;
    padding:10px 20px;
    border:none;
    border-radius:8px;
    font-size:13px;
    font-weight:bold;
    cursor:pointer;
    transition:background-color .3s;
    white-space:nowrap;
}

.filter-btn:hover { background-color:#2EAD4B; }

.clear-link {
    display:block;
    text-align:center;
    color:#999;
    font-size:12px;
    margin-top:8px;
    text-decoration:none;
}

.clear-link:hover { color:#F47920; }

/* CHART CARDS */
.section-title {
    font-size:17px;
    font-weight:bold;
    color:#333333;
    margin-bottom:18px;
    padding-bottom:8px;
    border-bottom:2px solid #F47920;
}

.chart-card {
    background-color:white;
    border-radius:12px;
    padding:25px;
    box-shadow:0 4px 12px rgba(0,0,0,0.07);
    margin-bottom:25px;
}

.chart-card h3 {
    font-size:15px;
    font-weight:bold;
    color:#333;
    margin-bottom:18px;
    padding-bottom:8px;
    border-bottom:2px solid #2EAD4B;
}

canvas { width:100% !important; }

/* STUDENT CHARTS GRID */
.student-charts-grid {
    display:grid;
    grid-template-columns:repeat(2, 1fr);
    gap:20px;
    margin-bottom:25px;
}

/* SCORES TABLE */
.table-card {
    background-color:white;
    border-radius:12px;
    box-shadow:0 4px 12px rgba(0,0,0,0.07);
    overflow:hidden;
}

.table-card table { width:100%; border-collapse:collapse; }
.table-card thead { background-color:#333333; color:white; }
.table-card thead th { padding:13px 16px; text-align:left; font-size:13px; font-weight:bold; text-transform:uppercase; letter-spacing:0.5px; }
.table-card tbody tr { border-bottom:1px solid #f0f2f5; transition:background-color .2s; }
.table-card tbody tr:hover { background-color:#fafafa; }
.table-card tbody td { padding:12px 16px; font-size:14px; color:#333333; font-weight:500; }

.score-badge { display:inline-block; padding:4px 12px; border-radius:20px; font-size:12px; font-weight:bold; }
.score-badge.high { background-color:#D6F0DD; color:#1a6b30; }
.score-badge.mid  { background-color:#FEE8D6; color:#8a4a0e; }
.score-badge.low  { background-color:#f8d7da; color:#721c24; }

.no-data { text-align:center; padding:50px; color:#999; }
.no-data .icon { font-size:48px; display:block; margin-bottom:15px; }

.results-count {
    font-size:13px;
    color:#999;
    margin-bottom:15px;
    font-weight:bold;
}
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
        <h1>📊 Score Records</h1>
        <a href="manage_classes.php" class="back-link">← Back to Classes</a>
    </div>

    <div class="content">

        <!-- FILTER BAR -->
        <div class="filter-card">
            <h3>🔍 Search & Filter</h3>
            <form method="GET">
                <div class="filter-row">
                    <div class="filter-group">
                        <label>Search Student</label>
                        <input type="text" name="search" placeholder="Type student name..." value="<?php echo htmlspecialchars($search_name); ?>">
                    </div>
                    <div class="filter-group">
                        <label>Class</label>
                        <select name="class_id">
                            <option value="0">All Classes</option>
                            <?php foreach($classes as $c): ?>
                                <option value="<?php echo $c['id']; ?>" <?php echo $filter_class == $c['id'] ? 'selected' : ''; ?>>
                                    <?php echo $c['name']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>Skill Category</label>
                        <select name="category_id">
                            <option value="0">All Categories</option>
                            <?php foreach($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>" <?php echo $filter_category == $cat['id'] ? 'selected' : ''; ?>>
                                    <?php echo $cat['name']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>Week</label>
                        <select name="week_label">
                            <option value="">All Weeks</option>
                            <?php foreach($all_weeks as $w): ?>
                                <option value="<?php echo $w['week_label']; ?>" <?php echo $filter_week == $w['week_label'] ? 'selected' : ''; ?>>
                                    <?php echo $w['week_label']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>Sort By</label>
                        <select name="sort">
                            <option value="name" <?php echo $filter_sort == 'name' ? 'selected' : ''; ?>>Name A-Z</option>
                            <option value="highest" <?php echo $filter_sort == 'highest' ? 'selected' : ''; ?>>Highest Score</option>
                            <option value="lowest" <?php echo $filter_sort == 'lowest' ? 'selected' : ''; ?>>Lowest Score</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>&nbsp;</label>
                        <button type="submit" class="filter-btn">🔍 Search</button>
                    </div>
                </div>
                <a href="score_records.php" class="clear-link">✕ Clear all filters</a>
            </form>
        </div>

        <!-- CLASS-WIDE CHART -->
        <?php if(count($class_avgs) > 0): ?>
        <p class="section-title">📈 Charts & Analytics</p>
        <div class="chart-card">
            <h3>📊 Class-Wide Average Performance by Skill Category</h3>
            <canvas id="classChart" height="120"></canvas>
        </div>

        <!-- INDIVIDUAL STUDENT CHARTS -->
        <?php if(count($student_names) > 0): ?>
        <p class="section-title">👨‍🎓 Individual Student Performance</p>
        <div class="student-charts-grid">
            <?php foreach($student_names as $sname): ?>
            <div class="chart-card">
                <h3>👤 <?php echo $sname; ?></h3>
                <canvas id="chart_<?php echo md5($sname); ?>" height="150"></canvas>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <?php endif; ?>

        <!-- SCORES TABLE -->
        <p class="section-title">📋 Score Records</p>
        <p class="results-count">Showing <?php echo count($scores); ?> record(s)</p>

        <div class="table-card">
            <?php if(count($scores) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Student Name</th>
                        <th>Class</th>
                        <th>Category</th>
                        <th>Week</th>
                        <th>Score</th>
                        <th>Percentage</th>
                        <th>Term Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($scores as $i => $s):
                        $pct = $s['percentage'];
                        $badge = $pct >= 80 ? 'high' : ($pct >= 50 ? 'mid' : 'low');

                        // Calculate term total for this student + category
                        $term_stmt = $pdo->prepare("
                            SELECT SUM(score) as total_scored, SUM(total) as total_possible
                            FROM weekly_scores ws
                            JOIN class_students cs ON cs.id = ws.student_id
                            WHERE cs.student_name = ? AND ws.category_id = ? AND ws.created_by = ?
                        ");
                        $term_stmt->execute([$s['student_name'], $s['category_id'], $_SESSION['user_id']]);
                        $term = $term_stmt->fetch();
                        $term_pct = $term['total_possible'] > 0 ? round(($term['total_scored'] / $term['total_possible']) * 100) : 0;
                    ?>
                    <tr>
                        <td><?php echo $i + 1; ?></td>
                        <td><strong>👤 <?php echo $s['student_name']; ?></strong></td>
                        <td><?php echo $s['class_name']; ?></td>
                        <td><?php echo $s['category_name']; ?></td>
                        <td><?php echo $s['week_label']; ?></td>
                        <td><?php echo $s['score']; ?>/<?php echo $s['total']; ?></td>
                        <td><span class="score-badge <?php echo $badge; ?>"><?php echo $pct; ?>%</span></td>
                        <td><strong><?php echo $term_pct; ?>/100</strong></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="no-data">
                <span class="icon">📭</span>
                <p>No score records found. Try adjusting your filters or enter some scores first.</p>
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

const COLORS = ['#F47920','#2EAD4B','#333333','#e06010','#1a6b30','#555555','#dc3545','#0d6efd'];

function drawBarChart(canvasId, labels, data, height) {
    const canvas = document.getElementById(canvasId);
    if(!canvas) return;
    const ctx = canvas.getContext('2d');
    const width = canvas.offsetWidth;
    canvas.width = width;
    canvas.height = height || 200;

    const pad = { top:25, right:20, bottom:50, left:45 };
    const cw = width - pad.left - pad.right;
    const ch = canvas.height - pad.top - pad.bottom;
    const barW = Math.min(55, (cw / labels.length) - 12);
    const gap = cw / labels.length;

    ctx.clearRect(0, 0, width, canvas.height);
    ctx.fillStyle = '#fafafa';
    ctx.fillRect(0, 0, width, canvas.height);

    // Grid lines
    for(let i = 0; i <= 5; i++){
        const y = pad.top + (ch / 5) * i;
        ctx.strokeStyle = '#e0e0e0';
        ctx.lineWidth = 1;
        ctx.beginPath();
        ctx.moveTo(pad.left, y);
        ctx.lineTo(pad.left + cw, y);
        ctx.stroke();
        ctx.fillStyle = '#999';
        ctx.font = '10px Arial';
        ctx.textAlign = 'right';
        ctx.fillText((100 - i * 20) + '%', pad.left - 5, y + 4);
    }

    // Bars
    labels.forEach((label, i) => {
        const value = data[i] || 0;
        const barH = (value / 100) * ch;
        const x = pad.left + gap * i + (gap - barW) / 2;
        const y = pad.top + ch - barH;

        ctx.fillStyle = COLORS[i % COLORS.length];
        ctx.fillRect(x, y, barW, barH);

        ctx.fillStyle = '#333';
        ctx.font = 'bold 11px Arial';
        ctx.textAlign = 'center';
        ctx.fillText(value + '%', x + barW / 2, y - 5);

        ctx.fillStyle = '#555';
        ctx.font = '10px Arial';
        ctx.textAlign = 'center';
        const words = label.split(' ');
        if(label.length > 10 && words.length > 1){
            ctx.fillText(words[0], x + barW / 2, pad.top + ch + 18);
            ctx.fillText(words.slice(1).join(' '), x + barW / 2, pad.top + ch + 30);
        } else {
            ctx.fillText(label, x + barW / 2, pad.top + ch + 18);
        }
    });

    // Axes
    ctx.strokeStyle = '#ccc';
    ctx.lineWidth = 2;
    ctx.beginPath();
    ctx.moveTo(pad.left, pad.top);
    ctx.lineTo(pad.left, pad.top + ch);
    ctx.lineTo(pad.left + cw, pad.top + ch);
    ctx.stroke();
}

// Class-wide chart
<?php if(count($class_avgs) > 0): ?>
const classLabels = <?php echo json_encode(array_column($class_avgs, 'category_name')); ?>;
const classData = <?php echo json_encode(array_column($class_avgs, 'avg_pct')); ?>;
drawBarChart('classChart', classLabels, classData, 200);
<?php endif; ?>

// Individual student charts
<?php foreach($student_names as $sname): ?>
(function(){
    const labels = <?php echo json_encode(array_keys($student_chart_data[$sname] ?? [])); ?>;
    const data = <?php echo json_encode(array_values($student_chart_data[$sname] ?? [])); ?>;
    drawBarChart('chart_<?php echo md5($sname); ?>', labels, data, 180);
})();
<?php endforeach; ?>

window.addEventListener('resize', function(){
    <?php if(count($class_avgs) > 0): ?>
    drawBarChart('classChart', classLabels, classData, 200);
    <?php endif; ?>
    <?php foreach($student_names as $sname): ?>
    (function(){
        const labels = <?php echo json_encode(array_keys($student_chart_data[$sname] ?? [])); ?>;
        const data = <?php echo json_encode(array_values($student_chart_data[$sname] ?? [])); ?>;
        drawBarChart('chart_<?php echo md5($sname); ?>', labels, data, 180);
    })();
    <?php endforeach; ?>
});
</script>

</body>
</html>