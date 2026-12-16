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
        u.username, o.full_name
        FROM users u
        JOIN operator o ON u.id = o.user_id
        WHERE u.id = ?"
    );
    mysqli_stmt_bind_param($selectedStmt, "i", $selectedId);
    mysqli_stmt_execute($selectedStmt);
    $selectedUsername = mysqli_fetch_assoc(
        mysqli_stmt_get_result($selectedStmt)
    );
    mysqli_stmt_close($selectedStmt);

$allInstruments = [];
$instrumentResult = mysqli_query(
    $dbc,
    "SELECT id, acronym, instrument_name
     FROM analytical_instrument
     ORDER BY acronym"
);

while ($row = mysqli_fetch_assoc($instrumentResult)) {
    $allInstruments[] = $row;
}

$operatorStmt = mysqli_prepare(
    $dbc,
    "SELECT id FROM operator WHERE user_id = ?"
);
mysqli_stmt_bind_param($operatorStmt, "i", $selectedId);
mysqli_stmt_execute($operatorStmt);
$operatorRow = mysqli_fetch_assoc(mysqli_stmt_get_result($operatorStmt));
mysqli_stmt_close($operatorStmt);

$operatorId = (int)($operatorRow['id'] ?? 0);
$selectedInstrumentIds = [];

$assignedStmt = mysqli_prepare(
    $dbc,
    "SELECT instrument_id FROM operator_instrument WHERE operator_id = ?"
);
mysqli_stmt_bind_param($assignedStmt, "i", $operatorId);
mysqli_stmt_execute($assignedStmt);
$assignedResult = mysqli_stmt_get_result($assignedStmt);

while ($row = mysqli_fetch_assoc($assignedResult)) {
    $selectedInstrumentIds[] = (int)$row['instrument_id'];
}
mysqli_stmt_close($assignedStmt);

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

$instrumentIds = [];

if (isset($_POST['instrument_id']) && is_array($_POST['instrument_id'])) {
    foreach ($_POST['instrument_id'] as $instrumentId) {
        $instrumentId = (int)$instrumentId;

        if ($instrumentId > 0 && !in_array($instrumentId, $instrumentIds, true)) {
            $instrumentIds[] = $instrumentId;
        }
    }
}

    if (empty($errors)) {
        mysqli_begin_transaction($dbc);

        $user_stmt = mysqli_prepare(
            $dbc,
            "UPDATE users SET username = ? WHERE id = ?"
        );
        $staff_stmt = mysqli_prepare(
            $dbc,
            "UPDATE operator SET full_name = ? WHERE user_id = ?"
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
        
$assignments_saved = false;

if ($user_saved && $staff_saved && $operatorId > 0) {
    $delete_stmt = mysqli_prepare(
        $dbc,
        "DELETE FROM operator_instrument WHERE operator_id = ?"
    );
    $insert_stmt = mysqli_prepare(
        $dbc,
        "INSERT INTO operator_instrument (operator_id, instrument_id)
         VALUES (?, ?)"
    );

    if ($delete_stmt !== false && $insert_stmt !== false) {
        mysqli_stmt_bind_param($delete_stmt, "i", $operatorId);
        $assignments_saved = mysqli_stmt_execute($delete_stmt);

        if ($assignments_saved) {
            foreach ($instrumentIds as $instrumentId) {
                mysqli_stmt_bind_param(
                    $insert_stmt,
                    "ii",
                    $operatorId,
                    $instrumentId
                );

                if (!mysqli_stmt_execute($insert_stmt)) {
                    $assignments_saved = false;
                    break;
                }
            }
        }

        mysqli_stmt_close($delete_stmt);
        mysqli_stmt_close($insert_stmt);
    }
}

if ($user_saved && $staff_saved && $assignments_saved) {
    mysqli_commit($dbc);
    header("Location: o_profile.php?success=1");
    exit;
}

            mysqli_rollback($dbc);
            $errors[] = 'Unable to update your details. Please try again.';
        }
    }
}
include "./includes/header_operator.html";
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

<main class="usage-page">

    <section class="usage-card">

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

        <form action="o_profile.php" method="post">

            <label for="username">Username</label>
            <input
                type="text"
                id="username"
                name="username"
                maxlength="50"
                value="<?= htmlspecialchars($selectedUsername['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>"><br>

            <label for="full_name">Full Name</label>
            <input
                type="text"
                id="full_name"
                name="full_name"
                maxlength="50"
                value="<?= htmlspecialchars($selectedUsername['full_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"><br>

    <p>Analytical Instrument:</p>
        <?php foreach ($allInstruments as $instrument): ?>
            <label>
                <input type="checkbox" name="instrument_id[]" value="<?= (int)$instrument['id'] ?>"
                <?= in_array((int)$instrument['id'], $selectedInstrumentIds, true) ? 'checked' : '' ?>>
                <?= htmlspecialchars($instrument['acronym'], ENT_QUOTES, 'UTF-8') ?>
            </label><br>
        <?php endforeach; ?>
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