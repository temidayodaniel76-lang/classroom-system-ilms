<?php
session_start();
require_once '../config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student'){
    header('Location: ../login.php');
    exit();
}

$student_id = $_SESSION['user_id'];

// Get all quizzes along with this student's attempt info (if any)
$stmt = $pdo->prepare("
    SELECT q.*, 
           COUNT(qa.id) as attempt_count,
           MAX(qa.id) as last_attempt_id
    FROM quizzes q
    LEFT JOIN quiz_attempts qa ON qa.quiz_id = q.id AND qa.student_id = ?
    WHERE q.class_id = ?
    GROUP BY q.id
    ORDER BY q.created_at DESC
");
$stmt->execute([$student_id, $_SESSION['class_id']]);$quizzes = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Quizzes - Project Star LGS</title>
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family: Arial, sans-serif; }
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

.hero { background: linear-gradient(135deg, #1a6b30, #2EAD4B); padding:40px 30px; color:white; position:relative; overflow:hidden; }
.hero::before { content:'📝'; position:absolute; right:40px; top:50%; transform:translateY(-50%); font-size:100px; opacity:0.15; }
.hero h1 { font-size:28px; font-weight:bold; margin-bottom:8px; }
.hero p { font-size:15px; opacity:0.85; margin-bottom:20px; }
.back-link { display:inline-flex; align-items:center; gap:6px; color:rgba(255,255,255,0.8); text-decoration:none; font-size:13px; margin-bottom:15px; transition:color .3s; }
.back-link:hover { color:white; }

.content { padding:30px; }

.section-title { font-size:18px; font-weight:bold; color:#333333; margin-bottom:20px; padding-bottom:10px; border-bottom:3px solid #2EAD4B; display:flex; align-items:center; gap:8px; }

.quizzes-grid { display:grid; grid-template-columns:repeat(3, 1fr); gap:25px; }

.quiz-card { background-color:white; border-radius:16px; box-shadow:0 4px 15px rgba(0,0,0,0.08); overflow:hidden; transition:all .3s; }
.quiz-card:hover { transform:translateY(-5px); box-shadow:0 12px 25px rgba(0,0,0,0.12); }

.quiz-card-top { background: linear-gradient(135deg, #F47920, #e06010); padding:25px 20px; position:relative; overflow:hidden; }
.quiz-card-top::after { content:'📝'; position:absolute; right:15px; bottom:-5px; font-size:50px; opacity:0.2; }
.quiz-card-top .subject-badge { display:inline-block; background-color:#333333; color:white; padding:4px 12px; border-radius:20px; font-size:12px; font-weight:bold; margin-bottom:10px; }
.quiz-card-top h3 { color:white; font-size:17px; font-weight:bold; line-height:1.4; }

.quiz-card-body { padding:20px; }

.quiz-meta { display:flex; flex-wrap:wrap; gap:10px; margin-bottom:18px; }
.quiz-meta span { font-size:12px; color:#555; font-weight:bold; background-color:#f0f2f5; padding:5px 10px; border-radius:20px; }

.status-badge { display:inline-block; padding:5px 12px; border-radius:20px; font-size:12px; font-weight:bold; margin-bottom:15px; }
.status-badge.completed { background-color:#D6F0DD; color:#1a6b30; }
.status-badge.available { background-color:#FEE8D6; color:#F47920; }

.action-btn { display:block; text-align:center; padding:12px; border-radius:8px; text-decoration:none; font-size:14px; font-weight:bold; transition:all .3s; }
.action-btn.take { background: linear-gradient(135deg, #2EAD4B, #239a3f); color:white; }
.action-btn.take:hover { transform:scale(1.02); }
.action-btn.review { background-color:#f0f2f5; color:#333333; }
.action-btn.review:hover { background-color:#e0e0e0; }

.no-quizzes { grid-column:1 / -1; text-align:center; padding:60px 30px; background-color:white; border-radius:16px; box-shadow:0 4px 15px rgba(0,0,0,0.08); }
.no-quizzes .empty-icon { font-size:64px; margin-bottom:20px; display:block; }
.no-quizzes h3 { font-size:20px; color:#333333; font-weight:bold; margin-bottom:10px; }
.no-quizzes p { font-size:14px; color:#777; font-weight:500; }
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
        <h1>My Quizzes 📝</h1>
        <p>Test your knowledge! Select a quiz below to get started.</p>
    </div>

    <div class="content">
        <p class="section-title">📋 Available Quizzes</p>

        <div class="quizzes-grid">
            <?php if(count($quizzes) > 0): ?>
                <?php foreach($quizzes as $quiz): 
                    $attempted = $quiz['attempt_count'] > 0;
                    $locked_review = ($quiz['attempt_type'] == 'once' && $attempted);
                ?>
                    <div class="quiz-card">
                        <div class="quiz-card-top">
                            <span class="subject-badge"><?php echo $quiz['subject']; ?></span>
                            <h3><?php echo $quiz['title']; ?></h3>
                        </div>
                        <div class="quiz-card-body">
                            <div class="quiz-meta">
                                <span>⏱️ <?php echo $quiz['time_limit']; ?> min</span>
                                <span>🔁 <?php echo $quiz['attempt_type'] == 'once' ? 'Once Only' : 'Unlimited'; ?></span>
                            </div>

                            <?php if($locked_review): ?>
                                <span class="status-badge completed">✅ Completed</span>
                                <a href="quiz_result.php?attempt_id=<?php echo $quiz['last_attempt_id']; ?>" class="action-btn review">
                                    📖 Review Answers
                                </a>
                            <?php else: ?>
                                <span class="status-badge available">
                                    <?php echo $attempted ? '🔁 Attempted ' . $quiz['attempt_count'] . ' time(s)' : '🆕 Not Attempted'; ?>
                                </span>
                                <a href="take_quiz.php?id=<?php echo $quiz['id']; ?>" class="action-btn take">
                                    🚀 Take Quiz
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-quizzes">
                    <span class="empty-icon">📭</span>
                    <h3>No Quizzes Available Yet</h3>
                    <p>Your teacher has not created any quizzes yet. Check back soon!</p>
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