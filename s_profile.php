<?php
session_start();

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("Location: login.html");
    exit;
}

$page_title = 'UPDATE USER DETAILS'; 
require_once ('db.php'); // Connect to the db.
global $dbc;

$selectedId = (int)($_SESSION['id'] ?? 0);
$selectedUsername = null;
    $selectedStmt = mysqli_prepare(
        $dbc, "SELECT  
        u.username, a.full_name
        FROM users u
        JOIN academic_staff a ON u.id = a.user_id
        WHERE u.id = ?"
    );
    mysqli_stmt_bind_param($selectedStmt, "i", $selectedId);
    mysqli_stmt_execute($selectedStmt);
    $selectedUsername = mysqli_fetch_assoc(
        mysqli_stmt_get_result($selectedStmt)
    );
    mysqli_stmt_close($selectedStmt);

// Check if the form has been submitted.
if (isset($_POST['update'])) {
    $errors = [];
    $username = trim($_POST['username'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');

    if ($username === '') {
        $errors[] = 'Please enter a username.';
    }

    if ($full_name === '') {
        $errors[] = 'Please enter your full name.';
    }

    if (empty($errors)) {
        $check_stmt = mysqli_prepare(
            $dbc,
            "SELECT id FROM users WHERE username = ? AND id != ?"
        );
        mysqli_stmt_bind_param($check_stmt, "si", $username, $selectedId);
        mysqli_stmt_execute($check_stmt);
        mysqli_stmt_store_result($check_stmt);

        if (mysqli_stmt_num_rows($check_stmt) > 0) {
            $errors[] = 'This username is already in use.';
        }
        mysqli_stmt_close($check_stmt);
    }

    if (empty($errors)) {
        mysqli_begin_transaction($dbc);

        $user_stmt = mysqli_prepare(
            $dbc,
            "UPDATE users SET username = ? WHERE id = ?"
        );
        $staff_stmt = mysqli_prepare(
            $dbc,
            "UPDATE academic_staff SET full_name = ? WHERE user_id = ?"
        );

        if ($user_stmt === false || $staff_stmt === false) {
            if ($user_stmt !== false) {
                mysqli_stmt_close($user_stmt);
            }
            if ($staff_stmt !== false) {
                mysqli_stmt_close($staff_stmt);
            }
            mysqli_rollback($dbc);
            $errors[] = 'Unable to prepare the update.';
        } else {
            mysqli_stmt_bind_param($user_stmt, "si", $username, $selectedId);
            mysqli_stmt_bind_param($staff_stmt, "si", $full_name, $selectedId);

            $user_saved = mysqli_stmt_execute($user_stmt);
            $staff_saved = $user_saved && mysqli_stmt_execute($staff_stmt);

            mysqli_stmt_close($user_stmt);
            mysqli_stmt_close($staff_stmt);

            if ($user_saved && $staff_saved) {
                mysqli_commit($dbc);
                header("Location: s_profile.php?success=1");
                exit;
            }

            mysqli_rollback($dbc);
            $errors[] = 'Unable to update your details. Please try again.';
        }
    }
}
include "./includes/header_staff.html";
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

        <form action="s_profile.php" method="post">

            <label for="username">Username</label>
            <input
                type="text"
                id="username"
                name="username"
                maxlength="50"
                value="<?= htmlspecialchars($selectedUsername['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

            <label for="full_name">Full Name</label>
            <input
                type="text"
                id="full_name"
                name="full_name"
                maxlength="50"
                value="<?= htmlspecialchars($selectedUsername['full_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

            <br><br>
            <button type="submit" name="update">Update </button>

        </form>

    </section>

</main>

</body>
</html>

<?php
mysqli_close($dbc);
?>