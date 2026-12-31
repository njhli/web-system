<?php 

require_once __DIR__ . '/includes/profile1.php';

$page_title = 'UPDATE INSTRUMENT DETAILS';

require_once ('db.php'); // Connect to the db.
global $dbc;

$selectedId = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$selectedInstrument = null;

if ($selectedId > 0) {
    $selectStmt = mysqli_prepare(
        $dbc,
        "SELECT * FROM analytical_instrument WHERE id = ?"
    );
    mysqli_stmt_bind_param($selectStmt, "i", $selectedId);
    mysqli_stmt_execute($selectStmt);
    $selectedInstrument = mysqli_fetch_assoc(
        mysqli_stmt_get_result($selectStmt)
    );
    mysqli_stmt_close($selectStmt);
}

// Check if the form has been submitted
if (isset($_POST['update'])) {
    $errors = [];
    
    // Validate car_id
    if (empty($_POST['id'])) {
        $errors[] = 'You forgot to select a instrument to update.';
    } else {
        $id = $_POST['id'];
    }
    
    if (empty($_POST['acronym'])) {
        $errors[] = 'You forgot to enter the acronym.';
    } else {
        $acronym = $_POST['acronym'];
    }

    if (empty($_POST['instrument_name'])) {
        $errors[] = 'You forgot to enter the instrument name.';
    } else {
        $instrument_name = $_POST['instrument_name'];
    }

   // check for car manufacturer 
   if (empty($_POST['model'])) {
            $errors[] = 'You forgot to enter the instrument model.';
        } else {
            $model = $_POST['model'];
        } 
    // Check for rental price per day.
    if (empty($_POST['manufacturer'])) {
        $errors[] = 'You forgot to enter the manufacturer.';
    } else {
        $manufacturer = $_POST['manufacturer'];
    }

    // Check for car features.
    if (empty($_POST['svc_contract'])) {
    //    $errors[] = 'You forgot to enter the svc contract.';
    } else {
        $svc_contract = $_POST['svc_contract']??'';
    }

    // Check for availability status.
    if (empty($_POST['pm_date'])) {
     //   $errors[] = 'You forgot to select the PM date.';
    } else {
        $pm_date = $_POST['pm_date']!==''? $_POST['pm_date']:null;
    }

    $rateInput = trim($_POST['rate'] ?? '');
    if ($rateInput === '') {
        $rate = null;
    } elseif (!is_numeric($rateInput) || (float)$rateInput < 0) {
        $errors[] = 'Please enter a valid instrument rate.';
    } else {
        $rate = (float)$rateInput;
    }
    
    if (empty($errors)) {
        // Update the car details
        $query = "UPDATE analytical_instrument SET acronym = ?, instrument_name = ?, model = ?, manufacturer = ?, svc_contract = ?, pm_date = ?, rate = ? WHERE id = ?";
        $stmt = mysqli_prepare($dbc, $query); // Run the query
        
        mysqli_stmt_bind_param($stmt,
        "ssssssdi",
        $acronym,
        $instrument_name,
        $model,
        $manufacturer,
        $svc_contract,
        $pm_date,
        $rate,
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

// Fetch the list of cars	
$listQuery = "SELECT id, acronym, instrument_name FROM analytical_instrument ORDER BY instrument_name";
$result = @mysqli_query($dbc, $listQuery); // Run the query

// Display the form if cars exist
if ($selectedInstrument): 
?>
  <h1>Update Instrument Details</h1>
  <form action="a_instrument_update.php" method="post">
    <input type="hidden" name="id" value="<?= (int)$selectedId ?>">

    <p>Acronym:<input type="text" name="acronym" value="<?= htmlspecialchars($selectedInstrument['acronym'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></p>
    <p>Instrument Name: <input type="text" name="instrument_name" value="<?= htmlspecialchars($selectedInstrument['instrument_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></p>
    <p>Model:<input type="text" name="model" value="<?= htmlspecialchars($selectedInstrument['model'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></p>
    <p>Manufacturer: <input type="text" name="manufacturer" value="<?= htmlspecialchars($selectedInstrument['manufacturer'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></p>
    <p>Service Contract: <input type="text" name="svc_contract" value="<?= htmlspecialchars($selectedInstrument['svc_contract'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></p>
    <p>PM Date: <input type="date" name="pm_date" value="<?= htmlspecialchars($selectedInstrument['pm_date'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></p>
    <p>Rate (optional): <input type="number" min="0" step="0.01" name="rate" value="<?= htmlspecialchars($selectedInstrument['rate'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></p>
    <button type="submit" name="update" value="1">UPDATE</button>
  </form>
<?php endif; ?>
<?php
@mysqli_close($dbc); // Close the database connection

?>
