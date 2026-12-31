<?php 

require_once __DIR__ . '/includes/profile1.php';

$page_title = 'UPDATE ANALYSIS METHOD DETAILS';

require_once ('db.php'); // Connect to the db.
global $dbc;

$selectedId = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$selectedInstrument = null;
$instrumentOptions = mysqli_query(
    $dbc,
    "SELECT id, acronym, instrument_name
     FROM analytical_instrument
     ORDER BY acronym"
);
if ($instrumentOptions === false) {
    error_log("Instrument options query failed: " . mysqli_error($dbc));
    http_response_code(500);
    exit("Unable to load instruments.");
}

if ($selectedId > 0) {
    $selectStmt = mysqli_prepare(
        $dbc,
        "SELECT * FROM analysis_method WHERE id = ?"
    );

    if ($selectStmt !== false) {
        mysqli_stmt_bind_param($selectStmt, "i", $selectedId);
        mysqli_stmt_execute($selectStmt);
        $selectedInstrument = mysqli_fetch_assoc(
            mysqli_stmt_get_result($selectStmt)
        );
        mysqli_stmt_close($selectStmt);
    }
}

$selectedInstrumentId = (int)($selectedInstrument['instrument_id'] ?? 0);

// Check if the form has been submitted
if (isset($_POST['update'])) {
    $errors = [];

    $id = (int)($_POST['id'] ?? 0);
    $instrument_id = (int)($_POST['instrument_id'] ?? 0);
    $method_name = trim($_POST['method_name'] ?? '');
    $rate = trim($_POST['rate'] ?? '');

    if ($id < 1) {
        $errors[] = 'You forgot to select a instrument to update.';
    }

    if ($instrument_id < 1) {
        $errors[] = 'You forgot to select an instrument.';
    }

    if ($method_name === '') {
        $errors[] = 'You forgot to enter analysis method.';
    }

    if ($rate === '' || !is_numeric($rate) || (float)$rate < 0) {
        $errors[] = 'Please enter a valid rate.';
    }
    
    if (empty($errors)) {
        $query = "UPDATE analysis_method SET instrument_id = ?, method_name = ?, rate = ? WHERE id = ?";
        $stmt = mysqli_prepare($dbc, $query);

        if ($stmt !== false) {
            mysqli_stmt_bind_param(
                $stmt,
                "isdi",
                $instrument_id,
                $method_name,
                $rate,
                $id
            );
            $updated = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            if ($updated) {
                echo '<h1>Updated successfully!</h1>';
                exit();
            } else {
                echo '<h1>Error!</h1>
                <p class="error">Could not update the details due to a system error. Please try again.</p>';
                exit();
            }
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
if ($selectedInstrument): 
?>
  <h1>Edit Analysis Method</h1>
  <form action="o_analysis_method_update.php" method="post">
    <input type="hidden" name="id" value="<?= (int)$selectedId ?>">

    <p>Instrument: <select name="instrument_id" required>
        <option value="">Select an instrument</option>
            <?php while ($instrument = mysqli_fetch_assoc($instrumentOptions)): ?>
                <option
                    value="<?= (int)$instrument['id'] ?>"
                    <?= (int)$instrument['id'] === $selectedInstrumentId ? 'selected' : '' ?>>
                    <?= htmlspecialchars(
                        $instrument['acronym'] . ' - ' . $instrument['instrument_name'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </option>
            <?php endwhile; ?>
        </select>
    </p>
    <p>Analysis Method:<input type="text" name="method_name" value="<?= htmlspecialchars($selectedInstrument['method_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></p>
    <p>Rate: <input type="number" step="0.01" name="rate" value="<?= htmlspecialchars($selectedInstrument['rate'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></p>
    <button type="submit" name="update" value="1">UPDATE</button>
  </form>
<?php endif; ?>
<?php
@mysqli_close($dbc); // Close the database connection

?>
