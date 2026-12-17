<?php 

$page_title = 'DELETE Usage';
//include ('./includes/header_operator.html');

require_once ('db.php'); // Connect to the db.
global $dbc;

if (isset($_POST['delete'])) {
    $id = (int)($_POST['id'] ?? 0);
    $usage_id = (int)($_POST['usage_id'] ?? 0);

    if ($id <= 0) {
        echo '<h1>Error!</h1><p class="error">Invalid report selected.</p>';
    } else {
        $stmt = mysqli_prepare($dbc, "DELETE FROM upload_file WHERE id = ?");

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "i", $id);
            $deleted = mysqli_stmt_execute($stmt);

            if ($deleted && mysqli_stmt_affected_rows($stmt) > 0) {
                echo '<h1>Data deleted successfully!</h1>';
            } else {
                echo '<h1>Error!</h1>
                <p class="error">Could not delete. Please try again.</p>';
            }

            mysqli_stmt_close($stmt);
        } else {
            echo '<h1>Error!</h1>
            <p class="error">Could not prepare the delete request. Please try again.</p>';
        }
    }

    echo '<p><a href="o_upload_retrieve.php?usage_id=' . $usage_id .'">Back to report</a></p>';
} else {
    echo '<h1>Error!</h1><p class="error">Invalid delete request.</p>';
}

@mysqli_close($dbc); // Close the database connection

?>