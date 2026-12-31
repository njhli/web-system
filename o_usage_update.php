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

$methodOptions = mysqli_query(
    $dbc,
    "SELECT id, instrument_id, method_name, rate
     FROM analysis_method
     ORDER BY method_name"
);
if ($methodOptions === false) {
    error_log("Analysis method query failed: " . mysqli_error($dbc));
    http_response_code(500);
    exit("Unable to load analysis methods.");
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

    $instrument_id = (int)($_POST['instrument_id'] ?? 0);
    if ($instrument_id < 1) {
        $errors[] = 'You forgot to select an instrument.';
    }

    $analysis_method_id = (int)($_POST['analysis_method_id'] ?? 0);
    if ($analysis_method_id < 1) {
        $errors[] = 'Please select an analysis method.';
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

    if ($instrument_id > 0 && $analysis_method_id > 0) {
        $methodCheck = mysqli_prepare(
            $dbc,
            "SELECT rate FROM analysis_method
             WHERE id = ? AND instrument_id = ?
             LIMIT 1"
        );

        if ($methodCheck === false) {
            error_log("Analysis method validation preparation failed: " . mysqli_error($dbc));
            $errors[] = 'Unable to verify the selected analysis method.';
        } else {
            mysqli_stmt_bind_param($methodCheck, "ii", $analysis_method_id, $instrument_id);
            if (!mysqli_stmt_execute($methodCheck)) {
                error_log("Analysis method validation failed: " . mysqli_stmt_error($methodCheck));
                $errors[] = 'Unable to verify the selected analysis method.';
            } else {
                $validMethod = mysqli_fetch_assoc(mysqli_stmt_get_result($methodCheck));
                if (!$validMethod) {
                    $errors[] = 'That analysis method does not belong to the selected instrument.';
                }
            }
            mysqli_stmt_close($methodCheck);
        }
    }
    
    if (empty($errors)) {

        $durationHours = (strtotime($end_time) - strtotime($start_time)) / 3600;
        $methodRate = (float)$validMethod['rate'];
        $charges = $durationHours * $methodRate;
        // Update the car details

$query = "UPDATE instrument_usage
          SET instrument_id = ?, analysis_method_id = ?, usage_date = ?,
              start_time = ?, end_time = ?, charges = ?, duration = ?,
              status = 'processing'
          WHERE id = ? AND status = 'pending'
          AND instrument_id IN (SELECT instrument_id FROM operator_instrument WHERE operator_id = ?)";

$stmt = mysqli_prepare($dbc, $query);
mysqli_stmt_bind_param(
    $stmt,
    "iisssddii",
    $instrument_id,
    $analysis_method_id,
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
    <select name="instrument_id" id="instrument_id" required>
  <?php while ($instrument = mysqli_fetch_assoc($instrumentOptions)): ?>
    <option value="<?= (int)$instrument['id'] ?>"
      <?= (int)$instrument['id'] === (int)$usageRow['instrument_id'] ? 'selected' : '' ?>>
      <?= htmlspecialchars($instrument['acronym'], ENT_QUOTES, 'UTF-8') ?>
    </option> 
  <?php endwhile; ?>
</select> </p>
<p>Analysis Method:
<select name="analysis_method_id" id="analysis_method_id" required>
    <option value="">-- Select analysis method --</option>
    <?php while ($method = mysqli_fetch_assoc($methodOptions)): ?>
        <option
            value="<?= (int)$method['id'] ?>"
            data-instrument-id="<?= (int)$method['instrument_id'] ?>"
            <?= (int)$method['id'] === (int)($usageRow['analysis_method_id'] ?? 0) ? 'selected' : '' ?>>
            <?= htmlspecialchars(
                $method['method_name'] . ' (RM ' . number_format((float)$method['rate'], 2) . '/hour)',
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </option>
    <?php endwhile; ?>
</select>
</p>
    <p>Usage Date: <input type="date" id="usage_date" name="usage_date" required value="<?= htmlspecialchars($usageRow['usage_date'] ?? '', ENT_QUOTES, 'UTF-8') ?>" /></p>
    <p>Start Time: <input type="time" id="start_time" name="start_time" value="<?= htmlspecialchars($usageRow['start_time'], ENT_QUOTES, 'UTF-8') ?>" /></p>
    <p>End Time: <input type="time" id="end_time" name="end_time" value="<?= htmlspecialchars($usageRow['end_time'], ENT_QUOTES, 'UTF-8') ?>" /></p>
    <button type="submit" name="update" value="1">UPDATE</button>
    </form>
<script>
const instrumentSelect = document.getElementById('instrument_id');
const methodSelect = document.getElementById('analysis_method_id');

function filterAnalysisMethods() {
    Array.from(methodSelect.options).forEach((option) => {
        if (option.value === '') {
            option.hidden = false;
            return;
        }

        const matchesInstrument =
            option.dataset.instrumentId === instrumentSelect.value;
        option.hidden = !matchesInstrument;

        if (!matchesInstrument && option.selected) {
            methodSelect.value = '';
        }
    });
}

instrumentSelect.addEventListener('change', filterAnalysisMethods);
filterAnalysisMethods();
</script>
<?php endif; ?>
<?php
@mysqli_close($dbc); // Close the database connection

?>