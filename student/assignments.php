
<?php
require_once "../config/database.php";
require_once "../includes/auth.php";

requireRole("student");

$student_id = (int)$_SESSION["user_id"];
$studentName = htmlspecialchars($_SESSION["name"] ?? "Student");
$message = "";
$messageType = "success";

// Handle assignment submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $assignment_id = (int)($_POST["assignment_id"] ?? 0);
    $submission_text = trim($_POST["submission_text"] ?? "");

    if ($submission_text === "") {
        $message = "Please enter your assignment answer.";
        $messageType = "error";
    } else {
        $check = $conn->prepare("
            SELECT id FROM assignments
            WHERE id = ? AND due_date >= CURDATE()
        ");
        $check->bind_param("i", $assignment_id);
        $check->execute();

        if ($check->get_result()->num_rows === 0) {
            $message = "Assignment not found or deadline has passed.";
            $messageType = "error";
        } else {
            $stmt = $conn->prepare("
                INSERT INTO assignment_submissions
                (assignment_id, student_id, submission_text)
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE
                submission_text = VALUES(submission_text),
                submitted_at = CURRENT_TIMESTAMP
            ");

            $stmt->bind_param(
                "iis",
                $assignment_id,
                $student_id,
                $submission_text
            );

            if ($stmt->execute()) {
                $message = "Assignment submitted successfully!";
                $messageType = "success";
            } else {
                $message = "Error submitting assignment.";
                $messageType = "error";
            }
        }
    }
}

// Fetch assignments
$sql = $conn->prepare("
    SELECT
        a.*,
        s.subject_name,
        sub.id AS submission_id,
        sub.submitted_at,
        sub.submission_text
    FROM assignments a
    JOIN subjects s ON a.subject_id = s.id
    LEFT JOIN assignment_submissions sub
        ON a.id = sub.assignment_id
        AND sub.student_id = ?
    ORDER BY a.due_date ASC
");

$sql->bind_param("i", $student_id);
$sql->execute();
$assignments = $sql->get_result();

$assignmentList = [];
$total = 0;
$submitted = 0;
$pending = 0;
$overdue = 0;

while ($row = $assignments->fetch_assoc()) {
    $total++;

    if (!empty($row["submission_id"])) {
        $submitted++;
        $row["status"] = "submitted";
    } elseif ($row["due_date"] < date("Y-m-d")) {
        $overdue++;
        $row["status"] = "overdue";
    } else {
        $pending++;
        $row["status"] = "pending";
    }

    $assignmentList[] = $row;
}

$completion = $total > 0
    ? round(($submitted / $total) * 100)
    : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Assignments | UniSync</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">

<style>
:root {
    --bg: #080d1b;
    --sidebar: #0e1426;
    --panel: #151e34;
    --panel-light: #1b2540;
    --border: rgba(151, 165, 210, .13);
    --text: #f4f5ff;
    --muted: #929dbb;
    --purple: #9874ff;
    --blue: #5c9dff;
    --green: #36d6a0;
    --orange: #ffb86b;
    --red: #ff7185;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'DM Sans', sans-serif;
    background: var(--bg);
    color: var(--text);
    min-height: 100vh;
}

button, input, textarea {
    font: inherit;
}

.app {
    min-height: 100vh;
}

.sidebar {
    width: 218px;
    position: fixed;
    inset: 0 auto 0 0;
    background: var(--sidebar);
    border-right: 1px solid var(--border);
    padding: 25px 13px;
    display: flex;
    flex-direction: column;
    z-index: 10;
}

.brand {
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 0 8px;
    margin-bottom: 42px;
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 19px;
    font-weight: 800;
}

.brand-icon {
    width: 37px;
    height: 37px;
    display: grid;
    place-items: center;
    border-radius: 12px;
    background: linear-gradient(135deg, #a68aff, #547dff);
    box-shadow: 0 0 22px rgba(139, 108, 255, .35);
}

.brand span:last-child {
    background: linear-gradient(90deg, white, #a995ff);
    -webkit-background-clip: text;
    color: transparent;
}

.nav-heading {
    color: #707d9f;
    font-size: 9px;
    letter-spacing: 1.6px;
    font-weight: 700;
    padding: 0 11px;
    margin: 15px 0 10px;
}

.nav-link {
    display: flex;
    align-items: center;
    gap: 12px;
    text-decoration: none;
    color: #aab4d0;
    font-size: 12px;
    font-weight: 600;
    padding: 12px 13px;
    border-radius: 11px;
    margin-bottom: 5px;
    transition: .25s;
}

.nav-link:hover {
    color: white;
    background: rgba(142, 112, 255, .12);
}

.nav-link.active {
    color: white;
    background: linear-gradient(110deg, rgba(133, 101, 255, .27), rgba(73, 113, 220, .14));
    border: 1px solid rgba(160, 135, 255, .25);
    box-shadow: 0 5px 22px rgba(88, 69, 180, .12);
}

.nav-icon {
    width: 17px;
    text-align: center;
    font-size: 15px;
}

.sidebar-bottom {
    margin-top: auto;
}

.profile {
    display: flex;
    align-items: center;
    gap: 10px;
    border-top: 1px solid var(--border);
    padding: 17px 8px 0;
    margin-top: 15px;
}

.avatar {
    width: 35px;
    height: 35px;
    display: grid;
    place-items: center;
    border-radius: 11px;
    background: linear-gradient(135deg, #a17bff, #537dff);
    font-weight: 800;
}

.profile-name {
    font-size: 11px;
    font-weight: 700;
}

.profile-role {
    color: var(--muted);
    font-size: 9px;
    margin-top: 3px;
}

.main {
    margin-left: 218px;
    padding: 32px;
    max-width: 1800px;
}

.topbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    margin-bottom: 30px;
}

.page-title {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 25px;
    font-weight: 800;
}

.page-subtitle {
    color: var(--muted);
    font-size: 12px;
    margin-top: 7px;
}

.top-actions {
    display: flex;
    align-items: center;
    gap: 12px;
}

.date-pill {
    padding: 11px 15px;
    border: 1px solid var(--border);
    background: var(--panel);
    border-radius: 12px;
    color: #cbd3eb;
    font-size: 11px;
}

.welcome {
    padding: 25px 28px;
    border: 1px solid rgba(172, 143, 255, .3);
    border-radius: 18px;
    background:
        radial-gradient(circle at 90% 20%, rgba(167, 144, 255, .3), transparent 30%),
        linear-gradient(110deg, #29245f, #293d80 65%, #455da5);
    margin-bottom: 28px;
    position: relative;
    overflow: hidden;
}

.welcome h2 {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 21px;
    margin-bottom: 8px;
}

.welcome p {
    color: #d5d8f5;
    font-size: 12px;
}

.welcome-tag {
    display: inline-block;
    margin-top: 17px;
    background: rgba(255,255,255,.12);
    border: 1px solid rgba(255,255,255,.08);
    border-radius: 8px;
    padding: 8px 11px;
    font-size: 9px;
    font-weight: 800;
    letter-spacing: .4px;
}

.welcome-shape {
    position: absolute;
    right: 7%;
    top: 2px;
    font-size: 105px;
    color: rgba(255,255,255,.10);
}

.section-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    margin: 27px 0 15px;
}

.section-heading h3 {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 14px;
}

.section-note {
    color: var(--muted);
    font-size: 10px;
}

.stats {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
}

.stat-card {
    background: linear-gradient(145deg, #18223b, #121b30);
    border: 1px solid var(--border);
    border-radius: 15px;
    padding: 19px;
    min-width: 0;
    transition: .25s;
}

.stat-card:hover, .assignment-card:hover {
    transform: translateY(-3px);
    border-color: rgba(153, 122, 255, .4);
    box-shadow: 0 10px 28px rgba(0,0,0,.16);
}

.stat-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}

.stat-icon {
    width: 37px;
    height: 37px;
    display: grid;
    place-items: center;
    border-radius: 11px;
    font-size: 16px;
}

.purple-bg { background: rgba(157, 119, 255, .16); color: #b69aff; }
.orange-bg { background: rgba(255, 183, 105, .15); color: var(--orange); }
.green-bg { background: rgba(54, 214, 160, .14); color: var(--green); }
.blue-bg { background: rgba(92, 157, 255, .15); color: var(--blue); }

.stat-label {
    font-size: 9px;
    font-weight: 800;
    color: var(--muted);
    letter-spacing: .5px;
}

.stat-number {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 28px;
    font-weight: 800;
    margin-top: 16px;
}

.stat-caption {
    font-size: 10px;
    color: var(--muted);
    margin-top: 4px;
}

.content-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
    margin-top: 18px;
}

.panel {
    background: var(--panel);
    border: 1px solid var(--border);
    border-radius: 16px;
    padding: 21px;
    min-width: 0;
}

.panel-title {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 13px;
    font-weight: 800;
    margin-bottom: 18px;
}

.progress-number {
    font-size: 29px;
    font-weight: 800;
    color: #aa8cff;
    margin-bottom: 13px;
}

.progress-track {
    width: 100%;
    height: 8px;
    background: #293550;
    border-radius: 20px;
    overflow: hidden;
}

.progress-fill {
    height: 100%;
    border-radius: 20px;
    background: linear-gradient(90deg, #9a6bff, #579bff);
}

.progress-footer {
    display: flex;
    justify-content: space-between;
    color: var(--muted);
    font-size: 10px;
    margin-top: 10px;
}

.toolbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
    margin-bottom: 16px;
}

.search {
    background: #0e172b;
    border: 1px solid var(--border);
    border-radius: 10px;
    color: white;
    padding: 11px 14px;
    outline: none;
    min-width: 210px;
    font-size: 11px;
}

.search:focus, textarea:focus {
    border-color: var(--purple);
    box-shadow: 0 0 0 3px rgba(152,116,255,.1);
}

.filters {
    display: flex;
    gap: 7px;
    flex-wrap: wrap;
}

.filter-btn {
    background: #202b45;
    color: #aeb9d5;
    border: 1px solid var(--border);
    border-radius: 9px;
    padding: 9px 12px;
    font-size: 10px;
    cursor: pointer;
    transition: .2s;
}

.filter-btn.active, .filter-btn:hover {
    background: rgba(151, 113, 255, .2);
    border-color: rgba(151, 113, 255, .4);
    color: white;
}

.assignment-list {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 15px;
}

.assignment-card {
    background: linear-gradient(145deg, #18223b, #121b30);
    border: 1px solid var(--border);
    border-radius: 15px;
    padding: 20px;
    min-width: 0;
    transition: .25s;
}

.assignment-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 10px;
}

.assignment-title {
    font-size: 14px;
    font-weight: 800;
    line-height: 1.5;
    overflow-wrap: anywhere;
}

.subject {
    color: #ad91ff;
    font-size: 10px;
    font-weight: 700;
    margin-top: 7px;
}

.status {
    padding: 6px 9px;
    border-radius: 20px;
    font-size: 9px;
    font-weight: 800;
    white-space: nowrap;
}

.status-submitted {
    color: var(--green);
    background: rgba(54,214,160,.12);
}

.status-pending {
    color: var(--orange);
    background: rgba(255,184,107,.12);
}

.status-overdue {
    color: var(--red);
    background: rgba(255,113,133,.12);
}

.assignment-description {
    color: #aab5d0;
    font-size: 11px;
    line-height: 1.7;
    margin: 15px 0;
    overflow-wrap: anywhere;
}

.assignment-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 14px;
    color: var(--muted);
    font-size: 10px;
    margin-bottom: 15px;
}

.answer-label {
    display: block;
    color: #d9def0;
    font-size: 11px;
    font-weight: 700;
    margin-bottom: 8px;
}

textarea {
    width: 100%;
    min-height: 105px;
    resize: vertical;
    padding: 12px;
    background: #0c1528;
    border: 1px solid var(--border);
    border-radius: 10px;
    color: white;
    outline: none;
    font-size: 11px;
    line-height: 1.6;
}

textarea::placeholder, .search::placeholder {
    color: #697797;
}

.submit-btn {
    margin-top: 11px;
    width: 100%;
    padding: 11px 15px;
    border: 0;
    border-radius: 10px;
    color: white;
    font-size: 11px;
    font-weight: 800;
    cursor: pointer;
    background: linear-gradient(100deg, #8b65f7, #527ff5);
    box-shadow: 0 5px 18px rgba(117, 93, 245, .2);
    transition: .2s;
}

.submit-btn:hover {
    filter: brightness(1.13);
    transform: translateY(-1px);
}

.submission-info {
    border: 1px solid rgba(54,214,160,.2);
    background: rgba(54,214,160,.07);
    padding: 12px;
    border-radius: 10px;
    color: var(--green);
    font-size: 10px;
    line-height: 1.7;
}

.submission-answer {
    color: #b8c5dc;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
    margin-top: 8px;
}

.message {
    padding: 13px 16px;
    border-radius: 11px;
    margin-bottom: 17px;
    font-size: 12px;
    font-weight: 600;
}

.message.success {
    background: rgba(54,214,160,.1);
    color: var(--green);
    border: 1px solid rgba(54,214,160,.2);
}

.message.error {
    background: rgba(255,113,133,.1);
    color: var(--red);
    border: 1px solid rgba(255,113,133,.2);
}

.empty {
    grid-column: 1 / -1;
    text-align: center;
    padding: 45px 20px;
    color: var(--muted);
    background: var(--panel);
    border: 1px dashed rgba(151,165,210,.2);
    border-radius: 15px;
}

.empty-icon {
    font-size: 32px;
    margin-bottom: 12px;
}

.empty h3 {
    color: white;
    font-size: 14px;
    margin-bottom: 7px;
}

.empty p {
    font-size: 11px;
}

.no-results {
    display: none;
    color: var(--muted);
    text-align: center;
    padding: 25px;
    font-size: 12px;
}

@media(max-width: 1100px) {
    .stats {
        grid-template-columns: repeat(2, 1fr);
    }
    .assignment-list {
        grid-template-columns: 1fr;
    }
}

@media(max-width: 750px) {
    .sidebar {
        width: 100%;
        height: auto;
        position: relative;
        padding: 13px;
    }
    .brand {
        margin-bottom: 10px;
    }
    .nav-heading, .sidebar-bottom, .sidebar .nav-link:not(.active) {
        display: none;
    }
    .sidebar .nav-link.active {
        display: flex;
    }
    .main {
        margin-left: 0;
        padding: 20px 15px;
    }
    .content-grid {
        grid-template-columns: 1fr;
    }
    .topbar {
        align-items: flex-start;
    }
    .date-pill {
        display: none;
    }
    .welcome-shape {
        right: 2%;
        font-size: 65px;
    }
}

@media(max-width: 420px) {
    .stats {
        grid-template-columns: 1fr 1fr;
        gap: 9px;
    }
    .stat-card {
        padding: 13px;
    }
    .stat-number {
        font-size: 23px;
    }
    .page-title {
        font-size: 21px;
    }
    .welcome {
        padding: 20px;
    }
    .toolbar {
        align-items: stretch;
    }
    .search {
        width: 100%;
    }
}
</style>
</head>

<body>

<div class="app">

<aside class="sidebar">

    <div class="brand">
        <div class="brand-icon">U</div>
        <span>UniSync</span>
    </div>

    <div class="nav-heading">MAIN MENU</div>

    <a href="dashboard.php" class="nav-link">
        <span class="nav-icon">⌂</span> Dashboard
    </a>

    <div class="nav-heading">MY ACADEMICS</div>

    <a href="timetable.php" class="nav-link">
        <span class="nav-icon">◷</span> My Timetable
    </a>

    <a href="assignments.php" class="nav-link active">
        <span class="nav-icon">▤</span> Assignments
    </a>

    <a href="attendance.php" class="nav-link">
        <span class="nav-icon">◉</span> My Attendance
    </a>

    <a href="grades.php" class="nav-link">
        <span class="nav-icon">✓</span> My Grades
    </a>

    <a href="planner.php" class="nav-link">
        <span class="nav-icon">▦</span> Smart Planner
    </a>

    <a href="practicals.php" class="nav-link">
        <span class="nav-icon">♧</span> Practical Tracker
    </a>

    <div class="sidebar-bottom">

        <div class="nav-heading">ACCOUNT</div>

        <a href="../logout.php" class="nav-link">
            <span class="nav-icon">⇥</span> Logout
        </a>

        <div class="profile">
            <div class="avatar">
                <?php echo strtoupper(substr($studentName, 0, 1)); ?>
            </div>
            <div>
                <div class="profile-name"><?php echo $studentName; ?></div>
                <div class="profile-role">Student Account</div>
            </div>
        </div>

    </div>

</aside>

<main class="main">

    <header class="topbar">
        <div>
            <h1 class="page-title">My Assignments</h1>
            <p class="page-subtitle">
                Manage your academic tasks and stay ahead of deadlines.
            </p>
        </div>

        <div class="top-actions">
            <div class="date-pill">
                ◷ &nbsp; <?php echo date("l, d F Y"); ?>
            </div>
        </div>
    </header>

    <section class="welcome">
        <div class="welcome-shape">✦</div>
        <h2>Your Academic Workspace ✨</h2>
        <p>Every assignment is a step closer to your academic goals.</p>
        <div class="welcome-tag">✦ &nbsp; UNISYNC ASSIGNMENT CENTRE</div>
    </section>

    <?php if ($message !== ""): ?>
        <div class="message <?php echo $messageType; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="section-heading">
        <h3>Your Assignment Overview</h3>
        <span class="section-note">Live database statistics</span>
    </div>

    <section class="stats">

        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-icon purple-bg">▤</div>
                <span class="stat-label">TOTAL TASKS</span>
            </div>
            <div class="stat-number"><?php echo $total; ?></div>
            <div class="stat-caption">All assigned tasks</div>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-icon green-bg">✓</div>
                <span class="stat-label">SUBMITTED</span>
            </div>
            <div class="stat-number"><?php echo $submitted; ?></div>
            <div class="stat-caption">Successfully submitted</div>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-icon orange-bg">◷</div>
                <span class="stat-label">PENDING</span>
            </div>
            <div class="stat-number"><?php echo $pending; ?></div>
            <div class="stat-caption">Waiting for your submission</div>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-icon blue-bg">↗</div>
                <span class="stat-label">COMPLETION</span>
            </div>
            <div class="stat-number"><?php echo $completion; ?>%</div>
            <div class="stat-caption">Your submission progress</div>
        </div>

    </section>

    <div class="content-grid">

        <section class="panel">
            <h3 class="panel-title">✦ Assignment Completion</h3>

            <div class="progress-number"><?php echo $completion; ?>%</div>

            <div class="progress-track">
                <div class="progress-fill"
                     style="width: <?php echo $completion; ?>%">
                </div>
            </div>

            <div class="progress-footer">
                <span><?php echo $submitted; ?> of <?php echo $total; ?> submitted</span>
                <span><?php echo $completion; ?>%</span>
            </div>
        </section>

        <section class="panel">
            <h3 class="panel-title">◷ Your Upcoming Work</h3>

            <div style="font-size:26px;font-weight:800;color:#ffb86b;">
                <?php echo $pending; ?>
            </div>

            <p style="font-size:11px;color:var(--muted);margin-top:6px;">
                Assignments still waiting for submission.
            </p>

            <p style="font-size:10px;color:#8f9bb9;margin-top:13px;">
                Stay consistent and submit before the deadlines.
            </p>
        </section>

    </div>

    <div class="section-heading">
        <h3>All Assignments</h3>
        <span class="section-note">
            <?php echo $total; ?> assignments found
        </span>
    </div>

    <div class="toolbar">

        <input type="text"
               class="search"
               id="assignmentSearch"
               placeholder="⌕ Search assignments...">

        <div class="filters">
            <button class="filter-btn active" data-filter="all">All</button>
            <button class="filter-btn" data-filter="pending">Pending</button>
            <button class="filter-btn" data-filter="submitted">Submitted</button>
            <button class="filter-btn" data-filter="overdue">Overdue</button>
        </div>

    </div>

    <section class="assignment-list" id="assignmentList">

        <?php if (count($assignmentList) > 0): ?>

            <?php foreach ($assignmentList as $row): ?>

                <article class="assignment-card"
                         data-status="<?php echo $row["status"]; ?>"
                         data-search="<?php echo htmlspecialchars(strtolower($row["title"] . " " . $row["subject_name"])); ?>">

                    <div class="assignment-header">
                        <div>
                            <h3 class="assignment-title">
                                <?php echo htmlspecialchars($row["title"]); ?>
                            </h3>

                            <div class="subject">
                                <?php echo htmlspecialchars($row["subject_name"]); ?>
                            </div>
                        </div>

                        <span class="status status-<?php echo $row["status"]; ?>">
                            <?php echo ucfirst($row["status"]); ?>
                        </span>
                    </div>

                    <p class="assignment-description">
                        <?php echo nl2br(htmlspecialchars($row["description"] ?? "No description provided.")); ?>
                    </p>

                    <div class="assignment-meta">
                        <span>◷ Due: <?php echo htmlspecialchars($row["due_date"]); ?></span>
                    </div>

                    <?php if ($row["status"] === "submitted"): ?>

                        <div class="submission-info">
                            ✓ Assignment submitted successfully
                            <br>
                            Submitted on:
                            <?php echo htmlspecialchars($row["submitted_at"]); ?>

                            <?php if (!empty($row["submission_text"])): ?>
                                <div class="submission-answer">
                                    <strong>Your submitted answer:</strong>
                                    <?php echo htmlspecialchars($row["submission_text"]); ?>
                                </div>
                            <?php endif; ?>
                        </div>

                    <?php elseif ($row["status"] === "overdue"): ?>

                        <div class="submission-info"
                             style="color:var(--red);background:rgba(255,113,133,.07);border-color:rgba(255,113,133,.2);">
                            ⚠ Deadline has passed. Submission is closed.
                        </div>

                    <?php else: ?>

                        <form method="POST">

                            <input type="hidden"
                                   name="assignment_id"
                                   value="<?php echo (int)$row["id"]; ?>">

                            <label class="answer-label">Your Answer</label>

                            <textarea name="submission_text"
                                      placeholder="Write your assignment answer here..."
                                      required></textarea>

                            <button type="submit" class="submit-btn">
                                Submit Assignment &nbsp; →
                            </button>

                        </form>

                    <?php endif; ?>

                </article>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="empty">
                <div class="empty-icon">▤</div>
                <h3>No assignments available</h3>
                <p>Your new assignments will appear here.</p>
            </div>

        <?php endif; ?>

        <div class="no-results" id="noResults">
            No assignments match your search.
        </div>

    </section>

</main>
</div>

<script>
const filterButtons = document.querySelectorAll(".filter-btn");
const searchInput = document.getElementById("assignmentSearch");
const cards = document.querySelectorAll(".assignment-card");
const noResults = document.getElementById("noResults");

let currentFilter = "all";

function filterAssignments() {
    const search = searchInput.value.toLowerCase().trim();
    let visible = 0;

    cards.forEach(card => {
        const status = card.dataset.status;
        const text = card.dataset.search;

        const matchesFilter =
            currentFilter === "all" || status === currentFilter;

        const matchesSearch = text.includes(search);

        if (matchesFilter && matchesSearch) {
            card.style.display = "";
            visible++;
        } else {
            card.style.display = "none";
        }
    });

    noResults.style.display =
        cards.length > 0 && visible === 0 ? "block" : "none";
}

filterButtons.forEach(button => {
    button.addEventListener("click", () => {
        filterButtons.forEach(btn => btn.classList.remove("active"));

        button.classList.add("active");
        currentFilter = button.dataset.filter;

        filterAssignments();
    });
});

searchInput.addEventListener("input", filterAssignments);
</script>

</body>
</html>
