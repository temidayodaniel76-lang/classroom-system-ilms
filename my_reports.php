<?php
session_start();
require_once '../config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student'){
    header('Location: ../login.php');
    exit();
}

$student_id = $_SESSION['user_id'];

// Handle delete report
if(isset($_GET['delete'])){
    $delete_id = intval($_GET['delete']);
    $stmt = $pdo->prepare("DELETE FROM student_reports WHERE id = ? AND student_id = ?");
    $stmt->execute([$delete_id, $student_id]);
    header('Location: my_reports.php?deleted=1');
    exit();
}

// Get all reports sent to this student
$stmt = $pdo->prepare("
    SELECT sr.*, u.full_name as teacher_name
    FROM student_reports sr
    JOIN users u ON u.id = sr.teacher_id
    WHERE sr.student_id = ?
    ORDER BY sr.sent_at DESC
");
$stmt->execute([$student_id]);
$reports = $stmt->fetchAll();

// Mark all reports as read
$pdo->prepare("UPDATE student_reports SET is_read = 1 WHERE student_id = ?")->execute([$student_id]);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Reports - Project Star LGS</title>
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:Arial, sans-serif; }
body { display:flex; min-height:100vh; background-color:#f0f2f5; }

/* SIDEBAR */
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

/* MAIN */
.main { margin-left:260px; flex:1; display:flex; flex-direction:column; }

.hero { background:linear-gradient(135deg, #1a6b30, #2EAD4B); padding:40px 30px; color:white; position:relative; overflow:hidden; }
.hero::before { content:'📄'; position:absolute; right:40px; top:50%; transform:translateY(-50%); font-size:100px; opacity:0.15; }
.back-link { display:inline-flex; align-items:center; gap:6px; color:rgba(255,255,255,0.8); text-decoration:none; font-size:13px; margin-bottom:15px; transition:color .3s; }
.back-link:hover { color:white; }
.hero h1 { font-size:28px; font-weight:bold; margin-bottom:8px; }
.hero p { font-size:15px; opacity:0.85; }

.content { padding:30px; }

.success-msg { background-color:#D6F0DD; color:#1a6b30; padding:14px 20px; border-radius:10px; margin-bottom:22px; font-size:14px; font-weight:bold; }

.section-title { font-size:18px; font-weight:bold; color:#333333; margin-bottom:20px; padding-bottom:10px; border-bottom:3px solid #2EAD4B; }

.reports-grid { display:grid; grid-template-columns:repeat(2, 1fr); gap:20px; }

.report-card { background-color:white; border-radius:16px; box-shadow:0 4px 15px rgba(0,0,0,0.08); overflow:hidden; transition:all .3s; }
.report-card:hover { transform:translateY(-4px); box-shadow:0 12px 25px rgba(0,0,0,0.12); }

.report-card-top { background:linear-gradient(135deg, #333333, #555555); padding:25px 20px; display:flex; align-items:center; gap:15px; }

.report-icon { background-color:#F47920; width:55px; height:55px; border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:26px; flex-shrink:0; }

.report-title { color:white; }
.report-title h3 { font-size:15px; font-weight:bold; margin-bottom:4px; }
.report-title p { font-size:12px; opacity:0.75; }

.report-card-body { padding:20px; }

.report-meta { display:flex; flex-direction:column; gap:8px; margin-bottom:18px; }

.report-meta-item { display:flex; align-items:center; gap:8px; font-size:13px; color:#555; font-weight:500; }

.btn-row { display:flex; flex-direction:column; gap:10px; }

.download-btn { display:block; text-align:center; background:linear-gradient(135deg, #F47920, #e06010); color:white; padding:12px; border-radius:8px; text-decoration:none; font-size:14px; font-weight:bold; transition:all .3s; }
.download-btn:hover { background:linear-gradient(135deg, #2EAD4B, #239a3f); }

.delete-btn { display:block; text-align:center; background:linear-gradient(135deg, #dc3545, #b02a37); color:white; padding:12px; border-radius:8px; text-decoration:none; font-size:14px; font-weight:bold; transition:all .3s; }
.delete-btn:hover { background:linear-gradient(135deg, #b02a37, #8a1f2a); }

.no-reports { grid-column:1/-1; text-align:center; padding:60px 30px; background-color:white; border-radius:16px; box-shadow:0 4px 15px rgba(0,0,0,0.08); }
.no-reports .empty-icon { font-size:64px; margin-bottom:20px; display:block; }
.no-reports h3 { font-size:20px; color:#333333; font-weight:bold; margin-bottom:10px; }
.no-reports p { font-size:14px; color:#777; font-weight:500; }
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
    <div class="hero">
        <a href="dashboard.php" class="back-link">← Back to Dashboard</a>
        <h1>My Reports 📄</h1>
        <p>Performance reports sent to you by your teacher.</p>
    </div>

    <div class="content">

        <?php if(isset($_GET['deleted'])): ?>
            <div class="success-msg">✅ Report deleted successfully.</div>
        <?php endif; ?>

        <p class="section-title">📋 My Performance Reports (<?php echo count($reports); ?>)</p>

        <div class="reports-grid">
            <?php if(count($reports) > 0): ?>
                <?php foreach($reports as $i => $report): ?>
                    <div class="report-card">
                        <div class="report-card-top">
                            <div class="report-icon">📄</div>
                            <div class="report-title">
                                <h3>Performance Report #<?php echo $i + 1; ?></h3>
                                <p>From: <?php echo $report['teacher_name']; ?></p>
                            </div>
                        </div>
                        <div class="report-card-body">
                            <div class="report-meta">
                                <div class="report-meta-item">
                                    📅 <span>Sent on <?php echo date('l, d F Y', strtotime($report['sent_at'])); ?></span>
                                </div>
                                <div class="report-meta-item">
                                    🕐 <span>At <?php echo date('H:i', strtotime($report['sent_at'])); ?></span>
                                </div>
                                <div class="report-meta-item">
                                    <?php if($report['is_read']): ?>
                                        ✅ <span style="color:#2EAD4B;">Already viewed</span>
                                    <?php else: ?>
                                        🆕 <span style="color:#F47920;">New report</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="btn-row">
                                <a href="../uploads/reports/<?php echo $report['report_file']; ?>"
                                   class="download-btn" target="_blank">
                                    📥 Download Report PDF
                                </a>
                                <a href="my_reports.php?delete=<?php echo $report['id']; ?>"
                                   class="delete-btn"
                                   onclick="return confirm('Delete this report? This cannot be undone.')">
                                    🗑️ Delete Report
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-reports">
                    <span class="empty-icon">📭</span>
                    <h3>No Reports Yet</h3>
                    <p>Your teacher has not sent you a performance report yet. Check back soon!</p>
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