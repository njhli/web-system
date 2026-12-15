<?php 

require_once __DIR__ . '/includes/profile1.php';

$page_title = 'UPDATE Student';
require_once ('db.php'); // Connect to the db.
global $dbc;

$selectedId = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$usageRow = null;

if ($selectedId > 0) {
    $loadStmt = mysqli_prepare(
        $dbc,
"SELECT iu.*,
        s.full_name AS student_name,
        ai.acronym AS instrument_acronym,
        ai.instrument_name,
        ai.rate,
        CONCAT_WS(' ', supervisor.title, supervisor.full_name) AS supervisor_name
 FROM instrument_usage iu
 JOIN student s ON s.user_id = iu.user_id
 JOIN analytical_instrument ai ON ai.id = iu.instrument_id
 LEFT JOIN academic_staff supervisor
     ON supervisor.id = COALESCE(iu.academic_staff_id, s.academic_staff_id)
 WHERE iu.id = ? AND iu.status = 'pending'"
    );
    mysqli_stmt_bind_param($loadStmt, "i", $selectedId);
    mysqli_stmt_execute($loadStmt);
    $usageRow = mysqli_fetch_assoc(mysqli_stmt_get_result($loadStmt));
    mysqli_stmt_close($loadStmt);
}

$usage_date = trim($_POST['usage_date'] ?? '');
$start_time = trim($_POST['start_time'] ?? '');
$end_time = trim($_POST['end_time'] ?? '');

// Check if the form has been submitted
if (isset($_POST['update'])) {
    $errors = [];
    
    if (empty($_POST['id'])) {
        $errors[] = 'You forgot to select a instrument to update.';
    } else {
        $id = (int)($_POST['id'] ?? 0);
    }

    // Check for rental price per day.
    if (empty($_POST['usage_date'])) {
        $errors[] = 'You forgot to enter the date.';
    } else {
        $usage_date = ($_POST['usage_date'] ?? 0);
    }

    if (empty($_POST['start_time'])) {
        $errors[] = 'You forgot to enter the start time.';
    } else {
        $start_time = ($_POST['start_time'] ?? 0);
    }

    if (empty($_POST['end_time'])) {
        $errors[] = 'You forgot to enter the end time.';
    } else {
        $end_time = ($_POST['end_time'] ?? 0);
    }

    if ( $start_time && $end_time && strtotime($end_time) <= strtotime($start_time)) {
        $errors[]='end time must later then start time';
    }
    
    if (empty($errors)) {

        $durationHours = (strtotime($end_time) - strtotime($start_time)) / 3600;
        $charges = $durationHours * (float) $usageRow ['rate'];
        // Update the car details
        $query = "UPDATE instrument_usage SET usage_date = ?, start_time = ?, end_time = ?, charges = ?, duration = ?, status = 'processing' WHERE id = ? AND status = 'pending'";
        $stmt = mysqli_prepare($dbc, $query); // Run the query
        
        mysqli_stmt_bind_param($stmt,
        "sssddi",
        $usage_date,
        $start_time,
        $end_time,
        $charges,
        $durationHours,
        $id
        );

        $updated = mysqli_stmt_execute($stmt);
        if ($updated) {
            echo '<h1>Updated successfully!</h1>';
            exit();
        } else {
            echo '<h1>Error!</h1>
            <p class="error">Could not update the details due to a system error. Please try again.</p>';
            exit();
        }
    } else {
        // Report the errors
        echo '<h1>Error!</h1>
        <p class="error">The following error(s) occurred:<br />';
        foreach ($errors as $msg) {
            echo " - $msg<br />\n";
        }
        echo '</p><p>Please try again.</p>';
    }
}

// Display the form if cars exist
if ($usageRow):
?>
    <h1>Update Instrument Usage</h1>
    <form action = "o_usage_update.php" method="post">
        <input type="hidden" name="id" value="<?= (int)$selectedId ?>">
<p>Student:
<input type="text"
       value="<?= htmlspecialchars($usageRow['student_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
       readonly></p>

<p>Instrument:
<input type="text"
       value="<?= htmlspecialchars($usageRow['instrument_acronym'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
       readonly></p>

<p>Supervisor:
<input type="text"
       value="<?= htmlspecialchars($usageRow['supervisor_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
       readonly></p>
    <p>Usage Date: <input type="date" id="usage_date" name="usage_date" required value="<?= htmlspecialchars($usageRow['usage_date'] ?? '', ENT_QUOTES, 'UTF-8') ?>" /></p>
    <p>Start Time: <input type="time" id="start_time" name="start_time" value="<?= htmlspecialchars($usageRow['start_time'], ENT_QUOTES, 'UTF-8') ?>" /></p>
    <p>End Time: <input type="time" id="end_time" name="end_time" value="<?= htmlspecialchars($usageRow['end_time'], ENT_QUOTES, 'UTF-8') ?>" /></p>
    <button type="submit" name="update" value="1">UPDATE</button>
    </form>
<?php endif; ?>
<?php
@mysqli_close($dbc); // Close the database connection

?>