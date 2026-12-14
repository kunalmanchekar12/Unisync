
<?php
require_once "../config/database.php";
require_once "../includes/auth.php";

requireRole("faculty");

$faculty_id = $_SESSION["user_id"];

$stmt = $conn->prepare("
    SELECT 
        a.title,
        a.due_date,
        s.subject_name,
        u.name AS student_name,
        sub.submission_text,
        sub.submitted_at
    FROM assignments a
    JOIN subjects s ON a.subject_id = s.id
    JOIN assignment_submissions sub ON a.id = sub.assignment_id
    JOIN users u ON sub.student_id = u.id
    WHERE a.faculty_id = ?
    ORDER BY sub.submitted_at DESC
");

$stmt->bind_param("i", $faculty_id);
$stmt->execute();

$submissions = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Review Submissions - UniSync</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            padding: 25px;
        }

        .container {
            max-width: 900px;
            margin: auto;
        }

        .box {
            background: white;
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 10px;
        }

        .answer {
            background: #f1f4fa;
            padding: 15px;
            border-radius: 6px;
            margin-top: 10px;
        }

        h1 {
            color: #2457d6;
        }
    </style>
</head>

<body>

<div class="container">

    <h1>Student Submission Review</h1>
    <p>Review assignments submitted by your students.</p>

    <?php if ($submissions->num_rows > 0): ?>

        <?php while ($row = $submissions->fetch_assoc()): ?>

            <div class="box">

                <h2>
                    <?php echo htmlspecialchars($row["title"]); ?>
                </h2>

                <p>
                    <strong>Student:</strong>
                    <?php echo htmlspecialchars($row["student_name"]); ?>
                </p>

                <p>
                    <strong>Subject:</strong>
                    <?php echo htmlspecialchars($row["subject_name"]); ?>
                </p>

                <p>
                    <strong>Due Date:</strong>
                    <?php echo htmlspecialchars($row["due_date"]); ?>
                </p>

                <p>
                    <strong>Submitted At:</strong>
                    <?php echo htmlspecialchars($row["submitted_at"]); ?>
                </p>

                <div class="answer">
                    <strong>Student's Answer:</strong>
                    <p>
                        <?php echo nl2br(htmlspecialchars($row["submission_text"])); ?>
                    </p>
                </div>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <div class="box">
            <p>No student submissions available yet.</p>
        </div>

    <?php endif; ?>

    <p>
        <a href="dashboard.php">Back to Faculty Dashboard</a>
    </p>

</div>

</body>
</html>
