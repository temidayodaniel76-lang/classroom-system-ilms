<?php
session_start();
require_once '../config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'teacher'){
    header('Location: ../login.php');
    exit();
}

$success = '';
$error = '';

// Handle Add Class
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_class'])){
    $name = trim($_POST['class_name']);
    if(empty($name)){
        $error = "Class name cannot be empty.";
    } else {
        $check = $pdo->prepare("SELECT id FROM classes WHERE name = ?");
        $check->execute([$name]);
        if($check->fetch()){
            $error = "Class '$name' already exists in the system. Please use a different name.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO classes (name, created_by) VALUES (?, ?)");
            $stmt->execute([$name, $_SESSION['user_id']]);
            $success = "Class '$name' created successfully!";
        }
    }
}

// Handle Add Student to Class
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_student'])){
    $class_id = intval($_POST['class_id']);
    $student_name = trim($_POST['student_name']);
    if(empty($student_name)){
        $error = "Student name cannot be empty.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO class_students (class_id, student_name) VALUES (?, ?)");
        $stmt->execute([$class_id, $student_name]);
        $success = "Student '$student_name' added successfully!";
    }
}

// Handle Delete Student
if(isset($_GET['delete_student'])){
    $stmt = $pdo->prepare("DELETE FROM class_students WHERE id = ?");
    $stmt->execute([intval($_GET['delete_student'])]);
    header('Location: manage_classes.php?class=' . $_GET['class_id'] . '&deleted=1');
    exit();
}

// Handle Delete Class
if(isset($_GET['delete_class'])){
    $class_id = intval($_GET['delete_class']);
    $pdo->prepare("DELETE FROM class_students WHERE class_id = ?")->execute([$class_id]);
    $pdo->prepare("DELETE FROM weekly_scores WHERE class_id = ?")->execute([$class_id]);
    $pdo->prepare("DELETE FROM classes WHERE id = ? AND created_by = ?")->execute([$class_id, $_SESSION['user_id']]);
    header('Location: manage_classes.php?deleted=1');
    exit();
}

// Get all classes
$stmt = $pdo->query("SELECT * FROM classes ORDER BY name");
$classes = $stmt->fetchAll();

