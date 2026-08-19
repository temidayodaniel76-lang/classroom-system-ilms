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

// ── DELETE LESSON ────────────────────────────────────────────────────
if(isset($_GET['delete_lesson'])){
    $lesson_id = intval($_GET['delete_lesson']);
    $check = $pdo->prepare("SELECT * FROM lessons WHERE id = ? AND created_by = ?");
    $check->execute([$lesson_id, $teacher_id]);
    $lesson = $check->fetch();
    if($lesson){
        // Delete file if exists
        if($lesson['file_path'] && file_exists('../' . $lesson['file_path'])){
            unlink('../' . $lesson['file_path']);
        }
        $pdo->prepare("DELETE FROM lesson_completions WHERE lesson_id = ?")->execute([$lesson_id]);
        $pdo->prepare("DELETE FROM lessons WHERE id = ? AND created_by = ?")->execute([$lesson_id, $teacher_id]);
        $success = "Lesson deleted successfully.";
    } else {
        $error = "Lesson not found or you don't have permission to delete it.";
    }
    header("Location: view_all_content.php?tab=lessons&msg=deleted");
    exit();
}

// ── DELETE QUIZ ──────────────────────────────────────────────────────
if(isset($_GET['delete_quiz'])){
    $quiz_id = intval($_GET['delete_quiz']);
    $check = $pdo->prepare("SELECT id FROM quizzes WHERE id = ? AND created_by = ?");
    $check->execute([$quiz_id, $teacher_id]);
    if($check->fetch()){
        $pdo->prepare("DELETE qa FROM quiz_answers qa INNER JOIN quiz_attempts qat ON qa.attempt_id = qat.id WHERE qat.quiz_id = ?")->execute([$quiz_id]);
        $pdo->prepare("DELETE FROM quiz_attempts WHERE quiz_id = ?")->execute([$quiz_id]);
        $pdo->prepare("DELETE FROM quiz_questions WHERE quiz_id = ?")->execute([$quiz_id]);
        $pdo->prepare("DELETE FROM quizzes WHERE id = ? AND created_by = ?")->execute([$quiz_id, $teacher_id]);
    }
    header("Location: view_all_content.php?tab=quizzes&msg=deleted");
    exit();
}

