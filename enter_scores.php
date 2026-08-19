<?php
session_start();
require_once '../config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'teacher'){
    header('Location: ../login.php');
    exit();
}

if(!isset($_GET['class_id'])){
    header('Location: manage_classes.php');
    exit();
}

$class_id = intval($_GET['class_id']);

// Get class info
$stmt = $pdo->prepare("SELECT * FROM classes WHERE id = ? AND created_by = ?");
$stmt->execute([$class_id, $_SESSION['user_id']]);
$class = $stmt->fetch();

if(!$class){
    header('Location: manage_classes.php');
    exit();
}

// Get students in this class
$stmt = $pdo->prepare("SELECT * FROM class_students WHERE class_id = ? ORDER BY student_name");
$stmt->execute([$class_id]);
$students = $stmt->fetchAll();

// Get skill categories
$cats = $pdo->prepare("SELECT * FROM skill_categories WHERE created_by = ? ORDER BY name");
$cats->execute([$_SESSION['user_id']]);
$categories = $cats->fetchAll();

$success = '';
$error = '';

// Handle score submission
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_scores'])){
    $week_label = trim($_POST['week_label']);
    $category_id = intval($_POST['category_id']);
    $total = floatval($_POST['total']);

    if(empty($week_label)){
        $error = "Please enter a week label.";
    } elseif($category_id == 0){
        $error = "Please select a skill category.";
    } elseif($total <= 0){
        $error = "Total score must be greater than zero.";
    } else {
        $saved = 0;
        foreach($students as $student){
            $field = 'score_' . $student['id'];
            if(isset($_POST[$field]) && $_POST[$field] !== ''){
                $score = floatval($_POST[$field]);

                // Check if score already exists for this student/week/category
                $check = $pdo->prepare("SELECT id FROM weekly_scores WHERE class_id = ? AND student_id = ? AND category_id = ? AND week_label = ?");
                $check->execute([$class_id, $student['id'], $category_id, $week_label]);

                if($check->fetch()){
                    // Update existing score
                    $upd = $pdo->prepare("UPDATE weekly_scores SET score = ?, total = ? WHERE class_id = ? AND student_id = ? AND category_id = ? AND week_label = ?");
                    $upd->execute([$score, $total, $class_id, $student['id'], $category_id, $week_label]);
                } else {
                    // Insert new score
                    $ins = $pdo->prepare("INSERT INTO weekly_scores (class_id, student_id, category_id, week_label, score, total, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $ins->execute([$class_id, $student['id'], $category_id, $week_label, $score, $total, $_SESSION['user_id']]);
                }
                $saved++;
            }
        }
        $success = "Scores saved successfully for $saved student(s)!";
    }
}

// Get existing week labels for this class
$weeks_stmt = $pdo->prepare("SELECT DISTINCT week_label FROM weekly_scores WHERE class_id = ? ORDER BY created_at ASC");
$weeks_stmt->execute([$class_id]);
$existing_weeks = $weeks_stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Enter Scores - <?php echo $class['name']; ?> - Project Star LGS</title>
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

.content { padding:30px; max-width:900px; margin:0 auto; width:100%; }

