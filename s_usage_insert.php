<?php 
session_start();
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("Location: login.html");
    exit;
}

$page_title = 'INSTRUMENT USAGE REQUEST'; 
require_once ('db.php'); // Connect to the db.
include "./includes/header_staff.html";
global $dbc;

$userId = (int)($_SESSION["id"] ?? 0);
$staffStmt = mysqli_prepare(
    $dbc,
    "SELECT id, full_name FROM academic_staff WHERE user_id = ? LIMIT 1"
);
if ($staffStmt === false) {
    error_log("Academic staff profile query preparation failed: " . mysqli_error($dbc));
    http_response_code(500);
    exit("Unable to load your staff profile.");
}

mysqli_stmt_bind_param($staffStmt, "i", $userId);
if (!mysqli_stmt_execute($staffStmt)) {
    error_log("Academic staff profile query execution failed: " . mysqli_stmt_error($staffStmt));
    mysqli_stmt_close($staffStmt);
    http_response_code(500);
    exit("Unable to load your staff profile.");
}

$selectedName = mysqli_fetch_assoc(mysqli_stmt_get_result($staffStmt));
mysqli_stmt_close($staffStmt);
if (!$selectedName) {
    http_response_code(403);
    exit("Academic staff profile not found.");
}
$academicStaffId = (int)$selectedName["id"];

$instrumentOptions = mysqli_query(
    $dbc,
    "SELECT id, acronym FROM analytical_instrument WHERE is_active = 1 ORDER BY acronym"
);
$instrument_ids = $_POST['instrument_id'] ?? [];
$usage_date = trim($_POST['usage_date'] ?? '');
$start_time = trim($_POST['start_time'] ?? '');
$end_time = trim($_POST['end_time'] ?? '');

$errors = [];
$success = '';

// Check if the form has been submitted.
if (isset($_POST['submit'])) {

    $errors = array(); // Initialize error array.

   // check for car manufacturer 
    if (!is_array($instrument_ids) || count($instrument_ids) === 0) {
        $errors[] = 'You forgot to select an instrument.';
    } else {
        $instrument_ids = array_map('intval', $instrument_ids);
    }

    //$collaborator = trim($_POST['collaborator'] ?? '');

    if (empty($_POST['collaborator'])){
        $errors[] = 'State you collaborator';
    } else {
        $collaborator = trim($_POST['collaborator']);
    }

    // Check for rental price per day.
    /*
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
    
    if (!empty($start_time) && !empty($end_time)) {
    if (strtotime($end_time) <= strtotime($start_time)) {
        $errors[] = 'End time must be later than start time.';
        }
    }
        */
    if (empty($errors)) { // If everything's okay.


    $durationHours = (strtotime($end_time) - strtotime($start_time)) / 3600;    
    $instrumentRate = mysqli_prepare($dbc,
    "SELECT rate FROM analytical_instrument WHERE id = ? AND is_active = 1");

    $insertRate = mysqli_prepare($dbc,
        "INSERT INTO instrument_usage (
        user_id,
        instrument_id,
        collaborator
    ) VALUES (?, ?, ?)" );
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
        "iis",
        $userId,
        $instrument_id,
        $collaborator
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
                $success ='The record has been added successfully.';    
            } else { // If it did not run OK.
                $errors[] = 'The request could not be added due to a system error. We apologize for any inconvenience.';
                echo '<h1 id="mainhead">System Error</h1>
                <p class="error">The request could not be added due to a system error. We apologize for any inconvenience.</p>'; // Public message.
                echo '<p>' . mysqli_error($dbc)  . '<br /><br />Query: ' . $insertError . '</p>'; // Debugging message.
                exit();
            }
                
    }

    mysqli_close($dbc); // Close the database connection.
        
} // End of the main Submit conditional.
?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Instrument Usage Request</title>
        <link rel="stylesheet" href="includes/layout.css">

    </head>
    <body>
        <main class = "usage-page">
            <section class = "usage-card">

<h1>INSERT USAGE</h1>

<?php foreach ($errors as $insertError): ?>
    <p style="color:red;">
        <?= htmlspecialchars($insertError) ?>
    </p>
<?php endforeach; ?>

<?php if ($success): ?>
    <p style="color:green;">
        <?= htmlspecialchars($success) ?>
    </p>
<?php endif; ?>

<form action="s_usage_insert.php" method="post">
<link rel="stylesheet" href="includes/layout.css">
    <p>Academic Staff:
    <input type="text" id="staff_name" value="<?= htmlspecialchars($selectedName['full_name'], ENT_QUOTES, 'UTF-8') ?>" readonly>
    </p>
    <p>Instrument:</p>
        <?php while ($row = mysqli_fetch_assoc($instrumentOptions)): ?>
            <label>
                <input type="checkbox" name="instrument_id[]" value="<?= (int)$row['id'] ?>">
                <?= htmlspecialchars($row['acronym'] ?? '', ENT_QUOTES, 'UTF-8') ?>
            </label><br>
        <?php endwhile; ?>
    <p>Collaborator:
    <input type="text" id="collaborator" name="collaborator" value="<?=  htmlspecialchars($_POST['collaborator'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
    </p>
<!--
    <p>Usage Date: <input type="date" id="usage_date" name="usage_date" value ="<?php if (isset($_POST['usage_date'])) echo $_POST['usage_date']; ?>" /></p>
    <p>Start Time: <input type="time" id="start_time" name="start_time" value="<?php if (isset($_POST['start_time'])) echo $_POST['start_time']; ?>" /></p>
    <p>End Time: <input type="time" id="end_time" name="end_time" value="<?php if (isset($_POST['end_time'])) echo $_POST['end_time']; ?>" /></p>
-->
    <p><input type="submit" name="submit" value="INSERT" /></p>
</form>
</section>
</main>
    </body>
</html>