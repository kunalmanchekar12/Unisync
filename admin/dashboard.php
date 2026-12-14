```php
<?php
require_once "../config/database.php";
require_once "../includes/auth.php";
requireRole("admin");

$name = htmlspecialchars($_SESSION['name'] ?? 'Admin', ENT_QUOTES, 'UTF-8');

function getCount($conn, $sql) {
    $result = $conn->query($sql);
    if (!$result) return 0;
    $row = $result->fetch_assoc();
    return (int)($row['total'] ?? 0);
}

$students = getCount($conn, "SELECT COUNT(*) AS total FROM users WHERE role='student'");
$faculty = getCount($conn, "SELECT COUNT(*) AS total FROM users WHERE role='faculty'");
$admins = getCount($conn, "SELECT COUNT(*) AS total FROM users WHERE role='admin'");
$departments = getCount($conn, "SELECT COUNT(*) AS total FROM departments");
$subjects = getCount($conn, "SELECT COUNT(*) AS total FROM subjects");
$timetable = getCount($conn, "SELECT COUNT(*) AS total FROM timetable");

$totalUsers = $students + $faculty + $admins;
$today = date('l, d F Y');
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>UniSync | Admin Control Center</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">

<style>
:root {
    --bg: #090d1b;
    --sidebar: #0e1427;
    --panel: #141c33;
    --panel-light: #192440;
    --border: rgba(160,175,220,.12);
    --text: #f4f5ff;
    --muted: #8995b5;
    --purple: #9271ff;
    --blue: #5b9dff;
    --green: #45d6a1;
    --orange: #ffb86b;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    background: var(--bg);
    color: var(--text);
    font-family: 'DM Sans', sans-serif;
    min-height: 100vh;
}

a {
    text-decoration: none;
    color: inherit;
}

/* SIDEBAR */

.sidebar {
    width: 260px;
    height: 100vh;
    position: fixed;
    left: 0;
    top: 0;
    padding: 28px 18px;
    background: var(--sidebar);
    border-right: 1px solid var(--border);
    display: flex;
    flex-direction: column;
    z-index: 10;
}

.brand {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 0 10px;
    margin-bottom: 45px;
}

.brand-icon {
    width: 43px;
    height: 43px;
    border-radius: 14px;
    display: grid;
    place-items: center;
    font-size: 22px;
    font-weight: 800;
    background: linear-gradient(135deg,#9471ff,#4d83ff);
    box-shadow: 0 5px 25px rgba(115,93,255,.3);
}

.brand-name {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 22px;
    font-weight: 800;
    letter-spacing: -.7px;
}

.brand-name span {
    color: #a58aff;
}

.menu-label {
    color: #65718e;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1.7px;
    padding: 0 12px;
    margin-bottom: 13px;
}

.nav-link {
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 13px 14px;
    margin-bottom: 6px;
    border-radius: 11px;
    color: #a6b0ca;
    font-size: 13px;
    font-weight: 600;
    transition: .25s;
}

.nav-link:hover {
    background: rgba(146,113,255,.1);
    color: white;
    transform: translateX(3px);
}

.nav-link.active {
    color: white;
    background: linear-gradient(100deg,rgba(139,105,255,.24),rgba(79,126,255,.12));
    border: 1px solid rgba(151,124,255,.19);
}

.nav-icon {
    width: 23px;
    text-align: center;
    font-size: 17px;
}

.sidebar-bottom {
    margin-top: auto;
}

.admin-profile {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 15px 10px;
    border-top: 1px solid var(--border);
    margin-bottom: 10px;
}

.avatar {
    width: 38px;
    height: 38px;
    display: grid;
    place-items: center;
    border-radius: 12px;
    background: linear-gradient(135deg,#8865f6,#487fef);
    font-weight: 800;
}

.profile-name {
    font-size: 12px;
    font-weight: 700;
}

.profile-role {
    color: var(--muted);
    font-size: 10px;
    margin-top: 4px;
}

/* MAIN CONTENT */

.main {
    margin-left: 260px;
    padding: 30px 38px;
    max-width: 1700px;
}

.topbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 30px;
}

.page-heading {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 25px;
    font-weight: 800;
    letter-spacing: -.8px;
}

.page-subtitle {
    color: var(--muted);
    font-size: 13px;
    margin-top: 7px;
}

.date-box {
    background: var(--panel);
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 11px 16px;
    color: #c6cde1;
    font-size: 12px;
}

/* WELCOME BANNER */

.welcome {
    position: relative;
    overflow: hidden;
    padding: 30px 32px;
    border-radius: 19px;
    margin-bottom: 27px;
    background:
        radial-gradient(circle at 85% 20%,rgba(159,128,255,.35),transparent 35%),
        linear-gradient(110deg,#28215b,#273a75 65%,#304c88);
    border: 1px solid rgba(174,155,255,.2);
}

.welcome::after {
    content: "✦";
    position: absolute;
    right: 9%;
    top: -45px;
    font-size: 180px;
    color: rgba(255,255,255,.07);
}

.welcome h2 {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 25px;
    font-weight: 800;
    position: relative;
    z-index: 1;
}

.welcome p {
    color: #d0d3f0;
    font-size: 13px;
    margin-top: 10px;
    position: relative;
    z-index: 1;
}

.welcome-tag {
    display: inline-block;
    margin-top: 19px;
    padding: 8px 13px;
    border-radius: 8px;
    background: rgba(255,255,255,.12);
    color: white;
    font-size: 11px;
    font-weight: 700;
    position: relative;
    z-index: 1;
}

/* STATISTICS */

.section-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin: 30px 0 17px;
}

.section-heading h3 {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 16px;
}

.section-heading span {
    color: var(--muted);
    font-size: 11px;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(3,1fr);
    gap: 17px;
}

.stat-card {
    position: relative;
    overflow: hidden;
    padding: 22px;
    border-radius: 16px;
    background: linear-gradient(145deg,#18223d,#111a30);
    border: 1px solid var(--border);
    transition: .25s;
}

.stat-card:hover {
    transform: translateY(-4px);
    border-color: rgba(155,129,255,.4);
    box-shadow: 0 12px 30px rgba(0,0,0,.2);
}

.stat-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.stat-icon {
    width: 43px;
    height: 43px;
    display: grid;
    place-items: center;
    border-radius: 13px;
    font-size: 20px;
}

.purple { background: rgba(146,113,255,.15); color: #ad94ff; }
.blue { background: rgba(91,157,255,.15); color: #78b3ff; }
.green { background: rgba(69,214,161,.13); color: #55e1ae; }
.orange { background: rgba(255,184,107,.14); color: #ffc27f; }

.stat-number {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 34px;
    font-weight: 800;
    margin-top: 19px;
}

.stat-title {
    color: #aab5cf;
    font-size: 12px;
    margin-top: 5px;
}

.stat-link {
    display: inline-block;
    color: #a78bfa;
    font-size: 11px;
    font-weight: 700;
    margin-top: 17px;
}

.stat-link:hover {
    color: white;
}

/* LOWER SECTION */

.lower-grid {
    display: grid;
    grid-template-columns: 1.2fr .8fr;
    gap: 18px;
    margin-top: 23px;
}

.panel {
    background: var(--panel);
    border: 1px solid var(--border);
    border-radius: 16px;
    padding: 23px;
}

.panel h3 {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 15px;
    margin-bottom: 20px;
}

.overview-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 14px 0;
    border-bottom: 1px solid var(--border);
}

.overview-item:last-child {
    border-bottom: none;
}

.overview-left {
    display: flex;
    align-items: center;
    gap: 12px;
}

.overview-icon {
    width: 37px;
    height: 37px;
    display: grid;
    place-items: center;
    border-radius: 11px;
    background: var(--panel-light);
    font-size: 16px;
}

.overview-name {
    font-size: 12px;
    font-weight: 600;
}

.overview-description {
    color: var(--muted);
    font-size: 10px;
    margin-top: 4px;
}

.overview-value {
    font-size: 16px;
    font-weight: 800;
    color: #c5b5ff;
}

/* QUICK ACTIONS */

.action-list {
    display: grid;
    gap: 11px;
}

.action {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 14px;
    border-radius: 11px;
    background: #1b2743;
    border: 1px solid transparent;
    transition: .2s;
}

.action:hover {
    border-color: rgba(146,113,255,.4);
    background: #222e4d;
}

.action-left {
    display: flex;
    align-items: center;
    gap: 11px;
}

.action-icon {
    font-size: 19px;
}

.action-title {
    font-size: 12px;
    font-weight: 700;
}

.action-arrow {
    color: #a78bfa;
    font-size: 17px;
}

.footer {
    text-align: center;
    color: #65718e;
    font-size: 10px;
    margin-top: 32px;
    padding: 15px;
}

/* RESPONSIVE */

@media(max-width:1100px) {
    .main { padding: 25px; }
    .stats-grid { grid-template-columns: repeat(2,1fr); }
}

@media(max-width:850px) {
    .sidebar {
        position: relative;
        width: 100%;
        height: auto;
        padding: 15px;
    }

    .brand { margin-bottom: 20px; }

    .sidebar nav {
        display: flex;
        flex-wrap: wrap;
        gap: 5px;
    }

    .menu-label { width: 100%; }

    .nav-link {
        padding: 10px;
        font-size: 11px;
        margin: 0;
    }

    .sidebar-bottom { margin-top: 12px; }

    .admin-profile { padding-bottom: 0; }

    .main {
        margin-left: 0;
        padding: 22px;
    }

    .lower-grid { grid-template-columns: 1fr; }
}

@media(max-width:500px) {
    .main { padding: 16px; }

    .topbar {
        align-items: flex-start;
        flex-direction: column;
        gap: 15px;
    }

    .page-heading { font-size: 21px; }

    .welcome { padding: 23px; }
    .welcome h2 { font-size: 20px; }

    .stats-grid { grid-template-columns: 1fr; }

    .stat-card { padding: 20px; }

    .panel { padding: 18px; }

    .date-box { font-size: 11px; }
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

        <div class="menu-label" style="margin-top:27px;">MANAGEMENT</div>

        <a href="users.php" class="nav-link">
            <span class="nav-icon">♙</span>
            User Management
        </a>

        <a href="departments.php" class="nav-link">
            <span class="nav-icon">▦</span>
            Departments
        </a>

        <a href="subjects.php" class="nav-link">
            <span class="nav-icon">▤</span>
            Subjects
        </a>

        <a href="timetable.php" class="nav-link">
            <span class="nav-icon">◷</span>
            Timetable
        </a>
    </nav>

    <div class="sidebar-bottom">
        <div class="menu-label">ACCOUNT</div>

        <a href="../logout.php" class="nav-link">
            <span class="nav-icon">⇥</span>
            Logout
        </a>

        <div class="admin-profile">
            <div class="avatar">A</div>
            <div>
                <div class="profile-name"><?php echo $name; ?></div>
                <div class="profile-role">System Administrator</div>
            </div>
        </div>
    </div>

</aside>

<!-- MAIN DASHBOARD -->

<main class="main">

    <header class="topbar">
        <div>
            <h1 class="page-heading">Admin Control Center</h1>
            <p class="page-subtitle">Your institution, organized in one place.</p>
        </div>

        <div class="date-box">
            ◷ &nbsp; <?php echo $today; ?>
        </div>
    </header>

    <!-- WELCOME -->

    <section class="welcome">
        <h2>Welcome back, <?php echo $name; ?> 👋</h2>
        <p>Manage your academic ecosystem and keep everything running smoothly.</p>
        <div class="welcome-tag">✦ &nbsp; UNISYNC ADMINISTRATOR PORTAL</div>
    </section>

    <!-- STATISTICS -->

    <div class="section-heading">
        <h3>Institution Overview</h3>
        <span>Live database statistics</span>
    </div>

    <section class="stats-grid">

        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-icon purple">♙</div>
                <span style="color:#a78bfa;font-size:11px;">STUDENTS</span>
            </div>
            <div class="stat-number"><?php echo $students; ?></div>
            <div class="stat-title">Registered students</div>
            <a href="users.php" class="stat-link">Manage students →</a>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-icon blue">♟</div>
                <span style="color:#78b3ff;font-size:11px;">FACULTY</span>
            </div>
            <div class="stat-number"><?php echo $faculty; ?></div>
            <div class="stat-title">Teaching staff members</div>
            <a href="users.php" class="stat-link">Manage faculty →</a>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-icon orange">⚙</div>
                <span style="color:#ffc27f;font-size:11px;">ADMINS</span>
            </div>
            <div class="stat-number"><?php echo $admins; ?></div>
            <div class="stat-title">System administrators</div>
            <a href="users.php" class="stat-link">Manage users →</a>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-icon green">▦</div>
                <span style="color:#55e1ae;font-size:11px;">DEPARTMENTS</span>
            </div>
            <div class="stat-number"><?php echo $departments; ?></div>
            <div class="stat-title">Academic departments</div>
            <a href="departments.php" class="stat-link">View departments →</a>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-icon purple">▤</div>
                <span style="color:#a78bfa;font-size:11px;">SUBJECTS</span>
            </div>
            <div class="stat-number"><?php echo $subjects; ?></div>
            <div class="stat-title">Available subjects</div>
            <a href="subjects.php" class="stat-link">Manage subjects →</a>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-icon blue">◷</div>
                <span style="color:#78b3ff;font-size:11px;">TIMETABLE</span>
            </div>
            <div class="stat-number"><?php echo $timetable; ?></div>
            <div class="stat-title">Scheduled class entries</div>
            <a href="timetable.php" class="stat-link">Manage timetable →</a>
        </div>

    </section>

    <!-- LOWER DASHBOARD -->

    <section class="lower-grid">

        <div class="panel">
            <h3>Academic Ecosystem Overview</h3>

            <div class="overview-item">
                <div class="overview-left">
                    <div class="overview-icon">♙</div>
                    <div>
                        <div class="overview-name">Total Registered Users</div>
                        <div class="overview-description">Students, faculty and administrators</div>
                    </div>
                </div>
                <div class="overview-value"><?php echo $totalUsers; ?></div>
            </div>

            <div class="overview-item">
                <div class="overview-left">
                    <div class="overview-icon">▦</div>
                    <div>
                        <div class="overview-name">Academic Departments</div>
                        <div class="overview-description">Departments in the system</div>
                    </div>
                </div>
                <div class="overview-value"><?php echo $departments; ?></div>
            </div>

            <div class="overview-item">
                <div class="overview-left">
                    <div class="overview-icon">▤</div>
                    <div>
                        <div class="overview-name">Academic Subjects</div>
                        <div class="overview-description">Subjects available in UniSync</div>
                    </div>
                </div>
                <div class="overview-value"><?php echo $subjects; ?></div>
            </div>

            <div class="overview-item">
                <div class="overview-left">
                    <div class="overview-icon">◷</div>
                    <div>
                        <div class="overview-name">Timetable Entries</div>
                        <div class="overview-description">Scheduled academic sessions</div>
                    </div>
                </div>
                <div class="overview-value"><?php echo $timetable; ?></div>
            </div>

        </div>

        <div class="panel">
            <h3>Quick Management</h3>

            <div class="action-list">

                <a href="users.php" class="action">
                    <div class="action-left">
                        <span class="action-icon">♙</span>
                        <span class="action-title">Manage Users</span>
                    </div>
                    <span class="action-arrow">→</span>
                </a>

                <a href="departments.php" class="action">
                    <div class="action-left">
                        <span class="action-icon">▦</span>
                        <span class="action-title">Manage Departments</span>
                    </div>
                    <span class="action-arrow">→</span>
                </a>

                <a href="subjects.php" class="action">
                    <div class="action-left">
                        <span class="action-icon">▤</span>
                        <span class="action-title">Manage Subjects</span>
                    </div>
                    <span class="action-arrow">→</span>
                </a>

                <a href="timetable.php" class="action">
                    <div class="action-left">
                        <span class="action-icon">◷</span>
                        <span class="action-title">Manage Timetable</span>
                    </div>
                    <span class="action-arrow">→</span>
                </a>

            </div>
        </div>

    </section>

    <footer class="footer">
        UniSync © <?php echo date('Y'); ?> | Smart Academic Ecosystem
    </footer>

</main>

</body>
</html>
```