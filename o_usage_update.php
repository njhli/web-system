<?php 

require_once __DIR__ . '/includes/profile1.php';

$page_title = 'UPDATE Student';
require_once ('db.php'); // Connect to the db.
global $dbc;

$operatorStmt = mysqli_prepare($dbc, "SELECT id FROM operator WHERE user_id = ?");
mysqli_stmt_bind_param($operatorStmt, "i", $userId);
mysqli_stmt_execute($operatorStmt);
$operatorRow = mysqli_fetch_assoc(mysqli_stmt_get_result($operatorStmt));
mysqli_stmt_close($operatorStmt);
$operatorId = (int)($operatorRow['id'] ?? 0);
$selectedId = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$usageRow = null;

if ($selectedId > 0) {
    $loadStmt = mysqli_prepare(
        $dbc,
"SELECT iu.*,
    CASE WHEN booking_staff.user_id IS NOT NULL
        THEN CONCAT_WS(' ', NULLIF(booking_staff.title, ''), booking_staff.full_name)
        ELSE s.full_name
    END AS person_name,
    ai.acronym AS instrument_acronym,
    ai.instrument_name,
    ai.rate,
    CONCAT_WS(' ', supervisor.title, supervisor.full_name) AS supervisor_name
FROM instrument_usage iu
LEFT JOIN student s ON s.user_id = iu.user_id
LEFT JOIN academic_staff AS booking_staff ON booking_staff.user_id = iu.user_id
JOIN analytical_instrument ai ON ai.id = iu.instrument_id
LEFT JOIN academic_staff AS supervisor
    ON supervisor.id = COALESCE(iu.academic_staff_id, s.academic_staff_id)
JOIN operator_instrument oi ON oi.instrument_id = iu.instrument_id
WHERE iu.id = ? AND iu.status = 'pending' AND oi.operator_id = ?"
    );
    mysqli_stmt_bind_param($loadStmt, "ii", $selectedId, $operatorId);
    mysqli_stmt_execute($loadStmt);
    $usageRow = mysqli_fetch_assoc(mysqli_stmt_get_result($loadStmt));
    mysqli_stmt_close($loadStmt);
}

$instrumentOptions = mysqli_query(
    $dbc,
    "SELECT id, acronym FROM analytical_instrument ORDER BY acronym"
);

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

    if (empty($_POST['instrument_id'])) {
        $errors[] = 'You forgot to select an instrument.';
    } else {
        $instrument_id = (int)($_POST['instrument_id'] ?? 0);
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
        $instrumentRate = mysqli_prepare($dbc,
        "SELECT rate FROM analytical_instrument WHERE id = ?");

        mysqli_stmt_bind_param($instrumentRate, "i", $instrument_id);
        mysqli_stmt_execute($instrumentRate);
        $rateResult = mysqli_stmt_get_result($instrumentRate);
        $saveOk = false;
        $insertError = '';
        $rateRow = mysqli_fetch_assoc ($rateResult);
        mysqli_free_result($rateResult);
    if (!$rateRow){
        $saveOk = false;

    }
        $charges = $durationHours * (float) $rateRow ['rate'];
        // Update the car details

$query = "UPDATE instrument_usage
          SET instrument_id = ?, usage_date = ?, start_time = ?,
              end_time = ?, charges = ?, duration = ?, status = 'processing'
          WHERE id = ? AND status = 'pending'
          AND instrument_id IN (SELECT instrument_id FROM operator_instrument WHERE operator_id = ?)";

$stmt = mysqli_prepare($dbc, $query);
mysqli_stmt_bind_param(
    $stmt,
    "isssddii",
    $instrument_id,
    $usage_date,
    $start_time,
    $end_time,
    $charges,
    $durationHours,
    $id,
    $operatorId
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
<p>Name: <input type="text" value="<?=  htmlspecialchars($usageRow ['person_name'], ENT_QUOTES, 'UTF-8') ?>" readonly></p>

<p>Instrument:
<select name="instrument_id" required>
  <?php while ($instrument = mysqli_fetch_assoc($instrumentOptions)): ?>
    <option value="<?= (int)$instrument['id'] ?>"
      <?= (int)$instrument['id'] === (int)$usageRow['instrument_id'] ? 'selected' : '' ?>>
      <?= htmlspecialchars($instrument['acronym'], ENT_QUOTES, 'UTF-8') ?>
    </option> 
  <?php endwhile; ?>
</select> </p>
    <p>Usage Date: <input type="date" id="usage_date" name="usage_date" required value="<?= htmlspecialchars($usageRow['usage_date'] ?? '', ENT_QUOTES, 'UTF-8') ?>" /></p>
    <p>Start Time: <input type="time" id="start_time" name="start_time" value="<?= htmlspecialchars($usageRow['start_time'], ENT_QUOTES, 'UTF-8') ?>" /></p>
    <p>End Time: <input type="time" id="end_time" name="end_time" value="<?= htmlspecialchars($usageRow['end_time'], ENT_QUOTES, 'UTF-8') ?>" /></p>
    <button type="submit" name="update" value="1">UPDATE</button>
    </form>
<?php endif; ?>
<?php
@mysqli_close($dbc); // Close the database connection

?>