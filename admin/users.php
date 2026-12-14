
<?php

require_once "../includes/auth.php";
requireRole("admin");

require_once "../config/database.php";

// Security: create CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$message = "";
$messageType = "success";

function clean($value) {
    return htmlspecialchars($value, ENT_QUOTES, "UTF-8");
}

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        exit("Invalid request. Please refresh the page.");
    }

    $action = $_POST["action"] ?? "";

    // ADD USER
    if ($action === "add") {

        $name = trim($_POST["name"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $password = $_POST["password"] ?? "";
        $role = $_POST["role"] ?? "";

        if (
            $name === "" ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            strlen($password) < 8 ||
            !in_array($role, ["student", "faculty", "admin"], true)
        ) {
            $message = "Enter valid details. Password must have at least 8 characters.";
            $messageType = "error";

        } else {

            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare(
                "INSERT INTO users (name, email, password, role)
                 VALUES (?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "ssss",
                $name,
                $email,
                $hashedPassword,
                $role
            );

            if ($stmt->execute()) {
                $message = "User added successfully!";
            } else {
                $message = $stmt->errno === 1062
                    ? "This email address is already registered."
                    : "Unable to add user. Please check the database.";
                $messageType = "error";
            }

            $stmt->close();
        }
    }

    // UPDATE USER
    if ($action === "edit") {

        $id = (int)($_POST["id"] ?? 0);
        $name = trim($_POST["name"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $password = $_POST["password"] ?? "";
        $role = $_POST["role"] ?? "";

        if (
            $id <= 0 ||
            $name === "" ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            !in_array($role, ["student", "faculty", "admin"], true) ||
            ($password !== "" && strlen($password) < 8)
        ) {
            $message = "Please enter valid user details.";
            $messageType = "error";

        } else {

            if ($password !== "") {

                $hashedPassword = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $stmt = $conn->prepare(
                    "UPDATE users
                     SET name=?, email=?, password=?, role=?
                     WHERE id=?"
                );

                $stmt->bind_param(
                    "ssssi",
                    $name,
                    $email,
                    $hashedPassword,
                    $role,
                    $id
                );

            } else {

                $stmt = $conn->prepare(
                    "UPDATE users
                     SET name=?, email=?, role=?
                     WHERE id=?"
                );

                $stmt->bind_param(
                    "sssi",
                    $name,
                    $email,
                    $role,
                    $id
                );
            }

            if ($stmt->execute()) {
                $message = "User updated successfully!";
            } else {
                $message = $stmt->errno === 1062
                    ? "This email address is already registered."
                    : "Unable to update user.";
                $messageType = "error";
            }

            $stmt->close();
        }
    }

    // DELETE USER
    if ($action === "delete") {

        $id = (int)($_POST["id"] ?? 0);

        if ($id === (int)$_SESSION["user_id"]) {

            $message = "You cannot delete your own admin account.";
            $messageType = "error";

        } elseif ($id <= 0) {

            $message = "Invalid user selected.";
            $messageType = "error";

        } else {

            $stmt = $conn->prepare(
                "DELETE FROM users WHERE id=?"
            );

            $stmt->bind_param("i", $id);

            if ($stmt->execute() && $stmt->affected_rows > 0) {
                $message = "User deleted successfully!";
            } else {
                $message = "User could not be deleted.";
                $messageType = "error";
            }

            $stmt->close();
        }
    }
}

// Get user selected for editing
$editUser = null;

if (isset($_GET["edit"])) {

    $editId = (int)$_GET["edit"];

    $stmt = $conn->prepare(
        "SELECT id, name, email, role
         FROM users WHERE id=?"
    );

    $stmt->bind_param("i", $editId);
    $stmt->execute();

    $result = $stmt->get_result();
    $editUser = $result->fetch_assoc();

    $stmt->close();
}

// Fetch all users
$result = $conn->query(
    "SELECT id, name, email, role, created_at
     FROM users ORDER BY id DESC"
);

$totalUsers = $result->num_rows;

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>User Management | UniSync</title>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f4f6fb;
    color: #1e293b;
}

header {
    background: #172554;
    color: white;
    padding: 20px 30px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

header a {
    color: white;
    text-decoration: none;
}

.container {
    max-width: 1200px;
    margin: auto;
    padding: 30px;
}

.back {
    color: #2563eb;
    text-decoration: none;
    display: inline-block;
    margin-bottom: 20px;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    margin-bottom: 25px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.04);
}

h2 {
    margin-top: 0;
}

input, select {
    width: 100%;
    padding: 12px;
    border: 1px solid #cbd5e1;
    border-radius: 7px;
    margin-top: 7px;
    margin-bottom: 17px;
    font-size: 14px;
}

label {
    font-weight: bold;
    font-size: 14px;
}

button {
    border: none;
    padding: 11px 17px;
    border-radius: 7px;
    cursor: pointer;
    font-size: 14px;
}

.primary {
    background: #2563eb;
    color: white;
}

.cancel {
    background: #64748b;
    color: white;
    text-decoration: none;
    padding: 11px 15px;
    border-radius: 7px;
}

.edit {
    background: #dbeafe;
    color: #1d4ed8;
}

.delete {
    background: #fee2e2;
    color: #b91c1c;
}

.message {
    padding: 13px;
    border-radius: 7px;
    margin-bottom: 20px;
}

.success {
    background: #dcfce7;
    color: #166534;
}

.error {
    background: #fee2e2;
    color: #991b1b;
}

.count {
    font-size: 28px;
    color: #2563eb;
    font-weight: bold;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 650px;
}

th, td {
    padding: 14px;
    border-bottom: 1px solid #e2e8f0;
    text-align: left;
    font-size: 14px;
}

th {
    background: #f8fafc;
}

.role {
    background: #dbeafe;
    color: #1d4ed8;
    padding: 5px 9px;
    border-radius: 20px;
    font-size: 12px;
}

.actions {
    display: flex;
    gap: 8px;
    align-items: center;
}

.actions form {
    margin: 0;
}

@media(max-width:650px) {
    .container {
        padding: 15px;
    }

    header {
        padding: 18px;
    }

    .card {
        padding: 17px;
    }
}

</style>

</head>

<body>

<header>

    <h2>UniSync | Admin</h2>

    <a href="../logout.php">Logout ↪</a>

</header>

<div class="container">

    <a href="dashboard.php" class="back">
        ← Back to Admin Dashboard
    </a>

    <h1>User Management</h1>

    <p>Manage student, faculty and administrator accounts.</p>

    <?php if ($message !== ""): ?>

        <div class="message <?php echo $messageType; ?>">
            <?php echo clean($message); ?>
        </div>

    <?php endif; ?>

    <!-- TOTAL USERS -->

    <div class="card">

        <p>Total Registered Users</p>

        <div class="count">
            <?php echo $totalUsers; ?>
        </div>

    </div>

    <!-- ADD / EDIT USER FORM -->

    <div class="card">

        <h2>
            <?php echo $editUser ? "Edit User" : "Add New User"; ?>
        </h2>

        <form method="POST" action="users.php">

            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo clean($_SESSION["csrf_token"]); ?>"
            >

            <input
                type="hidden"
                name="action"
                value="<?php echo $editUser ? "edit" : "add"; ?>"
            >

            <?php if ($editUser): ?>

                <input
                    type="hidden"
                    name="id"
                    value="<?php echo (int)$editUser["id"]; ?>"
                >

            <?php endif; ?>

            <label>Full Name</label>

            <input
                type="text"
                name="name"
                placeholder="Enter full name"
                value="<?php echo $editUser ? clean($editUser["name"]) : ""; ?>"
                required
            >

            <label>Email Address</label>

            <input
                type="email"
                name="email"
                placeholder="Enter email address"
                value="<?php echo $editUser ? clean($editUser["email"]) : ""; ?>"
                required
            >

            <label>
                Password
                <?php if ($editUser): ?>
                    (Leave blank to keep existing password)
                <?php endif; ?>
            </label>

            <input
                type="password"
                name="password"
                placeholder="<?php echo $editUser ? "New password (optional)" : "Create password (minimum 8 characters)"; ?>"
                <?php echo $editUser ? "" : "required minlength='8'"; ?>
            >

            <label>User Role</label>

            <select name="role" required>

                <option value="student"
                    <?php echo ($editUser && $editUser["role"] === "student") ? "selected" : ""; ?>>
                    Student
                </option>

                <option value="faculty"
                    <?php echo ($editUser && $editUser["role"] === "faculty") ? "selected" : ""; ?>>
                    Faculty
                </option>

                <option value="admin"
                    <?php echo ($editUser && $editUser["role"] === "admin") ? "selected" : ""; ?>>
                    Admin
                </option>

            </select>

            <button type="submit" class="primary">

                <?php echo $editUser ? "Update User" : "Add User"; ?>

            </button>

            <?php if ($editUser): ?>

                <a href="users.php" class="cancel">
                    Cancel
                </a>

            <?php endif; ?>

        </form>

    </div>

    <!-- USER LIST -->

    <div class="card">

        <h2>Registered Users</h2>

        <br>

        <div class="table-wrap">

            <table>

                <thead>

                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Registration Date</th>
                        <th>Actions</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if ($result && $result->num_rows > 0): ?>

                        <?php while ($user = $result->fetch_assoc()): ?>

                            <tr>

                                <td><?php echo (int)$user["id"]; ?></td>

                                <td><?php echo clean($user["name"]); ?></td>

                                <td><?php echo clean($user["email"]); ?></td>

                                <td>
                                    <span class="role">
                                        <?php echo ucfirst(clean($user["role"])); ?>
                                    </span>
                                </td>

                                <td><?php echo clean($user["created_at"]); ?></td>

                                <td>

                                    <div class="actions">

                                        <a
                                            href="users.php?edit=<?php echo (int)$user["id"]; ?>"
                                            class="cancel edit"
                                        >
                                            Edit
                                        </a>

                                        <?php if ((int)$user["id"] !== (int)$_SESSION["user_id"]): ?>

                                            <form method="POST" action="users.php"
                                                onsubmit="return confirm('Are you sure you want to delete this user?');">

                                                <input type="hidden" name="csrf_token"
                                                    value="<?php echo clean($_SESSION["csrf_token"]); ?>">

                                                <input type="hidden" name="action" value="delete">

                                                <input type="hidden" name="id"
                                                    value="<?php echo (int)$user["id"]; ?>">

                                                <button type="submit" class="delete">
                                                    Delete
                                                </button>

                                            </form>

                                        <?php endif; ?>

                                    </div>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6">No users registered yet.</td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

</body>
</html>
