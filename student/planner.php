
<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
requireRole('student');

date_default_timezone_set('Asia/Kolkata');
$today = date('Y-m-d');

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Get assignments and deadlines
$assignments = $conn->query("
    SELECT a.title, a.description, a.due_date, sub.subject_name
    FROM assignments a
    JOIN subjects sub ON a.subject_id = sub.id
    ORDER BY a.due_date ASC
");

// Get weekly timetable
$timetable = $conn->query("
    SELECT t.day_of_week, t.start_time, t.end_time, t.room,
           sub.subject_name, u.name AS faculty_name
    FROM timetable t
    JOIN subjects sub ON t.subject_id = sub.id
    JOIN users u ON t.faculty_id = u.id
    ORDER BY FIELD(t.day_of_week,
        'Monday','Tuesday','Wednesday','Thursday',
        'Friday','Saturday','Sunday'), t.start_time
");

$days = [
    'Monday','Tuesday','Wednesday','Thursday',
    'Friday','Saturday','Sunday'
];
?>

<!DOCTYPE html>
<html>
<head>
<title>UniSync - Smart Planner</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
* { box-sizing: border-box; }
body {
    margin:0; padding:25px;
    background:#0b1020; color:#f1f5f9;
    font-family:Arial,sans-serif;
}
.container { max-width:1100px; margin:auto; }
.back { color:#a5b4fc; text-decoration:none; }
.subtitle { color:#9ca3af; }
.grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(260px,1fr)); gap:16px; }
.card {
    background:#151d33; border:1px solid #293653;
    border-radius:14px; padding:20px; margin:15px 0;
}
h2 { color:#c4b5fd; }
.muted { color:#9ca3af; font-size:14px; }
.deadline { color:#fbbf24; font-weight:bold; }
.done { color:#86efac; font-weight:bold; }
.overdue { color:#f87171; font-weight:bold; }
.tag {
    display:inline-block; padding:6px 10px;
    background:#293653; border-radius:20px;
    font-size:12px; margin-top:8px;
}
.time { color:#a5b4fc; font-weight:bold; }
@media(max-width:600px) {
    body { padding:15px; }
}
</style>
</head>

<body>
<div class="container">

<a class="back" href="dashboard.php">← Dashboard</a>
<h1>Smart Academic Planner</h1>
<p class="subtitle">Your assignments and weekly class schedule in one place.</p>

<h2>Assignment Deadlines</h2>

<?php if (!$assignments || $assignments->num_rows === 0): ?>
<div class="card muted">No assignments available.</div>
<?php else: ?>
<div class="grid">
<?php while ($a = $assignments->fetch_assoc()): ?>
<?php
$due = date('Y-m-d', strtotime($a['due_date']));
$status = $due < $today ? 'Overdue' : ($due === $today ? 'Due Today' : 'Upcoming');
$class = $due < $today ? 'overdue' : ($due === $today ? 'deadline' : 'done');
?>
<div class="card">
    <h3><?= e($a['title']) ?></h3>
    <p class="muted"><?= e($a['subject_name']) ?></p>
    <p><?= e($a['description']) ?></p>
    <p>Due: <strong><?= e($a['due_date']) ?></strong></p>
    <span class="<?= $class ?>"><?= e($status) ?></span>
</div>
<?php endwhile; ?>
</div>
<?php endif; ?>

<h2>Weekly Timetable</h2>

<?php if (!$timetable || $timetable->num_rows === 0): ?>
<div class="card muted">No timetable entries available.</div>
<?php else: ?>
<?php
$schedule = [];
while ($t = $timetable->fetch_assoc()) {
    $schedule[$t['day_of_week']][] = $t;
}
?>

<?php foreach ($days as $day): ?>
<?php if (!empty($schedule[$day])): ?>
<div class="card">
    <h3><?= e($day) ?></h3>
    <?php foreach ($schedule[$day] as $class): ?>
        <p class="time">
            <?= e(date('h:i A', strtotime($class['start_time']))) ?>
            – <?= e(date('h:i A', strtotime($class['end_time']))) ?>
        </p>
        <strong><?= e($class['subject_name']) ?></strong>
        <p class="muted">
            Faculty: <?= e($class['faculty_name']) ?>
            | Room: <?= e($class['room']) ?>
        </p>
        <hr style="border-color:#293653">
    <?php endforeach; ?>
</div>
<?php endif; ?>
<?php endforeach; ?>
<?php endif; ?>

</div>
</body>
</html>
