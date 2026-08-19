<?php
session_start();
require_once '../config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'teacher'){
    header('Location: ../login.php');
    exit();
}

$success = '';
$error   = '';

// Fetch classes for dropdown
$classes_stmt = $pdo->query("SELECT id, class_name FROM classes ORDER BY class_name");
$classes = $classes_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch skill categories for dropdown
$cats_stmt = $pdo->query("SELECT id, name FROM skill_categories ORDER BY name");
$categories = $cats_stmt->fetchAll(PDO::FETCH_ASSOC);

// ── HANDLE FORM SUBMISSION ──────────────────────────────────────────
if($_SERVER['REQUEST_METHOD'] == 'POST'){

    $title        = trim($_POST['title']);
    $subject      = trim($_POST['subject']);
    $time_limit   = intval($_POST['time_limit']);
    $attempt_type = $_POST['attempt_type'];
    $class_id     = !empty($_POST['class_id'])    ? intval($_POST['class_id'])    : null;
    $category_id  = !empty($_POST['category_id']) ? intval($_POST['category_id']) : null;
    $created_by   = $_SESSION['user_id'];

    // Validate required fields
    if(empty($title) || empty($subject)){
        $error = "Please fill in the Quiz Title and Subject.";
    } elseif(!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK){
        $error = "Please upload a valid CSV file.";
    } else {

        $file     = $_FILES['csv_file']['tmp_name'];
        $filename = $_FILES['csv_file']['name'];
        $ext      = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        if($ext !== 'csv'){
            $error = "Only CSV files are allowed.";
        } else {

            // Read the CSV file
            $handle = fopen($file, 'r');
            $header = fgetcsv($handle); // skip header row

            $questions = [];
            $row_num   = 1;
            $valid      = true;

            while(($row = fgetcsv($handle)) !== false){
                $row_num++;

                if(count($row) < 7){
                    $error = "Row $row_num has missing columns. Please check your CSV file.";
                    $valid = false;
                    break;
                }

                $q_text   = trim($row[0]);
                $q_type   = trim(strtolower($row[1]));
                $opt_a    = trim($row[2]);
                $opt_b    = trim($row[3]);
                $opt_c    = trim($row[4]);
                $opt_d    = trim($row[5]);
                $correct  = strtoupper(trim($row[6]));

                // Validate question type
                $allowed_types = ['multiple_choice', 'true_false', 'short_answer'];
                if(!in_array($q_type, $allowed_types)){
                    $error = "Row $row_num has an invalid question type: '$q_type'. Use: multiple_choice, true_false, or short_answer.";
                    $valid = false;
                    break;
                }

                // Validate correct answer
                if(!in_array($correct, ['A','B','C','D'])){
                    $error = "Row $row_num has an invalid correct answer: '$correct'. Use A, B, C, or D.";
                    $valid = false;
                    break;
                }

                if(empty($q_text)){
                    $error = "Row $row_num has an empty question. Please check your CSV file.";
                    $valid = false;
                    break;
                }

                $questions[] = [
                    'question_text'  => $q_text,
                    'question_type'  => $q_type,
                    'option_a'       => $opt_a,
                    'option_b'       => $opt_b,
                    'option_c'       => $opt_c,
                    'option_d'       => $opt_d,
                    'correct_answer' => $correct
                ];
            }

            fclose($handle);

            if($valid && count($questions) === 0){
                $error = "The CSV file has no questions. Please add at least one question.";
                $valid = false;
            }

            // Insert into database
            if($valid){
                try {
                    $pdo->beginTransaction();

                    // Insert quiz
                    $stmt = $pdo->prepare(
                        "INSERT INTO quizzes (title, subject, time_limit, attempt_type, category_id, class_id, created_by)
                         VALUES (?, ?, ?, ?, ?, ?, ?)"
                    );
                    $stmt->execute([$title, $subject, $time_limit, $attempt_type, $category_id, $class_id, $created_by]);
                    $quiz_id = $pdo->lastInsertId();

                    // Insert questions
                    $q_stmt = $pdo->prepare(
                        "INSERT INTO quiz_questions (quiz_id, question_text, question_type, option_a, option_b, option_c, option_d, correct_answer)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
                    );

                    foreach($questions as $q){
                        $q_stmt->execute([
                            $quiz_id,
                            $q['question_text'],
                            $q['question_type'],
                            $q['option_a'],
                            $q['option_b'],
                            $q['option_c'],
                            $q['option_d'],
                            $q['correct_answer']
                        ]);
                    }

                    $pdo->commit();
                    $count   = count($questions);
                    $success = "Quiz imported successfully! <strong>$count questions</strong> added to <strong>$title</strong>.";

                } catch(Exception $e){
                    $pdo->rollBack();
                    $error = "Database error: " . $e->getMessage();
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Import Quiz — ILMS</title>
    <link rel="stylesheet" href="../assets/style.css">
    <style>
        .import-container {
            max-width: 700px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .import-card {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.08);
            padding: 36px 40px;
        }

        .import-card h2 {
            font-size: 22px;
            color: #333;
            margin-bottom: 6px;
        }

        .import-card p.subtitle {
            color: #888;
            font-size: 14px;
            margin-bottom: 28px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            font-size: 14px;
            color: #444;
            margin-bottom: 7px;
        }

        .form-group input[type="text"],
        .form-group input[type="number"],
        .form-group select {
            width: 100%;
            padding: 11px 14px;
            border: 1.5px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            color: #333;
            transition: border-color 0.2s;
            box-sizing: border-box;
        }

        .form-group input:focus,
        .form-group select:focus {
            border-color: #e8701a;
            outline: none;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

        .upload-area {
            border: 2px dashed #ddd;
            border-radius: 10px;
            padding: 28px;
            text-align: center;
            cursor: pointer;
            transition: border-color 0.2s, background 0.2s;
        }

        .upload-area:hover {
            border-color: #e8701a;
            background: #fff8f3;
        }

        .upload-area input[type="file"] {
            display: none;
        }

        .upload-area .upload-icon {
            font-size: 36px;
            margin-bottom: 10px;
        }

        .upload-area p {
            color: #888;
            font-size: 14px;
            margin: 0;
        }

        .upload-area .file-name {
            margin-top: 10px;
            font-weight: 600;
            color: #e8701a;
            font-size: 14px;
        }

        .btn-import {
            width: 100%;
            padding: 14px;
            background: #e8701a;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.2s;
            margin-top: 8px;
        }

        .btn-import:hover {
            background: #cf5e0e;
        }

        .alert {
            padding: 14px 18px;
            border-radius: 8px;
            font-size: 14px;
            margin-bottom: 22px;
        }

        .alert-success {
            background: #e8f8ef;
            color: #2e7d52;
            border: 1px solid #a3d9b8;
        }

        .alert-error {
            background: #fdf0f0;
            color: #c0392b;
            border: 1px solid #f5c6c6;
        }

        .template-box {
            background: #f8f9fa;
            border: 1px solid #eee;
            border-radius: 8px;
            padding: 16px 20px;
            margin-bottom: 24px;
        }

        .template-box p {
            font-size: 13px;
            color: #666;
            margin: 0 0 8px 0;
        }

        .template-box code {
            font-size: 12px;
            background: #fff;
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 2px 6px;
            color: #e8701a;
        }

        .template-box ul {
            margin: 8px 0 0 0;
            padding-left: 18px;
        }

        .template-box ul li {
            font-size: 12px;
            color: #777;
            margin-bottom: 3px;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #e8701a;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
        }

        .back-link:hover { text-decoration: underline; }
    </style>
</head>
<body>

<?php include '../includes/teacher_nav.php'; ?>

<div class="import-container">

    <a href="dashboard.php" class="back-link">← Back to Dashboard</a>

    <div class="import-card">

        <h2>📥 Import Quiz from CSV</h2>
        <p class="subtitle">Fill in the quiz details below and upload your CSV file to import questions automatically.</p>

        <?php if($success): ?>
            <div class="alert alert-success"><?= $success ?> <a href="manage_quizzes.php">View all quizzes →</a></div>
        <?php endif; ?>

        <?php if($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <!-- CSV Format Guide -->
        <div class="template-box">
            <p><strong>CSV Format:</strong> Your file must have these 7 columns in order:</p>
            <p><code>question_text</code>, <code>question_type</code>, <code>option_a</code>, <code>option_b</code>, <code>option_c</code>, <code>option_d</code>, <code>correct_answer</code></p>
            <ul>
                <li>question_type must be: <strong>multiple_choice</strong>, <strong>true_false</strong>, or <strong>short_answer</strong></li>
                <li>correct_answer must be: <strong>A</strong>, <strong>B</strong>, <strong>C</strong>, or <strong>D</strong></li>
                <li>For short_answer, put the answer in option_a and leave B, C, D empty</li>
                <li>The first row (header) will be skipped automatically</li>
            </ul>
        </div>

        <form method="POST" enctype="multipart/form-data">

            <!-- Quiz Title -->
            <div class="form-group">
                <label>Quiz Title</label>
                <input type="text" name="title" placeholder="e.g. Angles Test — JSS1" value="<?= htmlspecialchars($_POST['title'] ?? '') ?>" required>
            </div>

            <!-- Subject -->
            <div class="form-group">
                <label>Subject</label>
                <input type="text" name="subject" placeholder="e.g. Mathematics" value="<?= htmlspecialchars($_POST['subject'] ?? '') ?>" required>
            </div>

            <!-- Time Limit + Attempts -->
            <div class="form-row">
                <div class="form-group">
                    <label>Time Limit (minutes)</label>
                    <input type="number" name="time_limit" value="<?= htmlspecialchars($_POST['time_limit'] ?? '30') ?>" min="1" max="180" required>
                </div>
                <div class="form-group">
                    <label>Attempts Allowed</label>
                    <select name="attempt_type">
                        <option value="once_only"  <?= (($_POST['attempt_type'] ?? '') == 'once_only')  ? 'selected' : '' ?>>Once Only</option>
                        <option value="unlimited"  <?= (($_POST['attempt_type'] ?? '') == 'unlimited')  ? 'selected' : '' ?>>Unlimited</option>
                        <option value="twice"      <?= (($_POST['attempt_type'] ?? '') == 'twice')      ? 'selected' : '' ?>>Twice</option>
                    </select>
                </div>
            </div>

            <!-- Skill Category + Class -->
            <div class="form-row">
                <div class="form-group">
                    <label>Skill Category</label>
                    <select name="category_id">
                        <option value="">-- No Category --</option>
                        <?php foreach($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= (($_POST['category_id'] ?? '') == $cat['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Assign to Class</label>
                    <select name="class_id">
                        <option value="">-- Select a Class --</option>
                        <?php foreach($classes as $cls): ?>
                            <option value="<?= $cls['id'] ?>" <?= (($_POST['class_id'] ?? '') == $cls['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cls['class_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- File Upload -->
            <div class="form-group">
                <label>Upload CSV File</label>
                <div class="upload-area" onclick="document.getElementById('csv_file').click()">
                    <div class="upload-icon">📄</div>
                    <p>Click to select your CSV file</p>
                    <p style="font-size:12px; margin-top:4px;">Only .csv files accepted</p>
                    <div class="file-name" id="file-name-display"></div>
                    <input type="file" id="csv_file" name="csv_file" accept=".csv" onchange="showFileName(this)">
                </div>
            </div>

            <button type="submit" class="btn-import">📥 Import Quiz</button>

        </form>
    </div>
</div>

<script>
function showFileName(input) {
    const display = document.getElementById('file-name-display');
    if(input.files && input.files[0]) {
        display.textContent = '✅ ' + input.files[0].name;
    }
}
</script>

</body>
</html>
