<?php 

$page_title = 'UPDATE Student';
include ('./includes/header_admin.html');

require_once ('db.php'); // Connect to the db.
global $dbc;

$selectedId = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$usageRow = null;

if ($selectedId > 0) {
    $loadStmt = mysqli_prepare(
        $dbc,
        "SELECT iu.*, s.full_name, ai.acronym
         FROM instrument_usage iu
         JOIN student s ON s.id = iu.student_id
         JOIN analytical_instrument ai ON ai.id = iu.instrument_id
         WHERE iu.id = ?"
    );
    mysqli_stmt_bind_param($loadStmt, "i", $selectedId);
    mysqli_stmt_execute($loadStmt);
    $usageRow = mysqli_fetch_assoc(mysqli_stmt_get_result($loadStmt));
    mysqli_stmt_close($loadStmt);
}

$studentOptions = mysqli_query(
    $dbc,
    "SELECT id, full_name FROM student ORDER BY full_name"
);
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

    // Validate car_id
    if (empty($_POST['student_id'])) {
        $errors[] = 'You forgot to enter name.';
    } else {
        $student_id = (int)($_POST['student_id'] ?? 0);
    }

   // check for car manufacturer 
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
        $query = "UPDATE instrument_usage SET student_id = ?, instrument_id = ?, usage_date = ?, start_time = ?, end_time = ?, charges = ? WHERE id = ?";
        $stmt = mysqli_prepare($dbc, $query); // Run the query
        
        mysqli_stmt_bind_param($stmt,
        "iisssdi",
        $student_id,
        $instrument_id,
        $usage_date,
        $start_time,
        $end_time,
        $charges,
        $id
        );

        if (!mysqli_stmt_execute($stmt)){
            $saveOk = true;
        }else{
            $insertError = mysqli_stmt_error($stmt);
        }
        mysqli_stmt_close($stmt);
          //  $result = @mysqli_stmt_execute($stmt); // Run the query.
            
            if ($saveOk) { 
                // Print a success message.
                echo '<h1 id="mainhead">Thank you!</h1>
                <p>The record has been added successfully.</p><p><br /></p>';    
            
                // Include the footer and quit the script (to not show the form).
                include ('./includes/footer.html'); 
                exit();
            } else { // If it did not run OK.
                echo '<h1 id="mainhead">System Error</h1>
                <p class="error">The student could not be added due to a system error. We apologize for any inconvenience.</p>'; // Public message.
                echo '<p>' . mysqli_error($dbc)  . '<br /><br />Query: ' . $insertError . '</p>'; // Debugging message.
                include ('./includes/footer.html'); 
                exit();
            }
                
    } else { // Report the errors.
    
        echo '<h1 id="mainhead">Error!</h1>
        <p class="error">The following error(s) occurred:<br />';
        foreach ($errors as $msg) { // Print each error.
            echo " - $msg<br />\n";
        }
        echo '</p><p>Please try again.</p><p><br /></p>';
        
    } // End of if (empty($errors)) IF.

    mysqli_close($dbc); // Close the database connection.
        
} 

// Display the form if cars exist
if ($usageRow):
?>
    <h1>Update Instrument Usage</h1>
    <form action = "usage_update.php" method="post">
        <input type="hidden" name="id" value="<?= (int)$selectedId ?>">
<p>Name:
<select name="student_id" required>
  <?php while ($student = mysqli_fetch_assoc($studentOptions)): ?>
    <option value="<?= (int)$student['id'] ?>"
      <?= (int)$student['id'] === (int)$usageRow['student_id'] ? 'selected' : '' ?>>
      <?= htmlspecialchars($student['full_name'], ENT_QUOTES, 'UTF-8') ?>
    </option></p>
  <?php endwhile; ?>
</select>
<p>Instrument:
<select name="instrument_id" required>
  <?php while ($instrument = mysqli_fetch_assoc($instrumentOptions)): ?>
    <option value="<?= (int)$instrument['id'] ?>"
      <?= (int)$instrument['id'] === (int)$usageRow['instrument_id'] ? 'selected' : '' ?>>
      <?= htmlspecialchars($instrument['acronym'], ENT_QUOTES, 'UTF-8') ?>
    </option> 
  <?php endwhile; ?>
</select> </p>
    <p>Usage Date: <input type="date" id="usage_date" name="usage_date" value="<?= htmlspecialchars($usageRow['usage_date'], ENT_QUOTES, 'UTF-8') ?>" /></p>
    <p>Start Time: <input type="time" id="start_time" name="start_time" value="<?= htmlspecialchars($usageRow['start_time'], ENT_QUOTES, 'UTF-8') ?>" /></p>
    <p>End Time: <input type="time" id="end_time" name="end_time" value="<?= htmlspecialchars($usageRow['end_time'], ENT_QUOTES, 'UTF-8') ?>" /></p>
    <button type="submit" name="update" value="1">UPDATE</button>
    </form>
<?php endif; ?>
<?php
@mysqli_close($dbc); // Close the database connection

include ('./includes/footer.html'); // Include the HTML footer.
?>