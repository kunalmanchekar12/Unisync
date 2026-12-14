```php
<?php
require_once "../config/database.php";
require_once "../includes/auth.php";
requireRole("faculty");

$name = htmlspecialchars($_SESSION['name'] ?? 'Faculty', ENT_QUOTES, 'UTF-8');
$facultyId = (int)$_SESSION['user_id'];

function getCount($conn, $sql) {
    $result = $conn->query($sql);
    if (!$result) return 0;
    $row = $result->fetch_assoc();
    return (int)($row['total'] ?? 0);
}

$subjects = getCount($conn, "
    SELECT COUNT(DISTINCT subject_id) AS total
    FROM timetable WHERE faculty_id=$facultyId
");

$assignments = getCount($conn, "
    SELECT COUNT(*) AS total
    FROM assignments WHERE faculty_id=$facultyId
");

$submissions = getCount($conn, "
    SELECT COUNT(*) AS total
    FROM assignment_submissions s
    JOIN assignments a ON s.assignment_id=a.id
    WHERE a.faculty_id=$facultyId
");

$pending = getCount($conn, "
    SELECT COUNT(*) AS total
    FROM assignment_submissions s
    JOIN assignments a ON s.assignment_id=a.id
    WHERE a.faculty_id=$facultyId AND s.marks IS NULL
");

$evaluated = max(0, $submissions - $pending);

$recent = $conn->query("
    SELECT title, due_date
    FROM assignments
    WHERE faculty_id=$facultyId
    ORDER BY created_at DESC LIMIT 5
");

$today = date('l');

$timetable = $conn->query("
    SELECT s.subject_name, t.start_time, t.end_time, t.room
    FROM timetable t
    JOIN subjects s ON t.subject_id=s.id
    WHERE t.faculty_id=$facultyId AND t.day_of_week='$today'
    ORDER BY t.start_time
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>UniSync | Faculty Workspace</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">

<style>
:root {
    --bg:#090d1b;
    --sidebar:#0e1427;
    --panel:#141c33;
    --border:rgba(160,175,220,.12);
    --text:#f4f5ff;
    --muted:#8995b5;
    --purple:#9271ff;
    --blue:#5b9dff;
    --green:#45d6a1;
    --orange:#ffb86b;
}

* {
    margin:0;
    padding:0;
    box-sizing:border-box;
}

body {
    background:var(--bg);
    color:var(--text);
    font-family:'DM Sans',sans-serif;
    min-height:100vh;
}

a {
    text-decoration:none;
    color:inherit;
}

/* SIDEBAR */

.sidebar {
    width:260px;
    height:100vh;
    position:fixed;
    left:0;
    top:0;
    padding:28px 18px;
    background:var(--sidebar);
    border-right:1px solid var(--border);
    display:flex;
    flex-direction:column;
    z-index:10;
}

.brand {
    display:flex;
    align-items:center;
    gap:12px;
    padding:0 10px;
    margin-bottom:45px;
}

.brand-icon {
    width:43px;
    height:43px;
    border-radius:14px;
    display:grid;
    place-items:center;
    font-size:22px;
    font-weight:800;
    background:linear-gradient(135deg,#9471ff,#4d83ff);
    box-shadow:0 5px 25px rgba(115,93,255,.3);
}

.brand-name {
    font-family:'Plus Jakarta Sans',sans-serif;
    font-size:22px;
    font-weight:800;
    letter-spacing:-.7px;
}

.brand-name span {
    color:#a58aff;
}

.menu-label {
    color:#65718e;
    font-size:10px;
    font-weight:800;
    letter-spacing:1.7px;
    padding:0 12px;
    margin-bottom:13px;
}

.nav-link {
    display:flex;
    align-items:center;
    gap:13px;
    padding:13px 14px;
    margin-bottom:6px;
    border-radius:11px;
    color:#a6b0ca;
    font-size:13px;
    font-weight:600;
    transition:.25s;
}

.nav-link:hover {
    background:rgba(146,113,255,.1);
    color:white;
    transform:translateX(3px);
}

.nav-link.active {
    color:white;
    background:linear-gradient(100deg,rgba(139,105,255,.24),rgba(79,126,255,.12));
    border:1px solid rgba(151,124,255,.19);
}

.nav-icon {
    width:23px;
    text-align:center;
    font-size:17px;
}

.sidebar-bottom {
    margin-top:auto;
}

.profile {
    display:flex;
    align-items:center;
    gap:12px;
    padding:15px 10px;
    border-top:1px solid var(--border);
    margin-top:12px;
}

.avatar {
    width:38px;
    height:38px;
    display:grid;
    place-items:center;
    border-radius:12px;
    background:linear-gradient(135deg,#8865f6,#487fef);
    font-weight:800;
}

.profile-name {
    font-size:12px;
    font-weight:700;
}

.profile-role {
    color:var(--muted);
    font-size:10px;
    margin-top:4px;
}

/* MAIN */

.main {
    margin-left:260px;
    padding:30px 38px;
    max-width:1700px;
}

.topbar {
    display:flex;
    align-items:center;
    justify-content:space-between;
    margin-bottom:30px;
}

.page-heading {
    font-family:'Plus Jakarta Sans',sans-serif;
    font-size:25px;
    font-weight:800;
    letter-spacing:-.8px;
}

.page-subtitle {
    color:var(--muted);
    font-size:13px;
    margin-top:7px;
}

.date-box {
    background:var(--panel);
    border:1px solid var(--border);
    border-radius:12px;
    padding:11px 16px;
    color:#c6cde1;
    font-size:12px;
}

/* WELCOME */

.welcome {
    position:relative;
    overflow:hidden;
    padding:30px 32px;
    border-radius:19px;
    margin-bottom:27px;
    background:
        radial-gradient(circle at 85% 20%,rgba(159,128,255,.35),transparent 35%),
        linear-gradient(110deg,#28215b,#273a75 65%,#304c88);
    border:1px solid rgba(174,155,255,.2);
}

.welcome::after {
    content:"✦";
    position:absolute;
    right:9%;
    top:-45px;
    font-size:180px;
    color:rgba(255,255,255,.07);
}

.welcome h2 {
    font-family:'Plus Jakarta Sans',sans-serif;
    font-size:25px;
    font-weight:800;
    position:relative;
    z-index:1;
}

.welcome p {
    color:#d0d3f0;
    font-size:13px;
    margin-top:10px;
    position:relative;
    z-index:1;
}

.welcome-tag {
    display:inline-block;
    margin-top:19px;
    padding:8px 13px;
    border-radius:8px;
    background:rgba(255,255,255,.12);
    color:white;
    font-size:11px;
    font-weight:700;
    position:relative;
    z-index:1;
}

/* STATISTICS */

.section-heading {
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin:30px 0 17px;
}

.section-heading h3 {
    font-family:'Plus Jakarta Sans',sans-serif;
    font-size:16px;
}

.section-heading span {
    color:var(--muted);
    font-size:11px;
}

.stats-grid {
    display:grid;
    grid-template-columns:repeat(4,1fr);
    gap:17px;
}

.stat-card {
    position:relative;
    overflow:hidden;
    padding:22px;
    border-radius:16px;
    background:linear-gradient(145deg,#18223d,#111a30);
    border:1px solid var(--border);
    transition:.25s;
}

.stat-card:hover {
    transform:translateY(-4px);
    border-color:rgba(155,129,255,.4);
    box-shadow:0 12px 30px rgba(0,0,0,.2);
}

.stat-top {
    display:flex;
    justify-content:space-between;
    align-items:center;
}

.stat-icon {
    width:43px;
    height:43px;
    display:grid;
    place-items:center;
    border-radius:13px;
    font-size:20px;
}

.purple {background:rgba(146,113,255,.15);color:#ad94ff}
.blue {background:rgba(91,157,255,.15);color:#78b3ff}
.green {background:rgba(69,214,161,.13);color:#55e1ae}
.orange {background:rgba(255,184,107,.14);color:#ffc27f}

.stat-number {
    font-family:'Plus Jakarta Sans',sans-serif;
    font-size:34px;
    font-weight:800;
    margin-top:19px;
}

.stat-title {
    color:#aab5cf;
    font-size:12px;
    margin-top:5px;
}

.stat-link {
    display:inline-block;
    color:#a78bfa;
    font-size:11px;
    font-weight:700;
    margin-top:17px;
}

.stat-link:hover {
    color:white;
}

/* CONTENT PANELS */

.lower-grid {
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:18px;
    margin-top:23px;
}

.panel {
    background:var(--panel);
    border:1px solid var(--border);
    border-radius:16px;
    padding:23px;
    min-width:0;
}

.panel h3 {
    font-family:'Plus Jakarta Sans',sans-serif;
    font-size:15px;
    margin-bottom:20px;
}

.item {
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:12px;
    padding:14px 0;
    border-bottom:1px solid var(--border);
}

.item:last-child {
    border-bottom:none;
}

.item-title {
    font-size:12px;
    font-weight:600;
}

.item-subtitle {
    color:var(--muted);
    font-size:10px;
    margin-top:5px;
}

.item-icon {
    width:36px;
    height:36px;
    flex-shrink:0;
    display:grid;
    place-items:center;
    border-radius:11px;
    background:#202b48;
    font-size:16px;
}

.item-left {
    display:flex;
    align-items:center;
    gap:11px;
}

.empty {
    color:var(--muted);
    font-size:12px;
    padding:10px 0;
}

/* QUICK ACTIONS */

.quick-grid {
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:11px;
}

.quick-action {
    background:#1b2743;
    border:1px solid transparent;
    border-radius:12px;
    padding:16px;
    transition:.2s;
}

.quick-action:hover {
    background:#222e4d;
    border-color:rgba(146,113,255,.4);
    transform:translateY(-2px);
}

.quick-icon {
    font-size:21px;
    margin-bottom:12px;
}

.quick-title {
    font-size:12px;
    font-weight:700;
}

.quick-description {
    color:var(--muted);
    font-size:10px;
    margin-top:5px;
}

.footer {
    text-align:center;
    color:#65718e;
    font-size:10px;
    margin-top:32px;
    padding:15px;
}

/* RESPONSIVE */

@media(max-width:1150px) {
    .main {padding:25px}
    .stats-grid {grid-template-columns:repeat(2,1fr)}
}

@media(max-width:850px) {
    .sidebar {
        position:relative;
        width:100%;
        height:auto;
        padding:15px;
    }

    .brand {margin-bottom:20px}

    .sidebar nav {
        display:flex;
        flex-wrap:wrap;
        gap:5px;
    }

    .menu-label {width:100%}

    .nav-link {
        padding:10px;
        font-size:11px;
        margin:0;
    }

    .sidebar-bottom {margin-top:12px}

    .main {
        margin-left:0;
        padding:22px;
    }

    .lower-grid {grid-template-columns:1fr}
}

@media(max-width:500px) {
    .main {padding:16px}

    .topbar {
        align-items:flex-start;
        flex-direction:column;
        gap:15px;
    }

    .page-heading {font-size:21px}
    .welcome {padding:23px}
    .welcome h2 {font-size:20px}
    .stats-grid {grid-template-columns:1fr}
    .panel {padding:18px}
    .date-box {font-size:11px}
}
</style>
</head>

<body>

<!-- SIDEBAR -->

<aside class="sidebar">

    <div class="brand">
        <div class="brand-icon">U</div>
        <div class="brand-name">Uni<span>Sync</span></div>
    </div>

    <nav>
        <div class="menu-label">MAIN MENU</div>

        <a href="dashboard.php" class="nav-link active">
            <span class="nav-icon">⌂</span>
            Dashboard
        </a>

        <div class="menu-label" style="margin-top:27px;">TEACHING WORKSPACE</div>

        <a href="attendance.php" class="nav-link">
            <span class="nav-icon">◉</span>
            Manage Attendance
        </a>

        <a href="assignments.php" class="nav-link">
            <span class="nav-icon">▤</span>
            Create Assignments
        </a>

        <a href="submissions.php" class="nav-link">
            <span class="nav-icon">▣</span>
            Student Submissions
        </a>

        <a href="grading.php" class="nav-link">
            <span class="nav-icon">✓</span>
            Evaluate Assignments
        </a>

        <a href="insights.php" class="nav-link">
            <span class="nav-icon">◈</span>
            Faculty Insights
        </a>
    </nav>

    <div class="sidebar-bottom">
        <div class="menu-label">ACCOUNT</div>

        <a href="../logout.php" class="nav-link">
            <span class="nav-icon">⇥</span>
            Logout
        </a>

        <div class="profile">
            <div class="avatar">F</div>
            <div>
                <div class="profile-name"><?php echo $name; ?></div>
                <div class="profile-role">Faculty Member</div>
            </div>
        </div>
    </div>

</aside>

<!-- MAIN DASHBOARD -->

<main class="main">

    <header class="topbar">
        <div>
            <h1 class="page-heading">Faculty Workspace</h1>
            <p class="page-subtitle">Your teaching activities, organized in one place.</p>
        </div>

        <div class="date-box">
            ◷ &nbsp; <?php echo date('l, d F Y'); ?>
        </div>
    </header>

    <!-- WELCOME -->

    <section class="welcome">
        <h2>Welcome back, <?php echo $name; ?> 👋</h2>
        <p>Stay on top of your classes, assignments and student progress.</p>
        <div class="welcome-tag">✦ &nbsp; UNISYNC FACULTY WORKSPACE</div>
    </section>

    <!-- STATISTICS -->

    <div class="section-heading">
        <h3>Teaching Overview</h3>
        <span>Live database statistics</span>
    </div>

    <section class="stats-grid">

        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-icon purple">▤</div>
                <span style="color:#ad94ff;font-size:10px;">SUBJECTS</span>
            </div>
            <div class="stat-number"><?php echo $subjects; ?></div>
            <div class="stat-title">Assigned subjects</div>
            <a href="insights.php" class="stat-link">View insights →</a>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-icon blue">▣</div>
                <span style="color:#78b3ff;font-size:10px;">ASSIGNMENTS</span>
            </div>
            <div class="stat-number"><?php echo $assignments; ?></div>
            <div class="stat-title">Assignments created</div>
            <a href="assignments.php" class="stat-link">Manage assignments →</a>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-icon green">↗</div>
                <span style="color:#55e1ae;font-size:10px;">SUBMISSIONS</span>
            </div>
            <div class="stat-number"><?php echo $submissions; ?></div>
            <div class="stat-title">Student submissions received</div>
            <a href="submissions.php" class="stat-link">View submissions →</a>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-icon orange">◷</div>
                <span style="color:#ffc27f;font-size:10px;">PENDING</span>
            </div>
            <div class="stat-number"><?php echo $pending; ?></div>
            <div class="stat-title">Pending evaluations</div>
            <a href="grading.php" class="stat-link">Start evaluating →</a>
        </div>

    </section>

    <!-- RECENT ACTIVITY -->

    <section class="lower-grid">

        <div class="panel">
            <h3>Recent Assignments</h3>

            <?php if ($recent && $recent->num_rows > 0): ?>

                <?php while($a = $recent->fetch_assoc()): ?>

                <div class="item">
                    <div class="item-left">
                        <div class="item-icon">▤</div>
                        <div>
                            <div class="item-title">
                                <?php echo htmlspecialchars($a['title'], ENT_QUOTES, 'UTF-8'); ?>
                            </div>
                            <div class="item-subtitle">
                                Due:
                                <?php echo !empty($a['due_date']) ? date('d M Y', strtotime($a['due_date'])) : 'Not specified'; ?>
                            </div>
                        </div>
                    </div>
                    <span style="color:#a78bfa;font-size:11px;">Assignment</span>
                </div>

                <?php endwhile; ?>

            <?php else: ?>

                <p class="empty">No assignments created yet.</p>

            <?php endif; ?>

        </div>

        <div class="panel">
            <h3>Today's Teaching Schedule</h3>

            <?php if ($timetable && $timetable->num_rows > 0): ?>

                <?php while($t = $timetable->fetch_assoc()): ?>

                <div class="item">
                    <div class="item-left">
                        <div class="item-icon">◷</div>
                        <div>
                            <div class="item-title">
                                <?php echo htmlspecialchars($t['subject_name'], ENT_QUOTES, 'UTF-8'); ?>
                            </div>
                            <div class="item-subtitle">
                                <?php echo date('h:i A', strtotime($t['start_time'])); ?>
                                -
                                <?php echo date('h:i A', strtotime($t['end_time'])); ?>
                            </div>
                        </div>
                    </div>

                    <span style="color:#55e1ae;font-size:11px;">
                        <?php echo htmlspecialchars($t['room'] ?? 'Room not set', ENT_QUOTES, 'UTF-8'); ?>
                    </span>
                </div>

                <?php endwhile; ?>

            <?php else: ?>

                <p class="empty">No classes scheduled for today.</p>

            <?php endif; ?>

        </div>

    </section>

    <!-- QUICK ACTIONS -->

    <div class="section-heading">
        <h3>Quick Actions</h3>
        <span>Frequently used tools</span>
    </div>

    <section class="quick-grid">

        <a href="attendance.php" class="quick-action">
            <div class="quick-icon">◉</div>
            <div class="quick-title">Mark Attendance</div>
            <div class="quick-description">Record student attendance</div>
        </a>

        <a href="assignments.php" class="quick-action">
            <div class="quick-icon">▤</div>
            <div class="quick-title">Create Assignment</div>
            <div class="quick-description">Publish a new assignment</div>
        </a>

        <a href="submissions.php" class="quick-action">
            <div class="quick-icon">▣</div>
            <div class="quick-title">Review Submissions</div>
            <div class="quick-description">Check student work</div>
        </a>

        <a href="grading.php" class="quick-action">
            <div class="quick-icon">✓</div>
            <div class="quick-title">Evaluate Work</div>
            <div class="quick-description">Give marks and feedback</div>
        </a>

    </section>

    <footer class="footer">
        UniSync © <?php echo date('Y'); ?> | Smart Academic Ecosystem
    </footer>

</main>

</body>
</html>
```