// Get selected class students
$selected_class = null;
$class_students = [];
if(isset($_GET['class'])){
    $class_id = intval($_GET['class']);
    $stmt = $pdo->prepare("SELECT * FROM classes WHERE id = ?");
    $stmt->execute([$class_id]);
    $selected_class = $stmt->fetch();

    if($selected_class){
        $stmt = $pdo->prepare("SELECT * FROM class_students WHERE class_id = ? ORDER BY student_name");
        $stmt->execute([$class_id]);
        $class_students = $stmt->fetchAll();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Classes - Project Star LGS</title>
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

.two-col { display:grid; grid-template-columns:1fr 1fr; gap:25px; }

.card { background-color:white; border-radius:16px; box-shadow:0 4px 15px rgba(0,0,0,0.08); overflow:hidden; margin-bottom:25px; }

.card-header { padding:20px 25px; color:white; }
.card-header.orange { background:linear-gradient(135deg, #F47920, #e06010); }
.card-header.green { background:linear-gradient(135deg, #2EAD4B, #239a3f); }
.card-header.dark { background:linear-gradient(135deg, #333333, #555555); }
.card-header h2 { font-size:17px; margin-bottom:4px; }
.card-header p { font-size:12px; opacity:0.85; }

.card-body { padding:25px; }

.input-row { display:flex; gap:12px; align-items:center; }
.input-row input { flex:1; padding:11px 14px; border:2px solid #e0e0e0; border-radius:8px; font-size:14px; color:#333; }
.input-row input:focus { border-color:#F47920; outline:none; }

.add-btn { background-color:#F47920; color:white; padding:11px 22px; border:none; border-radius:8px; font-size:14px; font-weight:bold; cursor:pointer; transition:background-color .3s; white-space:nowrap; }
.add-btn:hover { background-color:#2EAD4B; }

.success-msg { background-color:#D6F0DD; color:#1a6b30; padding:12px 15px; border-radius:8px; margin-bottom:18px; font-size:14px; font-weight:bold; }
.error-msg { background-color:#f8d7da; color:#721c24; padding:12px 15px; border-radius:8px; margin-bottom:18px; font-size:14px; font-weight:bold; }

.classes-list { display:flex; flex-direction:column; gap:10px; }

.class-item { display:flex; justify-content:space-between; align-items:center; padding:14px 18px; background-color:#f8f9fa; border-radius:10px; border-left:4px solid #F47920; transition:all .2s; }
.class-item:hover { background-color:#FEE8D6; }
.class-item a.class-link { text-decoration:none; color:#333333; font-size:15px; font-weight:bold; flex:1; }
.class-item a.class-link:hover { color:#F47920; }

.class-actions { display:flex; gap:8px; }
.btn-view { background-color:#2EAD4B; color:white; padding:6px 14px; border-radius:6px; text-decoration:none; font-size:12px; font-weight:bold; }
.btn-delete { background-color:#f8d7da; color:#721c24; padding:6px 14px; border-radius:6px; text-decoration:none; font-size:12px; font-weight:bold; }

.student-item { display:flex; justify-content:space-between; align-items:center; padding:12px 16px; background-color:#f8f9fa; border-radius:8px; margin-bottom:8px; border-left:4px solid #2EAD4B; }
.student-item span { font-size:14px; font-weight:bold; color:#333; }
.btn-delete-student { background-color:#f8d7da; color:#721c24; padding:5px 12px; border-radius:6px; text-decoration:none; font-size:12px; font-weight:bold; }

.no-items { text-align:center; padding:30px; color:#999; font-size:14px; }
.no-items .icon { font-size:36px; display:block; margin-bottom:10px; }

.section-title { font-size:16px; font-weight:bold; color:#333333; margin-bottom:15px; padding-bottom:8px; border-bottom:2px solid #F47920; }

.score-link { display:inline-block; background:linear-gradient(135deg, #F47920, #e06010); color:white; padding:10px 20px; border-radius:8px; text-decoration:none; font-size:14px; font-weight:bold; margin-top:15px; transition:all .3s; }
.score-link:hover { background:linear-gradient(135deg, #2EAD4B, #239a3f); }

.owner-badge { font-size:11px; color:#999; margin-left:8px; }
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
        <h1>🏫 Manage Classes</h1>
        <a href="dashboard.php" class="back-link">← Back to Dashboard</a>
    </div>

    <div class="content">

        <?php if($success): ?>
            <div class="success-msg">✅ <?php echo $success; ?></div>
        <?php endif; ?>

        <?php if($error): ?>
            <div class="error-msg">⚠️ <?php echo $error; ?></div>
        <?php endif; ?>

        <?php if(isset($_GET['deleted'])): ?>
            <div class="success-msg">✅ Deleted successfully.</div>
        <?php endif; ?>

        <div class="two-col">

            <!-- LEFT: CREATE CLASS + CLASS LIST -->
            <div>
                <div class="card">
                    <div class="card-header orange">
                        <h2>➕ Create New Class</h2>
                        <p>e.g. JSS1A, JSS2B, SSS3C — each name is unique system-wide</p>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="input-row">
                                <input type="text" name="class_name" placeholder="e.g. JSS1A" required>
                                <button type="submit" name="add_class" class="add-btn">➕ Create</button>
                            </div>
                        </form>
                    </div>
                </div>

                <p class="section-title">🏫 All Classes (<?php echo count($classes); ?>)</p>

                <?php if(count($classes) > 0): ?>
                    <div class="classes-list">
                        <?php foreach($classes as $class): ?>
                            <div class="class-item">
                                <a href="manage_classes.php?class=<?php echo $class['id']; ?>" class="class-link">
                                    🏫 <?php echo $class['name']; ?>
                                    <?php if($class['created_by'] != $_SESSION['user_id']): ?>
                                        <span class="owner-badge">(created by another teacher)</span>
                                    <?php endif; ?>
                                </a>
                                <div class="class-actions">
                                    <a href="manage_classes.php?class=<?php echo $class['id']; ?>" class="btn-view">👥 View</a>
                                    <?php if($class['created_by'] == $_SESSION['user_id']): ?>
                                        <a href="manage_classes.php?delete_class=<?php echo $class['id']; ?>"
                                           class="btn-delete"
                                           onclick="return confirm('Delete this class and all its data?')">🗑️</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="no-items">
                        <span class="icon">🏫</span>
                        <p>No classes yet. Create your first class above!</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- RIGHT: STUDENTS IN SELECTED CLASS -->
            <div>
                <?php if($selected_class): ?>
                    <div class="card">
                        <div class="card-header green">
                            <h2>👥 Students in <?php echo $selected_class['name']; ?></h2>
                            <p>Add students to this class for score tracking</p>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <input type="hidden" name="class_id" value="<?php echo $selected_class['id']; ?>">
                                <div class="input-row">
                                    <input type="text" name="student_name" placeholder="Enter student full name" required>
                                    <button type="submit" name="add_student" class="add-btn">➕ Add</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <p class="section-title">👨‍🎓 Student List (<?php echo count($class_students); ?>)</p>

                    <?php if(count($class_students) > 0): ?>
                        <?php foreach($class_students as $st): ?>
                            <div class="student-item">
                                <span>👤 <?php echo $st['student_name']; ?></span>
                                <a href="manage_classes.php?delete_student=<?php echo $st['id']; ?>&class_id=<?php echo $selected_class['id']; ?>"
                                   class="btn-delete-student"
                                   onclick="return confirm('Remove this student?')">🗑️ Remove</a>
                            </div>
                        <?php endforeach; ?>

                        <a href="enter_scores.php?class_id=<?php echo $selected_class['id']; ?>" class="score-link">
                            📝 Enter Weekly Scores for <?php echo $selected_class['name']; ?> →
                        </a>
                    <?php else: ?>
                        <div class="no-items">
                            <span class="icon">👥</span>
                            <p>No students yet. Add students above!</p>
                        </div>
                    <?php endif; ?>

                <?php else: ?>
                    <div class="card">
                        <div class="card-header dark">
                            <h2>👥 Student List</h2>
                            <p>Select a class on the left to view and manage students</p>
                        </div>
                        <div class="card-body">
                            <div class="no-items">
                                <span class="icon">👈</span>
                                <p>Click on a class to see its students</p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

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