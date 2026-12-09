<?php
session_start();

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("Location: login.html");
    exit;
}

$page_title = 'STUDENT LIST'; 
require_once ('db.php'); // Connect to the db.
include "./includes/header_operator.html";
global $dbc;

$search = trim($_GET ['search']??'');
$like = '%' . $search . '%';
$query = "SELECT
            s.id,
            s.full_name,
            s.department_id,
            d.department_name,
            s.email_address,
            s.supervisor_id,
            sp.title AS supervisor_title,
            sp.supervisor_name,
            s.created_at
        FROM student AS s
        LEFT JOIN department AS d
            ON d.id = s.department_id
        LEFT JOIN supervisor AS sp
            ON sp.id = s.supervisor_id
        WHERE (?= '' OR s.full_name LIKE ? OR d.department_name LIKE ? OR sp.title LIKE ? OR sp.supervisor_name LIKE ?)
        ORDER BY s.id DESC";
$stmt = mysqli_prepare($dbc, $query);
if ($stmt === false) {
    error_log('Student list query preparation failed: ' . mysqli_error($dbc));
    http_response_code(500);
    exit('Unable to load student records.');
}
mysqli_stmt_bind_param($stmt, "sssss", $search, $like, $like, $like, $like);
if (!mysqli_stmt_execute($stmt)) {
    error_log('Student list query execution failed: ' . mysqli_stmt_error($stmt));
    http_response_code(500);
    exit('Unable to load student records.');
}
$result = mysqli_stmt_get_result($stmt);
$num = @mysqli_num_rows($result);
?>
<form action = "student_view.php" method="get">
    <p>Search: <input type="search" name="search" placeholder="search" value=" <?=htmlspecialchars($search , ENT_QUOTES, 'UTF-8')?>">
    <button type = "submit">Search</button>
    <a href="student_view.php">Clear</a>
    <button type="button" class="insert-student">Add</button>
    </p>
</form>
<?php
if ($num>0){
  echo "<p>There are currently $num student.</p>\n";
  echo '<table class="data-table" align="center" cellspacing="0" cellpadding="6">
      <tr>
        <td align="left"><b>Full_name</b></td>
        <td align="left"><b>Department</b></td>
        <td align="left"><b>Email Address</b></td>
        <td align="left"><b>Supervisor</b></td>
        <td align="left"><b>Action</b></td>
    </tr>';

    while ($row = @mysqli_fetch_array($result, MYSQLI_ASSOC)){
      echo '<tr>
        <td align="left">' . htmlspecialchars($row['full_name'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
        <td align="left">' . htmlspecialchars($row['department_name'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
        <td align="left">' . htmlspecialchars($row['email_address'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
        <td align="left">' . htmlspecialchars(trim(($row['supervisor_title']??'').' '.($row['supervisor_name'] ?? '')), ENT_QUOTES, 'UTF-8') . '</td>
        <td>
            <form action="student_update.php" method="get">
            <input type="hidden" name="id" value="' . (int)$row['id'] . '">
            <button type="button" class="update-student" data-id="' . (int)$row['id'] . '">Edit</button> </form></br>
            <button type="button" class="delete-student" data-id="' . (int)$row['id'] . '">DELETE</button>
        </td>
      </tr>';
    }
    echo '</table>';
    @mysqli_free_result($result);
}else{
  echo '<p class="error">There are no student record.</p>';
}

?>
<!--add-->
<dialog id="insert">
  <button type="button" id="cancel">Close</button>
    <iframe src="student_insert.php" title="Add student" width="700" height="600"></iframe>

</dialog>
<script>
const insertDialog = document.getElementById('insert');

document.querySelectorAll('.insert-student').forEach((button) => {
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

document.querySelectorAll('.update-student').forEach((button) => {
    button.addEventListener('click', () => {
        document.getElementById('update-frame').src=
        'student_update.php?id=' + encodeURIComponent(button.dataset.id);
        updateDialog.showModal();
    });
});

document.getElementById('cancel-update').addEventListener('click', () => {
    updateDialog.close();
});
</script>

<!--delete-->
<dialog id="delete-confirmation">
    <form action="student_delete.php" method="post">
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

document.querySelectorAll('.delete-student').forEach((button) => {
    button.addEventListener('click', () => {
        deleteId.value = button.dataset.id;
        deleteDialog.showModal();
    });
});

document.getElementById('cancel-delete').addEventListener('click', () => {
    deleteDialog.close();
});
</script>
