<?php
session_start();
require_once '../config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'teacher'){
    header('Location: ../login.php');
    exit();
}

$teacher_id = $_SESSION['user_id'];
$success = '';
$error = '';

// ── DUPLICATE QUIZ ───────────────────────────────────────────────────
if(isset($_GET['duplicate'])){
    $quiz_id = intval($_GET['duplicate']);

    // Fetch original quiz
    $orig = $pdo->prepare("SELECT * FROM quizzes WHERE id = ? AND created_by = ?");
    $orig->execute([$quiz_id, $teacher_id]);
    $original = $orig->fetch();

    if($original){
        // Insert duplicate quiz
        $dup = $pdo->prepare("
            INSERT INTO quizzes (title, subject, time_limit, attempt_type, category_id, class_id, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $dup->execute([
            $original['title'] . ' (Copy)',
            $original['subject'],
            $original['time_limit'],
            $original['attempt_type'],
            $original['category_id'],
            $original['class_id'],
            $teacher_id
        ]);
        $new_quiz_id = $pdo->lastInsertId();

        // Fetch original questions
        $q_stmt = $pdo->prepare("SELECT * FROM quiz_questions WHERE quiz_id = ?");
        $q_stmt->execute([$quiz_id]);
        $questions = $q_stmt->fetchAll();

        // Insert duplicate questions
        foreach($questions as $q){
            $qdup = $pdo->prepare("
                INSERT INTO quiz_questions (quiz_id, question_text, question_type, option_a, option_b, option_c, option_d, correct_answer)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $qdup->execute([
                $new_quiz_id,
                $q['question_text'],
                $q['question_type'],
                $q['option_a'],
                $q['option_b'],
                $q['option_c'],
                $q['option_d'],
                $q['correct_answer']
            ]);
        }

        $success = "Quiz duplicated successfully! \"" . $original['title'] . " (Copy)\" is ready.";
    } else {
        $error = "Quiz not found or you don't have permission to duplicate it.";
    }
}

// ── DELETE QUIZ ──────────────────────────────────────────────────────
if(isset($_GET['delete'])){
    $quiz_id = intval($_GET['delete']);

    // Confirm ownership
    $check = $pdo->prepare("SELECT id FROM quizzes WHERE id = ? AND created_by = ?");
    $check->execute([$quiz_id, $teacher_id]);

    if($check->fetch()){
        // Delete answers first
        $pdo->prepare("
            DELETE qa FROM quiz_answers qa
            INNER JOIN quiz_attempts qat ON qa.attempt_id = qat.id
            WHERE qat.quiz_id = ?
        ")->execute([$quiz_id]);

        // Delete attempts
        $pdo->prepare("DELETE FROM quiz_attempts WHERE quiz_id = ?")->execute([$quiz_id]);

        // Delete questions
        $pdo->prepare("DELETE FROM quiz_questions WHERE quiz_id = ?")->execute([$quiz_id]);

        // Delete quiz
        $pdo->prepare("DELETE FROM quizzes WHERE id = ? AND created_by = ?")->execute([$quiz_id, $teacher_id]);

        $success = "Quiz deleted successfully.";
    } else {
        $error = "Quiz not found or you don't have permission to delete it.";
    }
}

// ── FETCH ALL QUIZZES BY THIS TEACHER ────────────────────────────────
$stmt = $pdo->prepare("
    SELECT q.*,
           c.name AS class_name,
           sc.name AS category_name,
           (SELECT COUNT(*) FROM quiz_questions WHERE quiz_id = q.id) AS question_count,
           (SELECT COUNT(DISTINCT student_id) FROM quiz_attempts WHERE quiz_id = q.id) AS attempt_count
    FROM quizzes q
    LEFT JOIN classes c ON q.class_id = c.id
    LEFT JOIN skill_categories sc ON q.category_id = sc.id
    WHERE q.created_by = ?
    ORDER BY q.id DESC
");
$stmt->execute([$teacher_id]);
$quizzes = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Quizzes - Project Star LGS</title>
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

/* ALERTS */
.success-msg { background-color:#D6F0DD; color:#1a6b30; padding:14px 18px; border-radius:10px; margin-bottom:20px; font-size:14px; font-weight:bold; border-left:4px solid #2EAD4B; }
.error-msg { background-color:#f8d7da; color:#721c24; padding:14px 18px; border-radius:10px; margin-bottom:20px; font-size:14px; font-weight:bold; border-left:4px solid #dc3545; }

/* STATS ROW */
.stats-row { display:grid; grid-template-columns:repeat(3,1fr); gap:20px; margin-bottom:30px; }
.stat-box { background:white; border-radius:12px; padding:20px; text-align:center; box-shadow:0 4px 12px rgba(0,0,0,0.07); }
.stat-box .num { font-size:32px; font-weight:bold; color:#F47920; }
.stat-box .lbl { font-size:12px; color:#999; text-transform:uppercase; letter-spacing:0.5px; margin-top:4px; }

/* TOP BAR ACTIONS */
.action-bar { display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; }
.action-bar h2 { font-size:16px; font-weight:bold; color:#333; padding-bottom:6px; border-bottom:2px solid #F47920; }
.create-btn { background:linear-gradient(135deg,#2EAD4B,#239a3f); color:white; padding:10px 22px; border-radius:8px; text-decoration:none; font-size:14px; font-weight:bold; transition:all .3s; }
.create-btn:hover { background:linear-gradient(135deg,#F47920,#e06010); }

/* QUIZ CARDS */
.quiz-grid { display:flex; flex-direction:column; gap:15px; }

.quiz-card { background:white; border-radius:14px; box-shadow:0 4px 12px rgba(0,0,0,0.07); overflow:hidden; display:flex; align-items:stretch; transition:transform .2s; }
.quiz-card:hover { transform:translateY(-2px); box-shadow:0 8px 20px rgba(0,0,0,0.11); }

.quiz-card-accent { width:6px; background:linear-gradient(180deg,#F47920,#e06010); flex-shrink:0; }

.quiz-card-body { padding:20px 25px; flex:1; display:flex; justify-content:space-between; align-items:center; gap:20px; }

.quiz-info h3 { font-size:16px; font-weight:bold; color:#333333; margin-bottom:8px; }

.quiz-meta { display:flex; flex-wrap:wrap; gap:8px; }

.badge { padding:4px 10px; border-radius:20px; font-size:11px; font-weight:bold; }
.badge-orange { background-color:#FEE8D6; color:#F47920; }
.badge-green { background-color:#D6F0DD; color:#1a6b30; }
.badge-grey { background-color:#f0f2f5; color:#555; }
.badge-blue { background-color:#e8f0fe; color:#1a73e8; }

.quiz-stats { display:flex; gap:20px; text-align:center; flex-shrink:0; }
.quiz-stat { }
.quiz-stat .qnum { font-size:22px; font-weight:bold; color:#333; }
.quiz-stat .qlbl { font-size:11px; color:#999; text-transform:uppercase; }

.quiz-actions { display:flex; gap:8px; flex-shrink:0; }

.btn-duplicate { background:linear-gradient(135deg,#F47920,#e06010); color:white; padding:9px 18px; border-radius:8px; text-decoration:none; font-size:13px; font-weight:bold; transition:all .3s; white-space:nowrap; }
.btn-duplicate:hover { background:linear-gradient(135deg,#2EAD4B,#239a3f); }

.btn-delete { background-color:#f8d7da; color:#721c24; padding:9px 18px; border-radius:8px; text-decoration:none; font-size:13px; font-weight:bold; transition:all .3s; white-space:nowrap; }
.btn-delete:hover { background-color:#f5c6cb; }

/* EMPTY STATE */
.empty-state { text-align:center; padding:60px 30px; background:white; border-radius:14px; box-shadow:0 4px 12px rgba(0,0,0,0.07); }
.empty-state .icon { font-size:60px; display:block; margin-bottom:15px; }
.empty-state h3 { font-size:18px; color:#333; margin-bottom:8px; }
.empty-state p { font-size:14px; color:#999; margin-bottom:20px; }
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
        <h1>✏️ Manage Quizzes</h1>
        <a href="dashboard.php" class="back-link">← Back to Dashboard</a>
    </div>

    <div class="content">

        <?php if($success): ?>
            <div class="success-msg">✅ <?php echo $success; ?></div>
        <?php endif; ?>
        <?php if($error): ?>
            <div class="error-msg">⚠️ <?php echo $error; ?></div>
        <?php endif; ?>

        <!-- STATS -->
        <div class="stats-row">
            <div class="stat-box">
                <div class="num"><?php echo count($quizzes); ?></div>
                <div class="lbl">Total Quizzes</div>
            </div>
            <div class="stat-box">
                <div class="num"><?php echo array_sum(array_column($quizzes, 'question_count')); ?></div>
                <div class="lbl">Total Questions</div>
            </div>
            <div class="stat-box">
                <div class="num"><?php echo array_sum(array_column($quizzes, 'attempt_count')); ?></div>
                <div class="lbl">Students Attempted</div>
            </div>
        </div>

        <!-- ACTION BAR -->
        <div class="action-bar">
            <h2>📋 All Your Quizzes (<?php echo count($quizzes); ?>)</h2>
            <a href="create_quiz.php" class="create-btn">➕ Create New Quiz</a>
        </div>

        <!-- QUIZ LIST -->
        <?php if(count($quizzes) > 0): ?>
            <div class="quiz-grid">
                <?php foreach($quizzes as $quiz): ?>
                <div class="quiz-card">
                    <div class="quiz-card-accent"></div>
                    <div class="quiz-card-body">

                        <div class="quiz-info">
                            <h3>✏️ <?php echo htmlspecialchars($quiz['title']); ?></h3>
                            <div class="quiz-meta">
                                <span class="badge badge-orange">📚 <?php echo htmlspecialchars($quiz['subject']); ?></span>
                                <?php if($quiz['class_name']): ?>
                                    <span class="badge badge-green">🏫 <?php echo htmlspecialchars($quiz['class_name']); ?></span>
                                <?php endif; ?>
                                <?php if($quiz['category_name']): ?>
                                    <span class="badge badge-blue">🎯 <?php echo htmlspecialchars($quiz['category_name']); ?></span>
                                <?php endif; ?>
                                <span class="badge badge-grey">
                                    <?php echo $quiz['attempt_type'] == 'once' ? '🔒 Once Only' : '🔁 Unlimited'; ?>
                                </span>
                                <span class="badge badge-grey">⏱️ <?php echo $quiz['time_limit']; ?> min</span>
                            </div>
                        </div>

                        <div class="quiz-stats">
                            <div class="quiz-stat">
                                <div class="qnum"><?php echo $quiz['question_count']; ?></div>
                                <div class="qlbl">Questions</div>
                            </div>
                            <div class="quiz-stat">
                                <div class="qnum"><?php echo $quiz['attempt_count']; ?></div>
                                <div class="qlbl">Students</div>
                            </div>
                        </div>

                        <div class="quiz-actions">
                            <a href="manage_quizzes.php?duplicate=<?php echo $quiz['id']; ?>"
                               class="btn-duplicate"
                               onclick="return confirm('Duplicate \"<?php echo htmlspecialchars($quiz['title']); ?>\"?')">
                               📋 Duplicate
                            </a>
                            <a href="manage_quizzes.php?delete=<?php echo $quiz['id']; ?>"
                               class="btn-delete"
                               onclick="return confirm('Delete this quiz and ALL its student attempts? This cannot be undone.')">
                               🗑️ Delete
                            </a>
                        </div>

                    </div>
                </div>
                <?php endforeach; ?>
            </div>

        <?php else: ?>
            <div class="empty-state">
                <span class="icon">✏️</span>
                <h3>No Quizzes Yet</h3>
                <p>You haven't created any quizzes. Start by creating your first one!</p>
                <a href="create_quiz.php" class="create-btn">➕ Create Your First Quiz</a>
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
</script>

</body>
</html>