<?php

require_once __DIR__ . '/includes/profile1.php';

$page_title = 'ADD ANALYSIS METHOD';
require_once __DIR__ . '/db.php';
global $dbc;

$errors = [];
$success = '';
$selectedInstrumentId = (int)($_POST['instrument_id'] ?? $_GET['instrument_id'] ?? 0);
$methodName = trim($_POST['method_name'] ?? '');
$methodRateInput = trim($_POST['method_rate'] ?? '');

$instrumentOptions = mysqli_query(
    $dbc,
    "SELECT id, acronym, instrument_name
     FROM analytical_instrument
    WHERE is_active = 1
     ORDER BY acronym"
);
if ($instrumentOptions === false) {
    error_log("Instrument options query failed: " . mysqli_error($dbc));
    http_response_code(500);
    exit("Unable to load instruments.");
}

if (isset($_POST['submit'])) {
    if ($selectedInstrumentId < 1) {
        $errors[] = 'Please select an instrument.';
    }

    if ($methodName === '') {
        $errors[] = 'Please enter an analysis method.';
    }

    if (
        $methodRateInput === '' ||
        !is_numeric($methodRateInput) ||
        (float)$methodRateInput < 0
    ) {
        $errors[] = 'Please enter a valid method rate.';
    } else {
        $methodRate = (float)$methodRateInput;
    }

    if (empty($errors)) {
        $stmt = mysqli_prepare(
            $dbc,
            "INSERT INTO analysis_method (instrument_id, method_name, rate)
             SELECT id, ?, ?
             FROM analytical_instrument
             WHERE id = ? AND is_active = 1"
        );

        if ($stmt === false) {
            error_log("Analysis method insert preparation failed: " . mysqli_error($dbc));
            $errors[] = 'The analysis method could not be saved.';
        } else {
            mysqli_stmt_bind_param(
                $stmt,
                "sdi",
                $methodName,
                $methodRate,
                $selectedInstrumentId
            );

            try {
                if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) === 1) {
                    $success = 'Analysis method added successfully.';
                    $methodName = '';
                    $methodRateInput = '';
                } else {
                    error_log("Analysis method insert failed: " . mysqli_stmt_error($stmt));
                    $errors[] = 'The selected instrument was not found or the method could not be saved.';
                }
            } catch (mysqli_sql_exception $e) {
                error_log("Analysis method insert failed: " . $e->getMessage());
                $errors[] = 'The analysis method could not be saved.';
            }

            mysqli_stmt_close($stmt);
        }
    }
}
?>
<h2>ADD ANALYSIS METHOD</h2>

<?php foreach ($errors as $error): ?>
    <p class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
<?php endforeach; ?>

<?php if ($success !== ''): ?>
    <p><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<form action="o_analysis_method_insert.php" method="post">
    <p>Instrument:
        <select name="instrument_id" required>
            <option value="">Select an instrument</option>
            <?php while ($instrument = mysqli_fetch_assoc($instrumentOptions)): ?>
                <option
                    value="<?= (int)$instrument['id'] ?>"
                    <?= (int)$instrument['id'] === $selectedInstrumentId ? 'selected' : '' ?>
                >
                    <?= htmlspecialchars(
                        $instrument['acronym'] . ' - ' . $instrument['instrument_name'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </option>
            <?php endwhile; ?>
        </select>
    </p>
    <p>Analysis Method:
        <input
            type="text"
            name="method_name"
            maxlength="255"
            required
            value="<?= htmlspecialchars($methodName, ENT_QUOTES, 'UTF-8') ?>"
        >
    </p>
    <p>Analysis Method Rate (RM/hour):
        <input
            type="number"
            name="method_rate"
            min="0"
            step="0.01"
            required
            value="<?= htmlspecialchars($methodRateInput, ENT_QUOTES, 'UTF-8') ?>"
        >
    </p>
    <p><button type="submit" name="submit" value="1">Add Method</button></p>
</form>
