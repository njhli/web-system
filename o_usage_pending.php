<?php
session_start();

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("Location: login.html");
    exit;
}

$page_title = 'ANALYTICAL INSTRUMENT USAGE'; 
require_once ('db.php'); // Connect to the db.
include "./includes/header_operator.html";
global $dbc;

$search = trim($_GET ['search']??'');
$like = '%' . $search . '%';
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
    COALESCE(staff.title, '') AS staff_title,
    COALESCE(staff.full_name, '') AS staff_name,
    COALESCE(supervisor.title, '') AS supervisor_title,
    COALESCE(supervisor.full_name, '') AS supervisor_name,
    iu.created_at
FROM instrument_usage AS iu
JOIN users AS u ON u.id = iu.user_id
JOIN roles AS r ON r.id = u.role_id
LEFT JOIN student AS s ON s.user_id = u.id
LEFT JOIN academic_staff AS staff ON staff.user_id = u.id
LEFT JOIN academic_staff AS supervisor
    ON supervisor.id = COALESCE(iu.academic_staff_id, s.academic_staff_id)
JOIN analytical_instrument AS ai ON ai.id = iu.instrument_id
WHERE iu.status = 'pending'
  AND (? = '' OR COALESCE(s.full_name, staff.full_name, u.username) LIKE ?
       OR ai.instrument_name LIKE ? OR ai.acronym LIKE ?)
ORDER BY iu.id DESC";
$stmt = mysqli_prepare($dbc, $query);
mysqli_stmt_bind_param($stmt, "ssss", $search, $like, $like, $like);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$num = @mysqli_num_rows($result);
?>
<form action = "o_usage_pending.php" method="get">
    <p>Search: <input type="search" name="search" placeholder="search" value=" <?=htmlspecialchars($search , ENT_QUOTES, 'UTF-8')?>">
    <button type = "submit">Search</button>
    <a href="o_usage_pending.php">Clear</a>
    <button type="button" class="insert-usage">Add</button>
    <button type="button" class="upload-report">Upload Report</button>
    </p>
</form>
<?php
if ($num>0){
  echo "<p>There are currently $num analytical instrument.</p>\n";
  echo '<table class="data-table" align="center" cellspacing="0" cellpadding="6">
      <tr>
        <td align="left"><b>Name</b></td>
        <td align="left"><b>User</b></td>
        <td align="left"><b>Acronym</b></td>
        <td align="left"><b>Instrument Name</b></td>
        <td align="left"><b>Usage Date</b></td>
        <td align="left"><b>Start Time</b></td>
        <td align="left"><b>End Time</b></td>
        <td align="left"><b>Rate /H</b></td>
        <td align="left"><b>Charge</b></td>
        <td align="left"><b>Status</b></td>
        <td align="left"><b>Supervisor</b></td>
        <td align="left"><b>Action</b></td>

    </tr>';

    while ($row = @mysqli_fetch_array($result, MYSQLI_ASSOC)){
      echo '<tr>
        <td align="left">' . htmlspecialchars($row['person_name'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
        <td align="left">' . htmlspecialchars($row['user_role'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
        <td align="left">' . htmlspecialchars($row['instrument_acronym'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
        <td align="left">' . htmlspecialchars($row['instrument_name'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
        <td align="left">' . htmlspecialchars($row['usage_date'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
        <td align="left">' . htmlspecialchars($row['start_time'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
        <td align="left">' . htmlspecialchars($row['end_time'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
        <td align="left">' . htmlspecialchars($row['rate'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
        <td align="left">' . htmlspecialchars($row['charges'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
        <td align="left">' . htmlspecialchars($row['status'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
        <td align="left">' . htmlspecialchars(
            trim(($row['supervisor_title'] ?? '') . ' ' . ($row['supervisor_name'] ?? '')),
            ENT_QUOTES,
            'UTF-8'
        ) . '</td>
        <td>
            ' . (($row['status'] ?? '') === 'pending'
                ? '<button type="button" class="process-usage" data-id="' . (int)$row['id'] . '">Process</button>'
                : '') . '
            <button type="button" class="delete-usage" data-id="' . (int)$row['id'] . '">DELETE</button>
        </td>
      </tr>';
    }
    echo '</table>';
    @mysqli_free_result($result);
}else{
  echo '<p class="error">There are no instrument record.</p>';
}
?>

<!--add-->
<dialog id="insert">
  <button type="button" id="cancel">Close</button>
    <iframe src="o_usage_insert.php" title="Add usage" width="700" height="600"></iframe>

</dialog>
<script>
const insertDialog = document.getElementById('insert');

document.querySelectorAll('.insert-usage').forEach((button) => {
    button.addEventListener('click', () => {
        insertDialog.showModal();
    });
});

document.getElementById('cancel').addEventListener('click', () => {
    insertDialog.close();
});
</script>

<!--upload report-->
<dialog id="upload">
  <button type="button" id="cancel-upload">Close</button>
    <iframe src="o_upload_report.php" title="Add usage" width="700" height="600"></iframe>

</dialog>
<script>
const uploadDialog = document.getElementById('upload');

document.querySelectorAll('.upload-report').forEach((button) => {
    button.addEventListener('click', () => {
        uploadDialog.showModal();
    });
});

document.getElementById('cancel-upload').addEventListener('click', () => {
    uploadDialog.close();
});
</script>

<!--edit-->
<dialog id="update">
  <button type="button" id="cancel-update">Close</button>
    <iframe id="update-frame" src="about:blank" title="Update" width="700" height="600"></iframe>

</dialog>
<script>
const updateDialog = document.getElementById('update');

document.querySelectorAll('.process-usage').forEach((button) => {
    button.addEventListener('click', () => {
        document.getElementById('update-frame').src=
        'o_usage_update.php?id=' + encodeURIComponent(button.dataset.id);
        updateDialog.showModal();
    });
});

document.getElementById('cancel-update').addEventListener('click', () => {
    updateDialog.close();
});
</script>

<!--delete-->
<dialog id="delete-confirmation">
    <form action="o_usage_delete.php" method="post">
        <h2>Delete Student</h2>
        <p>Are you sure you want to delete this?</p>
        <input type="hidden" name="id" id="delete-id">
        <button type="submit" name="delete" value="1">Delete</button>
        <button type="button" id="cancel-delete">Cancel</button>
    </form>
</dialog>
<script>
const deleteDialog = document.getElementById('delete-confirmation');
const deleteId = document.getElementById('delete-id');

document.querySelectorAll('.delete-usage').forEach((button) => {
    button.addEventListener('click', () => {
        deleteId.value = button.dataset.id;
        deleteDialog.showModal();
    });
});

document.getElementById('cancel-delete').addEventListener('click', () => {
    deleteDialog.close();
});
</script>
