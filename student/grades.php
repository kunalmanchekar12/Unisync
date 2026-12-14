
<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

requireRole('student');

$student_id = $_SESSION['user_id'];

$stmt = $conn->prepare("
    SELECT a.title, sub.subject_name, s.marks,
           s.feedback, s.evaluated_at
    FROM assignment_submissions s
    JOIN assignments a ON s.assignment_id = a.id
    JOIN subjects sub ON a.subject_id = sub.id
    WHERE s.student_id = ?
    ORDER BY s.evaluated_at DESC
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();

$total = 0;
$graded = 0;
$rows = [];

while ($row = $result->fetch_assoc()) {
    $rows[] = $row;
    if ($row['marks'] !== null) {
        $total += (float)$row['marks'];
        $graded++;
    }
}
$average = $graded ? round($total / $graded, 2) : 0;

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>UniSync - My Grades</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0; padding: 25px;
            font-family: Arial, sans-serif;
            background: #0b1020; color: #f1f5f9;
        }
        .container { max-width: 1000px; margin: auto; }
        .card {
            background: #151d33; border: 1px solid #293653;
            border-radius: 14px; padding: 22px; margin: 18px 0;
        }
        .stats { display: flex; gap: 15px; flex-wrap: wrap; }
        .stat { flex: 1; min-width: 150px; }
        .number { font-size: 28px; color: #a5b4fc; font-weight: bold; }
        .muted { color: #9ca3af; }
        .feedback {
            background: #0d1529; padding: 13px;
            border-radius: 8px; white-space: pre-wrap;
            overflow-wrap: anywhere;
        }
        .back { color: #a5b4fc; text-decoration: none; }
    </style>
</head>
<body>
<div class="container">
    <a class="back" href="dashboard.php">← Back to Dashboard</a>
    <h1>My Grades & Feedback</h1>
    <p class="muted">Track your evaluated assignments and academic progress.</p>

    <div class="stats">
        <div class="card stat">
            <div class="muted">Evaluated Assignments</div>
            <div class="number"><?= $graded ?></div>
        </div>
        <div class="card stat">
            <div class="muted">Average Marks</div>
            <div class="number"><?= $graded ? e($average) . '%' : '--' ?></div>
        </div>
    </div>

    <?php if (!$rows): ?>
        <div class="card muted">No assignment submissions found yet.</div>
    <?php else: ?>
        <?php foreach ($rows as $row): ?>
            <div class="card">
                <h3><?= e($row['title']) ?></h3>
                <p class="muted"><?= e($row['subject_name']) ?></p>

                <?php if ($row['marks'] !== null): ?>
                    <div class="number"><?= e($row['marks']) ?> / 100</div>
                    <p class="muted">Evaluated: <?= e($row['evaluated_at']) ?></p>
                    <strong>Faculty Feedback</strong>
                    <div class="feedback"><?= e($row['feedback'] ?: 'No feedback provided.') ?></div>
                <?php else: ?>
                    <p class="muted">⏳ Awaiting faculty evaluation</p>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
</body>
</html>
<?php $stmt->close(); ?>
