<?php 

$page_title = 'UPLOAD Report';
include ('./includes/header_operator.html');
    require_once ('db.php'); // Connect to the db.
    global $dbc;

///////////////////////////////////////////////////////////////////////////
$usageOptions = mysqli_query(
    $dbc,
    "SELECT iu.id, s.full_name, ai.acronym
     FROM instrument_usage AS iu
     JOIN student AS s ON s.id = iu.student_id
     JOIN analytical_instrument AS ai ON ai.id = iu.instrument_id
     ORDER BY iu.id DESC"
);

if (!$usageOptions) {
    throw new RuntimeException('Error: ' . mysqli_error($dbc));
}

// Check if the form has been submitted.
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usageId = filter_input(INPUT_POST, 'usage_id', FILTER_VALIDATE_INT);
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $file = $_FILES['report_file'] ?? null;

    if (!$usageId || $usageId < 1) {
        $errors[] = 'Choose a usage record.';
    }

    if ($title === '') {
        $errors[] = 'Enter the report title.';
    }

    if ($description === '') {
        $errors[] = 'Enter the report description.';
    }

    if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Choose a file to upload.';
    } elseif ($file['size'] > 10 * 1024 * 1024) {
        $errors[] = 'Maximum file size is 10 MB.';
    }

    if (!$errors) {
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowedExtensions = ['pdf', 'doc', 'docx'];

        if (!in_array($extension, $allowedExtensions, true)) {
            $errors[] = 'Allowed formats: PDF, DOC or DOCX.';
        }
    }

    if (!$errors) {
        $uploadDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads'
            . DIRECTORY_SEPARATOR . 'reports';

        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
            $errors[] = 'Upload folder could not be created.';
        }
    }

    if (!$errors) {
        $storedName = bin2hex(random_bytes(16)) . '.' . $extension;
        $targetPath = $uploadDir . DIRECTORY_SEPARATOR . $storedName;
        $originalName = basename($file['name']);

        if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
            $errors[] = 'Upload file failed.';
        } else {
            $fileInfo = new finfo(FILEINFO_MIME_TYPE);
            $fileType = $fileInfo->file($targetPath);

            $stmt = mysqli_prepare(
                $dbc,
                "INSERT INTO upload_file
                    (student_id, usage_id, title, description, file_name, file_type)
                 VALUES (?, ?, ?, ?, ?, ?)"
            );

            if (!$stmt) {
                unlink($targetPath);
                throw new RuntimeException('Query error: ' . mysqli_error($dbc));
            }

            mysqli_stmt_bind_param(
                $stmt,
                'iissss',
                $studentId,
                $usageId,
                $title,
                $description,
                $file_name,
                $fileType
            );

            if (mysqli_stmt_execute($stmt)) {
                $success = 'Report successfully uploaded.';
            } else {
                unlink($targetPath);
                error_log(mysqli_stmt_error($stmt));
                $errors[] = 'Report failed to be saved in the database.';
            }

            mysqli_stmt_close($stmt);
        }
    }
} // End of the main Submit conditional.
?>

<h2>UPLOAD REPORT</h2>

<?php foreach ($errors as $error): ?>
    <p class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
<?php endforeach; ?>

<?php if ($success !== ''): ?>
    <p><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<form action="o_upload_report.php" method="post" enctype="multipart/form-data">
    <p>
        Usage:
        <select name="usage_id" required>
            <option value="">search</option>
            <?php while ($row = mysqli_fetch_assoc($usageOptions)): ?>
                <option value="<?= (int) $row['id'] ?>">
                    <?= (int) $row['id'] ?> —
                    <?= htmlspecialchars($row['full_name'], ENT_QUOTES, 'UTF-8') ?> —
                    <?= htmlspecialchars($row['acronym'], ENT_QUOTES, 'UTF-8') ?>
                </option>
            <?php endwhile; ?>
        </select>
    </p>

    <p>
        Title:
        <input type="text" name="title" maxlength="100" required>
    </p>

    <p>
        Description:
        <textarea name="description" rows="5" required></textarea>
    </p>

    <p>
        Report File:
        <input type="file" name="report_file" accept=".pdf,.doc,.docx" required>
    </p>

    <button type="submit">Upload</button>
</form>