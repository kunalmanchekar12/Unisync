
<?php
require_once "../includes/auth.php";
requireRole("student");
require_once "../config/database.php";

$sql = "SELECT t.*, s.subject_name, s.subject_code,
        d.department_name, u.name AS faculty_name
        FROM timetable t
        LEFT JOIN subjects s ON t.subject_id = s.id
        LEFT JOIN departments d ON t.department_id = d.id
        LEFT JOIN users u ON t.faculty_id = u.id
        ORDER BY FIELD(t.day_of_week,
        'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'),
        t.start_time";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Timetable - UniSync</title>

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
            margin-top: 20px;
            box-shadow: 0 2px 10px #00000010;
            overflow-x: auto;
        }

        h2 {
            color: #26345c;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
        }

        th, td {
            padding: 13px;
            border-bottom: 1px solid #eee;
            text-align: left;
        }

        th {
            background: #eef1ff;
        }

        a {
            color: #465bd6;
            text-decoration: none;
        }

        .empty {
            color: #777;
            padding: 20px 0;
        }
    </style>
</head>

<body>
<div class="container">

    <a href="dashboard.php">← Back to Student Dashboard</a>

    <div class="card">
        <h2>📅 My Class Timetable</h2>
        <p>View your scheduled classes and lecture details.</p>

        <?php if ($result && $result->num_rows > 0): ?>

            <table>
                <tr>
                    <th>Subject</th>
                    <th>Subject Code</th>
                    <th>Faculty</th>
                    <th>Day</th>
                    <th>Time</th>
                    <th>Classroom</th>
                    <th>Semester</th>
                </tr>

                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row["subject_name"] ?? "N/A") ?></td>

                        <td><?= htmlspecialchars($row["subject_code"] ?? "N/A") ?></td>

                        <td><?= htmlspecialchars($row["faculty_name"] ?? "N/A") ?></td>

                        <td><?= htmlspecialchars($row["day_of_week"]) ?></td>

                        <td>
                            <?= date("h:i A", strtotime($row["start_time"])) ?>
                            -
                            <?= date("h:i A", strtotime($row["end_time"])) ?>
                        </td>

                        <td><?= htmlspecialchars($row["room"] ?? "Not assigned") ?></td>

                        <td><?= htmlspecialchars($row["semester"]) ?></td>
                    </tr>
                <?php endwhile; ?>

            </table>

        <?php else: ?>

            <p class="empty">No timetable entries are available yet.</p>

        <?php endif; ?>

    </div>
</div>
</body>
</html>
