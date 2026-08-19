<?php
session_start();
require_once '../config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student'){
    header('Location: ../login.php');
    exit();
}

// Get only lessons that have a video file attached
$video_extensions = ['mp4', 'avi', 'mov'];
$stmt = $pdo->query("SELECT * FROM lessons WHERE file_path IS NOT NULL AND file_path != '' ORDER BY created_at DESC");
$all_lessons = $stmt->fetchAll();

$videos = array_filter($all_lessons, function($lesson) use ($video_extensions) {
    $ext = strtolower(pathinfo($lesson['file_path'], PATHINFO_EXTENSION));
    return in_array($ext, $video_extensions);
});
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Watch Videos - Project Star LGS</title>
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
.sidebar-datetime { padding:20px; border-bottom:1px solid #2a8040; }
.sidebar-datetime p { color:#a8d5b5; font-size:11px; text-transform:uppercase; letter-spacing:1px; margin-bottom:10px; }
.sidebar-datetime .date { color:white; font-size:13px; margin-bottom:8px; display:flex; align-items:center; gap:8px; }
.sidebar-datetime .time { color:#F47920; font-size:22px; font-weight:bold; letter-spacing:2px; }
.sidebar-spacer { flex:1; }
.sidebar-logout { padding:20px; border-top:1px solid #2a8040; }
.sidebar-logout a { display:block; text-align:center; background-color:#F47920; color:white; padding:10px; border-radius:6px; text-decoration:none; font-size:14px; transition:background-color .3s; }
.sidebar-logout a:hover { background-color:#e06010; }

/* MAIN */
.main { margin-left:260px; flex:1; display:flex; flex-direction:column; }

.hero { background: linear-gradient(135deg, #333333, #1a1a1a); padding:40px 30px; color:white; position:relative; overflow:hidden; }
.hero::before { content:'🎬'; position:absolute; right:40px; top:50%; transform:translateY(-50%); font-size:100px; opacity:0.15; }
.hero h1 { font-size:28px; font-weight:bold; margin-bottom:8px; }
.hero p { font-size:15px; opacity:0.85; margin-bottom:20px; }
.back-link { display:inline-flex; align-items:center; gap:6px; color:rgba(255,255,255,0.8); text-decoration:none; font-size:13px; margin-bottom:15px; transition:color .3s; }
.back-link:hover { color:white; }

.content { padding:30px; }

.section-title { font-size:18px; font-weight:bold; color:#333333; margin-bottom:20px; padding-bottom:10px; border-bottom:3px solid #F47920; }

.videos-grid { display:grid; grid-template-columns:repeat(3, 1fr); gap:25px; }

.video-card { background-color:white; border-radius:16px; box-shadow:0 4px 15px rgba(0,0,0,0.08); overflow:hidden; transition:all .3s; }
.video-card:hover { transform:translateY(-5px); box-shadow:0 12px 25px rgba(0,0,0,0.12); }

.video-thumb {
    background: linear-gradient(135deg, #333333, #555555);
    height:140px;
    display:flex;
    align-items:center;
    justify-content:center;
    position:relative;
}

.video-thumb .play-icon {
    font-size:50px;
    opacity:0.9;
}

.video-card-body { padding:20px; }

.subject-badge { display:inline-block; background-color:#F47920; color:white; padding:4px 12px; border-radius:20px; font-size:12px; font-weight:bold; margin-bottom:10px; }

.video-card-body h3 { font-size:16px; color:#333333; font-weight:bold; margin-bottom:8px; line-height:1.4; }

.video-meta { font-size:12px; color:#999; margin-bottom:15px; font-weight:500; }

.watch-btn {
    display:block;
    text-align:center;
    background: linear-gradient(135deg, #F47920, #e06010);
    color:white;
    padding:12px;
    border-radius:8px;
    text-decoration:none;
    font-size:14px;
    font-weight:bold;
    transition:all .3s;
}

.watch-btn:hover { background: linear-gradient(135deg, #2EAD4B, #239a3f); }

.no-videos { grid-column:1 / -1; text-align:center; padding:60px 30px; background-color:white; border-radius:16px; box-shadow:0 4px 15px rgba(0,0,0,0.08); }
.no-videos .empty-icon { font-size:64px; margin-bottom:20px; display:block; }
.no-videos h3 { font-size:20px; color:#333333; font-weight:bold; margin-bottom:10px; }
.no-videos p { font-size:14px; color:#777; font-weight:500; }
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
    <div class="sidebar-datetime">
        <p>Current Date & Time</p>
        <div class="date">📅 <span id="current-date"></span></div>
        <div class="time" id="current-time"></div>
    </div>
    <div class="sidebar-spacer"></div>
    <div class="sidebar-logout"><a href="../logout.php">🔓 Logout</a></div>
</div>

<div class="main">

    <div class="hero">
        <a href="dashboard.php" class="back-link">← Back to Dashboard</a>
        <h1>Watch Videos 🎬</h1>
        <p>Visual lessons uploaded by your teacher. Click to watch or download.</p>
    </div>

    <div class="content">
        <p class="section-title">🎥 Available Videos</p>

        <div class="videos-grid">
            <?php if(count($videos) > 0): ?>
                <?php foreach($videos as $video): ?>
                    <div class="video-card">
                        <div class="video-thumb">
                            <span class="play-icon">▶️</span>
                        </div>
                        <div class="video-card-body">
                            <span class="subject-badge"><?php echo $video['subject']; ?></span>
                            <h3><?php echo $video['title']; ?></h3>
                            <p class="video-meta">📅 <?php echo date('M d, Y', strtotime($video['created_at'])); ?></p>
                            <a href="../uploads/lessons/<?php echo $video['file_path']; ?>" class="watch-btn" target="_blank">
                                ▶️ Watch Video
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-videos">
                    <span class="empty-icon">🎬</span>
                    <h3>No Videos Available Yet</h3>
                    <p>Your teacher has not uploaded any videos yet. Check back soon!</p>
                </div>
            <?php endif; ?>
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