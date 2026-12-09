<?php
session_start();

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("Location: login.html");
    exit;
}

$page_title = 'LECTURER'; 
require_once ('db.php'); // Connect to the db.
include "./includes/header_operator.html";
global $dbc;

$search = trim($_GET ['search']??'');
$like = '%' . $search . '%';
$query = "SELECT
            s.id,
            s.title AS supervisor_title,
            s.supervisor_name,
            s.department_id,
            d.department_name
        FROM supervisor AS s
        LEFT JOIN department AS d
            ON d.id = s.department_id
        WHERE (?= '' OR s.title LIKE ? OR s.supervisor_name LIKE ? OR d.department_name LIKE ?)
        ORDER BY s.id DESC";
$stmt = mysqli_prepare($dbc, $query);
if ($stmt === false) {
    error_log('Supervisor list query preparation failed: ' . mysqli_error($dbc));
    http_response_code(500);
    exit('Unable to load supervisor records.');
}
mysqli_stmt_bind_param($stmt, "ssss", $search, $like, $like, $like);
if (!mysqli_stmt_execute($stmt)) {
    error_log('Supervisor list query execution failed: ' . mysqli_stmt_error($stmt));
    http_response_code(500);
    exit('Unable to load supervisor records.');
}
$result = mysqli_stmt_get_result($stmt);
$num = @mysqli_num_rows($result);
?>
<!--search, add-->
<form action = "o_supervisor_view.php" method="get">
    <p>Search: <input type="search" name="search" placeholder="search" value=" <?=htmlspecialchars($search , ENT_QUOTES, 'UTF-8')?>">
    <button type = "submit">Search</button>
    <a href="o_supervisor_view.php">Clear</a>
    <button type="button" class="insert-supervisor">Add</button>
    </p>
</form>

<?php
if ($num>0){
  echo "<p>There are currently $num lecturer.</p>\n";
  echo '<table class="data-table" align="center" cellspacing="0" cellpadding="6">
      <tr>
        <td align="left"><b>Full name</b></td>
        <td align="left"><b>Department</b></td>
        <td align="left"><b>Action</b></td>
    </tr>';

    while ($row = @mysqli_fetch_array($result, MYSQLI_ASSOC)){
      echo '<tr>
        <td align="left">' . htmlspecialchars(trim(($row['supervisor_title']??'').' '.($row['supervisor_name'] ?? '')), ENT_QUOTES, 'UTF-8') . '</td>
        <td align="left">' . htmlspecialchars($row['department_name'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
        <td>
            <form action="supervisor_update.php" method="get">
            <input type="hidden" name="id" value="' . (int)$row['id'] . '">
            <button type="button" class="update-supervisor" data-id="' . (int)$row['id'] . '">Edit</button> </form></br>
            <button type="button" class="delete-sv" data-id="' . (int)$row['id'] . '">DELETE</button>
        </td>
      </tr>';
    }
    echo '</table>';
    @mysqli_free_result($result);
}else{
  echo '<p class="error">There are no lecturer record.</p>';
}

?>

<!--add-->
<dialog id="insert">
  <button type="button" id="cancel">Close</button>
    <iframe src="supervisor_insert.php" title="Add supervisor" width="700" height="600"></iframe>

</dialog>
<script>
const insertDialog = document.getElementById('insert');

document.querySelectorAll('.insert-supervisor').forEach((button) => {
    button.addEventListener('click', () => {
        insertDialog.showModal();
    });
});

document.getElementById('cancel').addEventListener('click', () => {
    insertDialog.close();
});
</script>

<!--edit-->
<dialog id="update">
  <button type="button" id="cancel-update">Close</button>
    <iframe id="update-frame" src="about:blank" title="Update" width="700" height="600"></iframe>

</dialog>
<script>
const updateDialog = document.getElementById('update');

document.querySelectorAll('.update-supervisor').forEach((button) => {
    button.addEventListener('click', () => {
        document.getElementById('update-frame').src=
        'supervisor_update.php?id=' + encodeURIComponent(button.dataset.id);
        updateDialog.showModal();
    });
});

document.getElementById('cancel-update').addEventListener('click', () => {
    updateDialog.close();
});
</script>

<!--delete-->
<dialog id="delete-confirmation">
    <form action="supervisor_delete.php" method="post">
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

document.querySelectorAll('.delete-sv').forEach((button) => {
    button.addEventListener('click', () => {
        deleteId.value = button.dataset.id;
        deleteDialog.showModal();
    });
});

document.getElementById('cancel-delete').addEventListener('click', () => {
    deleteDialog.close();
});
</script>
