<?php
session_start();

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("Location: login.html");
    exit;
}

require_once __DIR__ . "/includes/profile1.php";

$page_title = 'REGISTRATION FORM'; 
require_once ('db.php'); // Connect to the db.
//include "./includes/header_admin.html";
global $dbc;

$username = trim($_POST["username"] ?? "");
$password = $_POST["password"] ?? "";
$selected_role = trim($_POST["role"] ?? "");
$errors = [];
$success_message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST"){
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";
    $selected_role = trim($_POST["role"] ?? "");

    if ($username === ""){
        $errors[] = "Please enter a username.";
    }
    if ($password === ""){
        $errors[] = "Please enter a password.";
    } elseif (strlen($password) < 5){
        $errors[] = "Password must be at least 5 characters long.";
    }

$role_id = filter_var($selected_role, FILTER_VALIDATE_INT);

if ($role_id === false || $role_id < 1) {
    $errors[] = "Please select a valid role.";
} else {
    $role_check_stmt = mysqli_prepare($dbc, "SELECT id FROM roles WHERE id = ?");
    mysqli_stmt_bind_param($role_check_stmt, "i", $role_id);
    mysqli_stmt_execute($role_check_stmt);
    mysqli_stmt_store_result($role_check_stmt);

    if (mysqli_stmt_num_rows($role_check_stmt) !== 1) {
        $errors[] = "Please select a valid role.";
    }

    mysqli_stmt_close($role_check_stmt);
}
    if ($confirm_password !== $password){
        $errors[] = "Passwords do not match.";
    }

    if (empty($errors)){
        $check_stmt = mysqli_prepare($dbc, "SELECT id FROM users WHERE username = ? LIMIT 1");
        mysqli_stmt_bind_param($check_stmt, "s", $username);
        mysqli_stmt_execute($check_stmt);
        mysqli_stmt_store_result($check_stmt);

        if (mysqli_stmt_num_rows($check_stmt) > 0) {
            $errors[] = "An account with that username already exists.";
        }
        mysqli_stmt_close($check_stmt);
    }
    if (empty($errors)){
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        mysqli_begin_transaction($dbc);
        $insert_stmt = mysqli_prepare($dbc, "INSERT INTO users (username, password_hash, role_id) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($insert_stmt, "ssi", $username, $password_hash, $role_id);
        if (mysqli_stmt_execute($insert_stmt)) {
            mysqli_stmt_close($insert_stmt);
            mysqli_commit($dbc);
            mysqli_close($dbc);
            header("Location: a_user_registration.php?success=1");
            exit();
        } else{
            mysqli_stmt_close($insert_stmt);
        }
        mysqli_rollback($dbc);
        $errors[] = "Registration failed. Please try again.";
    }
}
$safeMessage = htmlspecialchars(implode(" ", $errors), ENT_QUOTES, "UTF-8");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="includes/layout.css">
    <title>Register</title>
</head>
<body>
<main class="login-page">
    <section class="login-card">
        <h1>Register</h1>
        <?php if ($safeMessage !== ""): ?>
            <p class="error" role="alert"><?php echo $safeMessage; ?></p>
        <?php endif; ?>
        <form action="a_user_registration.php" method="post">
            <label for="username">Username</label>
            <input id="username" type="text" name="username" maxlength="50" value="<?php echo htmlspecialchars($username); ?>" required>

            <label for="password">Password (at least 5 characters)</label>
            <input id="password" type="password" name="password" minlength="5" required>
            <label for="confirm_password">Confirm Password</label>
            <input id="confirm_password" type="password" name="confirm_password" minlength="5" required>

            <label for="role">Role</label>
            <select name="role" class="select" required>
                <option value="">Select role</option>
                <?php
                $roles_result = mysqli_query($dbc, "SELECT id, role_name FROM roles ORDER BY role_name");
                while ($role = mysqli_fetch_assoc($roles_result)):
                ?>
                <option value="<?php echo (int)$role["id"]; ?>"
                <?php if ((string)$selected_role === (string)$role["id"]) echo "selected"; ?>>
                <?php echo htmlspecialchars($role["role_name"], ENT_QUOTES, "UTF-8"); ?>
            </option>
            <?php endwhile; ?>
            </select>
            <button type="submit">Register</button>
        </form>
    </section>
</main>
</body>
</html>