<?php
session_start();

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("Location: login.html");
    exit;
}

$page_title = 'ANALYTICAL INSTRUMENT USAGE'; 
require_once ('db.php'); // Connect to the db.
include "./includes/header_staff.html";
global $dbc;

$search = trim($_GET ['search']??'');
$like = '%' . $search . '%';
$userId = (int)($_SESSION["id"] ?? 0);
$query = "
SELECT
    iu.id,
    COALESCE(s.full_name, staff.full_name, u.username) AS person_name,
    CASE r.role_name
        WHEN 'student' THEN 'Student'
        WHEN 'academic_staff' THEN 'Staff'
        ELSE r.role_name
    END AS user_role,
    ai.acronym AS instrument_acronym,
    ai.instrument_name,
    iu.usage_date,
    iu.start_time,
    iu.end_time,
    ai.rate AS rate,
    iu.charges,
    iu.status,
    iu.collaborator,
    iu.created_at
FROM instrument_usage AS iu
JOIN users AS u ON u.id = iu.user_id
JOIN roles AS r ON r.id = u.role_id
LEFT JOIN student AS s ON s.user_id = u.id
LEFT JOIN academic_staff AS staff ON staff.user_id = u.id
JOIN analytical_instrument AS ai ON ai.id = iu.instrument_id
WHERE iu.user_id = ?
AND (? = '' OR ai.instrument_name LIKE ? OR ai.acronym LIKE ? OR iu.usage_date LIKE ?)
ORDER BY iu.id DESC";
$stmt = mysqli_prepare($dbc, $query);
mysqli_stmt_bind_param($stmt, "issss", $userId, $search, $like, $like, $like);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$num = @mysqli_num_rows($result);
?>
<form action = "u_usage_history.php" method="get">
    <p>Search: <input type="search" name="search" placeholder="search" value=" <?=htmlspecialchars($search , ENT_QUOTES, 'UTF-8')?>">
    <button type = "submit">Search</button>
    <a href="u_usage_history.php">Clear</a>
    </p>
</form>
<?php
if ($num>0){
  echo "<p>There are currently $num analytical instrument.</p>\n";
  echo '<table class="data-table" align="center" cellspacing="0" cellpadding="6">
      <tr>
        <td align="left"><b>Id</b></td>
        <td align="left"><b>Name</b></td>
        <td align="left"><b>Acronym</b></td>
        <td align="left"><b>Instrument Name</b></td>
        <td align="left"><b>Usage Date</b></td>
        <td align="left"><b>Start Time</b></td>
        <td align="left"><b>End Time</b></td>
        <td align="left"><b>Status</b></td>
        <td allign="left"><b>Collaborator</b></td>
        <td align="left"><b>Report</b></td>

    </tr>';

    while ($row = @mysqli_fetch_array($result, MYSQLI_ASSOC)){
      echo '<tr>
        <td align="left">' . htmlspecialchars($row['id'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
        <td align="left">' . htmlspecialchars($row['person_name'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
        <td align="left">' . htmlspecialchars($row['instrument_acronym'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
        <td align="left">' . htmlspecialchars($row['instrument_name'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
        <td align="left">' . htmlspecialchars($row['usage_date'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
        <td align="left">' . htmlspecialchars($row['start_time'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
        <td align="left">' . htmlspecialchars($row['end_time'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
        <td align="left">' . htmlspecialchars($row['status'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>  
        <td align="left">' . htmlspecialchars($row['collaborator'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
        <td>
            <button type="button" class="retrieve-preport" data-id="' . (int)$row['id'] . '">View Reports</button>
        </td>
      </tr>';
    }
    echo '</table>';
    @mysqli_free_result($result);
}else{
  echo '<p class="error">There are no instrument record.</p>';
}
?>

<!--report retrieve-->
<dialog id="retrieve">
  <button type="button" id="cancel-retrieve">Close</button>
    <iframe id="retrieve-frame" src="about:blank" title="Retrieve reports" width="700" height="600"></iframe>

</dialog>
<script>
const retrieveDialog = document.getElementById('retrieve');
const retrieveFrame = document.getElementById('retrieve-frame');

document.querySelectorAll('.retrieve-preport').forEach((button) => {
    button.addEventListener('click', () => {
        retrieveFrame.src =
        's_report_view.php?usage_id=' + encodeURIComponent(button.dataset.id);
        retrieveDialog.showModal();
    });
});

document.getElementById('cancel-retrieve').addEventListener('click', () => {
    retrieveDialog.close();
});
</script>
