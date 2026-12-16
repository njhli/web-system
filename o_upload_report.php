<?php

$page_title = 'UPLOAD Report';
//include ('./includes/header_operator.html');
require_once __DIR__ . '/includes/profile1.php';
require_once('db.php');

global $dbc;

// Dropdown Usage
$usageOptionsStmt = mysqli_prepare(
    $dbc,
    "SELECT iu.id, iu.user_id, iu.status,
COALESCE(s.full_name, staff.full_name, u.username) AS person_name,
ai.acronym AS instrument_acronym
FROM instrument_usage AS iu
JOIN users AS u ON u.id = iu.user_id
LEFT JOIN academic_staff AS staff ON staff.user_id = u.id
LEFT JOIN student AS s ON s.user_id = u.id
JOIN analytical_instrument AS ai ON ai.id = iu.instrument_id
WHERE iu.status = 'processing'
AND EXISTS (
    SELECT 1
    FROM operator_instrument oi
    JOIN operator o ON o.id = oi.operator_id
    WHERE oi.instrument_id = iu.instrument_id AND o.user_id = ?
)
ORDER BY iu.id ASC"
);

if (!$usageOptionsStmt) {
    die('Error: ' . mysqli_error($dbc));
}
mysqli_stmt_bind_param($usageOptionsStmt, "i", $userId);
if (!mysqli_stmt_execute($usageOptionsStmt)) {
    die('Error: ' . mysqli_stmt_error($usageOptionsStmt));
}
$usageOptions = mysqli_stmt_get_result($usageOptionsStmt);
mysqli_stmt_close($usageOptionsStmt);

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $usageId = filter_input(INPUT_POST, 'usage_id', FILTER_VALIDATE_INT);
    $title = trim($_POST['title'] ?? '');
    $file = $_FILES['report_file'] ?? null;

    // Validation
    if (!$usageId) {
        $errors[] = 'Choose a usage record.';
    }

    if ($title === '') {
        $errors[] = 'Enter report title.';
    }

    if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Choose a file.';
    }

    if (!$errors && $file['size'] > (10 * 1024 * 1024)) {
        $errors[] = 'Maximum file size is 10MB.';
    }

    // Confirm the usage belongs to an instrument handled by this operator.
    if (!$errors) {

        $stmtUsage = mysqli_prepare(
            $dbc,
            "SELECT 1
             FROM instrument_usage iu
             JOIN operator_instrument oi ON oi.instrument_id = iu.instrument_id
             JOIN operator o ON o.id = oi.operator_id
             WHERE iu.id = ? AND iu.status = 'processing' AND o.user_id = ?
             LIMIT 1"
        );

        if (!$stmtUsage) {
            die('Error: ' . mysqli_error($dbc));
        }

        mysqli_stmt_bind_param($stmtUsage, "ii", $usageId, $userId);
        if (!mysqli_stmt_execute($stmtUsage)) {
            die('Error: ' . mysqli_stmt_error($stmtUsage));
        }

        $resultUsage = mysqli_stmt_get_result($stmtUsage);
        $usageData = mysqli_fetch_assoc($resultUsage);
        mysqli_stmt_close($stmtUsage);

        if (!$usageData) {
            $errors[] = 'Usage record not found or not assigned to your instruments.';
        }
    }

    // File validation
    if (!$errors) {

        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        $allowedExtensions = ['pdf', 'doc', 'docx'];

        if (!in_array($extension, $allowedExtensions, true)) {
            $errors[] = 'Only PDF, DOC and DOCX allowed.';
        }
    }

    // Upload folder
    if (!$errors) {

        $uploadDir = __DIR__ . '/uploads/reports/';

        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
    }

    // Save file
    if (!$errors) {

        $storedName = bin2hex(random_bytes(16)) . '.' . $extension;

        $targetPath = $uploadDir . '/' . $storedName;

        if (!move_uploaded_file($file['tmp_name'], $targetPath)) {

            $errors[] = 'Upload failed.';

        } else {

            $fileInfo = new finfo(FILEINFO_MIME_TYPE);
            $fileType = $fileInfo->file($targetPath);

            $stmt = mysqli_prepare(
                $dbc,
                "INSERT INTO upload_file
                (usage_id, title, file_name, file_type)
                VALUES (?, ?, ?, ?)"
            );

            if (!$stmt) {
                die(mysqli_error($dbc));
            }

            mysqli_stmt_bind_param(
                $stmt,
                "isss",
                $usageId,
                $title,
                $storedName,
                $fileType
            );

            if (mysqli_stmt_execute($stmt)) {

                $success = 'Report successfully uploaded.';

            } else {

                unlink($targetPath);

                $errors[] = mysqli_stmt_error($stmt);
            }

            mysqli_stmt_close($stmt);
        }
    }
}
?>

<h2>UPLOAD REPORT</h2>

<?php foreach ($errors as $error): ?>
    <p style="color:red;">
        <?= htmlspecialchars($error) ?>
    </p>
<?php endforeach; ?>

<?php if ($success): ?>
    <p style="color:green;">
        <?= htmlspecialchars($success) ?>
    </p>
<?php endif; ?>

<form action="o_upload_report.php" method="post" enctype="multipart/form-data">

    <p>
        Usage:
        <select name="usage_id" required>
            <option value="">Select Usage</option>

            <?php while ($row = mysqli_fetch_assoc($usageOptions)): ?>
                <option value="<?= $row['id']; ?>">
                    <?= $row['id']; ?> -
                    <?= htmlspecialchars($row['person_name']); ?> -
                    <?= htmlspecialchars($row['instrument_acronym']); ?>
                </option>
            <?php endwhile; ?>

        </select>
    </p>

    <p>
        Title:
        <input type="text" name="title" required>
    </p>

    <p>
        Report File:
        <input type="file" name="report_file" accept=".pdf,.doc,.docx" required>
    </p>

    <button type="submit">Upload</button>

</form>
