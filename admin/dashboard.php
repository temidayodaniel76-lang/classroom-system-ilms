<?php
session_start();
require_once '../config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin'){
    header('Location: ../login.php');
    exit();
}

// Get stats
$total_teachers = $pdo->query("SELECT COUNT(*) FROM users WHERE role='teacher'")->fetchColumn();
$total_students = $pdo->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();
$total_lessons = $pdo->query("SELECT COUNT(*) FROM lessons")->fetchColumn();
$total_quizzes = $pdo->query("SELECT COUNT(*) FROM quizzes")->fetchColumn();

// Get all teachers
$teachers = $pdo->query("SELECT * FROM users WHERE role='teacher' ORDER BY created_at DESC")->fetchAll();

// Get all students
$students = $pdo->query("
    SELECT u.*, c.name as class_name
    FROM users u
    LEFT JOIN classes c ON c.id = u.class_id
    WHERE u.role='student'
    ORDER BY u.created_at DESC
")->fetchAll();

// Get invite codes
$codes = $pdo->query("
    SELECT ic.*, u.full_name as used_by_name
    FROM invite_codes ic
    LEFT JOIN users u ON u.id = ic.used_by
    ORDER BY ic.created_at DESC
")->fetchAll();

// Handle generate invite code
if(isset($_POST['generate_code'])){
    $code = strtoupper(substr(md5(uniqid(rand(), true)), 0, 8));
    $stmt = $pdo->prepare("INSERT INTO invite_codes (code, created_by) VALUES (?, ?)");
    $stmt->execute([$code, $_SESSION['user_id']]);
    header('Location: dashboard.php?code_generated=1');
    exit();
}

// Handle delete teacher
if(isset($_GET['delete_teacher'])){
    $tid = intval($_GET['delete_teacher']);
    $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'teacher'")->execute([$tid]);
    header('Location: dashboard.php?deleted=1');
    exit();
}

// Handle delete student
if(isset($_GET['delete_student'])){
    $sid = intval($_GET['delete_student']);
    $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'student'")->execute([$sid]);
    header('Location: dashboard.php?deleted=1');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard - Project Star LGS</title>
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:Arial, sans-serif; }
body { display:flex; min-height:100vh; background-color:#f0f2f5; }

/* SIDEBAR */
.sidebar { width:260px; background-color:#1a2a4a; min-height:100vh; position:fixed; top:0; left:0; display:flex; flex-direction:column; z-index:100; }
.sidebar-logo { padding:25px 20px; border-bottom:1px solid #2a3a5a; text-align:center; }
.sidebar-logo img { width:160px; }
.sidebar-user { padding:20px; border-bottom:1px solid #2a3a5a; }
.sidebar-user p { color:#94a3b8; font-size:11px; text-transform:uppercase; letter-spacing:1px; margin-bottom:5px; }
.sidebar-user h3 { color:white; font-size:15px; margin-bottom:8px; }
.sidebar-user span { background-color:#F47920; color:white; font-size:11px; padding:2px 8px; border-radius:10px; }
.sidebar-datetime { padding:20px; border-bottom:1px solid #2a3a5a; }
.sidebar-datetime p { color:#94a3b8; font-size:11px; text-transform:uppercase; letter-spacing:1px; margin-bottom:10px; }
.sidebar-datetime .date { color:white; font-size:13px; margin-bottom:8px; display:flex; align-items:center; gap:8px; }
.sidebar-datetime .time { color:#F47920; font-size:22px; font-weight:bold; letter-spacing:2px; }
.sidebar-spacer { flex:1; }
.sidebar-logout { padding:20px; border-top:1px solid #2a3a5a; }
.sidebar-logout a { display:block; text-align:center; background-color:#F47920; color:white; padding:10px; border-radius:6px; text-decoration:none; font-size:14px; transition:background-color .3s; }
.sidebar-logout a:hover { background-color:#2EAD4B; }

/* MAIN */
.main { margin-left:260px; flex:1; display:flex; flex-direction:column; }
.topbar { background-color:white; padding:15px 30px; display:flex; justify-content:space-between; align-items:center; box-shadow:0 2px 8px rgba(0,0,0,0.08); }
.topbar h1 { font-size:20px; color:#333333; }

.content { padding:30px; }

/* STATS */
.stats-grid { display:grid; grid-template-columns:repeat(4, 1fr); gap:20px; margin-bottom:30px; }
.stat-card { border-radius:14px; padding:25px 20px; text-align:center; box-shadow:0 4px 12px rgba(0,0,0,0.08); color:white; }
.stat-card.blue { background:linear-gradient(135deg, #1a2a4a, #2a3a5a); }
.stat-card.orange { background:linear-gradient(135deg, #F47920, #e06010); }
.stat-card.green { background:linear-gradient(135deg, #2EAD4B, #239a3f); }
.stat-card.dark { background:linear-gradient(135deg, #333333, #555555); }
.stat-card .emoji { font-size:32px; margin-bottom:10px; display:block; }
.stat-card h3 { font-size:36px; font-weight:bold; margin-bottom:5px; }
.stat-card p { font-size:12px; opacity:0.9; text-transform:uppercase; letter-spacing:0.5px; font-weight:bold; }

/* SECTIONS */
.section-title { font-size:17px; font-weight:bold; color:#333; margin-bottom:15px; padding-bottom:8px; border-bottom:2px solid #F47920; display:flex; justify-content:space-between; align-items:center; }

.card { background-color:white; border-radius:12px; box-shadow:0 4px 12px rgba(0,0,0,0.07); overflow:hidden; margin-bottom:25px; }

/* INVITE CODE */
.code-section { padding:20px 25px; }
.generate-btn { background:linear-gradient(135deg, #F47920, #e06010); color:white; padding:10px 22px; border:none; border-radius:8px; font-size:14px; font-weight:bold; cursor:pointer; transition:all .3s; }
.generate-btn:hover { background:linear-gradient(135deg, #2EAD4B, #239a3f); }

.codes-grid { display:grid; grid-template-columns:repeat(3, 1fr); gap:12px; margin-top:18px; }
.code-card { background-color:#f8f9fa; border-radius:10px; padding:15px; text-align:center; border:2px solid #e0e0e0; }
.code-card.unused { border-color:#2EAD4B; background-color:#F4FBF6; }
.code-card.used { border-color:#dc3545; background-color:#fff5f5; }
.code-value { font-size:20px; font-weight:bold; color:#333; letter-spacing:3px; margin-bottom:8px; font-family:monospace; }
.code-status { font-size:11px; font-weight:bold; text-transform:uppercase; }
.code-status.unused { color:#2EAD4B; }
.code-status.used { color:#dc3545; }
.code-used-by { font-size:11px; color:#999; margin-top:4px; }

/* TABLE */
table { width:100%; border-collapse:collapse; }
thead { background-color:#1a2a4a; color:white; }
thead th { padding:13px 16px; text-align:left; font-size:13px; font-weight:bold; text-transform:uppercase; letter-spacing:0.5px; }
tbody tr { border-bottom:1px solid #f0f2f5; transition:background-color .2s; }
tbody tr:hover { background-color:#fafafa; }
tbody td { padding:12px 16px; font-size:14px; color:#333; font-weight:500; }

.badge { display:inline-block; padding:4px 10px; border-radius:20px; font-size:11px; font-weight:bold; }
.badge.teacher { background-color:#FEE8D6; color:#8a4a0e; }
.badge.student { background-color:#D6F0DD; color:#1a6b30; }
.badge.admin { background-color:#1a2a4a; color:white; }

.btn-delete { background-color:#f8d7da; color:#721c24; padding:5px 12px; border-radius:6px; text-decoration:none; font-size:12px; font-weight:bold; }
.btn-delete:hover { background-color:#f1aeb5; }

.success-msg { background-color:#D6F0DD; color:#1a6b30; padding:14px 20px; border-radius:10px; margin-bottom:22px; font-size:14px; font-weight:bold; }

.no-data { text-align:center; padding:30px; color:#999; font-size:14px; }
</style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-logo"><img src="../assets/images/logo.png" alt="Project Star LGS"></div>
    <div class="sidebar-user">
        <p>Logged in as</p>
        <h3><?php echo $_SESSION['full_name']; ?></h3>
        <span>Admin</span>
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
        <h1>🔧 Admin Control Panel</h1>
        <span style="font-size:13px; color:#999;">Project Star LGS ILMS</span>
    </div>

    <div class="content">

        <?php if(isset($_GET['code_generated'])): ?>
            <div class="success-msg">✅ New invite code generated successfully!</div>
        <?php endif; ?>

        <?php if(isset($_GET['deleted'])): ?>
            <div class="success-msg">✅ Account deleted successfully.</div>
        <?php endif; ?>

        <!-- STATS -->
        <div class="stats-grid">
            <div class="stat-card blue">
                <span class="emoji">👨‍🏫</span>
                <h3><?php echo $total_teachers; ?></h3>
                <p>Teachers</p>
            </div>
            <div class="stat-card green">
                <span class="emoji">👨‍🎓</span>
                <h3><?php echo $total_students; ?></h3>
                <p>Students</p>
            </div>
            <div class="stat-card orange">
                <span class="emoji">📚</span>
                <h3><?php echo $total_lessons; ?></h3>
                <p>Lessons</p>
            </div>
            <div class="stat-card dark">
                <span class="emoji">📝</span>
                <h3><?php echo $total_quizzes; ?></h3>
                <p>Quizzes</p>
            </div>
        </div>

        <!-- INVITE CODES -->
        <div class="section-title">
            🔑 Teacher Invite Codes
            <form method="POST" style="display:inline;">
                <button type="submit" name="generate_code" class="generate-btn">➕ Generate New Code</button>
            </form>
        </div>

        <div class="card">
            <div class="code-section">
                <?php if(count($codes) > 0): ?>
                    <div class="codes-grid">
                        <?php foreach($codes as $code): ?>
                            <div class="code-card <?php echo $code['used'] ? 'used' : 'unused'; ?>">
                                <div class="code-value"><?php echo $code['code']; ?></div>
                                <div class="code-status <?php echo $code['used'] ? 'used' : 'unused'; ?>">
                                    <?php echo $code['used'] ? '✅ Used' : '🟢 Available'; ?>
                                </div>
                                <?php if($code['used'] && $code['used_by_name']): ?>
                                    <div class="code-used-by">by <?php echo $code['used_by_name']; ?></div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="no-data">No invite codes yet. Generate one above!</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- TEACHERS -->
        <p class="section-title">👨‍🏫 Registered Teachers</p>
        <div class="card">
            <?php if(count($teachers) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Full Name</th>
                            <th>Username</th>
                            <th>Registered</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($teachers as $i => $t): ?>
                            <tr>
                                <td><?php echo $i + 1; ?></td>
                                <td><strong>👨‍🏫 <?php echo $t['full_name']; ?></strong></td>
                                <td>@<?php echo $t['username']; ?></td>
                                <td><?php echo date('M d, Y', strtotime($t['created_at'])); ?></td>
                                <td>
                                    <a href="dashboard.php?delete_teacher=<?php echo $t['id']; ?>"
                                       class="btn-delete"
                                       onclick="return confirm('Delete this teacher account?')">🗑️ Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-data">No teachers registered yet.</div>
            <?php endif; ?>
        </div>

        <!-- STUDENTS -->
        <p class="section-title">👨‍🎓 Registered Students</p>
        <div class="card">
            <?php if(count($students) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Full Name</th>
                            <th>Username</th>
                            <th>Class</th>
                            <th>Registered</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($students as $i => $s): ?>
                            <tr>
                                <td><?php echo $i + 1; ?></td>
                                <td><strong>👨‍🎓 <?php echo $s['full_name']; ?></strong></td>
                                <td>@<?php echo $s['username']; ?></td>
                                <td><?php echo $s['class_name'] ?? '—'; ?></td>
                                <td><?php echo date('M d, Y', strtotime($s['created_at'])); ?></td>
                                <td>
                                    <a href="dashboard.php?delete_student=<?php echo $s['id']; ?>"
                                       class="btn-delete"
                                       onclick="return confirm('Delete this student account?')">🗑️ Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-data">No students registered yet.</div>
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