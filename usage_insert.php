<?php 

$page_title = 'INSERT Instrument Usage';
include ('./includes/header_admin.html');
    require_once ('db.php'); // Connect to the db.
    global $dbc;

$studentOptions = mysqli_query(
    $dbc,
    "SELECT id, full_name FROM student ORDER BY full_name"
);
$instrumentOptions = mysqli_query(
    $dbc,
    "SELECT id, acronym FROM analytical_instrument ORDER BY acronym"
);
$instrument_ids = $_POST['instrument_id'] ?? [];
$usage_date = trim($_POST['usage_date'] ?? '');
$start_time = trim($_POST['start_time'] ?? '');
$end_time = trim($_POST['end_time'] ?? '');

// Check if the form has been submitted.
if (isset($_POST['submit'])) {

    $errors = array(); // Initialize error array.
    
    // Check for car name.
    if (empty($_POST['student_id'])) {
        $errors[] = 'You forgot to enter name.';
    } else {
        $student_id = (int)($_POST['student_id'] ?? 0);
    }

   // check for car manufacturer 
    if (!is_array($instrument_ids) || count($instrument_ids) === 0) {
        $errors[] = 'You forgot to select an instrument.';
    } else {
        $instrument_ids = array_map('intval', $instrument_ids);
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
    
    if (empty($errors)) { // If everything's okay.


    $durationHours = (strtotime($end_time) - strtotime($start_time)) / 3600;    
    $instrumentRate = mysqli_prepare($dbc,
    "SELECT rate FROM analytical_instrument WHERE id = ?");

    $insertRate = mysqli_prepare($dbc,
        "INSERT INTO instrument_usage (
        student_id,
        instrument_id,
        usage_date,
        start_time,
        end_time,
        charges
    ) VALUES (?, ?, ?, ?, ?, ?)" );
    $saveOk = true;

    foreach($instrument_ids as $instrument_id){
        mysqli_stmt_bind_param($instrumentRate, "i", $instrument_id);
        mysqli_stmt_execute($instrumentRate);
    

    $rateResult = mysqli_stmt_get_result($instrumentRate);
    $rateRow = mysqli_fetch_assoc ($rateResult);
    mysqli_free_result($rateResult);
    if (!$rateRow){
        $saveOk = false;
        break;
    }
    $charges = $durationHours * (float) $rateRow ['rate'];

        mysqli_stmt_bind_param($insertRate,
        "iisssd",
        $student_id,
        $instrument_id,
        $usage_date,
        $start_time,
        $end_time,
        $charges
        ); 
        $insertError = '';
        if (!mysqli_stmt_execute($insertRate)){
            $saveOk = false;
            $insertError = mysqli_stmt_error($insertRate);
            break;
        }
    }

        mysqli_stmt_close($instrumentRate);
        mysqli_stmt_close($insertRate);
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
        
} // End of the main Submit conditional.
?>

<h2>INSERT USAGE</h2>
<form action="usage_insert.php" method="post">
    <p>Full Name: <select id="student_id" name="student_id" required>
                    <option value="" disabled selected>Select name</option>
                    <option value="" ></option>
                    <?php
                        while ($row = mysqli_fetch_assoc($studentOptions)):
                    ?>
                    <option value="<?= (int)$row['id'] ?>"> 
                        <?= htmlspecialchars($row['full_name']??'', ENT_QUOTES, 'UTF-8')?>
                    </option>
                    <?php endwhile; ?>
                    </select></p>
    <p>Instrument:</p>
        <?php while ($row = mysqli_fetch_assoc($instrumentOptions)): ?>
            <label>
                <input type="checkbox" name="instrument_id[]" value="<?= (int)$row['id'] ?>">
                <?= htmlspecialchars($row['acronym'] ?? '', ENT_QUOTES, 'UTF-8') ?>
            </label><br>
        <?php endwhile; ?>
    <p>Usage Date: <input type="date" id="usage_date" name="usage_date" value ="<?php if (isset($_POST['usage_date'])) echo $_POST['usage_date']; ?>" /></p>
    <p>Start Time: <input type="time" id="start_time" name="start_time" value="<?php if (isset($_POST['start_time'])) echo $_POST['start_time']; ?>" /></p>
    <p>End Time: <input type="time" id="end_time" name="end_time" value="<?php if (isset($_POST['end_time'])) echo $_POST['end_time']; ?>" /></p>
    <p><input type="submit" name="submit" value="INSERT" /></p>
</form>


<?php
include ('./includes/footer.html');
?>
