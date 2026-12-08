<?php
session_start();

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true
    || ($_SESSION["role"] ?? "") !== "admin") {
    header("Location: login.html");
    exit;
}

require_once __DIR__ . "/includes/profile1.php";

$page_title = 'UPDATE USER DETAILS'; 
require_once ('db.php'); // Connect to the db.
//include "./includes/header_admin.html";
global $dbc;

$selectedId = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$selectedUsername = null;
if ($selectedId > 0) {
    $selectedStmt = mysqli_prepare(
        $dbc, "SELECT * FROM users WHERE id = ?"
    );
    mysqli_stmt_bind_param($selectedStmt, "i", $selectedId);
    mysqli_stmt_execute($selectedStmt);
    $selectedUsername = mysqli_fetch_assoc(
        mysqli_stmt_get_result($selectedStmt)
    );
    mysqli_stmt_close($selectedStmt);
}

// Check if the form has been submitted.
if (isset($_POST['update'])) {
    $errors = [];
    
    if (empty($_POST['id'])) {
        $errors[] = 'You forgot to select a user to update.';
    } else {
        $id = $_POST['id'];
    }

    if (empty($_POST['first_name'])) {
        $errors[] = 'You forgot to enter the first name.';
    } else {
        $first_name = trim($_POST['first_name']);  
    }

    if (empty($_POST['last_name'])){
        $errors[] = 'You forgot to enter the last name.';
    } else {
        $last_name = trim($_POST['last_name']);
    }

    // Check for car name.
    if (empty(trim($_POST['username']))) {
        $errors[] = 'You forgot to enter the username.';
    } else {
        $username = trim($_POST['username']);
    }

   // check for car manufacturer 
   if (empty($_POST['role'])) {
            $errors[] = 'You forgot to select a role.';
        } else {
            $role = $_POST['role'];
        } 
    
    if (empty($errors)) { // If everything's okay.

        $check_stmt = mysqli_prepare($dbc, "SELECT id FROM users WHERE username = ? AND id != ?");
        mysqli_stmt_bind_param($check_stmt, "si", $username, $id);
        mysqli_stmt_execute($check_stmt);
        mysqli_stmt_store_result($check_stmt);

        if (mysqli_stmt_num_rows($check_stmt) > 0){
            $errors[] = 'This username is already in use.';
        } mysqli_stmt_close($check_stmt);
    }

    if (empty($errors)) { // If everything's okay.
            $update_stmt = mysqli_prepare($dbc, "UPDATE users SET username = ?, first_name = ?, last_name = ?, role = ? WHERE id = ?");

            mysqli_stmt_bind_param($update_stmt, "ssssi", $username, $first_name, $last_name, $role, $id);

            if (mysqli_stmt_execute($update_stmt)){
                mysqli_stmt_close($update_stmt);
                echo '<h1>Updated successfully!</h1>';
                exit();
            } else {
                echo '<h1>Error!</h1>
                <p class="error">Could not update the details due to a system error. Please try again.</p>';
                exit();
            }
        $errors[] = 'Failed to update user.';
        mysqli_stmt_close($update_stmt);
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update User</title>
    <link rel="stylesheet" href="includes/layout.css">
</head>

<body>

<main class="login-page">

    <section class="login-card">

        <h1>Update User</h1>

        <?php if (isset($_GET['success'])) : ?>
            <p style="color:green;">
                User updated successfully.
            </p>
        <?php endif; ?>

        <?php if (!empty($errors)) : ?>
            <div style="color:red;">
                <?php foreach ($errors as $error) : ?>
                    <p><?php echo htmlspecialchars($error); ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form action="a_user_update.php" method="post">

            <label for="username">Username</label>
            <input
                type="text"
                id="username"
                name="username"
                maxlength="50"
                value="<?= htmlspecialchars($selectedUsername['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

            <label for="first_name">First Name</label>
            <input
                type="text"
                id="first_name"
                name="first_name"
                maxlength="50"
                value="<?= htmlspecialchars($selectedUsername['first_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

            <label for="last_name">Last Name</label>
            <input
                type="text"
                id="last_name"
                name="last_name"
                maxlength="50"
                value="<?= htmlspecialchars($selectedUsername['last_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

            <label for="role">Role</label>
            <select id="role" name="role" required>
                <?php foreach (['admin', 'operator', 'user'] as $role): ?>
            <option value="<?= htmlspecialchars($role, ENT_QUOTES, 'UTF-8') ?>"
            <?= ($selectedUsername['role'] ?? '') === $role ? 'selected' : '' ?>>
            <?= htmlspecialchars($role, ENT_QUOTES, 'UTF-8') ?>
            </option>
            <?php endforeach; ?>
			</select>

            <br><br>
            <input type="hidden" name="id" value="<?php echo $selectedId; ?>">
            <button type="submit" name="update">Update </button>

        </form>

    </section>

</main>

</body>
</html>

<?php
mysqli_close($dbc);
?>