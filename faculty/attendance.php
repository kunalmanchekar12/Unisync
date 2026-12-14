
<?php
require_once "../includes/auth.php";
requireRole("faculty");
require_once "../config/database.php";

$facultyId = (int)$_SESSION["user_id"];
$message = "";

// Get classes assigned to this faculty
$stmt = $conn->prepare(
    "SELECT t.id, t.subject_id, t.semester, t.day_of_week,
            t.room, s.subject_name, s.subject_code
     FROM timetable t
     JOIN subjects s ON t.subject_id = s.id
     WHERE t.faculty_id = ?
     ORDER BY t.day_of_week, t.start_time"
);
$stmt->bind_param("i", $facultyId);
$stmt->execute();
$classes = $stmt->get_result();

// Selected class
$selectedId = (int)($_POST["timetable_id"] ?? $_GET["class"] ?? 0);

// Save attendance
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["save_attendance"])) {

    $attendanceDate = $_POST["attendance_date"] ?? "";

    // Confirm this class belongs to the logged-in faculty
    $check = $conn->prepare(
        "SELECT subject_id FROM timetable WHERE id=? AND faculty_id=?"
    );
    $check->bind_param("ii", $selectedId, $facultyId);
    $check->execute();
    $classData = $check->get_result()->fetch_assoc();

    if (!$classData || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $attendanceDate)
        || !checkdate(
            (int)substr($attendanceDate, 5, 2),
            (int)substr($attendanceDate, 8, 2),
            (int)substr($attendanceDate, 0, 4)
        )) {
        $message = "Please select a valid class and date.";
    } else {
        $subjectId = (int)$classData["subject_id"];
        $statuses = $_POST["status"] ?? [];
        $studentResult = $conn->query(
            "SELECT id FROM users WHERE role='student'"
        );

        $save = $conn->prepare(
            "INSERT INTO attendance
             (student_id, subject_id, faculty_id, attendance_date, status)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
             faculty_id=VALUES(faculty_id),
             status=VALUES(status)"
        );

        $savedCount = 0;

        while ($student = $studentResult->fetch_assoc()) {
            $studentId = (int)$student["id"];

            if (!isset($statuses[$studentId]) ||
                !in_array($statuses[$studentId], ["Present", "Absent"], true)) {
                continue;
            }

            $status = $statuses[$studentId];

            $save->bind_param(
                "iiiss",
                $studentId,
                $subjectId,
                $facultyId,
                $attendanceDate,
                $status
            );

            if ($save->execute()) {
                $savedCount++;
            }
        }

        $message = "Attendance saved for " . $savedCount . " student(s)!";
    }
}

// Get selected class details
$selectedClass = null;

if ($selectedId > 0) {
    $stmt = $conn->prepare(
        "SELECT t.*, s.subject_name, s.subject_code
         FROM timetable t
         JOIN subjects s ON t.subject_id=s.id
         WHERE t.id=? AND t.faculty_id=?"
    );
    $stmt->bind_param("ii", $selectedId, $facultyId);
    $stmt->execute();
    $selectedClass = $stmt->get_result()->fetch_assoc();
}

// Get all students
$students = $conn->query(
    "SELECT id, name, email FROM users
     WHERE role='student' ORDER BY name"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Faculty Attendance - UniSync</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6fb;
            margin: 0;
            padding: 30px;
        }

        .container {
            max-width: 1000px;
            margin: auto;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px #00000010;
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
            padding: 12px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 13px;
            border-bottom: 1px solid #eee;
            text-align: left;
        }

        th {
            background: #eef1ff;
        }

        .message {
            color: green;
            font-weight: bold;
        }

        a {
            color: #465bd6;
            text-decoration: none;
        }
    </style>
</head>

<body>
<div class="container">

    <a href="dashboard.php">← Back to Faculty Dashboard</a>

    <div class="card">
        <h2>Faculty Attendance Management</h2>

        <?php if ($message): ?>
            <p class="message"><?= htmlspecialchars($message) ?></p>
        <?php endif; ?>

        <?php if ($classes->num_rows === 0): ?>

            <p>No classes have been assigned to your faculty account yet.
            Please contact the Admin.</p>

        <?php else: ?>

            <form method="GET">
                <label>Select Your Class</label>

                <select name="class" onchange="this.form.submit()" required>
                    <option value="">Select Class</option>

                    <?php while ($class = $classes->fetch_assoc()): ?>
                        <option value="<?= $class["id"] ?>"
                            <?= $selectedId == $class["id"] ? "selected" : "" ?>>
                            <?= htmlspecialchars(
                                $class["subject_name"] . " - Semester " .
                                $class["semester"] . " - " . $class["day_of_week"]
                            ) ?>
                        </option>
                    <?php endwhile; ?>

                </select>
            </form>

        <?php endif; ?>
    </div>

    <?php if ($selectedClass): ?>

        <div class="card">
            <h2>
                <?= htmlspecialchars($selectedClass["subject_name"]) ?>
            </h2>

            <p>
                Subject Code:
                <?= htmlspecialchars($selectedClass["subject_code"]) ?>
            </p>

            <p>
                Semester: <?= $selectedClass["semester"] ?>
            </p>

            <form method="POST">

                <input type="hidden" name="timetable_id"
                    value="<?= $selectedClass["id"] ?>">

                <label>Attendance Date</label>
                <input type="date" name="attendance_date"
                    value="<?= date("Y-m-d") ?>" required>

                <h3>Student Attendance</h3>

                <?php if ($students->num_rows > 0): ?>

                    <table>
                        <tr>
                            <th>Student Name</th>
                            <th>Email</th>
                            <th>Attendance Status</th>
                        </tr>

                        <?php while ($student = $students->fetch_assoc()): ?>

                            <tr>
                                <td>
                                    <?= htmlspecialchars($student["name"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($student["email"]) ?>
                                </td>

                                <td>
                                    <select name="status[<?= $student["id"] ?>]" required>
                                        <option value="Present">Present</option>
                                        <option value="Absent">Absent</option>
                                    </select>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    </table>

                    <br>

                    <button type="submit" name="save_attendance">
                        Save Attendance
                    </button>

                <?php else: ?>

                    <p>No student accounts found.</p>

                <?php endif; ?>

            </form>
        </div>

    <?php elseif ($selectedId > 0): ?>

        <div class="card">
            <p>Selected class was not found in your assigned timetable.</p>
        </div>

    <?php endif; ?>

</div>
</body>
</html>
