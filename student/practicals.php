
<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
requireRole('student');

$student_id = $_SESSION['user_id'];
$message = '';

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Add a practical
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {
    $subject_id = (int)$_POST['subject_id'];
    $title = trim($_POST['practical_title']);

    if ($subject_id > 0 && $title !== '') {
        $check = $conn->prepare("SELECT id FROM subjects WHERE id = ?");
        $check->bind_param("i", $subject_id);
        $check->execute();
        $valid = $check->get_result()->num_rows > 0;
        $check->close();

        if ($valid) {
            $stmt = $conn->prepare("
                INSERT INTO practical_tracker
                (student_id, subject_id, practical_title)
                VALUES (?, ?, ?)
            ");
            $stmt->bind_param("iis", $student_id, $subject_id, $title);
            $stmt->execute();
            $stmt->close();
            $message = "Practical added successfully!";
        } else {
            $message = "Please select a valid subject.";
        }
    } else {
        $message = "Enter a practical title and select a subject.";
    }
}

// Update practical and journal status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    $id = (int)$_POST['id'];
    $status = $_POST['practical_status'];
    $journal = $_POST['journal_status'];

    if (in_array($status, ['Pending','Completed'], true) &&
        in_array($journal, ['Not Submitted','Submitted'], true)) {

        $stmt = $conn->prepare("
            UPDATE practical_tracker
            SET practical_status = ?, journal_status = ?
            WHERE id = ? AND student_id = ?
        ");
        $stmt->bind_param("ssii", $status, $journal, $id, $student_id);
        $stmt->execute();
        $stmt->close();
        $message = "Tracker updated successfully!";
    }
}

$subjects = $conn->query("SELECT id, subject_name FROM subjects ORDER BY subject_name");

$stmt = $conn->prepare("
    SELECT p.*, s.subject_name
    FROM practical_tracker p
    JOIN subjects s ON p.subject_id = s.id
    WHERE p.student_id = ?
    ORDER BY p.id DESC
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();

$practicals = [];
$completed = 0;
$total = 0;

while ($row = $result->fetch_assoc()) {
    $practicals[] = $row;
    $total++;
    if ($row['practical_status'] === 'Completed') $completed++;
}
?>

<!DOCTYPE html>
<html>
<head>
<title>UniSync - Practical Tracker</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
* { box-sizing:border-box; }
body {
    margin:0; padding:25px; background:#0b1020;
    color:#f1f5f9; font-family:Arial,sans-serif;
}
.container { max-width:1000px; margin:auto; }
.card {
    background:#151d33; border:1px solid #293653;
    border-radius:14px; padding:20px; margin:16px 0;
}
input,select {
    width:100%; padding:12px; margin:8px 0 15px;
    background:#0d1529; color:white;
    border:1px solid #394766; border-radius:8px;
}
button {
    background:linear-gradient(90deg,#6366f1,#9333ea);
    color:white; border:0; padding:12px 18px;
    border-radius:8px; cursor:pointer;
}
h1,h2 { color:#f1f5f9; }
.muted { color:#9ca3af; }
.stats { display:flex; gap:15px; flex-wrap:wrap; }
.stat { flex:1; min-width:140px; }
.number { font-size:27px; color:#a5b4fc; font-weight:bold; }
.back { color:#a5b4fc; text-decoration:none; }
.message { background:#202c49; padding:12px; border-radius:8px; }
label { color:#cbd5e1; font-size:14px; }
@media(max-width:600px) { body { padding:15px; } }
</style>
</head>
<body>
<div class="container">

<a class="back" href="dashboard.php">← Dashboard</a>
<h1>Practical & Journal Tracker</h1>
<p class="muted">Organise your practical work and monitor journal progress.</p>

<?php if ($message): ?>
<div class="message"><?= e($message) ?></div>
<?php endif; ?>

<div class="stats">
    <div class="card stat">
        <div class="muted">Total Practicals</div>
        <div class="number"><?= $total ?></div>
    </div>
    <div class="card stat">
        <div class="muted">Completed</div>
        <div class="number"><?= $completed ?></div>
    </div>
    <div class="card stat">
        <div class="muted">Remaining</div>
        <div class="number"><?= $total - $completed ?></div>
    </div>
</div>

<div class="card">
<h2>Add New Practical</h2>
<form method="POST">
    <label>Subject</label>
    <select name="subject_id" required>
        <option value="">Select Subject</option>
        <?php while ($s = $subjects->fetch_assoc()): ?>
            <option value="<?= (int)$s['id'] ?>"><?= e($s['subject_name']) ?></option>
        <?php endwhile; ?>
    </select>

    <label>Practical Title</label>
    <input type="text" name="practical_title"
           placeholder="Example: Practical 1 - Introduction to PHP" required>

    <button type="submit" name="add">+ Add Practical</button>
</form>
</div>

<h2>My Practicals</h2>

<?php if (!$practicals): ?>
<div class="card muted">No practicals added yet. Add your first practical above.</div>
<?php endif; ?>

<?php foreach ($practicals as $p): ?>
<div class="card">
    <h3><?= e($p['practical_title']) ?></h3>
    <p class="muted"><?= e($p['subject_name']) ?></p>

    <form method="POST">
        <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">

        <label>Practical Status</label>
        <select name="practical_status">
            <option value="Pending" <?= $p['practical_status']==='Pending'?'selected':'' ?>>Pending</option>
            <option value="Completed" <?= $p['practical_status']==='Completed'?'selected':'' ?>>Completed</option>
        </select>

        <label>Journal Status</label>
        <select name="journal_status">
            <option value="Not Submitted" <?= $p['journal_status']==='Not Submitted'?'selected':'' ?>>Not Submitted</option>
            <option value="Submitted" <?= $p['journal_status']==='Submitted'?'selected':'' ?>>Submitted</option>
        </select>

        <button type="submit" name="update">Update Progress</button>
    </form>
</div>
<?php endforeach; ?>

</div>
</body>
</html>

<?php $stmt->close(); ?>
