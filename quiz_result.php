<?php
session_start();
require_once '../config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student'){
    header('Location: ../login.php');
    exit();
}

$student_id = $_SESSION['user_id'];

if(!isset($_GET['attempt_id'])){
    header('Location: quizzes.php');
    exit();
}

$attempt_id = intval($_GET['attempt_id']);

// Get the attempt and make sure it belongs to this student
$stmt = $pdo->prepare("SELECT * FROM quiz_attempts WHERE id = ? AND student_id = ?");
$stmt->execute([$attempt_id, $student_id]);
$attempt = $stmt->fetch();

if(!$attempt){
    header('Location: quizzes.php');
    exit();
}

// Get the quiz info
$stmt = $pdo->prepare("SELECT * FROM quizzes WHERE id = ?");
$stmt->execute([$attempt['quiz_id']]);
$quiz = $stmt->fetch();

// Get all questions for this quiz, along with the student's answer for each
$stmt = $pdo->prepare("
    SELECT qq.*, qa.student_answer, qa.is_correct
    FROM quiz_questions qq
    LEFT JOIN quiz_answers qa ON qa.question_id = qq.id AND qa.attempt_id = ?
    WHERE qq.quiz_id = ?
");
$stmt->execute([$attempt_id, $attempt['quiz_id']]);
$results = $stmt->fetchAll();

$percentage = round(($attempt['score'] / $attempt['total_questions']) * 100);

if($percentage >= 80) { $grade_color = '#2EAD4B'; $grade_msg = 'Excellent Work! 🌟'; }
elseif($percentage >= 50) { $grade_color = '#F47920'; $grade_msg = 'Good Effort! 👍'; }
else { $grade_color = '#dc3545'; $grade_msg = 'Keep Practicing! 💪'; }
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Quiz Result - Project Star LGS</title>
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
.sidebar-spacer { flex:1; }
.sidebar-logout { padding:20px; border-top:1px solid #2a8040; }
.sidebar-logout a { display:block; text-align:center; background-color:#F47920; color:white; padding:10px; border-radius:6px; text-decoration:none; font-size:14px; transition:background-color .3s; }
.sidebar-logout a:hover { background-color:#e06010; }

/* MAIN */
.main { margin-left:260px; flex:1; display:flex; flex-direction:column; }

.topbar { background-color:white; padding:15px 30px; display:flex; justify-content:space-between; align-items:center; box-shadow:0 2px 8px rgba(0,0,0,0.08); }
.topbar h1 { font-size:20px; color:#333333; }
.back-link { color:#F47920; text-decoration:none; font-size:14px; font-weight:bold; }
.back-link:hover { color:#2EAD4B; }

.content { padding:30px; max-width:800px; margin:0 auto; width:100%; }

/* SCORE BANNER */
.score-banner {
    background: linear-gradient(135deg, var(--grade-color), var(--grade-color));
    border-radius:16px;
    padding:40px 30px;
    text-align:center;
    color:white;
    margin-bottom:30px;
    box-shadow:0 6px 20px rgba(0,0,0,0.12);
}

.score-circle {
    width:140px;
    height:140px;
    border-radius:50%;
    background-color:rgba(255,255,255,0.2);
    display:flex;
    flex-direction:column;
    align-items:center;
    justify-content:center;
    margin:0 auto 20px;
    border:5px solid white;
}

.score-circle h2 { font-size:38px; font-weight:bold; }
.score-circle p { font-size:13px; opacity:0.9; }

.score-banner h3 { font-size:22px; margin-bottom:8px; }
.score-banner p.subtitle { font-size:14px; opacity:0.9; }

/* REVIEW */
.section-title { font-size:18px; font-weight:bold; color:#333333; margin-bottom:20px; padding-bottom:10px; border-bottom:3px solid #2EAD4B; }

.review-card {
    background-color:white;
    border-radius:12px;
    padding:22px;
    margin-bottom:15px;
    box-shadow:0 4px 12px rgba(0,0,0,0.07);
    border-left:5px solid #ddd;
}

.review-card.correct { border-left-color:#2EAD4B; }
.review-card.wrong { border-left-color:#dc3545; }

.review-header {
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:12px;
}

.review-q-num {
    font-size:12px;
    font-weight:bold;
    color:#999;
    text-transform:uppercase;
}

.result-tag {
    font-size:12px;
    font-weight:bold;
    padding:4px 12px;
    border-radius:20px;
}

.result-tag.correct { background-color:#D6F0DD; color:#1a6b30; }
.result-tag.wrong { background-color:#f8d7da; color:#721c24; }

.review-q-text {
    font-size:15px;
    font-weight:bold;
    color:#333333;
    margin-bottom:15px;
    line-height:1.5;
}

.answer-row {
    display:flex;
    align-items:center;
    gap:10px;
    padding:10px 14px;
    border-radius:8px;
    margin-bottom:8px;
    font-size:14px;
}

.answer-row.your-answer.correct { background-color:#D6F0DD; color:#1a6b30; }
.answer-row.your-answer.wrong { background-color:#f8d7da; color:#721c24; }
.answer-row.correct-answer { background-color:#FEE8D6; color:#8a4a0e; }

.answer-row strong { font-weight:bold; }

.back-to-quizzes-btn {
    display:block;
    text-align:center;
    background: linear-gradient(135deg, #2EAD4B, #239a3f);
    color:white;
    padding:14px;
    border-radius:10px;
    text-decoration:none;
    font-size:15px;
    font-weight:bold;
    margin-top:20px;
    transition:all 0.3s;
}

.back-to-quizzes-btn:hover {
    background: linear-gradient(135deg, #F47920, #e06010);
}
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
    <div class="sidebar-spacer"></div>
    <div class="sidebar-logout"><a href="../logout.php">🔓 Logout</a></div>
</div>

<div class="main">
    <div class="topbar">
        <h1>📊 Quiz Result</h1>
        <a href="quizzes.php" class="back-link">← Back to Quizzes</a>
    </div>

    <div class="content">

        <div class="score-banner" style="background: linear-gradient(135deg, <?php echo $grade_color; ?>, <?php echo $grade_color; ?>cc);">
            <div class="score-circle">
                <h2><?php echo $attempt['score']; ?>/<?php echo $attempt['total_questions']; ?></h2>
                <p><?php echo $percentage; ?>%</p>
            </div>
            <h3><?php echo $grade_msg; ?></h3>
            <p class="subtitle"><?php echo $quiz['title']; ?> • <?php echo $quiz['subject']; ?></p>
        </div>

        <p class="section-title">📖 Answer Review</p>

        <?php foreach($results as $i => $r): 
            $is_correct = $r['is_correct'] == 1;
        ?>
            <div class="review-card <?php echo $is_correct ? 'correct' : 'wrong'; ?>">
                <div class="review-header">
                    <span class="review-q-num">Question <?php echo $i + 1; ?></span>
                    <span class="result-tag <?php echo $is_correct ? 'correct' : 'wrong'; ?>">
                        <?php echo $is_correct ? '✅ Correct' : '❌ Wrong'; ?>
                    </span>
                </div>
                <p class="review-q-text"><?php echo htmlspecialchars($r['question_text']); ?></p>

                <div class="answer-row your-answer <?php echo $is_correct ? 'correct' : 'wrong'; ?>">
                    <strong>Your Answer:</strong> 
                    <?php echo $r['student_answer'] !== null && $r['student_answer'] !== '' ? htmlspecialchars($r['student_answer']) : '(No answer given)'; ?>
                </div>

                <?php if(!$is_correct): ?>
                    <div class="answer-row correct-answer">
                        <strong>Correct Answer:</strong> <?php echo htmlspecialchars($r['correct_answer']); ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>

        <a href="quizzes.php" class="back-to-quizzes-btn">🏠 Back to My Quizzes</a>

    </div>
</div>

</body>
</html>