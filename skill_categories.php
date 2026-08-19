<?php
session_start();
require_once '../config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'teacher'){
    header('Location: ../login.php');
    exit();
}

$success = '';
$error = '';

// Handle Add Category
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_category'])){
    $name = trim($_POST['category_name']);
    if(empty($name)){
        $error = "Category name cannot be empty.";
    } else {
        // Check if category already exists
        $check = $pdo->prepare("SELECT id FROM skill_categories WHERE name = ? AND created_by = ?");
        $check->execute([$name, $_SESSION['user_id']]);
        if($check->fetch()){
            $error = "A category with that name already exists.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO skill_categories (name, created_by) VALUES (?, ?)");
            $stmt->execute([$name, $_SESSION['user_id']]);
            $success = "Category '$name' added successfully!";
        }
    }
}

// Handle Delete Category
if(isset($_GET['delete'])){
    $delete_id = intval($_GET['delete']);
    $stmt = $pdo->prepare("DELETE FROM skill_categories WHERE id = ? AND created_by = ?");
    $stmt->execute([$delete_id, $_SESSION['user_id']]);
    header('Location: skill_categories.php?deleted=1');
    exit();
}

// Get all categories created by this teacher
$stmt = $pdo->prepare("SELECT * FROM skill_categories WHERE created_by = ? ORDER BY created_at DESC");
$stmt->execute([$_SESSION['user_id']]);
$categories = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Skill Categories - Project Star LGS</title>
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

.content { padding:30px; max-width:800px; margin:0 auto; width:100%; }

/* ADD FORM */
.add-card {
    background-color:white;
    border-radius:16px;
    box-shadow:0 6px 20px rgba(0,0,0,0.08);
    overflow:hidden;
    margin-bottom:30px;
}

.add-card-header {
    background: linear-gradient(135deg, #F47920, #e06010);
    padding:22px 30px;
    color:white;
}

.add-card-header h2 { font-size:18px; margin-bottom:4px; }
.add-card-header p { font-size:13px; opacity:0.85; }

.add-card-body { padding:25px 30px; }

.input-row {
    display:flex;
    gap:15px;
    align-items:center;
}

.input-row input[type="text"] {
    flex:1;
    padding:12px 15px;
    border:2px solid #e0e0e0;
    border-radius:8px;
    font-size:15px;
    color:#333;
    transition:border .3s;
}

.input-row input[type="text"]:focus {
    border-color:#F47920;
    outline:none;
}

.add-btn {
    background-color:#F47920;
    color:white;
    padding:12px 25px;
    border:none;
    border-radius:8px;
    font-size:15px;
    font-weight:bold;
    cursor:pointer;
    transition:background-color .3s;
    white-space:nowrap;
}

.add-btn:hover { background-color:#2EAD4B; }

/* MESSAGES */
.success-msg {
    background-color:#D6F0DD;
    color:#1a6b30;
    padding:12px 15px;
    border-radius:8px;
    margin-bottom:20px;
    font-size:14px;
    font-weight:bold;
}

.error-msg {
    background-color:#f8d7da;
    color:#721c24;
    padding:12px 15px;
    border-radius:8px;
    margin-bottom:20px;
    font-size:14px;
    font-weight:bold;
}

/* CATEGORIES LIST */
.section-title {
    font-size:16px;
    font-weight:bold;
    color:#333333;
    margin-bottom:15px;
    padding-bottom:8px;
    border-bottom:2px solid #2EAD4B;
}

.category-grid {
    display:grid;
    grid-template-columns:repeat(3, 1fr);
    gap:15px;
}

.category-card {
    background-color:white;
    border-radius:12px;
    padding:20px;
    box-shadow:0 4px 12px rgba(0,0,0,0.07);
    display:flex;
    justify-content:space-between;
    align-items:center;
    border-left:5px solid #2EAD4B;
    transition:transform .2s;
}

.category-card:hover { transform:translateY(-2px); }

.category-name {
    font-size:15px;
    font-weight:bold;
    color:#333333;
}

.category-date {
    font-size:11px;
    color:#999;
    margin-top:4px;
}

.delete-btn {
    background-color:#f8d7da;
    color:#721c24;
    border:none;
    padding:6px 12px;
    border-radius:6px;
    font-size:12px;
    font-weight:bold;
    cursor:pointer;
    text-decoration:none;
    transition:background-color .3s;
}

.delete-btn:hover { background-color:#f1aeb5; }

.no-categories {
    text-align:center;
    padding:40px;
    background-color:white;
    border-radius:12px;
    box-shadow:0 4px 12px rgba(0,0,0,0.07);
    color:#999;
    font-size:15px;
}

.no-categories .empty-icon { font-size:48px; display:block; margin-bottom:15px; }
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
        <h1>🏷️ Skill Categories</h1>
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
            <div class="success-msg">✅ Category deleted successfully.</div>
        <?php endif; ?>

        <!-- ADD CATEGORY -->
        <div class="add-card">
            <div class="add-card-header">
                <h2>➕ Add New Skill Category</h2>
                <p>Create categories like Numeracy, Literacy, Critical Thinking, etc.</p>
            </div>
            <div class="add-card-body">
                <form method="POST">
                    <div class="input-row">
                        <input type="text" name="category_name" placeholder="e.g. Numeracy, Literacy, Science..." required>
                        <button type="submit" name="add_category" class="add-btn">➕ Add Category</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- CATEGORIES LIST -->
        <p class="section-title">📋 Your Skill Categories (<?php echo count($categories); ?>)</p>

        <?php if(count($categories) > 0): ?>
            <div class="category-grid">
                <?php foreach($categories as $cat): ?>
                    <div class="category-card">
                        <div>
                            <div class="category-name">🏷️ <?php echo htmlspecialchars($cat['name']); ?></div>
                            <div class="category-date">Added <?php echo date('M d, Y', strtotime($cat['created_at'])); ?></div>
                        </div>
                        <a href="skill_categories.php?delete=<?php echo $cat['id']; ?>" 
                           class="delete-btn"
                           onclick="return confirm('Delete this category? Quizzes tagged with it will lose their category.')">
                           🗑️ Delete
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="no-categories">
                <span class="empty-icon">🏷️</span>
                <p>No skill categories yet. Add your first one above!</p>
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