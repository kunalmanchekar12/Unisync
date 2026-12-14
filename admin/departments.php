
<?php
require_once "../includes/auth.php";
requireRole("admin");
require_once "../config/database.php";

$message = "";

// Add or update department
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["department_name"] ?? "");
    $code = strtoupper(trim($_POST["department_code"] ?? ""));
    $id = (int)($_POST["id"] ?? 0);

    if ($name !== "" && $code !== "") {
        if ($id > 0) {
            $stmt = $conn->prepare(
                "UPDATE departments SET department_name=?, department_code=? WHERE id=?"
            );
            $stmt->bind_param("ssi", $name, $code, $id);
            $message = $stmt->execute()
                ? "Department updated successfully!"
                : "Unable to update. Department code may already exist.";
        } else {
            $stmt = $conn->prepare(
                "INSERT INTO departments (department_name, department_code) VALUES (?, ?)"
            );
            $stmt->bind_param("ss", $name, $code);
            $message = $stmt->execute()
                ? "Department added successfully!"
                : "Unable to add. Department code may already exist.";
        }
    } else {
        $message = "Please fill in all fields.";
    }
}

// Delete department
if (isset($_GET["delete"])) {
    $id = (int)$_GET["delete"];

    if ($id > 0) {
        $stmt = $conn->prepare("DELETE FROM departments WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        header("Location: departments.php");
        exit;
    }
}

// Get department for editing
$editDepartment = null;

if (isset($_GET["edit"])) {
    $id = (int)$_GET["edit"];
    $stmt = $conn->prepare("SELECT * FROM departments WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $editDepartment = $stmt->get_result()->fetch_assoc();
}

// Get all departments
$result = $conn->query("SELECT * FROM departments ORDER BY department_name");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Department Management - UniSync</title>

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

        input {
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
        <h2>Department Management</h2>

        <?php if ($message): ?>
            <p class="message"><?= htmlspecialchars($message) ?></p>
        <?php endif; ?>

        <form method="POST">

            <input type="hidden" name="id"
                value="<?= htmlspecialchars($editDepartment["id"] ?? "") ?>">

            <label>Department Name</label>
            <input type="text" name="department_name"
                placeholder="Enter department name"
                value="<?= htmlspecialchars($editDepartment["department_name"] ?? "") ?>"
                required>

            <label>Department Code</label>
            <input type="text" name="department_code"
                placeholder="Enter department code"
                value="<?= htmlspecialchars($editDepartment["department_code"] ?? "") ?>"
                required>

            <button type="submit">
                <?= $editDepartment ? "Update Department" : "Add Department" ?>
            </button>

        </form>
    </div>

    <div class="card">
        <h2>Registered Departments</h2>

        <table>
            <tr>
                <th>ID</th>
                <th>Department Name</th>
                <th>Department Code</th>
                <th>Actions</th>
            </tr>

            <?php while ($department = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= $department["id"] ?></td>
                    <td><?= htmlspecialchars($department["department_name"]) ?></td>
                    <td><?= htmlspecialchars($department["department_code"]) ?></td>
                    <td>
                        <a href="departments.php?edit=<?= $department["id"] ?>">Edit</a>

                        <a href="departments.php?delete=<?= $department["id"] ?>"
                           onclick="return confirm('Delete this department?')">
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