// ── FETCH LESSONS ────────────────────────────────────────────────────
$lessons_stmt = $pdo->prepare("
    SELECT l.*, c.name AS class_name,
           (SELECT COUNT(*) FROM lesson_completions WHERE lesson_id = l.id) AS completion_count
    FROM lessons l
    LEFT JOIN classes c ON l.class_id = c.id
    WHERE l.created_by = ?
    ORDER BY l.created_at DESC
");
$lessons_stmt->execute([$teacher_id]);
$lessons = $lessons_stmt->fetchAll();

// ── FETCH QUIZZES ────────────────────────────────────────────────────
$quizzes_stmt = $pdo->prepare("
    SELECT q.*, c.name AS class_name, sc.name AS category_name,
           (SELECT COUNT(*) FROM quiz_questions WHERE quiz_id = q.id) AS question_count,
           (SELECT COUNT(DISTINCT student_id) FROM quiz_attempts WHERE quiz_id = q.id) AS attempt_count
    FROM quizzes q
    LEFT JOIN classes c ON q.class_id = c.id
    LEFT JOIN skill_categories sc ON q.category_id = sc.id
    WHERE q.created_by = ?
    ORDER BY q.id DESC
");
$quizzes_stmt->execute([$teacher_id]);
$quizzes = $quizzes_stmt->fetchAll();

// ── ACTIVE TAB ───────────────────────────────────────────────────────
$active_tab = $_GET['tab'] ?? 'lessons';
$msg        = $_GET['msg'] ?? '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>All My Content - Project Star LGS</title>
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
.alert-success { background:#D6F0DD; color:#1a6b30; padding:14px 18px; border-radius:10px; margin-bottom:20px; font-size:14px; font-weight:bold; border-left:4px solid #2EAD4B; }

/* SUMMARY STRIP */
.summary-strip { display:grid; grid-template-columns:repeat(3,1fr); gap:20px; margin-bottom:30px; }
.summary-box { background:white; border-radius:12px; padding:20px 25px; box-shadow:0 4px 12px rgba(0,0,0,0.07); display:flex; align-items:center; gap:15px; }
.summary-box .s-icon { font-size:32px; }
.summary-box .s-num { font-size:28px; font-weight:bold; color:#F47920; }
.summary-box .s-lbl { font-size:12px; color:#999; text-transform:uppercase; letter-spacing:0.5px; }

/* TABS */
.tab-bar { display:flex; gap:5px; background:white; border-radius:12px; padding:8px; box-shadow:0 4px 12px rgba(0,0,0,0.07); margin-bottom:25px; }
.tab-btn { flex:1; padding:12px; border:none; border-radius:8px; font-size:14px; font-weight:bold; cursor:pointer; transition:all .3s; background:transparent; color:#999; }
.tab-btn:hover { background:#f0f2f5; color:#333; }
.tab-btn.active { background:linear-gradient(135deg,#F47920,#e06010); color:white; }
.tab-content { display:none; }
.tab-content.active { display:block; }

/* SEARCH BAR */
.search-bar { background:white; border-radius:10px; padding:15px 20px; margin-bottom:20px; box-shadow:0 4px 12px rgba(0,0,0,0.07); display:flex; gap:12px; align-items:center; }
.search-bar input { flex:1; padding:10px 14px; border:2px solid #e0e0e0; border-radius:8px; font-size:14px; }
.search-bar input:focus { border-color:#F47920; outline:none; }
.search-bar select { padding:10px 14px; border:2px solid #e0e0e0; border-radius:8px; font-size:14px; color:#333; }
.search-bar select:focus { border-color:#F47920; outline:none; }

/* CONTENT CARDS */
.content-grid { display:flex; flex-direction:column; gap:14px; }

.content-card { background:white; border-radius:14px; box-shadow:0 4px 12px rgba(0,0,0,0.07); display:flex; align-items:stretch; overflow:hidden; transition:transform .2s; }
.content-card:hover { transform:translateY(-2px); box-shadow:0 8px 20px rgba(0,0,0,0.11); }

.card-accent { width:6px; flex-shrink:0; }
.card-accent.orange { background:linear-gradient(180deg,#F47920,#e06010); }
.card-accent.green  { background:linear-gradient(180deg,#2EAD4B,#239a3f); }
.card-accent.dark   { background:linear-gradient(180deg,#333333,#555555); }

.card-body { padding:18px 22px; flex:1; display:flex; justify-content:space-between; align-items:center; gap:15px; }

.card-info h3 { font-size:15px; font-weight:bold; color:#333; margin-bottom:8px; }
.card-meta { display:flex; flex-wrap:wrap; gap:7px; }

.badge { padding:3px 10px; border-radius:20px; font-size:11px; font-weight:bold; }
.badge-orange { background:#FEE8D6; color:#F47920; }
.badge-green  { background:#D6F0DD; color:#1a6b30; }
.badge-grey   { background:#f0f2f5; color:#555; }
.badge-blue   { background:#e8f0fe; color:#1a73e8; }

.card-stats { display:flex; gap:18px; text-align:center; flex-shrink:0; }
.card-stat .cs-num { font-size:20px; font-weight:bold; color:#333; }
.card-stat .cs-lbl { font-size:10px; color:#999; text-transform:uppercase; }

.card-actions { display:flex; gap:8px; flex-shrink:0; }
.btn-delete { background:#f8d7da; color:#721c24; padding:8px 16px; border-radius:8px; text-decoration:none; font-size:12px; font-weight:bold; transition:all .3s; white-space:nowrap; }
.btn-delete:hover { background:#f5c6cb; }
.btn-add { background:linear-gradient(135deg,#2EAD4B,#239a3f); color:white; padding:10px 20px; border-radius:8px; text-decoration:none; font-size:13px; font-weight:bold; transition:all .3s; }
.btn-add:hover { background:linear-gradient(135deg,#F47920,#e06010); }

/* FILE TYPE ICON */
.file-icon { font-size:28px; flex-shrink:0; }

/* EMPTY STATE */
.empty-state { text-align:center; padding:60px 30px; background:white; border-radius:14px; box-shadow:0 4px 12px rgba(0,0,0,0.07); }
.empty-state .icon { font-size:56px; display:block; margin-bottom:15px; }
.empty-state h3 { font-size:18px; color:#333; margin-bottom:8px; }
.empty-state p  { font-size:14px; color:#999; margin-bottom:20px; }

/* PACKAGES COMING SOON */
.coming-soon { background:white; border-radius:14px; box-shadow:0 4px 12px rgba(0,0,0,0.07); padding:50px 30px; text-align:center; }
.coming-soon .cs-icon { font-size:64px; display:block; margin-bottom:20px; }
.coming-soon h2 { font-size:22px; color:#333; margin-bottom:10px; }
.coming-soon p  { font-size:14px; color:#999; max-width:400px; margin:0 auto; }
.coming-soon .progress-tag { display:inline-block; background:#FEE8D6; color:#F47920; padding:6px 16px; border-radius:20px; font-size:13px; font-weight:bold; margin-top:15px; }

/* NO RESULTS */
.no-results { text-align:center; padding:30px; color:#999; font-size:14px; display:none; }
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
        <h1>📂 All My Content</h1>
        <a href="dashboard.php" class="back-link">← Back to Dashboard</a>
    </div>

    <div class="content">

        <?php if($msg === 'deleted'): ?>
            <div class="alert-success">✅ Content deleted successfully.</div>
        <?php endif; ?>

        <!-- SUMMARY STRIP -->
        <div class="summary-strip">
            <div class="summary-box">
                <div class="s-icon">📚</div>
                <div>
                    <div class="s-num"><?php echo count($lessons); ?></div>
                    <div class="s-lbl">My Lessons</div>
                </div>
            </div>
            <div class="summary-box">
                <div class="s-icon">✏️</div>
                <div>
                    <div class="s-num"><?php echo count($quizzes); ?></div>
                    <div class="s-lbl">My Quizzes</div>
                </div>
            </div>
            <div class="summary-box">
                <div class="s-icon">📦</div>
                <div>
                    <div class="s-num">—</div>
                    <div class="s-lbl">My Packages</div>
                </div>
            </div>
        </div>

        <!-- TABS -->
        <div class="tab-bar">
            <button class="tab-btn <?php echo $active_tab === 'lessons'  ? 'active' : ''; ?>" onclick="switchTab('lessons')">📚 Lessons (<?php echo count($lessons); ?>)</button>
            <button class="tab-btn <?php echo $active_tab === 'quizzes'  ? 'active' : ''; ?>" onclick="switchTab('quizzes')">✏️ Quizzes (<?php echo count($quizzes); ?>)</button>
            <button class="tab-btn <?php echo $active_tab === 'packages' ? 'active' : ''; ?>" onclick="switchTab('packages')">📦 Packages</button>
        </div>

        <!-- ── LESSONS TAB ── -->
        <div class="tab-content <?php echo $active_tab === 'lessons' ? 'active' : ''; ?>" id="tab-lessons">

            <div class="search-bar">
                <input type="text" id="lesson-search" placeholder="🔍 Search lessons by title or subject..." oninput="filterLessons()">
                <select id="lesson-class-filter" onchange="filterLessons()">
                    <option value="">All Classes</option>
                    <?php
                    $classes = $pdo->query("SELECT * FROM classes ORDER BY name")->fetchAll();
                    foreach($classes as $cl){
                        echo "<option value='" . htmlspecialchars($cl['name']) . "'>" . htmlspecialchars($cl['name']) . "</option>";
                    }
                    ?>
                </select>
                <a href="upload_lesson.php" class="btn-add">➕ Upload Lesson</a>
            </div>

            <?php if(count($lessons) > 0): ?>
                <div class="content-grid" id="lessons-list">
                    <?php foreach($lessons as $lesson):
                        $ext = strtolower(pathinfo($lesson['file_path'] ?? '', PATHINFO_EXTENSION));
                        $file_icon = '📄';
                        if(in_array($ext, ['mp4','avi','mov'])) $file_icon = '🎬';
                        elseif(in_array($ext, ['pdf'])) $file_icon = '📕';
                        elseif(in_array($ext, ['pptx','ppt'])) $file_icon = '📊';
                        elseif(in_array($ext, ['png','jpg','jpeg'])) $file_icon = '🖼️';
                    ?>
                    <div class="content-card lesson-item"
                         data-title="<?php echo strtolower(htmlspecialchars($lesson['title'])); ?>"
                         data-subject="<?php echo strtolower(htmlspecialchars($lesson['subject'])); ?>"
                         data-class="<?php echo htmlspecialchars($lesson['class_name'] ?? ''); ?>">
                        <div class="card-accent orange"></div>
                        <div class="card-body">
                            <div class="file-icon"><?php echo $file_icon; ?></div>
                            <div class="card-info" style="flex:1;">
                                <h3><?php echo htmlspecialchars($lesson['title']); ?></h3>
                                <div class="card-meta">
                                    <span class="badge badge-orange">📚 <?php echo htmlspecialchars($lesson['subject']); ?></span>
                                    <?php if($lesson['class_name']): ?>
                                        <span class="badge badge-green">🏫 <?php echo htmlspecialchars($lesson['class_name']); ?></span>
                                    <?php endif; ?>
                                    <?php if($ext): ?>
                                        <span class="badge badge-grey"><?php echo strtoupper($ext); ?></span>
                                    <?php endif; ?>
                                    <span class="badge badge-grey">📅 <?php echo date('M d, Y', strtotime($lesson['created_at'])); ?></span>
                                </div>
                            </div>
                            <div class="card-stats">
                                <div class="card-stat">
                                    <div class="cs-num"><?php echo $lesson['completion_count']; ?></div>
                                    <div class="cs-lbl">Completed</div>
                                </div>
                            </div>
                            <div class="card-actions">
                                <a href="view_all_content.php?delete_lesson=<?php echo $lesson['id']; ?>"
                                   class="btn-delete"
                                   onclick="return confirm('Delete this lesson? Students will lose their completion record for it.')">
                                   🗑️ Delete
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="no-results" id="no-lessons">No lessons match your search.</div>
            <?php else: ?>
                <div class="empty-state">
                    <span class="icon">📚</span>
                    <h3>No Lessons Yet</h3>
                    <p>You haven't uploaded any lessons. Start by uploading your first one!</p>
                    <a href="upload_lesson.php" class="btn-add">➕ Upload First Lesson</a>
                </div>
            <?php endif; ?>
        </div>

        <!-- ── QUIZZES TAB ── -->
        <div class="tab-content <?php echo $active_tab === 'quizzes' ? 'active' : ''; ?>" id="tab-quizzes">

            <div class="search-bar">
                <input type="text" id="quiz-search" placeholder="🔍 Search quizzes by title or subject..." oninput="filterQuizzes()">
                <select id="quiz-class-filter" onchange="filterQuizzes()">
                    <option value="">All Classes</option>
                    <?php foreach($classes as $cl): ?>
                        <option value="<?php echo htmlspecialchars($cl['name']); ?>"><?php echo htmlspecialchars($cl['name']); ?></option>
                    <?php endforeach; ?>
                </select>
                <a href="create_quiz.php" class="btn-add">➕ Create Quiz</a>
            </div>

            <?php if(count($quizzes) > 0): ?>
                <div class="content-grid" id="quizzes-list">
                    <?php foreach($quizzes as $quiz): ?>
                    <div class="content-card quiz-item"
                         data-title="<?php echo strtolower(htmlspecialchars($quiz['title'])); ?>"
                         data-subject="<?php echo strtolower(htmlspecialchars($quiz['subject'])); ?>"
                         data-class="<?php echo htmlspecialchars($quiz['class_name'] ?? ''); ?>">
                        <div class="card-accent green"></div>
                        <div class="card-body">
                            <div class="card-info" style="flex:1;">
                                <h3>✏️ <?php echo htmlspecialchars($quiz['title']); ?></h3>
                                <div class="card-meta">
                                    <span class="badge badge-orange">📚 <?php echo htmlspecialchars($quiz['subject']); ?></span>
                                    <?php if($quiz['class_name']): ?>
                                        <span class="badge badge-green">🏫 <?php echo htmlspecialchars($quiz['class_name']); ?></span>
                                    <?php endif; ?>
                                    <?php if($quiz['category_name']): ?>
                                        <span class="badge badge-blue">🎯 <?php echo htmlspecialchars($quiz['category_name']); ?></span>
                                    <?php endif; ?>
                                    <span class="badge badge-grey"><?php echo $quiz['attempt_type'] == 'once' ? '🔒 Once Only' : '🔁 Unlimited'; ?></span>
                                    <span class="badge badge-grey">⏱️ <?php echo $quiz['time_limit']; ?> min</span>
                                </div>
                            </div>
                            <div class="card-stats">
                                <div class="card-stat">
                                    <div class="cs-num"><?php echo $quiz['question_count']; ?></div>
                                    <div class="cs-lbl">Questions</div>
                                </div>
                                <div class="card-stat">
                                    <div class="cs-num"><?php echo $quiz['attempt_count']; ?></div>
                                    <div class="cs-lbl">Students</div>
                                </div>
                            </div>
                            <div class="card-actions">
                                <a href="manage_quizzes.php?duplicate=<?php echo $quiz['id']; ?>"
                                   class="btn-add" style="font-size:12px; padding:8px 14px;"
                                   onclick="return confirm('Duplicate this quiz?')">📋 Duplicate</a>
                                <a href="view_all_content.php?delete_quiz=<?php echo $quiz['id']; ?>"
                                   class="btn-delete"
                                   onclick="return confirm('Delete this quiz and all student attempts?')">🗑️ Delete</a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="no-results" id="no-quizzes">No quizzes match your search.</div>
            <?php else: ?>
                <div class="empty-state">
                    <span class="icon">✏️</span>
                    <h3>No Quizzes Yet</h3>
                    <p>You haven't created any quizzes yet. Start by creating your first one!</p>
                    <a href="create_quiz.php" class="btn-add">➕ Create First Quiz</a>
                </div>
            <?php endif; ?>
        </div>

        <!-- ── PACKAGES TAB ── -->
        <div class="tab-content <?php echo $active_tab === 'packages' ? 'active' : ''; ?>" id="tab-packages">
            <div class="coming-soon">
                <span class="cs-icon">📦</span>
                <h2>Learning Packages</h2>
                <p>Upload interactive HTML learning packages that students can launch directly in their browser. This feature is coming next!</p>
                <span class="progress-tag">🚧 Coming Soon</span>
            </div>
        </div>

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

// ── TABS ──────────────────────────────────────────────────────────────
function switchTab(tab) {
    document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.getElementById('tab-' + tab).classList.add('active');
    event.target.classList.add('active');
}

// ── LESSON SEARCH ─────────────────────────────────────────────────────
function filterLessons() {
    const search  = document.getElementById('lesson-search').value.toLowerCase();
    const classF  = document.getElementById('lesson-class-filter').value;
    const items   = document.querySelectorAll('.lesson-item');
    let visible   = 0;

    items.forEach(item => {
        const title   = item.dataset.title;
        const subject = item.dataset.subject;
        const cls     = item.dataset.class;
        const matchSearch = !search || title.includes(search) || subject.includes(search);
        const matchClass  = !classF  || cls === classF;
        if(matchSearch && matchClass){ item.style.display = ''; visible++; }
        else { item.style.display = 'none'; }
    });

    document.getElementById('no-lessons').style.display = visible === 0 ? 'block' : 'none';
}

// ── QUIZ SEARCH ───────────────────────────────────────────────────────
function filterQuizzes() {
    const search = document.getElementById('quiz-search').value.toLowerCase();
    const classF = document.getElementById('quiz-class-filter').value;
    const items  = document.querySelectorAll('.quiz-item');
    let visible  = 0;

    items.forEach(item => {
        const title   = item.dataset.title;
        const subject = item.dataset.subject;
        const cls     = item.dataset.class;
        const matchSearch = !search || title.includes(search) || subject.includes(search);
        const matchClass  = !classF  || cls === classF;
        if(matchSearch && matchClass){ item.style.display = ''; visible++; }
        else { item.style.display = 'none'; }
    });

    document.getElementById('no-quizzes').style.display = visible === 0 ? 'block' : 'none';
}
</script>

</body>
</html>