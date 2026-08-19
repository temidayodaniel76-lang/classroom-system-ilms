<?php
session_start();
require_once '../config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'teacher'){
    header('Location: ../login.php');
    exit();
}

$success = '';
$error = '';

if($_SERVER['REQUEST_METHOD'] == 'POST'){

    $title        = trim($_POST['title']);
    $subject      = trim($_POST['subject']);
    $time_limit   = intval($_POST['time_limit']);
    $attempt_type = $_POST['attempt_type'];

    if(empty($title) || empty($subject) || empty($_POST['questions'])){
        $error = "Please complete all quiz details and add at least one question.";
    } else {
        try {
            $pdo->beginTransaction();

            $category_id = !empty($_POST['category_id']) ? intval($_POST['category_id']) : null;
            $class_id    = !empty($_POST['class_id'])    ? intval($_POST['class_id'])    : null;

            $stmt = $pdo->prepare("INSERT INTO quizzes (title, subject, time_limit, attempt_type, category_id, class_id, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$title, $subject, $time_limit, $attempt_type, $category_id, $class_id, $_SESSION['user_id']]);
            $quiz_id = $pdo->lastInsertId();

            foreach($_POST['questions'] as $q){
                $qtype    = $q['type'];
                $qtext    = trim($q['text']);
                $option_a = $q['option_a'] ?? null;
                $option_b = $q['option_b'] ?? null;
                $option_c = $q['option_c'] ?? null;
                $option_d = $q['option_d'] ?? null;
                $correct  = trim($q['correct_answer'] ?? '');

                $stmt2 = $pdo->prepare("INSERT INTO quiz_questions (quiz_id, question_text, question_type, option_a, option_b, option_c, option_d, correct_answer) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt2->execute([$quiz_id, $qtext, $qtype, $option_a, $option_b, $option_c, $option_d, $correct]);
            }

            $pdo->commit();
            $success = "Quiz created successfully with " . count($_POST['questions']) . " question(s)!";
        } catch(Exception $e){
            $pdo->rollBack();
            $error = "Something went wrong. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Create Quiz - Project Star LGS</title>
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family: Arial, sans-serif; }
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
.content { padding:30px; max-width:900px; margin:0 auto; width:100%; }

/* STEPS */
.steps { display:flex; align-items:center; justify-content:center; margin-bottom:35px; }
.step { display:flex; flex-direction:column; align-items:center; gap:8px; }
.step-circle { width:45px; height:45px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:18px; font-weight:bold; background-color:#ddd; color:#999; border:3px solid #ddd; transition:all .3s; }
.step.active .step-circle { background-color:#F47920; color:white; border-color:#F47920; }
.step.completed .step-circle { background-color:#2EAD4B; color:white; border-color:#2EAD4B; }
.step-label { font-size:12px; color:#999; font-weight:bold; }
.step.active .step-label { color:#F47920; }
.step.completed .step-label { color:#2EAD4B; }
.step-line { width:80px; height:3px; background-color:#ddd; margin-bottom:20px; }
.step-line.completed { background-color:#2EAD4B; }

/* CARDS */
.step-card { background-color:white; border-radius:16px; box-shadow:0 6px 20px rgba(0,0,0,0.08); overflow:hidden; display:none; margin-bottom:25px; }
.step-card.active { display:block; }
.step-card-header { background:linear-gradient(135deg, #F47920, #e06010); padding:25px 30px; color:white; }
.step-card-header.green { background:linear-gradient(135deg, #2EAD4B, #239a3f); }
.step-card-header h2 { font-size:20px; margin-bottom:5px; }
.step-card-header p { font-size:13px; opacity:0.85; }
.step-card-body { padding:30px; }

label { display:block; margin-bottom:8px; color:#333333; font-size:15px; font-weight:bold; }
.field-hint { font-size:12px; color:#999; margin-bottom:8px; display:block; }
.form-group { margin-bottom:22px; }
input[type="text"], input[type="number"], select, textarea {
    width:100%; padding:12px 15px; border:2px solid #e0e0e0; border-radius:8px; font-size:15px; color:#333;
}
input:focus, select:focus, textarea:focus { border-color:#F47920; outline:none; }
.row-2 { display:grid; grid-template-columns:1fr 1fr; gap:20px; }

/* QUESTION CARDS */
.question-card { border:2px solid #eee; border-radius:12px; padding:20px; margin-bottom:20px; position:relative; }
.question-card .q-num { display:inline-block; background-color:#F47920; color:white; font-weight:bold; font-size:13px; padding:4px 12px; border-radius:20px; margin-bottom:15px; }
.remove-q { position:absolute; top:15px; right:15px; background-color:#f8d7da; color:#721c24; border:none; border-radius:6px; padding:6px 12px; font-size:12px; font-weight:bold; cursor:pointer; }
.remove-q:hover { background-color:#f1aeb5; }
.type-select { margin-bottom:18px; }
.option-row { display:flex; align-items:center; gap:10px; margin-bottom:10px; }
.option-row input[type="text"] { flex:1; }
.option-row input[type="radio"] { width:18px; height:18px; }
.tf-row { display:flex; gap:20px; margin-top:10px; }
.tf-row label { display:flex; align-items:center; gap:8px; font-weight:normal; font-size:14px; }

.add-question-btn {
    display:block; width:100%; padding:15px; border:3px dashed #2EAD4B; border-radius:12px;
    background-color:#F4FBF6; color:#2EAD4B; font-weight:bold; font-size:15px; cursor:pointer; transition:all .3s;
}
.add-question-btn:hover { background-color:#D6F0DD; }

/* ── CSV IMPORT BOX ─────────────────────────────── */
.csv-import-box {
    border:2px solid #e0e0e0;
    border-radius:12px;
    margin-bottom:25px;
    overflow:hidden;
}
.csv-import-header {
    background:linear-gradient(135deg, #333333, #555555);
    color:white;
    padding:15px 20px;
    font-size:15px;
    font-weight:bold;
    cursor:pointer;
    display:flex;
    justify-content:space-between;
    align-items:center;
    user-select:none;
}
.csv-import-header:hover { background:linear-gradient(135deg, #F47920, #e06010); }
.csv-import-body { padding:22px; background:#fafafa; }
.csv-hint { font-size:13px; color:#666; margin-bottom:15px; }
.csv-btn-row { display:flex; gap:12px; margin-bottom:15px; flex-wrap:wrap; }
.btn-template {
    background:linear-gradient(135deg, #333333, #555555);
    color:white; padding:10px 18px; border:none; border-radius:8px;
    font-size:13px; font-weight:bold; cursor:pointer; transition:all .3s;
}
.btn-template:hover { background:linear-gradient(135deg, #F47920, #e06010); }
.btn-import-csv {
    background:linear-gradient(135deg, #2EAD4B, #239a3f);
    color:white; padding:10px 18px; border:none; border-radius:8px;
    font-size:13px; font-weight:bold; cursor:pointer; transition:all .3s;
}
.btn-import-csv:hover { background:linear-gradient(135deg, #F47920, #e06010); }
.csv-format-box {
    background:#f0f2f5; border-radius:8px; padding:14px 18px;
    font-size:12px; color:#555; line-height:1.8; margin-bottom:12px;
}
.csv-format-box strong { color:#333; }
.csv-format-box code {
    background:#e0e0e0; padding:2px 6px; border-radius:4px;
    font-family:monospace; font-size:11px; color:#333;
}
.csv-success { background:#D6F0DD; color:#1a6b30; padding:12px 15px; border-radius:8px; font-size:13px; font-weight:bold; margin-top:10px; border-left:4px solid #2EAD4B; }
.csv-error   { background:#f8d7da; color:#721c24; padding:12px 15px; border-radius:8px; font-size:13px; font-weight:bold; margin-top:10px; border-left:4px solid #dc3545; }
/* ─────────────────────────────────────────────── */

/* REVIEW */
.review-item { border-left:4px solid #2EAD4B; padding:12px 18px; margin-bottom:12px; background-color:#f8f9fa; border-radius:8px; }
.review-item .rq-num { font-size:12px; color:#2EAD4B; font-weight:bold; text-transform:uppercase; }
.review-item .rq-text { font-size:14px; color:#333; font-weight:bold; margin:5px 0; }
.review-item .rq-answer { font-size:13px; color:#777; }

/* BUTTONS */
.btn-row { display:flex; justify-content:space-between; align-items:center; margin-top:25px; }
.btn { padding:12px 30px; border-radius:8px; font-size:15px; font-weight:bold; cursor:pointer; border:none; transition:all .3s; }
.btn-next { background-color:#F47920; color:white; margin-left:auto; }
.btn-next:hover { background-color:#e06010; }
.btn-back { background-color:#f0f2f5; color:#333; }
.btn-back:hover { background-color:#e0e0e0; }
.btn-submit { background-color:#2EAD4B; color:white; }
.btn-submit:hover { background-color:#239a3f; }

.success-box { background:linear-gradient(135deg, #2EAD4B, #239a3f); border-radius:16px; padding:50px 30px; text-align:center; color:white; }
.success-box .success-icon { font-size:64px; margin-bottom:20px; display:block; }
.success-box h2 { font-size:24px; margin-bottom:10px; }
.success-box p { font-size:14px; opacity:0.85; margin-bottom:25px; }
.success-box .btn-white { background-color:white; color:#2EAD4B; padding:12px 25px; border-radius:8px; text-decoration:none; font-weight:bold; font-size:14px; display:inline-block; margin:5px; }
.error-box { background-color:#f8d7da; color:#721c24; padding:12px 15px; border-radius:8px; margin-bottom:20px; font-size:14px; font-weight:bold; }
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
        <h1>📝 Create New Quiz</h1>
        <a href="dashboard.php" class="back-link">← Back to Dashboard</a>
    </div>

    <div class="content">

        <?php if($success): ?>
        <div class="success-box">
            <span class="success-icon">🎉</span>
            <h2>Quiz Created Successfully!</h2>
            <p><?php echo $success; ?></p>
            <a href="create_quiz.php" class="btn-white">➕ Create Another Quiz</a>
        </div>
        <?php else: ?>

        <div class="steps">
            <div class="step active" id="step-indicator-1">
                <div class="step-circle">1</div>
                <div class="step-label">Quiz Details</div>
            </div>
            <div class="step-line" id="line-1"></div>
            <div class="step" id="step-indicator-2">
                <div class="step-circle">2</div>
                <div class="step-label">Add Questions</div>
            </div>
            <div class="step-line" id="line-2"></div>
            <div class="step" id="step-indicator-3">
                <div class="step-circle">3</div>
                <div class="step-label">Review & Submit</div>
            </div>
        </div>

        <?php if($error): ?>
            <div class="error-box">⚠️ <?php echo $error; ?></div>
        <?php endif; ?>

        <form method="POST" id="quiz-form">

            <!-- STEP 1 -->
            <div class="step-card active" id="step-1">
                <div class="step-card-header">
                    <h2>🗂️ Step 1 — Quiz Details</h2>
                    <p>Set up the basic information for this quiz</p>
                </div>
                <div class="step-card-body">
                    <div class="form-group">
                        <label>Quiz Title</label>
                        <input type="text" name="title" placeholder="e.g. Algebra Basics Test" required>
                    </div>
                    <div class="form-group">
                        <label>Subject</label>
                        <input type="text" name="subject" placeholder="e.g. Mathematics" required>
                    </div>
                    <div class="row-2">
                        <div class="form-group">
                            <label>Time Limit (minutes)</label>
                            <input type="number" name="time_limit" value="10" min="1" required>
                        </div>
                        <div class="form-group">
                            <label>Attempts Allowed</label>
                            <select name="attempt_type">
                                <option value="once">Once Only</option>
                                <option value="unlimited">Unlimited</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Skill Category</label>
                        <span class="field-hint">Tag this quiz with a skill category for performance tracking</span>
                        <select name="category_id">
                            <option value="">-- No Category --</option>
                            <?php
                            $cats = $pdo->prepare("SELECT * FROM skill_categories WHERE created_by = ? ORDER BY name");
                            $cats->execute([$_SESSION['user_id']]);
                            foreach($cats->fetchAll() as $cat){
                                echo "<option value='{$cat['id']}'>" . htmlspecialchars($cat['name']) . "</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Assign to Class</label>
                        <span class="field-hint">Which class is this quiz for?</span>
                        <select name="class_id" required>
                            <option value="">-- Select a Class --</option>
                            <?php
                            $cls = $pdo->query("SELECT * FROM classes ORDER BY name");
                            foreach($cls->fetchAll() as $cl){
                                echo "<option value='{$cl['id']}'>{$cl['name']}</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="btn-row">
                        <button type="button" class="btn btn-next" onclick="goToStep(2)">Next Step →</button>
                    </div>
                </div>
            </div>

            <!-- STEP 2 -->
            <div class="step-card" id="step-2">
                <div class="step-card-header green">
                    <h2>❓ Step 2 — Add Questions</h2>
                    <p>Add questions manually below, or import them all at once from a CSV file</p>
                </div>
                <div class="step-card-body">

                    <!-- ── CSV IMPORT SECTION ── -->
                    <div class="csv-import-box">
                        <div class="csv-import-header" onclick="toggleCsvImport()">
                            📥 Import Questions from CSV (faster for many questions)
                            <span id="csv-toggle-icon">▼</span>
                        </div>
                        <div class="csv-import-body" id="csv-import-body" style="display:none;">
                            <p class="csv-hint">Download the template, fill it in Excel or Google Sheets, save as CSV, then upload it here. Questions will be added automatically.</p>

                            <div class="csv-format-box">
                                <strong>CSV columns (in order):</strong><br>
                                <code>question_text</code> , <code>question_type</code> , <code>option_a</code> , <code>option_b</code> , <code>option_c</code> , <code>option_d</code> , <code>correct_answer</code><br><br>
                                <strong>question_type values:</strong> <code>multiple_choice</code> &nbsp;|&nbsp; <code>true_false</code> &nbsp;|&nbsp; <code>short_answer</code><br>
                                <strong>correct_answer:</strong> <code>A</code> <code>B</code> <code>C</code> or <code>D</code> for multiple choice &nbsp;|&nbsp; <code>True</code> or <code>False</code> &nbsp;|&nbsp; actual text for short answer
                            </div>

                            <div class="csv-btn-row">
                                <button type="button" onclick="downloadTemplate()" class="btn-template">📄 Download Template</button>
                                <input type="file" id="csv-file-input" accept=".csv" style="display:none;" onchange="importCSV(this)">
                                <button type="button" onclick="document.getElementById('csv-file-input').click()" class="btn-import-csv">📥 Upload CSV File</button>
                            </div>

                            <div id="csv-status"></div>
                        </div>
                    </div>
                    <!-- ── END CSV IMPORT ── -->

                    <div id="questions-container"></div>

                    <button type="button" class="add-question-btn" onclick="addQuestion()">➕ Add Question Manually</button>

                    <div class="btn-row">
                        <button type="button" class="btn btn-back" onclick="goToStep(1)">← Back</button>
                        <button type="button" class="btn btn-next" onclick="goToStep(3)">Next Step →</button>
                    </div>
                </div>
            </div>

            <!-- STEP 3 -->
            <div class="step-card" id="step-3">
                <div class="step-card-header">
                    <h2>👀 Step 3 — Review & Submit</h2>
                    <p>Check your questions before creating the quiz</p>
                </div>
                <div class="step-card-body">
                    <div id="review-container"></div>
                    <div class="btn-row">
                        <button type="button" class="btn btn-back" onclick="goToStep(2)">← Back</button>
                        <button type="submit" class="btn btn-submit">🚀 Create Quiz</button>
                    </div>
                </div>
            </div>

        </form>
        <?php endif; ?>

    </div>
</div>

<script>
// ── DATETIME ──────────────────────────────────────────────────────────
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

// ── QUESTION BUILDER ──────────────────────────────────────────────────
let questionCount = 0;

function addQuestion() {
    questionCount++;
    const idx = questionCount;
    const div = document.createElement('div');
    div.className = 'question-card';
    div.id = 'question-' + idx;
    div.innerHTML = `
        <span class="q-num">Question ${idx}</span>
        <button type="button" class="remove-q" onclick="removeQuestion(${idx})">✕ Remove</button>
        <div class="form-group type-select">
            <label>Question Type</label>
            <select onchange="toggleType(${idx}, this.value)" name="questions[${idx}][type]">
                <option value="multiple_choice">Multiple Choice</option>
                <option value="true_false">True / False</option>
                <option value="short_answer">Short Answer</option>
            </select>
        </div>
        <div class="form-group">
            <label>Question Text</label>
            <input type="text" name="questions[${idx}][text]" placeholder="Type your question here" required>
        </div>
        <div id="mc-fields-${idx}">
            <div class="option-row">
                <input type="radio" name="questions[${idx}][correct_answer]" value="A">
                <input type="text" name="questions[${idx}][option_a]" placeholder="Option A">
            </div>
            <div class="option-row">
                <input type="radio" name="questions[${idx}][correct_answer]" value="B">
                <input type="text" name="questions[${idx}][option_b]" placeholder="Option B">
            </div>
            <div class="option-row">
                <input type="radio" name="questions[${idx}][correct_answer]" value="C">
                <input type="text" name="questions[${idx}][option_c]" placeholder="Option C">
            </div>
            <div class="option-row">
                <input type="radio" name="questions[${idx}][correct_answer]" value="D">
                <input type="text" name="questions[${idx}][option_d]" placeholder="Option D">
            </div>
            <span class="field-hint">Select the radio button next to the correct option</span>
        </div>
        <div id="tf-fields-${idx}" style="display:none;">
            <div class="tf-row">
                <label><input type="radio" name="questions[${idx}][correct_answer]" value="True"> True</label>
                <label><input type="radio" name="questions[${idx}][correct_answer]" value="False"> False</label>
            </div>
        </div>
        <div id="sa-fields-${idx}" style="display:none;">
            <div class="form-group">
                <label>Correct Answer</label>
                <span class="field-hint">Student's answer must match this exactly (not case-sensitive)</span>
                <input type="text" name="questions[${idx}][correct_answer_sa]" placeholder="e.g. Photosynthesis">
            </div>
        </div>
    `;
    document.getElementById('questions-container').appendChild(div);
    return idx; // return index so CSV import can reference it
}

function addQuestionFromData(data) {
    const idx = addQuestion();
    const card = document.getElementById('question-' + idx);

    // Set type
    const typeSelect = card.querySelector('select');
    typeSelect.value = data.type;
    toggleType(idx, data.type);

    // Set question text
    card.querySelector(`input[name="questions[${idx}][text]"]`).value = data.text;

    if(data.type === 'multiple_choice'){
        card.querySelector(`input[name="questions[${idx}][option_a]"]`).value = data.option_a || '';
        card.querySelector(`input[name="questions[${idx}][option_b]"]`).value = data.option_b || '';
        card.querySelector(`input[name="questions[${idx}][option_c]"]`).value = data.option_c || '';
        card.querySelector(`input[name="questions[${idx}][option_d]"]`).value = data.option_d || '';
        const radio = card.querySelector(`input[type="radio"][value="${data.correct_answer.toUpperCase()}"]`);
        if(radio) radio.checked = true;

    } else if(data.type === 'true_false'){
        const val = data.correct_answer.charAt(0).toUpperCase() + data.correct_answer.slice(1).toLowerCase();
        const radio = card.querySelector(`input[type="radio"][value="${val}"]`);
        if(radio) radio.checked = true;

    } else if(data.type === 'short_answer'){
        const saInput = card.querySelector(`input[name="questions[${idx}][correct_answer_sa]"]`);
        if(saInput) saInput.value = data.correct_answer || '';
    }
}

function toggleType(idx, type) {
    document.getElementById('mc-fields-' + idx).style.display = (type === 'multiple_choice') ? 'block' : 'none';
    document.getElementById('tf-fields-' + idx).style.display = (type === 'true_false')      ? 'block' : 'none';
    document.getElementById('sa-fields-' + idx).style.display = (type === 'short_answer')    ? 'block' : 'none';
}

function removeQuestion(idx) {
    const el = document.getElementById('question-' + idx);
    if(el) el.remove();
}

// ── CSV IMPORT ────────────────────────────────────────────────────────
function toggleCsvImport() {
    const body = document.getElementById('csv-import-body');
    const icon = document.getElementById('csv-toggle-icon');
    if(body.style.display === 'none'){
        body.style.display = 'block';
        icon.textContent = '▲';
    } else {
        body.style.display = 'none';
        icon.textContent = '▼';
    }
}

function downloadTemplate() {
    const csv = [
        'question_text,question_type,option_a,option_b,option_c,option_d,correct_answer',
        'What is 2 + 2?,multiple_choice,2,4,6,8,B',
        'The sun rises in the east,true_false,True,False,,,A',
        'Name the capital of Nigeria,short_answer,,,,,Abuja'
    ].join('\n');

    const blob = new Blob([csv], { type:'text/csv' });
    const url  = URL.createObjectURL(blob);
    const a    = document.createElement('a');
    a.href     = url;
    a.download = 'quiz_template.csv';
    a.click();
    URL.revokeObjectURL(url);
}

function parseCSVLine(line) {
    const result = [];
    let current = '';
    let inQuotes = false;
    for(let i = 0; i < line.length; i++){
        const ch = line[i];
        if(ch === '"'){ inQuotes = !inQuotes; }
        else if(ch === ',' && !inQuotes){ result.push(current); current = ''; }
        else { current += ch; }
    }
    result.push(current);
    return result;
}

function importCSV(input) {
    const file = input.files[0];
    if(!file) return;

    const reader = new FileReader();
    reader.onload = function(e){
        const lines = e.target.result.split('\n').map(l => l.trim()).filter(l => l);
        let imported = 0, errors = 0;
        const validTypes = ['multiple_choice', 'true_false', 'short_answer'];

        // Skip header row (row 0)
        for(let i = 1; i < lines.length; i++){
            const cols = parseCSVLine(lines[i]);
            if(cols.length < 7){ errors++; continue; }

            const data = {
                text:           cols[0].trim(),
                type:           cols[1].trim().toLowerCase(),
                option_a:       cols[2].trim(),
                option_b:       cols[3].trim(),
                option_c:       cols[4].trim(),
                option_d:       cols[5].trim(),
                correct_answer: cols[6].trim()
            };

            if(!data.text || !validTypes.includes(data.type)){ errors++; continue; }

            addQuestionFromData(data);
            imported++;
        }

        const status = document.getElementById('csv-status');
        if(imported > 0){
            status.innerHTML = `<div class="csv-success">✅ ${imported} question(s) imported!${errors > 0 ? ` (${errors} row(s) skipped — check format)` : ''}</div>`;
        } else {
            status.innerHTML = `<div class="csv-error">⚠️ No valid questions found. Download the template and check the format.</div>`;
        }
        input.value = ''; // reset file input
    };
    reader.readAsText(file);
}

// ── VALIDATION ────────────────────────────────────────────────────────
function validateQuestions() {
    const cards = document.querySelectorAll('.question-card');
    for(let i = 0; i < cards.length; i++){
        const card = cards[i];
        const type = card.querySelector('select').value;
        if(type === 'short_answer'){
            const saInput = card.querySelector('input[name*="[correct_answer_sa]"]');
            if(!saInput || !saInput.value.trim()){
                alert(`Question ${i+1}: Please type the correct answer.`);
                return false;
            }
        } else {
            const checked = card.querySelector('input[type="radio"]:checked');
            if(!checked){
                alert(`Question ${i+1}: Please click the radio button next to the correct answer.`);
                return false;
            }
        }
    }
    return true;
}

// ── STEP NAVIGATION ───────────────────────────────────────────────────
function goToStep(step) {
    if(step === 2){
        const title   = document.querySelector('input[name="title"]').value;
        const subject = document.querySelector('input[name="subject"]').value;
        if(!title || !subject){
            alert('Please fill in the Quiz Title and Subject before continuing.');
            return;
        }
    }
    if(step === 3){
        const container = document.getElementById('questions-container');
        if(container.children.length === 0){
            alert('Please add at least one question before continuing.');
            return;
        }
        if(!validateQuestions()) return;
        buildReview();
    }

    document.querySelectorAll('.step-card').forEach(c => c.classList.remove('active'));
    document.querySelectorAll('.step').forEach(s => s.classList.remove('active'));
    document.getElementById('step-' + step).classList.add('active');
    document.getElementById('step-indicator-' + step).classList.add('active');
    for(let i = 1; i < step; i++){
        document.getElementById('step-indicator-' + i).classList.add('completed');
        if(document.getElementById('line-' + i)) document.getElementById('line-' + i).classList.add('completed');
    }
    window.scrollTo(0, 0);
}

function buildReview() {
    const reviewBox = document.getElementById('review-container');
    reviewBox.innerHTML = '';
    const cards = document.querySelectorAll('.question-card');
    cards.forEach((card, i) => {
        const text      = card.querySelector('input[name*="[text]"]').value || '(No question text)';
        const typeSelect = card.querySelector('select');
        const typeLabel = typeSelect.options[typeSelect.selectedIndex].text;
        let answerDisplay = '';
        const checkedRadio = card.querySelector('input[type="radio"]:checked');
        const saInput      = card.querySelector('input[name*="[correct_answer_sa]"]');
        if(typeSelect.value === 'short_answer' && saInput){
            answerDisplay = saInput.value || '(not set)';
        } else if(checkedRadio){
            answerDisplay = checkedRadio.value;
        } else {
            answerDisplay = '(not set)';
        }
        const item = document.createElement('div');
        item.className = 'review-item';
        item.innerHTML = `
            <div class="rq-num">Question ${i+1} — ${typeLabel}</div>
            <div class="rq-text">${text}</div>
            <div class="rq-answer">✅ Correct Answer: ${answerDisplay}</div>
        `;
        reviewBox.appendChild(item);
    });
}

// ── ENTER KEY ─────────────────────────────────────────────────────────
document.getElementById('quiz-form').addEventListener('keydown', function(e){
    if(e.key !== 'Enter' || e.target.tagName === 'TEXTAREA') return;
    e.preventDefault();
    const activeStep = document.querySelector('.step-card.active');
    if(!activeStep) return;
    const focusable = Array.from(activeStep.querySelectorAll('input, select, textarea'))
        .filter(el => el.offsetParent !== null && !el.disabled && el.type !== 'radio');
    const idx = focusable.indexOf(e.target);
    if(idx > -1 && idx < focusable.length - 1) focusable[idx + 1].focus();
});

// ── SHORT ANSWER FIX ON SUBMIT ────────────────────────────────────────
document.getElementById('quiz-form').addEventListener('submit', function(){
    document.querySelectorAll('.question-card').forEach(card => {
        if(card.querySelector('select').value === 'short_answer'){
            const saInput = card.querySelector('input[name*="[correct_answer_sa]"]');
            if(saInput) saInput.name = saInput.name.replace('[correct_answer_sa]', '[correct_answer]');
        }
    });
});

// Start with one question by default
addQuestion();
</script>

</body>
</html>