
<?php
require_once "../includes/auth.php";
requireRole("student");
require_once "../config/database.php";

$studentId = (int)$_SESSION["user_id"];

$stmt = $conn->prepare(
    "SELECT s.subject_name, s.subject_code,
            COUNT(a.id) AS total_classes,
            SUM(a.status = 'Present') AS attended,
            SUM(a.status = 'Absent') AS absent
     FROM attendance a
     JOIN subjects s ON a.subject_id = s.id
     WHERE a.student_id = ?
     GROUP BY s.id, s.subject_name, s.subject_code
     ORDER BY s.subject_name"
);

$stmt->bind_param("i", $studentId);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Attendance - UniSync</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6fb;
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
        }

        th, td {
            padding: 15px;
            border-bottom: 1px solid #eee;
            text-align: left;
        }

        th {
            background: #eef1ff;
        }

        .percentage {
            color: #16834a;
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

    <a href="dashboard.php">← Back to Student Dashboard</a>

    <div class="card">
        <h2>My Attendance</h2>

        <p>View your subject-wise attendance records.</p>

        <?php if ($result->num_rows > 0): ?>

            <table>
                <tr>
                    <th>Subject</th>
                    <th>Total Classes</th>
                    <th>Present</th>
                    <th>Absent</th>
                    <th>Attendance %</th>
                </tr>

                <?php while ($row = $result->fetch_assoc()): ?>

                    <?php
                    $total = (int)$row["total_classes"];
                    $attended = (int)$row["attended"];
                    $percentage = $total > 0
                        ? round(($attended / $total) * 100, 2)
                        : 0;
                    ?>

                    <tr>
                        <td>
                            <?= htmlspecialchars($row["subject_name"]) ?>
                            <br>
                            <small><?= htmlspecialchars($row["subject_code"]) ?></small>
                        </td>

                        <td><?= $total ?></td>

                        <td><?= $attended ?></td>

                        <td><?= (int)$row["absent"] ?></td>

                        <td class="percentage">
                            <?= $percentage ?>%
                        </td>
                    </tr>

                <?php endwhile; ?>

            </table>

        <?php else: ?>

            <p>No attendance records available yet.</p>

        <?php endif; ?>

    </div>
</div>

</body>
</html>
