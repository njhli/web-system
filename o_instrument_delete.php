<?php

$page_title = 'DELETE Instrument';
include ('./includes/header_operator.html');

require_once ('db.php'); // Connect to the db.
global $dbc;

if (isset($_POST['toggle'])) {
    $id = (int)($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($id <= 0 || !in_array($action, ['deactivate', 'activate'], true)) {
        echo '<h1>Error!</h1><p class="error">Invalid instrument selected.</p>';
    } else {
        $active = $action === 'activate' ? 1 : 0;
        $stmt = mysqli_prepare(
            $dbc,
            "UPDATE analytical_instrument SET is_active = ? WHERE id = ? AND is_active <> ?"
        );

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "iii", $active, $id, $active);
            $updated = mysqli_stmt_execute($stmt);

            if ($updated && mysqli_stmt_affected_rows($stmt) > 0) {
                echo $active
                    ? '<h1>Instrument reactivated successfully!</h1>'
                    : '<h1>Instrument deactivated successfully!</h1>';
            } else {
                echo '<h1>Error!</h1>
                <p class="error">Instrument status was not changed. It may not exist or may already have this status.</p>';
            }

            mysqli_stmt_close($stmt);
        } else {
            echo '<h1>Error!</h1>
            <p class="error">Could not prepare the status update. Please try again.</p>';
        }
    }

    echo '<p><a href="o_instrument_view.php">Back to instruments</a></p>';
} else {
    echo '<h1>Error!</h1><p class="error">Invalid status update request.</p>';
}

@mysqli_close($dbc); // Close the database connection

?>