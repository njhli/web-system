<?php
$page_title = 'UPLOADED REPORT';
require_once __DIR__ . '/includes/profile1.php';
//include ('./includes/header_staff.html');
require_once('db.php');
$usage_id = (int)($_GET['usage_id'] ?? 0);
if ($usage_id <= 0) {
    exit("Invalid usage id.");
}

$userId = (int)($_SESSION["id"] ?? 0);
$stmt = $dbc->prepare(
    "SELECT uf.id, uf.usage_id, uf.title, uf.file_name, uf.uploaded_on, 
    COALESCE(s.full_name, staff.full_name, u.username) AS person_name,
    ai.acronym
     FROM upload_file uf
     JOIN instrument_usage iu ON iu.id = uf.usage_id
     JOIN users AS u ON u.id = iu.user_id
LEFT JOIN academic_staff AS staff ON staff.user_id = u.id
LEFT JOIN student AS s ON s.user_id = u.id
     JOIN analytical_instrument ai ON ai.id = iu.instrument_id
     WHERE iu.user_id = ? AND iu.id = ?
     ORDER BY uf.uploaded_on DESC"
);
$stmt -> bind_param("ii", $userId, $usage_id);
$stmt -> execute();
$result = $stmt -> get_result();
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
                    <th align="left">Id</th>
                    <th align="left">Name</th>
                    <th align="left">Instrument</th>
                    <th align="left">Title</th>
                    <th align="left">File Name</th>
                    <th align="left">Actions</th>
                </tr>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['usage_id']) ?></td>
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