.success-msg { background-color:#D6F0DD; color:#1a6b30; padding:14px 20px; border-radius:10px; margin-bottom:22px; font-size:14px; font-weight:bold; }
.error-msg { background-color:#f8d7da; color:#721c24; padding:14px 20px; border-radius:10px; margin-bottom:22px; font-size:14px; font-weight:bold; }

/* FORM CARD */
.form-card { background-color:white; border-radius:16px; box-shadow:0 6px 20px rgba(0,0,0,0.08); overflow:hidden; margin-bottom:25px; }

.form-card-header { background:linear-gradient(135deg, #F47920, #e06010); padding:22px 30px; color:white; }
.form-card-header h2 { font-size:18px; margin-bottom:4px; }
.form-card-header p { font-size:13px; opacity:0.85; }

.form-card-body { padding:25px 30px; }

.form-row { display:grid; grid-template-columns:1fr 1fr 1fr; gap:18px; margin-bottom:22px; }

.form-group label { display:block; font-size:13px; font-weight:bold; color:#333; margin-bottom:7px; text-transform:uppercase; letter-spacing:0.5px; }
.form-group input, .form-group select { width:100%; padding:11px 14px; border:2px solid #e0e0e0; border-radius:8px; font-size:14px; color:#333; transition:border .3s; }
.form-group input:focus, .form-group select:focus { border-color:#F47920; outline:none; }

.hint { font-size:11px; color:#999; margin-top:4px; }

/* EXISTING WEEKS */
.weeks-row { display:flex; gap:8px; flex-wrap:wrap; margin-bottom:20px; }
.week-tag { background-color:#FEE8D6; color:#F47920; padding:5px 12px; border-radius:20px; font-size:12px; font-weight:bold; cursor:pointer; border:2px solid transparent; transition:all .2s; }
.week-tag:hover { border-color:#F47920; }

/* SCORES TABLE */
.scores-table { width:100%; border-collapse:collapse; margin-bottom:22px; }
.scores-table thead { background-color:#333333; color:white; }
.scores-table thead th { padding:13px 16px; text-align:left; font-size:13px; font-weight:bold; text-transform:uppercase; letter-spacing:0.5px; }
.scores-table tbody tr { border-bottom:1px solid #f0f2f5; }
.scores-table tbody tr:hover { background-color:#fafafa; }
.scores-table tbody td { padding:12px 16px; font-size:14px; color:#333; font-weight:500; }

.score-input { width:90px; padding:8px 10px; border:2px solid #e0e0e0; border-radius:6px; font-size:14px; text-align:center; transition:border .3s; }
.score-input:focus { border-color:#F47920; outline:none; }

.submit-btn { background:linear-gradient(135deg, #2EAD4B, #239a3f); color:white; padding:13px 35px; border:none; border-radius:8px; font-size:15px; font-weight:bold; cursor:pointer; transition:all .3s; }
.submit-btn:hover { background:linear-gradient(135deg, #F47920, #e06010); }

.view-records-btn { display:inline-block; background:linear-gradient(135deg, #333333, #555555); color:white; padding:13px 25px; border-radius:8px; text-decoration:none; font-size:15px; font-weight:bold; margin-left:15px; transition:all .3s; }
.view-records-btn:hover { background:linear-gradient(135deg, #F47920, #e06010); }

.no-students { text-align:center; padding:40px; color:#999; }
.no-students .icon { font-size:48px; display:block; margin-bottom:15px; }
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
        <h1>📝 Enter Scores — <?php echo $class['name']; ?></h1>
        <a href="manage_classes.php?class=<?php echo $class_id; ?>" class="back-link">← Back to Class</a>
    </div>

    <div class="content">

        <?php if($success): ?>
            <div class="success-msg">✅ <?php echo $success; ?></div>
        <?php endif; ?>

        <?php if($error): ?>
            <div class="error-msg">⚠️ <?php echo $error; ?></div>
        <?php endif; ?>

        <?php if(count($students) == 0): ?>
            <div class="no-students">
                <span class="icon">👥</span>
                <p>No students in this class yet. <a href="manage_classes.php?class=<?php echo $class_id; ?>" style="color:#F47920;">Add students first.</a></p>
            </div>
        <?php elseif(count($categories) == 0): ?>
            <div class="no-students">
                <span class="icon">🏷️</span>
                <p>No skill categories yet. <a href="skill_categories.php" style="color:#F47920;">Create categories first.</a></p>
            </div>
        <?php else: ?>

        <div class="form-card">
            <div class="form-card-header">
                <h2>📊 Weekly Assessment Entry</h2>
                <p>Enter scores for <?php echo $class['name']; ?> — one skill category at a time</p>
            </div>
            <div class="form-card-body">

                <?php if(count($existing_weeks) > 0): ?>
                <div style="margin-bottom:20px;">
                    <p style="font-size:13px; font-weight:bold; color:#333; margin-bottom:8px;">📅 Quick fill from existing week:</p>
                    <div class="weeks-row">
                        <?php foreach($existing_weeks as $w): ?>
                            <span class="week-tag" onclick="document.getElementById('week_label').value='<?php echo $w['week_label']; ?>'">
                                <?php echo $w['week_label']; ?>
                            </span>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Week Label</label>
                            <input type="text" name="week_label" id="week_label" placeholder="e.g. Week 1, Mid-Term" required>
                            <p class="hint">Type a name or click an existing week above</p>
                        </div>
                        <div class="form-group">
                            <label>Skill Category</label>
                            <select name="category_id" required>
                                <option value="">-- Select Category --</option>
                                <?php foreach($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>"><?php echo $cat['name']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Total Score</label>
                            <input type="number" name="total" value="10" min="1" step="0.5" required>
                            <p class="hint">Default is 10 — change if needed</p>
                        </div>
                    </div>

                    <table class="scores-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Student Name</th>
                                <th>Score</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($students as $i => $student): ?>
                                <tr>
                                    <td><?php echo $i + 1; ?></td>
                                    <td><strong>👤 <?php echo $student['student_name']; ?></strong></td>
                                    <td>
                                        <input type="number" 
                                               name="score_<?php echo $student['id']; ?>" 
                                               class="score-input" 
                                               min="0" 
                                               step="0.5"
                                               placeholder="0">
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <div style="display:flex; align-items:center; flex-wrap:wrap; gap:10px;">
                        <button type="submit" name="submit_scores" class="submit-btn">
                            💾 Save Scores
                        </button>
                        <a href="score_records.php?class_id=<?php echo $class_id; ?>" class="view-records-btn">
                            📊 View Records & Charts
                        </a>
                    </div>
                </form>

            </div>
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