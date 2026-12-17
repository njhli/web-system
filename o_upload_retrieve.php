<?php
session_start();

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("Location: login.html");
    exit;
}

$page_title = 'UPLOADED REPORT';
require_once __DIR__ . '/includes/profile1.php';
//include ('./includes/header_operator.html');
require_once('db.php');
$usage_id = (int)($_GET['usage_id'] ?? 0);
// User ID already provided by profile1.php
// No need to declare $userId again
//$userId = (int)($user_id ?? 0);

if ($usage_id <= 0) {
    exit("Invalid usage id.");
}

$stmt = mysqli_prepare($dbc, 
"SELECT uf.id, uf.title, uf.file_name, uf.uploaded_on,
COALESCE(s.full_name, staff.full_name, u.username) AS person_name, ai.acronym
FROM upload_file uf
JOIN instrument_usage iu ON iu.id = uf.usage_id
JOIN users u ON u.id = iu.user_id
LEFT JOIN academic_staff staff ON staff.user_id = u.id
LEFT JOIN student s ON s.user_id = u.id
JOIN analytical_instrument ai ON ai.id = iu.instrument_id
WHERE uf.usage_id = ?
AND EXISTS (
SELECT 1 FROM operator_instrument oi JOIN operator o ON o.id = oi.operator_id
WHERE oi.instrument_id = iu.instrument_id AND o.user_id = ? )
ORDER BY uf.uploaded_on DESC ");

mysqli_stmt_bind_param($stmt, "ii", $usage_id, $userId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="includes/layout.css">
<title><?= htmlspecialchars($page_title) ?></title>
</head>
<body>
<div class="container">
    <h2>Uploaded Reports</h2>
    <div id="noticeList">
        <?php if ($result && $result->num_rows > 0): ?>
            <table align="center" cellspacing="0" cellpadding="5">
                <tr>
                    <th align="left">Name</th>
                    <th align="left">Instrument</th>
                    <th align="left">Title</th>
                    <th align="left">File Name</th>
                    <th align="left">Actions</th>
                </tr>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['person_name']) ?></td>
                        <td><?= htmlspecialchars($row['acronym']) ?></td>
                        <td><?= htmlspecialchars($row['title']) ?></td>
                        <td><?= htmlspecialchars($row['file_name']) ?></td>
                        <td>
                            <?php $downloadUrl = 'uploads/reports/' . rawurlencode($row['file_name']); ?>
                            <a href="<?= htmlspecialchars($downloadUrl) ?>" target="_blank">
                                Download File
                            </a>
                        </td>
                        <td>
                            <button type="button" class="delete-report" data-id="<?= (int)$row['id'] ?>">Delete</button>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </table>
        <?php else: ?>
            <p class="error">There are currently no reports available.</p>
        <?php endif; ?>
    </div>
</div>
</body>
</html>

<?php
if ($result) {
    $result->free();
}
$dbc->close();
?>

<!--delete-->
<dialog id="delete-confirmation">
    <form action="o_upload_delete.php" method="post">
        <h2>Delete Report</h2>
        <p>Are you sure you want to delete this?</p>
        <input type="hidden" name="id" id="delete-id">
        <input type="hidden" name="usage_id" value="<?= (int)$usage_id ?>">
        <button type="submit" name="delete" value="1">Delete</button>
        <button type="button" id="cancel-delete">Cancel</button>
    </form>
</dialog>
<script>
const deleteDialog = document.getElementById('delete-confirmation');
const deleteId = document.getElementById('delete-id');

document.querySelectorAll('.delete-report').forEach((button) => {
    button.addEventListener('click', () => {
        deleteId.value = button.dataset.id;
        deleteDialog.showModal();
    });
});

document.getElementById('cancel-delete').addEventListener('click', () => {
    deleteDialog.close();
});
</script>