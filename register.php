<?php
session_start();
require_once "db.php";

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
    $allowed_roles = ["admin", "operator", "user"];
    if(!in_array($selected_role, $allowed_roles)){
        $errors[] = "Please select a valid role.";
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
        $insert_stmt = mysqli_prepare($dbc, "INSERT INTO users (username, password_hash, role) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($insert_stmt, "sss", $username, $password_hash, $selected_role);
        if (mysqli_stmt_execute($insert_stmt)){
            $id = mysqli_insert_id($dbc);
            mysqli_stmt_close($insert_stmt);
            if ($selected_role === "admin"){
                $role = "admin";
            } elseif ($selected_role === "operator"){
                $role = "operator";
            } else {
                $role = "user";
            }

            $role_stmt = mysqli_prepare($dbc, "INSERT INTO $role (id) VALUES (?)");
            mysqli_stmt_bind_param($role_stmt, "i", $id);
            if (mysqli_stmt_execute($role_stmt)){
                mysqli_stmt_close($role_stmt);
                mysqli_commit($dbc);
                mysqli_close($dbc);
                header("Location: login.html?registered=1");
                exit();
            } mysqli_stmt_close($role_stmt);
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
        <form action="register.php" method="post">
            <label for="username">Username</label>
            <input id="username" type="text" name="username" maxlength="50" value="<?php echo htmlspecialchars($username); ?>" required>

            <label for="password">Password (at least 5 characters)</label>
            <input id="password" type="password" name="password" minlength="5" required>
            <label for="confirm_password">Confirm Password</label>
            <input id="confirm_password" type="password" name="confirm_password" minlength="5" required>

            <label for="role">Role</label>
            <select name="role" class="select" required>
                <option value="">Select role</option>
                <option value="admin" <?php if($selected_role === "admin") echo "selected"; ?>>Admin</option>
                <option value="operator" <?php if($selected_role === "operator") echo "selected"; ?>>Operator</option>
                <option value="user" <?php if($selected_role === "user") echo "selected"; ?>>User</option>
            </select>

            <button type="submit">Register</button>
            <p class="login-link">Already have an account? <a href="login.html">Login here</a></p>
        </form>
    </section>
</main>
</body>
</html>