<?php
session_start();
require_once '../config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'teacher'){
    header('Location: ../login.php');
    exit();
}

// Get all quiz attempts with student and quiz info
$stmt = $pdo->query("
    SELECT qa.id as attempt_id, qa.score, qa.total_questions, qa.submitted_at,
           u.full_name as student_name,
           q.title as quiz_title, q.subject,
           sc.name as category_name,
           ROUND((qa.score / qa.total_questions) * 100) as percentage
    FROM quiz_attempts qa
    JOIN users u ON u.id = qa.student_id
    JOIN quizzes q ON q.id = qa.quiz_id
    LEFT JOIN skill_categories sc ON sc.id = q.category_id
    ORDER BY qa.submitted_at DESC
");
$attempts = $stmt->fetchAll();

// Summary stats
$total_attempts = count($attempts);
$avg_score = $total_attempts > 0 ? round(array_sum(array_column($attempts, 'percentage')) / $total_attempts) : 0;
$passed = count(array_filter($attempts, fn($a) => $a['percentage'] >= 50));
$failed = $total_attempts - $passed;
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Quiz Scores - Project Star LGS</title>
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

/* SUMMARY STATS */
.stats-grid {
    display:grid;
    grid-template-columns:repeat(4, 1fr);
    gap:20px;
    margin-bottom:30px;
}

.stat-card {
    background-color:white;
    border-radius:12px;
    padding:22px;
    box-shadow:0 4px 12px rgba(0,0,0,0.07);
    text-align:center;
    border-top:4px solid #F47920;
}

.stat-card.green { border-top-color:#2EAD4B; }
.stat-card.red { border-top-color:#dc3545; }
.stat-card.dark { border-top-color:#333333; }

.stat-card h3 { font-size:32px; font-weight:bold; color:#333333; margin-bottom:5px; }
.stat-card p { font-size:12px; color:#999; text-transform:uppercase; letter-spacing:0.5px; font-weight:bold; }

/* FILTER BAR */
.filter-bar {
    background-color:white;
    border-radius:12px;
    padding:18px 22px;
    box-shadow:0 4px 12px rgba(0,0,0,0.07);
    margin-bottom:22px;
    display:flex;
    gap:15px;
    align-items:center;
    flex-wrap:wrap;
}

.filter-bar label { font-size:13px; font-weight:bold; color:#333; }

.filter-bar input,
.filter-bar select {
    padding:8px 12px;
    border:2px solid #e0e0e0;
    border-radius:8px;
    font-size:13px;
    color:#333;
    transition:border .3s;
}

.filter-bar input:focus,
.filter-bar select:focus { border-color:#F47920; outline:none; }

/* TABLE */
.table-card {
    background-color:white;
    border-radius:12px;
    box-shadow:0 4px 12px rgba(0,0,0,0.07);
    overflow:hidden;
}

.table-card table {
    width:100%;
    border-collapse:collapse;
}

.table-card thead {
    background-color:#333333;
    color:white;
}

.table-card thead th {
    padding:14px 18px;
    text-align:left;
    font-size:13px;
    font-weight:bold;
    text-transform:uppercase;
    letter-spacing:0.5px;
}

.table-card tbody tr {
    border-bottom:1px solid #f0f2f5;
    transition:background-color .2s;
}

.table-card tbody tr:hover { background-color:#fafafa; }

.table-card tbody td {
    padding:14px 18px;
    font-size:14px;
    color:#333333;
    font-weight:500;
}

.score-badge {
    display:inline-block;
    padding:4px 12px;
    border-radius:20px;
    font-size:12px;
    font-weight:bold;
}

.score-badge.high { background-color:#D6F0DD; color:#1a6b30; }
.score-badge.mid  { background-color:#FEE8D6; color:#8a4a0e; }
.score-badge.low  { background-color:#f8d7da; color:#721c24; }

.category-tag {
    display:inline-block;
    background-color:#f0f2f5;
    color:#555;
    padding:3px 10px;
    border-radius:20px;
    font-size:12px;
    font-weight:bold;
}

.no-data {
    text-align:center;
    padding:50px;
    color:#999;
    font-size:15px;
}

.no-data .empty-icon { font-size:48px; display:block; margin-bottom:15px; }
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
        <h1>🏆 Quiz Scores</h1>
        <a href="dashboard.php" class="back-link">← Back to Dashboard</a>
    </div>

    <div class="content">

        <!-- SUMMARY STATS -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3><?php echo $total_attempts; ?></h3>
                <p>Total Attempts</p>
            </div>
            <div class="stat-card dark">
                <h3><?php echo $avg_score; ?>%</h3>
                <p>Class Average</p>
            </div>
            <div class="stat-card green">
                <h3><?php echo $passed; ?></h3>
                <p>Passed (≥50%)</p>
            </div>
            <div class="stat-card red">
                <h3><?php echo $failed; ?></h3>
                <p>Failed (&lt;50%)</p>
            </div>
        </div>

        <!-- FILTER BAR -->
        <div class="filter-bar">
            <label>Search:</label>
            <input type="text" id="search-input" placeholder="Student name or quiz title...">
            <label>Filter by score:</label>
            <select id="score-filter">
                <option value="all">All Scores</option>
                <option value="high">High (80%+)</option>
                <option value="mid">Mid (50-79%)</option>
                <option value="low">Low (below 50%)</option>
            </select>
        </div>

        <!-- SCORES TABLE -->
        <div class="table-card">
            <?php if(count($attempts) > 0): ?>
                <table id="scores-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Student</th>
                            <th>Quiz Title</th>
                            <th>Subject</th>
                            <th>Category</th>
                            <th>Score</th>
                            <th>Percentage</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($attempts as $i => $a): 
                            $pct = $a['percentage'];
                            $badge = $pct >= 80 ? 'high' : ($pct >= 50 ? 'mid' : 'low');
                        ?>
                        <tr data-score="<?php echo $badge; ?>" data-name="<?php echo strtolower($a['student_name']); ?>" data-quiz="<?php echo strtolower($a['quiz_title']); ?>">
                            <td><?php echo $i + 1; ?></td>
                            <td><strong><?php echo $a['student_name']; ?></strong></td>
                            <td><?php echo $a['quiz_title']; ?></td>
                            <td><?php echo $a['subject']; ?></td>
                            <td>
                                <?php if($a['category_name']): ?>
                                    <span class="category-tag"><?php echo $a['category_name']; ?></span>
                                <?php else: ?>
                                    <span style="color:#ccc;">—</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo $a['score']; ?>/<?php echo $a['total_questions']; ?></td>
                            <td><span class="score-badge <?php echo $badge; ?>"><?php echo $pct; ?>%</span></td>
                            <td><?php echo date('M d, Y H:i', strtotime($a['submitted_at'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-data">
                    <span class="empty-icon">📭</span>
                    <p>No quiz attempts yet. Students need to take quizzes first.</p>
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

// Search and filter
function filterTable() {
    const search = document.getElementById('search-input').value.toLowerCase();
    const scoreFilter = document.getElementById('score-filter').value;
    const rows = document.querySelectorAll('#scores-table tbody tr');

    rows.forEach(row => {
        const name = row.dataset.name || '';
        const quiz = row.dataset.quiz || '';
        const score = row.dataset.score || '';

        const matchSearch = name.includes(search) || quiz.includes(search);
        const matchScore = scoreFilter === 'all' || score === scoreFilter;

        row.style.display = (matchSearch && matchScore) ? '' : 'none';
    });
}

document.getElementById('search-input').addEventListener('keyup', filterTable);
document.getElementById('score-filter').addEventListener('change', filterTable);
</script>

</body>
</html>