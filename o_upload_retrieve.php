<?php
$page_title = 'UPLOADED REPORT';
//include ('./includes/header_operator.html');
require_once('db.php');

$stmt = mysqli_prepare($dbc, 
"SELECT uf.id, uf.title, uf.file_name, uf.uploaded_on,
COALESCE(s.full_name, staff.full_name, u.username) AS person_name, ai.acronym
FROM upload_file uf
JOIN instrument_usage iu ON iu.id = uf.usage_id
JOIN users u ON u.id = iu.user_id
LEFT JOIN academic_staff staff ON staff.user_id = u.id
LEFT JOIN student s ON s.user_id = u.id
JOIN analytical_instrument ai ON ai.id = iu.instrument_id
WHERE EXISTS (
SELECT 1 FROM operator_instrument oi JOIN operator o ON o.id = oi.operator_id
WHERE oi.instrument_id = iu.instrument_id AND o.user_id = ? )
ORDER BY uf.uploaded_on DESC ");

mysqli_stmt_bind_param($stmt, "i", $userId);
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
    <h2>All Reports</h2>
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