
<?php
require_once "../config/database.php";
require_once "../includes/auth.php";

requireRole("faculty");

$faculty_id = $_SESSION["user_id"];
$message = "";

$subjects = $conn->prepare("
    SELECT DISTINCT s.id, s.subject_name
    FROM timetable t
    JOIN subjects s ON t.subject_id = s.id
    WHERE t.faculty_id = ?
");
$subjects->bind_param("i", $faculty_id);
$subjects->execute();
$subject_list = $subjects->get_result();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $subject_id = (int)$_POST["subject_id"];
    $title = trim($_POST["title"]);
    $description = trim($_POST["description"]);
    $due_date = $_POST["due_date"];

    $check = $conn->prepare("
        SELECT id FROM timetable
        WHERE faculty_id = ? AND subject_id = ?
    ");
    $check->bind_param("ii", $faculty_id, $subject_id);
    $check->execute();

    if ($check->get_result()->num_rows === 0) {
        $message = "You are not assigned to this subject.";
    } elseif ($title === "" || $due_date === "") {
        $message = "Please fill all required fields.";
    } elseif ($due_date < date("Y-m-d")) {
        $message = "Please select today or a future due date.";
    } else {
        $stmt = $conn->prepare("
            INSERT INTO assignments
            (faculty_id, subject_id, title, description, due_date)
            VALUES (?, ?, ?, ?, ?)
        ");

        $stmt->bind_param(
            "iisss",
            $faculty_id,
            $subject_id,
            $title,
            $description,
            $due_date
        );

        if ($stmt->execute()) {
            $message = "Assignment created successfully!";
        } else {
            $message = "Error creating assignment.";
        }
    }
}

$list = $conn->prepare("
    SELECT a.*, s.subject_name
    FROM assignments a
    JOIN subjects s ON a.subject_id = s.id
    WHERE a.faculty_id = ?
    ORDER BY a.created_at DESC
");
$list->bind_param("i", $faculty_id);
$list->execute();
$assignments = $list->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Faculty Assignments - UniSync</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            margin: 0;
            padding: 25px;
        }
        .container {
            max-width: 850px;
            margin: auto;
        }
        .box {
            background: white;
            padding: 22px;
            margin-bottom: 20px;
            border-radius: 10px;
        }
        input, select, textarea {
            width: 100%;
            padding: 11px;
            margin: 8px 0 15px;
            box-sizing: border-box;
        }
        button {
            background: #2457d6;
            color: white;
            padding: 12px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }
        .message {
            color: #167a38;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>

<div class="container">

    <h1>Assignment Management</h1>
    <p>Create and manage your subject assignments.</p>

    <div class="box">
        <h2>Create New Assignment</h2>

        <?php if ($message !== ""): ?>
            <p class="message">
                <?php echo htmlspecialchars($message); ?>
            </p>
        <?php endif; ?>

        <form method="POST">

            <label>Select Subject</label>
            <select name="subject_id" required>
                <option value="">Choose Subject</option>

                <?php while ($subject = $subject_list->fetch_assoc()): ?>
                    <option value="<?php echo $subject["id"]; ?>">
                        <?php echo htmlspecialchars($subject["subject_name"]); ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <label>Assignment Title</label>
            <input type="text" name="title"
                   placeholder="Enter assignment title" required>

            <label>Description</label>
            <textarea name="description" rows="4"
                      placeholder="Enter assignment instructions"></textarea>

            <label>Due Date</label>
            <input type="date" name="due_date" min="<?php echo date('Y-m-d'); ?>" required>

            <button type="submit">Create Assignment</button>

        </form>
    </div>

    <div class="box">
        <h2>My Assignments</h2>

        <table>
            <tr>
                <th>Subject</th>
                <th>Title</th>
                <th>Due Date</th>
            </tr>

            <?php while ($row = $assignments->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row["subject_name"]); ?></td>
                    <td><?php echo htmlspecialchars($row["title"]); ?></td>
                    <td><?php echo htmlspecialchars($row["due_date"]); ?></td>
                </tr>
            <?php endwhile; ?>
        </table>
    </div>

    <p><a href="dashboard.php">Back to Faculty Dashboard</a></p>

</div>

</body>
</html>
