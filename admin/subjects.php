
<?php
require_once "../includes/auth.php";
requireRole("admin");

require_once "../config/database.php";

$message = "";

// Add or update subject
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST["subject_name"] ?? "");
    $code = strtoupper(trim($_POST["subject_code"] ?? ""));
    $semester = (int)($_POST["semester"] ?? 0);
    $id = (int)($_POST["id"] ?? 0);

    if ($name !== "" && $code !== "" && $semester > 0) {

        if ($id > 0) {
            $stmt = $conn->prepare(
                "UPDATE subjects SET subject_name=?, subject_code=?, semester=? WHERE id=?"
            );
            $stmt->bind_param("ssii", $name, $code, $semester, $id);
            $message = $stmt->execute()
                ? "Subject updated successfully!"
                : "Unable to update subject. Check whether the subject code already exists.";
        } else {
            $stmt = $conn->prepare(
                "INSERT INTO subjects (subject_name, subject_code, semester) VALUES (?, ?, ?)"
            );
            $stmt->bind_param("ssi", $name, $code, $semester);
            $message = $stmt->execute()
                ? "Subject added successfully!"
                : "Unable to add subject. Check whether the subject code already exists.";
        }

    } else {
        $message = "Please fill all fields correctly.";
    }
}

// Delete subject
if (isset($_GET["delete"])) {
    $id = (int)$_GET["delete"];

    if ($id > 0) {
        $stmt = $conn->prepare("DELETE FROM subjects WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        header("Location: subjects.php");
        exit;
    }
}

// Get subject for editing
$editSubject = null;

if (isset($_GET["edit"])) {
    $id = (int)$_GET["edit"];
    $stmt = $conn->prepare("SELECT * FROM subjects WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $editSubject = $stmt->get_result()->fetch_assoc();
}

// Get all subjects
$result = $conn->query("SELECT * FROM subjects ORDER BY semester, subject_name");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Subject Management - UniSync</title>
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
            padding: 12px 22px;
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

        a {
            color: #465bd6;
            text-decoration: none;
            margin-right: 10px;
        }

        .message {
            color: green;
            margin-bottom: 15px;
        }

        .back {
            display: inline-block;
            margin-bottom: 20px;
        }
    </style>
</head>

<body>
<div class="container">

    <a class="back" href="dashboard.php">← Back to Admin Dashboard</a>

    <div class="card">
        <h2>Subject Management</h2>

        <?php if ($message): ?>
            <p class="message">
                <?= htmlspecialchars($message) ?>
            </p>
        <?php endif; ?>

        <form method="POST">

            <input type="hidden" name="id"
                value="<?= htmlspecialchars($editSubject["id"] ?? "") ?>">

            <label>Subject Name</label>
            <input type="text" name="subject_name"
                placeholder="Enter subject name"
                value="<?= htmlspecialchars($editSubject["subject_name"] ?? "") ?>"
                required>

            <label>Subject Code</label>
            <input type="text" name="subject_code"
                placeholder="Enter subject code"
                value="<?= htmlspecialchars($editSubject["subject_code"] ?? "") ?>"
                required>

            <label>Semester</label>
            <select name="semester" required>
                <option value="">Select Semester</option>

                <?php for ($i = 1; $i <= 8; $i++): ?>
                    <option value="<?= $i ?>"
                        <?= (isset($editSubject["semester"]) &&
                        $editSubject["semester"] == $i) ? "selected" : "" ?>>
                        Semester <?= $i ?>
                    </option>
                <?php endfor; ?>

            </select>

            <button type="submit">
                <?= $editSubject ? "Update Subject" : "Add Subject" ?>
            </button>

        </form>
    </div>

    <div class="card">
        <h2>Registered Subjects</h2>

        <table>
            <tr>
                <th>ID</th>
                <th>Subject Name</th>
                <th>Subject Code</th>
                <th>Semester</th>
                <th>Actions</th>
            </tr>

            <?php while ($subject = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= $subject["id"] ?></td>
                    <td><?= htmlspecialchars($subject["subject_name"]) ?></td>
                    <td><?= htmlspecialchars($subject["subject_code"]) ?></td>
                    <td><?= $subject["semester"] ?></td>
                    <td>
                        <a href="subjects.php?edit=<?= $subject["id"] ?>">Edit</a>

                        <a href="subjects.php?delete=<?= $subject["id"] ?>"
                           onclick="return confirm('Delete this subject?')">
                            Delete
                        </a>
                    </td>
                </tr>
            <?php endwhile; ?>

        </table>
    </div>

</div>
</body>
</html>

