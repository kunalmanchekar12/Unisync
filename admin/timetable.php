
<?php
require_once "../includes/auth.php";
requireRole("admin");
require_once "../config/database.php";

$message = "";
$days = ["Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday"];

// Add or update timetable entry
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["save_timetable"])) {

    $id = (int)($_POST["id"] ?? 0);
    $department_id = (int)($_POST["department_id"] ?? 0);
    $subject_id = (int)($_POST["subject_id"] ?? 0);
    $faculty_id = (int)($_POST["faculty_id"] ?? 0);
    $semester = (int)($_POST["semester"] ?? 0);
    $day = $_POST["day_of_week"] ?? "";
    $start = $_POST["start_time"] ?? "";
    $end = $_POST["end_time"] ?? "";
    $room = trim($_POST["room"] ?? "");

    if (
        $department_id > 0 && $subject_id > 0 &&
        $faculty_id > 0 && $semester > 0 &&
        in_array($day, $days, true) &&
        $start !== "" && $end !== "" &&
        $start < $end
    ) {
        if ($id > 0) {
            $stmt = $conn->prepare(
                "UPDATE timetable SET department_id=?, subject_id=?,
                faculty_id=?, semester=?, day_of_week=?,
                start_time=?, end_time=?, room=? WHERE id=?"
            );

            $stmt->bind_param(
                "iiiissssi",
                $department_id, $subject_id, $faculty_id,
                $semester, $day, $start, $end, $room, $id
            );
        } else {
            $stmt = $conn->prepare(
                "INSERT INTO timetable
                (department_id, subject_id, faculty_id, semester,
                day_of_week, start_time, end_time, room)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "iiiissss",
                $department_id, $subject_id, $faculty_id,
                $semester, $day, $start, $end, $room
            );
        }

        $message = $stmt->execute()
            ? ($id > 0 ? "Timetable updated successfully!" : "Timetable entry added successfully!")
            : "Unable to save timetable entry. Please check your details.";

    } else {
        $message = "Please fill all fields correctly. End time must be after start time.";
    }
}

// Delete timetable entry
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_timetable"])) {
    $id = (int)($_POST["delete_id"] ?? 0);

    if ($id > 0) {
        $stmt = $conn->prepare("DELETE FROM timetable WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
    }

    header("Location: timetable.php");
    exit;
}

// Get entry for editing
$editEntry = null;

