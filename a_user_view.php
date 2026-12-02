<?php
session_start();

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("Location: login.html");
    exit;
}

$page_title = 'USER LIST'; 
require_once ('db.php'); // Connect to the db.
include "./includes/header_admin.html";
global $dbc;

$search = trim($_GET['search'] ?? '');
$like = '%' . $search . '%';
$query = "SELECT id, username, role, created_at
          FROM users
          WHERE (? = '' OR username LIKE ? OR role LIKE ?)
          ORDER BY id DESC";

$stmt = mysqli_prepare($dbc, $query);
mysqli_stmt_bind_param($stmt, "sss", $search, $like, $like);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$num = @mysqli_num_rows($result);
?>
<form action="a_user_list.php" method="get">
  <p>Search: <input type="search" name="search" placeholder="search" value="<?= htmlspecialchars($search , ENT_QUOTES, 'UTF-8') ?>">
  <button type="submit">Search</button>
  <a href="a_user_list.php">Clear</a>
  <button type="button" class="insert-user">Add</button>
  </p>
</form>


<?php
if ($num>0){
  echo "<p>There are currently $num users.</p>\n";
  echo '<table class="data-table" align="left" cellspacing="0" cellpadding="6"> 
      <tr>
        <td align="left"><b>Id</b></td>
        <td align="left"><b>Username</b></td>
        <td align="left"><b>Role</b></td>
        <td align="left"><b>Created At</b></td>
        <td align="left"><b>Action</b></td>
    </tr>';

    while ($row = @mysqli_fetch_array($result, MYSQLI_ASSOC)){
      echo '<tr>
        <td align="left">' . htmlspecialchars($row['id'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
        <td align="left">' . htmlspecialchars($row['username'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
        <td align="left">' . htmlspecialchars($row['role'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
        <td align="left">' . htmlspecialchars($row['created_at'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
        <td>
            <form action="a_user_list.php" method="get">
            <input type="hidden" name="id" value="' . (int)$row['id'] . '">
            <button type="button" class="update-user" data-id="' . (int)$row['id'] . '">Edit</button> </form></br>
            <button type="button" class="delete-user" data-id="' . (int)$row['id'] . '">DELETE</button>
          </form>
        </td>
      </tr>';
    }
    echo '</table>';
    @mysqli_free_result($result);
}else{
  echo '<p class="error">There are no user record.</p>';
}

?>

<!--add-->
<dialog id="insert">
  <button type="button" id="cancel">Close</button>
    <iframe src="a_user_registration.php" title="Add user" width="700" height="600"></iframe>

</dialog>
<script>
const insertDialog = document.getElementById('insert');

document.querySelectorAll('.insert-user').forEach((button) => {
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

document.querySelectorAll('.update-user').forEach((button) => {
    button.addEventListener('click', () => {
        document.getElementById('update-frame').src=
        'a_user_update.php?id=' + encodeURIComponent(button.dataset.id);
        updateDialog.showModal();
    });
});

document.getElementById('cancel-update').addEventListener('click', () => {
    updateDialog.close();
});
</script>

<!--delete-->
<dialog id="delete-confirmation">
    <form action="user_delete.php" method="post">
        <h2>Delete User</h2>
        <p>Are you sure you want to delete this user?</p>
        <input type="hidden" name="id" id="delete-user-id">
        <button type="submit" name="delete" value="1">Delete</button>
        <button type="button" id="cancel-delete">Cancel</button>
    </form>
</dialog>
<script>
const deleteDialog = document.getElementById('delete-confirmation');
const deleteUserId = document.getElementById('delete-user-id');

document.querySelectorAll('.delete-user').forEach((button) => {
    button.addEventListener('click', () => {
        deleteUserId.value = button.dataset.id;
        deleteDialog.showModal();
    });
});

document.getElementById('cancel-delete').addEventListener('click', () => {
    deleteDialog.close();
});
</script>
