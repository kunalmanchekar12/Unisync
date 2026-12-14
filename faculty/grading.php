
<?php
require_once "../config/database.php";
require_once "../includes/auth.php";

requireRole("faculty");

$faculty_id = $_SESSION["user_id"];
$message = "";
$message_type = "success";

// Save marks and feedback
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $submission_id = (int)($_POST["submission_id"] ?? 0);
    $marks_input = trim($_POST["marks"] ?? "");
    $feedback = trim($_POST["feedback"] ?? "");

    if ($submission_id <= 0 || $marks_input === "" || !is_numeric($marks_input)) {
        $message = "Please enter valid marks.";
        $message_type = "error";
    } elseif ((float)$marks_input < 0 || (float)$marks_input > 100) {
        $message = "Marks must be between 0 and 100.";
        $message_type = "error";
    } else {

        // Check that this submission belongs to the faculty's assignment
        $check = $conn->prepare("
            SELECT s.id
            FROM assignment_submissions s
            INNER JOIN assignments a ON s.assignment_id = a.id
            WHERE s.id = ? AND a.faculty_id = ?
        ");

        $check->bind_param("ii", $submission_id, $faculty_id);
        $check->execute();
        $result = $check->get_result();

        if ($result->num_rows === 1) {

            $marks = (float)$marks_input;

            $update = $conn->prepare("
                UPDATE assignment_submissions
                SET marks = ?, feedback = ?, evaluated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ");

            $update->bind_param("dsi", $marks, $feedback, $submission_id);

            if ($update->execute()) {
                $message = "Marks and feedback saved successfully!";
            } else {
                $message = "Unable to save marks. Please try again.";
                $message_type = "error";
            }

            $update->close();

        } else {
            $message = "You are not authorized to grade this submission.";
            $message_type = "error";
        }

        $check->close();
    }
}

// Get submissions for this faculty
$sql = "
    SELECT
        s.id AS submission_id,
        s.submission_text,
        s.submitted_at,
        s.marks,
        s.feedback,
        s.evaluated_at,
        u.name AS student_name,
        a.title AS assignment_title,
        sub.subject_name
    FROM assignment_submissions s
    INNER JOIN assignments a ON s.assignment_id = a.id
    INNER JOIN users u ON s.student_id = u.id
    INNER JOIN subjects sub ON a.subject_id = sub.id
    WHERE a.faculty_id = ?
    ORDER BY s.submitted_at DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $faculty_id);
$stmt->execute();
$submissions = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assignment Grading - UniSync</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 25px;
            font-family: Arial, sans-serif;
            background: #0b1120;
            color: #e5e7eb;
        }

        .container {
            max-width: 1100px;
            margin: auto;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 25px;
        }

        h1 {
            margin: 0 0 8px;
            color: #ffffff;
        }

        .subtitle {
            color: #94a3b8;
            margin: 0;
        }

        .back {
            color: #c4b5fd;
            text-decoration: none;
            background: #1e293b;
            padding: 11px 16px;
            border-radius: 9px;
        }

        .message {
            padding: 14px;
            border-radius: 10px;
            margin-bottom: 20px;
            background: #123b30;
            color: #86efac;
        }

        .message.error {
            background: #451a1a;
            color: #fca5a5;
        }

        .submission {
            background: #151f33;
            border: 1px solid #273449;
            border-radius: 14px;
            padding: 22px;
            margin-bottom: 20px;
        }

        .student {
            color: #a5b4fc;
            font-size: 14px;
            margin-bottom: 12px;
        }

        h2 {
            font-size: 20px;
            margin: 0 0 8px;
            color: white;
        }

        .subject {
            color: #94a3b8;
            font-size: 14px;
            margin-bottom: 15px;
        }

        .answer {
            background: #0b1120;
            border-radius: 10px;
            padding: 15px;
            line-height: 1.6;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
            margin-bottom: 18px;
        }

        label {
            display: block;
            margin: 14px 0 7px;
            font-weight: bold;
            color: #cbd5e1;
        }

        input, textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #334155;
            border-radius: 8px;
            background: #0b1120;
            color: white;
            font-size: 15px;
        }

        textarea {
            min-height: 90px;
            resize: vertical;
        }

        button {
            margin-top: 15px;
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            background: linear-gradient(135deg, #6366f1, #8b5cf6);
            color: white;
            font-weight: bold;
            cursor: pointer;
        }

        button:hover {
            opacity: 0.9;
        }

        .status {
            color: #86efac;
            font-size: 13px;
            margin-top: 12px;
        }

        .empty {
            padding: 30px;
            text-align: center;
            background: #151f33;
            border-radius: 12px;
            color: #94a3b8;
        }

        @media (max-width: 600px) {
            body {
                padding: 15px;
            }

            .submission {
                padding: 16px;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <div class="topbar">
        <div>
            <h1>Assignment Grading</h1>
            <p class="subtitle">Evaluate student submissions and provide feedback.</p>
        </div>

        <a class="back" href="dashboard.php">← Dashboard</a>
    </div>

    <?php if ($message !== ""): ?>
        <div class="message <?php echo $message_type === 'error' ? 'error' : ''; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <?php if ($submissions->num_rows > 0): ?>

        <?php while ($row = $submissions->fetch_assoc()): ?>

            <div class="submission">

                <div class="student">
                    Student: <?php echo htmlspecialchars($row["student_name"]); ?>
                </div>

                <h2><?php echo htmlspecialchars($row["assignment_title"]); ?></h2>

                <div class="subject">
                    Subject: <?php echo htmlspecialchars($row["subject_name"]); ?>
                    <br>
                    Submitted:
                    <?php echo htmlspecialchars($row["submitted_at"]); ?>
                </div>

                <label>Student's Answer</label>

                <div class="answer"><?php
                    echo htmlspecialchars($row["submission_text"]);
                ?></div>

                <form method="POST">

                    <input
                        type="hidden"
                        name="submission_id"
                        value="<?php echo (int)$row["submission_id"]; ?>"
                    >

                    <label>Marks (Out of 100)</label>

                    <input
                        type="number"
                        name="marks"
                        min="0"
                        max="100"
                        step="0.01"
                        value="<?php
                            echo $row["marks"] !== null
                                ? htmlspecialchars((string)$row["marks"])
                                : "";
                        ?>"
                        placeholder="Enter marks"
                        required
                    >

                    <label>Feedback for Student</label>

                    <textarea
                        name="feedback"
                        placeholder="Write feedback for the student..."
                    ><?php echo htmlspecialchars($row["feedback"] ?? ""); ?></textarea>

                    <button type="submit">Save Marks & Feedback</button>

                </form>

                <?php if ($row["evaluated_at"] !== null): ?>
                    <div class="status">
                        ✓ Evaluated on:
                        <?php echo htmlspecialchars($row["evaluated_at"]); ?>
                    </div>
                <?php endif; ?>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <div class="empty">
            No student submissions are available for grading yet.
        </div>

    <?php endif; ?>

</div>

</body>
</html>

<?php
$stmt->close();
?>
