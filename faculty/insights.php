
<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
requireRole('faculty');

$faculty_id = $_SESSION['user_id'];

function e($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

$stmt = $conn->prepare("
    SELECT
        (SELECT COUNT(*) FROM assignments
         WHERE faculty_id = ?) AS total_assignments,

        (SELECT COUNT(*) FROM assignment_submissions s
         JOIN assignments a ON s.assignment_id = a.id
         WHERE a.faculty_id = ?) AS total_submissions,

        (SELECT COUNT(*) FROM assignment_submissions s
         JOIN assignments a ON s.assignment_id = a.id
         WHERE a.faculty_id = ? AND s.marks IS NULL) AS pending,

        (SELECT COUNT(*) FROM assignment_submissions s
         JOIN assignments a ON s.assignment_id = a.id
         WHERE a.faculty_id = ? AND s.marks IS NOT NULL) AS evaluated
");
$stmt->bind_param("iiii", $faculty_id, $faculty_id, $faculty_id, $faculty_id);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();
$stmt->close();

$stmt = $conn->prepare("
    SELECT sub.subject_name,
           COUNT(DISTINCT a.id) AS assignments,
           COUNT(s.id) AS submissions
    FROM assignments a
    JOIN subjects sub ON a.subject_id = sub.id
    LEFT JOIN assignment_submissions s ON s.assignment_id = a.id
    WHERE a.faculty_id = ?
    GROUP BY sub.id, sub.subject_name
    ORDER BY sub.subject_name
");
$stmt->bind_param("i", $faculty_id);
$stmt->execute();
$subjects = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
<title>UniSync - Faculty Insights</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
* { box-sizing:border-box; }
body {
    margin:0; padding:25px; background:#0b1020;
    color:#f1f5f9; font-family:Arial,sans-serif;
}
.container { max-width:1100px; margin:auto; }
.grid {
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(200px,1fr));
    gap:16px;
}
.card {
    background:#151d33; border:1px solid #293653;
    border-radius:14px; padding:22px; margin:12px 0;
}
.number { font-size:32px; color:#a5b4fc; font-weight:bold; }
.muted { color:#9ca3af; }
.back { color:#a5b4fc; text-decoration:none; }
table { width:100%; border-collapse:collapse; }
td,th { padding:14px; text-align:left; border-bottom:1px solid #293653; }
th { color:#a5b4fc; }
@media(max-width:600px) {
    body { padding:14px; }
    .card { overflow-x:auto; }
}
</style>
</head>
<body>
<div class="container">

<a class="back" href="dashboard.php">← Dashboard</a>
<h1>Faculty Insights</h1>
<p class="muted">Monitor assignment activity and student evaluation progress.</p>

<div class="grid">
    <div class="card">
        <p class="muted">Total Assignments</p>
        <div class="number"><?= (int)$stats['total_assignments'] ?></div>
    </div>
    <div class="card">
        <p class="muted">Submissions Received</p>
        <div class="number"><?= (int)$stats['total_submissions'] ?></div>
    </div>
    <div class="card">
        <p class="muted">Pending Evaluation</p>
        <div class="number"><?= (int)$stats['pending'] ?></div>
    </div>
    <div class="card">
        <p class="muted">Evaluated</p>
        <div class="number"><?= (int)$stats['evaluated'] ?></div>
    </div>
</div>

<div class="card">
<h2>Subject-wise Activity</h2>
<table>
<thead>
<tr>
    <th>Subject</th>
    <th>Assignments</th>
    <th>Submissions</th>
</tr>
</thead>
<tbody>
<?php if ($subjects->num_rows === 0): ?>
<tr><td colspan="3">No assignment activity yet.</td></tr>
<?php else: ?>
<?php while ($s = $subjects->fetch_assoc()): ?>
<tr>
    <td><?= e($s['subject_name']) ?></td>
    <td><?= (int)$s['assignments'] ?></td>
    <td><?= (int)$s['submissions'] ?></td>
</tr>
<?php endwhile; ?>
<?php endif; ?>
</tbody>
</table>
</div>

</div>
</body>
</html>

<?php $stmt->close(); ?>
