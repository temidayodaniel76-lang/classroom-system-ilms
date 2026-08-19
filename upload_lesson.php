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
    $title   = $_POST['title'];
    $subject = $_POST['subject'];
    $content = $_POST['content'];
    $file_path = '';

    if(isset($_FILES['lesson_file']) && $_FILES['lesson_file']['error'] == 0){
        $allowed = ['pdf', 'mp4', 'avi', 'mov', 'png', 'jpg', 'jpeg', 'pptx', 'ppt'];
        $filename = $_FILES['lesson_file']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        if(in_array($ext, $allowed)){
            $new_filename = time() . '_' . $filename;
            $upload_path = '../uploads/lessons/' . $new_filename;

            if(move_uploaded_file($_FILES['lesson_file']['tmp_name'], $upload_path)){
                $file_path = $new_filename;
            }
        } else {
            $error = "File type not allowed!";
        }
    }

    if(empty($error)){
        $stmt = $pdo->prepare("INSERT INTO lessons (title, subject, content, file_path, uploaded_by) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$title, $subject, $content, $file_path, $_SESSION['user_id']]);
        $success = "Lesson uploaded successfully!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Lesson - Project Star LGS</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            display: flex;
            min-height: 100vh;
            background-color: #f0f2f5;
        }

        /* SIDEBAR */
        .sidebar {
            width: 260px;
            background-color: #333333;
            min-height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            display: flex;
            flex-direction: column;
            z-index: 100;
        }

        .sidebar-logo {
            padding: 25px 20px;
            border-bottom: 1px solid #444;
            text-align: center;
        }

        .sidebar-logo img {
            width: 160px;
        }

        .sidebar-user {
            padding: 20px;
            border-bottom: 1px solid #444;
        }

        .sidebar-user p {
            color: #aaa;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 5px;
        }

        .sidebar-user h3 {
            color: white;
            font-size: 15px;
            margin-bottom: 8px;
        }

        .sidebar-user span {
            background-color: #F47920;
            color: white;
            font-size: 11px;
            padding: 2px 8px;
            border-radius: 10px;
        }

        .sidebar-datetime {
            padding: 20px;
            border-bottom: 1px solid #444;
        }

        .sidebar-datetime p {
            color: #aaa;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 10px;
        }

        .sidebar-datetime .date {
            color: white;
            font-size: 13px;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .sidebar-datetime .time {
            color: #F47920;
            font-size: 22px;
            font-weight: bold;
            letter-spacing: 2px;
        }

        .sidebar-spacer { flex: 1; }

        .sidebar-logout {
            padding: 20px;
            border-top: 1px solid #444;
        }

        .sidebar-logout a {
            display: block;
            text-align: center;
            background-color: #F47920;
            color: white;
            padding: 10px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 14px;
            transition: background-color 0.3s;
        }

        .sidebar-logout a:hover {
            background-color: #2EAD4B;
        }

        /* MAIN CONTENT */
        .main {
            margin-left: 260px;
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .topbar {
            background-color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        .topbar h1 {
            font-size: 20px;
            color: #333333;
        }

        .back-link {
            color: #F47920;
            text-decoration: none;
            font-size: 14px;
            font-weight: bold;
        }

        .back-link:hover { color: #2EAD4B; }

        .content {
            padding: 30px;
            max-width: 800px;
            margin: 0 auto;
            width: 100%;
        }

        /* PROGRESS STEPS */
        .steps {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 35px;
            gap: 0;
        }

        .step {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            position: relative;
        }

        .step-circle {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            font-weight: bold;
            background-color: #ddd;
            color: #999;
            transition: all 0.3s;
            border: 3px solid #ddd;
        }

        .step.active .step-circle {
            background-color: #F47920;
            color: white;
            border-color: #F47920;
        }

        .step.completed .step-circle {
            background-color: #2EAD4B;
            color: white;
            border-color: #2EAD4B;
        }

        .step-label {
            font-size: 12px;
            color: #999;
            font-weight: bold;
            text-align: center;
        }

        .step.active .step-label { color: #F47920; }
        .step.completed .step-label { color: #2EAD4B; }

        .step-line {
            width: 80px;
            height: 3px;
            background-color: #ddd;
            margin-bottom: 20px;
        }

        .step-line.completed { background-color: #2EAD4B; }

        /* STEP CARDS */
        .step-card {
            background-color: white;
            border-radius: 16px;
            box-shadow: 0 6px 20px rgba(0,0,0,0.08);
            overflow: hidden;
            display: none;
        }

        .step-card.active { display: block; }

        .step-card-header {
            background: linear-gradient(135deg, #F47920, #e06010);
            padding: 25px 30px;
            color: white;
        }

        .step-card-header.green {
            background: linear-gradient(135deg, #2EAD4B, #239a3f);
        }

        .step-card-header h2 {
            font-size: 20px;
            margin-bottom: 5px;
        }

        .step-card-header p {
            font-size: 13px;
            opacity: 0.85;
        }

        .step-card-body {
            padding: 30px;
        }

        .form-group {
            margin-bottom: 25px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            color: #333333;
            font-size: 15px;
            font-weight: bold;
        }

        .field-hint {
            font-size: 12px;
            color: #999;
            margin-bottom: 8px;
            display: block;
        }

        input[type="text"],
        select,
        textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 15px;
            transition: border 0.3s;
            color: #333;
        }

        input[type="text"]:focus,
        select:focus,
        textarea:focus {
            border-color: #F47920;
            outline: none;
        }

        textarea {
            height: 250px;
            resize: vertical;
            line-height: 1.6;
        }

        /* FILE UPLOAD AREA */
        .file-upload-area {
            border: 3px dashed #F47920;
            border-radius: 12px;
            padding: 40px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            background-color: #FFF8F4;
            position: relative;
        }

        .file-upload-area:hover {
            background-color: #FEE8D6;
        }

        .file-upload-area .upload-icon {
            font-size: 48px;
            margin-bottom: 15px;
            display: block;
        }

        .file-upload-area h3 {
            color: #333333;
            font-size: 16px;
            margin-bottom: 8px;
        }

        .file-upload-area p {
            color: #999;
            font-size: 13px;
            margin-bottom: 15px;
        }

        .file-upload-area input[type="file"] {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
        }

        .file-types {
            display: flex;
            gap: 10px;
            justify-content: center;
            flex-wrap: wrap;
            margin-top: 15px;
        }

        .file-type-badge {
            background-color: #333333;
            color: white;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
        }

        .file-type-badge.orange { background-color: #F47920; }
        .file-type-badge.green  { background-color: #2EAD4B; }

        .selected-file {
            margin-top: 15px;
            padding: 10px 15px;
            background-color: #D6F0DD;
            border-radius: 8px;
            color: #2EAD4B;
            font-size: 13px;
            font-weight: bold;
            display: none;
        }

        /* BUTTONS */
        .btn-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 25px;
        }

        .btn {
            padding: 12px 30px;
            border-radius: 8px;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
            border: none;
            transition: all 0.3s;
        }

        .btn-next {
            background-color: #F47920;
            color: white;
            margin-left: auto;
        }

        .btn-next:hover { background-color: #e06010; }

        .btn-back {
            background-color: #f0f2f5;
            color: #333;
        }

        .btn-back:hover { background-color: #e0e0e0; }

        .btn-submit {
            background-color: #2EAD4B;
            color: white;
        }

        .btn-submit:hover { background-color: #239a3f; }

        .skip-link {
            color: #999;
            font-size: 13px;
            cursor: pointer;
            text-decoration: underline;
        }

        /* SUCCESS */
        .success-box {
            background: linear-gradient(135deg, #2EAD4B, #239a3f);
            border-radius: 16px;
            padding: 50px 30px;
            text-align: center;
            color: white;
            display: none;
        }

        .success-box .success-icon {
            font-size: 64px;
            margin-bottom: 20px;
            display: block;
        }

        .success-box h2 {
            font-size: 24px;
            margin-bottom: 10px;
        }

        .success-box p {
            font-size: 14px;
            opacity: 0.85;
            margin-bottom: 25px;
        }

        .success-box .btn-white {
            background-color: white;
            color: #2EAD4B;
            padding: 12px 25px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
            font-size: 14px;
            display: inline-block;
            margin: 5px;
        }

        .error-box {
            background-color: #f8d7da;
            color: #721c24;
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            font-weight: bold;
        }
    </style>
</head>
<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <div class="sidebar-logo">
        <img src="../assets/images/logo.png" alt="Project Star LGS">
    </div>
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
    <div class="sidebar-logout">
        <a href="../logout.php">🔓 Logout</a>
    </div>
</div>

<!-- MAIN -->
<div class="main">
    <div class="topbar">
        <h1>📚 Upload New Lesson</h1>
        <a href="dashboard.php" class="back-link">← Back to Dashboard</a>
    </div>

    <div class="content">

        <?php if($success): ?>
        <div class="success-box" style="display:block;">
            <span class="success-icon">🎉</span>
            <h2>Lesson Uploaded Successfully!</h2>
            <p>Your lesson is now available for students to access.</p>
            <a href="upload_lesson.php" class="btn-white">➕ Upload Another Lesson</a>
            <a href="dashboard.php" class="btn-white">🏠 Back to Dashboard</a>
        </div>
        <?php else: ?>

        <!-- PROGRESS STEPS -->
        <div class="steps">
            <div class="step active" id="step-indicator-1">
                <div class="step-circle">1</div>
                <div class="step-label">Lesson Details</div>
            </div>
            <div class="step-line" id="line-1"></div>
            <div class="step" id="step-indicator-2">
                <div class="step-circle">2</div>
                <div class="step-label">Lesson Content</div>
            </div>
            <div class="step-line" id="line-2"></div>
            <div class="step" id="step-indicator-3">
                <div class="step-circle">3</div>
                <div class="step-label">Attach File</div>
            </div>
        </div>

        <?php if($error): ?>
            <div class="error-box">⚠️ <?php echo $error; ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" id="upload-form">

            <!-- STEP 1 -->
            <div class="step-card active" id="step-1">
                <div class="step-card-header">
                    <h2>📝 Step 1 — Lesson Details</h2>
                    <p>Enter the basic information about this lesson</p>
                </div>
                <div class="step-card-body">
                    <div class="form-group">
                        <label>Lesson Title</label>
                        <span class="field-hint">Give your lesson a clear and descriptive title</span>
                        <input type="text" name="title" placeholder="e.g. Introduction to Algebra" required>
                    </div>
                    <div class="form-group">
                        <label>Subject</label>
                        <span class="field-hint">What subject does this lesson belong to?</span>
                        <input type="text" name="subject" placeholder="e.g. Mathematics" required>
                    </div>
                    <div class="btn-row">
                        <button type="button" class="btn btn-next" onclick="goToStep(2)">Next Step →</button>
                    </div>
                </div>
            </div>

            <!-- STEP 2 -->
            <div class="step-card" id="step-2">
                <div class="step-card-header green">
                    <h2>📖 Step 2 — Lesson Content</h2>
                    <p>Type or paste the full lesson notes for your students</p>
                </div>
                <div class="step-card-body">
                    <div class="form-group">
                        <label>Lesson Notes</label>
                        <span class="field-hint">Write as much detail as needed — students will read this directly</span>
                        <textarea name="content" placeholder="Type your lesson content here..." required></textarea>
                    </div>
                    <div class="btn-row">
                        <button type="button" class="btn btn-back" onclick="goToStep(1)">← Back</button>
                        <button type="button" class="btn btn-next" onclick="goToStep(3)">Next Step →</button>
                    </div>
                </div>
            </div>

            <!-- STEP 3 -->
            <div class="step-card" id="step-3">
                <div class="step-card-header">
                    <h2>📎 Step 3 — Attach a File</h2>
                    <p>Optionally attach a PDF, PowerPoint, or video to this lesson</p>
                </div>
                <div class="step-card-body">
                    <div class="form-group">
                        <label>Upload File <span style="color:#999; font-weight:normal;">(Optional)</span></label>
                        <div class="file-upload-area">
                            <span class="upload-icon">📂</span>
                            <h3>Click to browse or drag & drop</h3>
                            <p>Select a file from your computer to attach to this lesson</p>
                            <input type="file" name="lesson_file" id="lesson-file" onchange="showFileName(this)">
                            <div class="file-types">
                                <span class="file-type-badge orange">PDF</span>
                                <span class="file-type-badge green">PPTX</span>
                                <span class="file-type-badge orange">MP4</span>
                                <span class="file-type-badge green">JPG</span>
                                <span class="file-type-badge orange">PNG</span>
                            </div>
                        </div>
                        <div class="selected-file" id="selected-file">
                            ✅ File selected: <span id="file-name"></span>
                        </div>
                    </div>
                    <div class="btn-row">
                        <button type="button" class="btn btn-back" onclick="goToStep(2)">← Back</button>
                        <div style="display:flex; flex-direction:column; align-items:flex-end; gap:8px;">
                            <button type="submit" class="btn btn-submit">🚀 Upload Lesson</button>
                            <span class="skip-link" onclick="skipFile()">Skip — upload without a file</span>
                        </div>
                    </div>
                </div>
            </div>

        </form>
        <?php endif; ?>

    </div>
</div>

<script>
    // LIVE CLOCK
    function updateDateTime() {
        const now = new Date();
        const dateOptions = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
        document.getElementById('current-date').textContent = now.toLocaleDateString('en-GB', dateOptions);
        const h = String(now.getHours()).padStart(2, '0');
        const m = String(now.getMinutes()).padStart(2, '0');
        const s = String(now.getSeconds()).padStart(2, '0');
        document.getElementById('current-time').textContent = `${h}:${m}:${s}`;
    }
    updateDateTime();
    setInterval(updateDateTime, 1000);

    // STEP NAVIGATION
    function goToStep(step) {
        // Validate step 1 before moving forward
        if(step === 2) {
            const title = document.querySelector('input[name="title"]').value;
            const subject = document.querySelector('input[name="subject"]').value;
            if(!title || !subject) {
                alert('Please fill in both the Lesson Title and Subject before continuing.');
                return;
            }
        }

        // Validate step 2 before moving forward
        if(step === 3) {
            const content = document.querySelector('textarea[name="content"]').value;
            if(!content) {
                alert('Please enter the lesson content before continuing.');
                return;
            }
        }

        // Hide all steps
        document.querySelectorAll('.step-card').forEach(card => card.classList.remove('active'));
        document.querySelectorAll('.step').forEach(s => {
            s.classList.remove('active');
        });

        // Show current step
        document.getElementById('step-' + step).classList.add('active');
        document.getElementById('step-indicator-' + step).classList.add('active');

        // Mark completed steps
        for(let i = 1; i < step; i++) {
            document.getElementById('step-indicator-' + i).classList.add('completed');
            if(document.getElementById('line-' + i)) {
                document.getElementById('line-' + i).classList.add('completed');
            }
        }

        window.scrollTo(0, 0);
    }

    // SHOW FILE NAME
    function showFileName(input) {
        if(input.files && input.files[0]) {
            document.getElementById('file-name').textContent = input.files[0].name;
            document.getElementById('selected-file').style.display = 'block';
        }
    }

    // SKIP FILE
    function skipFile() {
        document.getElementById('lesson-file').value = '';
        document.getElementById('upload-form').submit();
    }
</script>

</body>
</html>