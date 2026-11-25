<?php 

$page_title = 'DELETE Student';
include ('./includes/header_admin.html');

require_once ('db.php'); // Connect to the db.
global $dbc;

if (isset($_POST['delete'])) {
    $id = (int)($_POST['id'] ?? 0);

    if ($id <= 0) {
        echo '<h1>Error!</h1><p class="error">Invalid student selected.</p>';
        } else {
        $check = mysqli_prepare($dbc,"SELECT id FROM instrument_usage WHERE student_id = ? LIMIT 1");

        if (!$check) {
        echo '<p class="error">Could not check usage records.</p>';
        }else{
        mysqli_stmt_bind_param($check, "i", $id);
        if (!mysqli_stmt_execute($check)) {
            echo '<p class="error">Could not check usage records.</p>';
        } else {
            mysqli_stmt_store_result($check);

        if (mysqli_stmt_num_rows($check)>0){
            echo '<p class= "error" > Student still have instrument usage record.</p>';
        } else {
            $stmt = mysqli_prepare($dbc, "DELETE FROM student WHERE id = ?");
        if (!$stmt) {
            echo '<p class="error">Could not prepare the delete request.</p>';
        } else {
            mysqli_stmt_bind_param($stmt, "i", $id);
            $deleted = mysqli_stmt_execute($stmt);

            if ($deleted && mysqli_stmt_affected_rows($stmt) > 0) {
                echo '<h1>Deleted successfully!</h1>';
            } else {
                echo '<h1>Error!</h1>
                <p class="error">Could not delete. Please try again.</p>';
            }

            mysqli_stmt_close($stmt);
        }}}
     mysqli_stmt_close($check);
        }}
    echo '<p><a href="student_view.php">Back to students</a></p>';
} else {
    echo '<h1>Error!</h1><p class="error">Invalid delete request.</p>';
}

@mysqli_close($dbc); // Close the database connection

include ('./includes/footer.html'); // Include the HTML footer.
?>