<?php
session_start();
require_once '../config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student'){
    header('Location: ../login.php');
    exit();
}

$student_id = $_SESSION['user_id'];

if(!isset($_GET['id'])){
    header('Location: quizzes.php');
    exit();
}

$quiz_id = intval($_GET['id']);

// Get quiz details
$stmt = $pdo->prepare("SELECT * FROM quizzes WHERE id = ?");
$stmt->execute([$quiz_id]);
$quiz = $stmt->fetch();

if(!$quiz){
    header('Location: quizzes.php');
    exit();
}

// Check attempt restrictions
$stmt = $pdo->prepare("SELECT * FROM quiz_attempts WHERE quiz_id = ? AND student_id = ? ORDER BY id DESC");
$stmt->execute([$quiz_id, $student_id]);
$previous_attempts = $stmt->fetchAll();

if($quiz['attempt_type'] == 'once' && count($previous_attempts) > 0){
    header('Location: quiz_result.php?attempt_id=' . $previous_attempts[0]['id']);
    exit();
}

// Get all questions for this quiz
$stmt = $pdo->prepare("SELECT * FROM quiz_questions WHERE quiz_id = ?");
$stmt->execute([$quiz_id]);
$questions = $stmt->fetchAll();

if(count($questions) == 0){
    header('Location: quizzes.php');
    exit();
}

// ===== HANDLE SUBMISSION =====
if($_SERVER['REQUEST_METHOD'] == 'POST'){

    $score = 0;
    $answers_to_save = [];

    foreach($questions as $q){
        $field_name = 'answer_' . $q['id'];
        $student_answer = isset($_POST[$field_name]) ? trim($_POST[$field_name]) : '';

        $is_correct = 0;

        if($q['question_type'] == 'short_answer'){
            if(strcasecmp($student_answer, $q['correct_answer']) == 0){
                $is_correct = 1;
            }
        } else {
            if($student_answer === $q['correct_answer']){
                $is_correct = 1;
            }
        }

        if($is_correct){
            $score++;
        }

        $answers_to_save[] = [
            'question_id'    => $q['id'],
            'student_answer' => $student_answer,
            'is_correct'     => $is_correct
        ];
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("INSERT INTO quiz_attempts (quiz_id, student_id, score, total_questions) VALUES (?, ?, ?, ?)");
        $stmt->execute([$quiz_id, $student_id, $score, count($questions)]);
        $attempt_id = $pdo->lastInsertId();

        foreach($answers_to_save as $ans){
            $stmt2 = $pdo->prepare("INSERT INTO quiz_answers (attempt_id, question_id, student_answer, is_correct) VALUES (?, ?, ?, ?)");
            $stmt2->execute([$attempt_id, $ans['question_id'], $ans['student_answer'], $ans['is_correct']]);
        }

        $pdo->commit();

        header('Location: quiz_result.php?attempt_id=' . $attempt_id);
        exit();

    } catch(Exception $e){
        $pdo->rollBack();
        $error = "Something went wrong submitting your quiz. Please try again.";
    }
}

