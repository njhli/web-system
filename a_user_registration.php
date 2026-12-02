<?php
session_start();

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("Location: login.html");
    exit;
}

$page_title = 'REGISTRATION FORM'; 
require_once ('db.php'); // Connect to the db.
//include "./includes/header_admin.html";
global $dbc;

$username = "";
$role = "";
$errors = array();

// Check if the form has been submitted.
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Check for car name.
    if (empty(trim($_POST['username']))) {
        $errors[] = 'You forgot to enter the username.';
    } else {
        $username = trim($_POST['username']);
    }

    if (empty($_POST['password'])) {
        $errors[] = 'You forgot to enter the password.';
    } else {
        $password = $_POST['password'];
    }

    if (empty($_POST['confirm_password'])) {
        $errors[] = 'You forgot to confirm the password.';
    } elseif ($_POST['confirm_password'] !== $_POST['password']) {
        $errors[] = 'The passwords do not match.';
    } 

   // check for car manufacturer 
   if (empty($_POST['role'])) {
            $errors[] = 'You forgot to select a role.';
        } else {
            $role = $_POST['role'];
        } 
    
    if (empty($errors)) { // If everything's okay.

        // Check for duplicate car name.
        $query = "SELECT id FROM users WHERE username = ?";
        $check_stmt = mysqli_prepare($dbc, $query);
        mysqli_stmt_bind_param($check_stmt, "s", $username);
        mysqli_stmt_execute($check_stmt);
        mysqli_stmt_store_result($check_stmt);

        if (mysqli_stmt_num_rows($check_stmt) > 0){
            $errors[] = 'This username is already in use.';
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $insert_sql = "INSERT INTO users (username, password_hash, role) VALUES (?, ?, ?)";
            $insert_stmt = mysqli_prepare($dbc, $insert_sql);
            mysqli_stmt_bind_param($insert_stmt, "sss", $username, $password_hash, $role);
            if (mysqli_stmt_execute($insert_stmt)){
                header("location: a_user_registration.php?success=1");
                exit();
            } else {
                $errors[] = 'Failed to register.';
            } mysqli_stmt_close($insert_stmt);
        }
        mysqli_stmt_close($check_stmt);
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register User</title>
    <link rel="stylesheet" href="includes/layout.css">
</head>

<body>

<main class="login-page">

    <section class="login-card">

        <h1>Register User</h1>

        <?php if (isset($_GET['success'])) : ?>
            <p style="color:green;">
                User registered successfully.
            </p>
        <?php endif; ?>

        <?php if (!empty($errors)) : ?>
            <div style="color:red;">
                <?php foreach ($errors as $error) : ?>
                    <p><?php echo htmlspecialchars($error); ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form action="a_user_registration.php" method="post">

            <label for="username">Username</label>
            <input
                type="text"
                id="username"
                name="username"
                maxlength="50"
                value="<?php echo htmlspecialchars($username); ?>"
                required>

            <label for="password">Password</label>
            <input
                type="password"
                id="password"
                name="password"
                minlength="5"
                required>

            <label for="confirm_password">Confirm Password</label>
            <input
                type="password"
                id="confirm_password"
                name="confirm_password"
                minlength="5"
                required>

            <label for="role">Role</label>
            <select id="role" name="role" required>

                <option value="">Select Role</option>

                <option value="admin"
                    <?php if ($role === "admin") echo "selected"; ?>>
                    Admin
                </option>

                <option value="operator"
                    <?php if ($role === "operator") echo "selected"; ?>>
                    Operator
                </option>

                <option value="user"
                    <?php if ($role === "user") echo "selected"; ?>>
                    User
                </option>

            </select>

            <br><br>

            <button type="submit">
                Register
            </button>

        </form>

    </section>

</main>

</body>
</html>

<?php
mysqli_close($dbc);
?>