if (isset($_GET["edit"])) {
    $id = (int)$_GET["edit"];

    $stmt = $conn->prepare("SELECT * FROM timetable WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $editEntry = $stmt->get_result()->fetch_assoc();
}

// Get departments, subjects and faculty
$departments = $conn->query(
    "SELECT id, department_name FROM departments ORDER BY department_name"
);

$subjects = $conn->query(
    "SELECT id, subject_name, subject_code FROM subjects ORDER BY subject_name"
);

$faculty = $conn->query(
    "SELECT id, name FROM users WHERE role='faculty' ORDER BY name"
);

// Get timetable entries
$result = $conn->query(
    "SELECT t.*, d.department_name, s.subject_name,
    s.subject_code, u.name AS faculty_name
    FROM timetable t
    LEFT JOIN departments d ON t.department_id=d.id
    LEFT JOIN subjects s ON t.subject_id=s.id
    LEFT JOIN users u ON t.faculty_id=u.id
    ORDER BY FIELD(t.day_of_week,
    'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'),
    t.start_time"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Timetable Management - UniSync</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6fb;
            margin: 0;
            padding: 30px;
        }

        .container {
            max-width: 1100px;
            margin: auto;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px #00000010;
            overflow-x: auto;
        }

        h2 {
            color: #26345c;
        }

        input, select {
            width: 100%;
            padding: 12px;
            margin: 8px 0 15px;
            box-sizing: border-box;
            border: 1px solid #ddd;
            border-radius: 6px;
        }

        button {
            background: #465bd6;
            color: white;
            padding: 11px 18px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
        }

        th, td {
            padding: 12px;
            border-bottom: 1px solid #eee;
            text-align: left;
        }

        th {
            background: #eef1ff;
        }

        a {
            color: #465bd6;
            text-decoration: none;
            margin-right: 8px;
        }

        .message {
            color: green;
            font-weight: bold;
        }

        .back {
            display: inline-block;
            margin-bottom: 20px;
        }

        .delete-button {
            background: #dc3545;
        }
    </style>
</head>

<body>
<div class="container">

    <a class="back" href="dashboard.php">← Back to Admin Dashboard</a>

    <div class="card">
        <h2>Timetable Management</h2>

        <?php if ($message): ?>
            <p class="message"><?= htmlspecialchars($message) ?></p>
        <?php endif; ?>

        <?php if ($departments->num_rows === 0 || $subjects->num_rows === 0 || $faculty->num_rows === 0): ?>
            <p>Please add at least one department, one subject and one faculty account before creating a timetable entry.</p>
        <?php else: ?>

        <form method="POST">

            <input type="hidden" name="id"
                value="<?= htmlspecialchars($editEntry["id"] ?? "") ?>">

            <label>Department</label>
            <select name="department_id" required>
                <option value="">Select Department</option>
                <?php while ($d = $departments->fetch_assoc()): ?>
                    <option value="<?= $d["id"] ?>"
                        <?= (isset($editEntry["department_id"]) && $editEntry["department_id"] == $d["id"]) ? "selected" : "" ?>>
                        <?= htmlspecialchars($d["department_name"]) ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <label>Subject</label>
            <select name="subject_id" required>
                <option value="">Select Subject</option>
                <?php while ($s = $subjects->fetch_assoc()): ?>
                    <option value="<?= $s["id"] ?>"
                        <?= (isset($editEntry["subject_id"]) && $editEntry["subject_id"] == $s["id"]) ? "selected" : "" ?>>
                        <?= htmlspecialchars($s["subject_name"] . " (" . $s["subject_code"] . ")") ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <label>Faculty</label>
            <select name="faculty_id" required>
                <option value="">Select Faculty</option>
                <?php while ($f = $faculty->fetch_assoc()): ?>
                    <option value="<?= $f["id"] ?>"
                        <?= (isset($editEntry["faculty_id"]) && $editEntry["faculty_id"] == $f["id"]) ? "selected" : "" ?>>
                        <?= htmlspecialchars($f["name"]) ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <label>Semester</label>
            <select name="semester" required>
                <option value="">Select Semester</option>
                <?php for ($i = 1; $i <= 8; $i++): ?>
                    <option value="<?= $i ?>"
                        <?= (isset($editEntry["semester"]) && $editEntry["semester"] == $i) ? "selected" : "" ?>>
                        Semester <?= $i ?>
                    </option>
                <?php endfor; ?>
            </select>

            <label>Day</label>
            <select name="day_of_week" required>
                <option value="">Select Day</option>
                <?php foreach ($days as $day): ?>
                    <option value="<?= $day ?>"
                        <?= (isset($editEntry["day_of_week"]) && $editEntry["day_of_week"] === $day) ? "selected" : "" ?>>
                        <?= $day ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Start Time</label>
            <input type="time" name="start_time"
                value="<?= htmlspecialchars($editEntry["start_time"] ?? "") ?>" required>

            <label>End Time</label>
            <input type="time" name="end_time"
                value="<?= htmlspecialchars($editEntry["end_time"] ?? "") ?>" required>

            <label>Classroom</label>
            <input type="text" name="room"
                placeholder="Example: Room 204"
                value="<?= htmlspecialchars($editEntry["room"] ?? "") ?>">

            <button type="submit" name="save_timetable">
                <?= $editEntry ? "Update Timetable" : "Add Timetable" ?>
            </button>

        </form>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2>Class Timetable</h2>

        <table>
            <tr>
                <th>Department</th>
                <th>Subject</th>
                <th>Faculty</th>
                <th>Semester</th>
                <th>Day</th>
                <th>Time</th>
                <th>Room</th>
                <th>Actions</th>
            </tr>

            <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($row["department_name"] ?? "N/A") ?></td>
                    <td><?= htmlspecialchars($row["subject_name"] ?? "N/A") ?></td>
                    <td><?= htmlspecialchars($row["faculty_name"] ?? "N/A") ?></td>
                    <td><?= $row["semester"] ?></td>
                    <td><?= htmlspecialchars($row["day_of_week"]) ?></td>
                    <td>
                        <?= date("h:i A", strtotime($row["start_time"])) ?>
                        -
                        <?= date("h:i A", strtotime($row["end_time"])) ?>
                    </td>
                    <td><?= htmlspecialchars($row["room"] ?? "") ?></td>
                    <td>
                        <a href="timetable.php?edit=<?= $row["id"] ?>">Edit</a>

                        <form method="POST" style="display:inline;"
                            onsubmit="return confirm('Delete this timetable entry?');">
                            <input type="hidden" name="delete_id" value="<?= $row["id"] ?>">
                            <button class="delete-button" type="submit" name="delete_timetable">
                                Delete
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>
        </table>
    </div>

</div>
</body>
</html>