$total_questions = count($questions);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo $quiz['title']; ?> - Project Star LGS</title>
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family: Arial, sans-serif; }
body { background-color:#f0f2f5; }

/* TOP BAR */
.quiz-topbar {
    background-color:#1a6b30;
    padding:18px 30px;
    display:flex;
    justify-content:space-between;
    align-items:center;
    position:sticky;
    top:0;
    z-index:100;
    box-shadow:0 2px 10px rgba(0,0,0,0.15);
}

.quiz-topbar .quiz-title { color:white; }
.quiz-topbar .quiz-title h1 { font-size:18px; margin-bottom:3px; }
.quiz-topbar .quiz-title p  { font-size:12px; opacity:0.8; }

.timer-box {
    background-color:#F47920;
    color:white;
    padding:10px 22px;
    border-radius:10px;
    font-size:22px;
    font-weight:bold;
    letter-spacing:2px;
    display:flex;
    align-items:center;
    gap:10px;
}

.timer-box.warning {
    background-color:#dc3545;
    animation: pulse 1s infinite;
}

@keyframes pulse {
    0%   { opacity:1; }
    50%  { opacity:0.6; }
    100% { opacity:1; }
}

.container {
    max-width:800px;
    margin:30px auto;
    padding:0 20px;
}

/* PROGRESS BAR */
.progress-info {
    background-color:white;
    border-radius:12px;
    padding:15px 20px;
    margin-bottom:20px;
    display:flex;
    justify-content:space-between;
    align-items:center;
    box-shadow:0 4px 12px rgba(0,0,0,0.07);
}

.progress-info span {
    font-size:14px;
    font-weight:bold;
    color:#333;
}

.progress-bar-container {
    background-color:#f0f2f5;
    border-radius:10px;
    height:8px;
    width:200px;
    overflow:hidden;
}

.progress-bar-fill {
    background-color:#2EAD4B;
    height:8px;
    width:0%;
    transition:width 0.3s;
}

/* QUESTION CARD */
.q-card {
    background-color:white;
    border-radius:16px;
    box-shadow:0 4px 15px rgba(0,0,0,0.08);
    padding:30px;
    margin-bottom:20px;
    display:none;
}

.q-card.active { display:block; }

.q-number {
    display:inline-block;
    background-color:#2EAD4B;
    color:white;
    font-size:13px;
    font-weight:bold;
    padding:5px 14px;
    border-radius:20px;
    margin-bottom:15px;
}

.q-text {
    font-size:17px;
    font-weight:bold;
    color:#333333;
    margin-bottom:22px;
    line-height:1.5;
}

.option-label {
    display:flex;
    align-items:center;
    gap:12px;
    padding:14px 18px;
    border:2px solid #e0e0e0;
    border-radius:10px;
    margin-bottom:12px;
    cursor:pointer;
    transition:all 0.2s;
    font-size:15px;
    color:#333;
    font-weight:500;
}

.option-label:hover {
    border-color:#2EAD4B;
    background-color:#F4FBF6;
}

.option-label input[type="radio"] {
    width:18px;
    height:18px;
    accent-color:#2EAD4B;
}

.option-label.selected {
    border-color:#2EAD4B;
    background-color:#D6F0DD;
}

.short-answer-input {
    width:100%;
    padding:14px 18px;
    border:2px solid #e0e0e0;
    border-radius:10px;
    font-size:15px;
}

.short-answer-input:focus {
    border-color:#2EAD4B;
    outline:none;
}

/* NAVIGATION BUTTONS */
.quiz-nav {
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-top:10px;
    padding-top:16px;
}

.nav-btn {
    padding:13px 32px;
    border:2px solid #1a6b30;
    border-radius:10px;
    background:white;
    color:#1a6b30;
    font-size:15px;
    font-weight:bold;
    cursor:pointer;
    transition:all 0.2s;
}

.nav-btn:hover {
    background:#1a6b30;
    color:white;
}

.nav-btn:disabled {
    opacity:0.3;
    cursor:not-allowed;
}

.nav-btn.next-btn {
    background:#1a6b30;
    color:white;
    border-color:#1a6b30;
}

.nav-btn.next-btn:hover {
    background:#145224;
}

.submit-btn {
    display:none;
    width:100%;
    padding:16px;
    background: linear-gradient(135deg, #F47920, #e06010);
    color:white;
    border:none;
    border-radius:10px;
    font-size:16px;
    font-weight:bold;
    cursor:pointer;
    transition:all 0.3s;
    margin-top:10px;
}

.submit-btn:hover {
    background: linear-gradient(135deg, #2EAD4B, #239a3f);
}

.error-box {
    background-color:#f8d7da;
    color:#721c24;
    padding:12px 15px;
    border-radius:8px;
    margin-bottom:20px;
    font-size:14px;
    font-weight:bold;
}

/* Question counter badge */
.q-counter {
    font-size:13px;
    color:#888;
    font-weight:bold;
    text-align:center;
    flex:1;
}
</style>
</head>
<body>

<div class="quiz-topbar">
    <div class="quiz-title">
        <h1><?php echo $quiz['title']; ?></h1>
        <p><?php echo $quiz['subject']; ?> &bull; <?php echo $total_questions; ?> Questions</p>
    </div>
    <div class="timer-box" id="timer-box">
        ⏱️ <span id="timer-display">--:--</span>
    </div>
</div>

<div class="container">

    <?php if(isset($error)): ?>
        <div class="error-box">⚠️ <?php echo $error; ?></div>
    <?php endif; ?>

    <div class="progress-info">
        <span id="progress-text">Question 1 of <?php echo $total_questions; ?></span>
        <div class="progress-bar-container">
            <div class="progress-bar-fill" id="progress-fill"></div>
        </div>
    </div>

    <form method="POST" id="quiz-form">

        <?php foreach($questions as $i => $q): ?>
            <div class="q-card <?php echo $i === 0 ? 'active' : ''; ?>" id="q-card-<?php echo $i; ?>">
                <span class="q-number">Question <?php echo $i + 1; ?> of <?php echo $total_questions; ?></span>
                <p class="q-text"><?php echo htmlspecialchars($q['question_text']); ?></p>

                <?php if($q['question_type'] == 'multiple_choice'): ?>
                    <?php
                        $opts = ['A' => $q['option_a'], 'B' => $q['option_b'], 'C' => $q['option_c'], 'D' => $q['option_d']];
                    ?>
                    <?php foreach($opts as $letter => $text): ?>
                        <?php if($text): ?>
                        <label class="option-label">
                            <input type="radio" name="answer_<?php echo $q['id']; ?>" value="<?php echo $letter; ?>" onclick="markAnswered(this)">
                            <span><strong><?php echo $letter; ?>.</strong> <?php echo htmlspecialchars($text); ?></span>
                        </label>
                        <?php endif; ?>
                    <?php endforeach; ?>

                <?php elseif($q['question_type'] == 'true_false'): ?>
                    <label class="option-label">
                        <input type="radio" name="answer_<?php echo $q['id']; ?>" value="True" onclick="markAnswered(this)">
                        <span>True</span>
                    </label>
                    <label class="option-label">
                        <input type="radio" name="answer_<?php echo $q['id']; ?>" value="False" onclick="markAnswered(this)">
                        <span>False</span>
                    </label>

                <?php else: ?>
                    <input type="text" class="short-answer-input" name="answer_<?php echo $q['id']; ?>"
                           placeholder="Type your answer here..." onkeyup="markAnswered(this)">
                <?php endif; ?>

                <!-- Navigation inside each card -->
                <div class="quiz-nav">
                    <button type="button" class="nav-btn" onclick="prevQuestion()" <?php echo $i === 0 ? 'style="visibility:hidden"' : ''; ?>>
                        ← Previous
                    </button>
                    <span class="q-counter"><?php echo $i + 1; ?> / <?php echo $total_questions; ?></span>
                    <?php if($i < $total_questions - 1): ?>
                        <button type="button" class="nav-btn next-btn" onclick="nextQuestion()">
                            Next →
                        </button>
                    <?php else: ?>
                        <button type="submit" class="nav-btn next-btn" id="submit-btn">
                            ✅ Submit Quiz
                        </button>
                    <?php endif; ?>
                </div>

            </div>
        <?php endforeach; ?>

    </form>
</div>

<script>
    const totalQuestions = <?php echo $total_questions; ?>;
    let timeLeft = <?php echo $quiz['time_limit'] * 60; ?>;
    const answeredQuestions = new Set();
    let currentQuestion = 0;

    // Show a specific question
    function showQuestion(index) {
        document.querySelectorAll('.q-card').forEach(function(card, i) {
            card.classList.toggle('active', i === index);
        });
        currentQuestion = index;
        updateProgress();
    }

    function nextQuestion() {
        if(currentQuestion < totalQuestions - 1) {
            showQuestion(currentQuestion + 1);
        }
    }

    function prevQuestion() {
        if(currentQuestion > 0) {
            showQuestion(currentQuestion - 1);
        }
    }

    // Timer
    function updateTimerDisplay() {
        const mins = Math.floor(timeLeft / 60);
        const secs = timeLeft % 60;
        document.getElementById('timer-display').textContent =
            String(mins).padStart(2, '0') + ':' + String(secs).padStart(2, '0');
        if(timeLeft <= 60) {
            document.getElementById('timer-box').classList.add('warning');
        }
    }

    function countdown() {
        if(timeLeft <= 0) {
            alert("Time's up! Your quiz is being submitted automatically.");
            document.getElementById('quiz-form').submit();
            return;
        }
        timeLeft--;
        updateTimerDisplay();
    }

    updateTimerDisplay();
    const timerInterval = setInterval(countdown, 1000);

    // Mark answered and highlight selection
    function markAnswered(el) {
        const name = el.name;
        answeredQuestions.add(name);
        if(el.type === 'radio') {
            document.querySelectorAll('input[name="' + name + '"]').forEach(function(radio) {
                radio.closest('.option-label').classList.remove('selected');
            });
            el.closest('.option-label').classList.add('selected');
        }
        updateProgress();
    }

    function updateProgress() {
        const answered = answeredQuestions.size;
        document.getElementById('progress-text').textContent =
            'Question ' + (currentQuestion + 1) + ' of ' + totalQuestions;
        const percent = ((currentQuestion + 1) / totalQuestions) * 100;
        document.getElementById('progress-fill').style.width = percent + '%';
    }

    // Warn before leaving
    let formSubmitted = false;
    document.getElementById('quiz-form').addEventListener('submit', function() {
        formSubmitted = true;
        clearInterval(timerInterval);
    });

    window.addEventListener('beforeunload', function(e) {
        if(!formSubmitted) {
            e.preventDefault();
            e.returnValue = '';
        }
    });

    // Initialise
    showQuestion(0);
</script>

</body>
</html>