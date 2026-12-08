<?php
session_start();

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("Location: login.html");
    exit;
}

$page_title = 'USER LIST'; 
require_once ('db.php'); // Connect to the db.
include "./includes/header_manager.html";
global $dbc;

$search = trim($_GET['search'] ?? '');
$like = '%' . $search . '%';
$query = "SELECT u.id, u.username, r.role_name AS roles
          FROM users u
          LEFT JOIN roles r ON u.role_id = r.id
          WHERE (? = '' OR u.username LIKE ? OR r.role_name LIKE ?)
          ORDER BY u.id DESC";

$stmt = mysqli_prepare($dbc, $query);
mysqli_stmt_bind_param($stmt, "sss", $search, $like, $like);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$num = @mysqli_num_rows($result);
?>
<form action="a_user_view.php" method="get">
  <p>Search: <input type="search" name="search" placeholder="search" value="<?= htmlspecialchars($search , ENT_QUOTES, 'UTF-8') ?>">
  <button type="submit">Search</button>
  <a href="a_user_view.php">Clear</a>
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
    </tr>';

    while ($row = @mysqli_fetch_array($result, MYSQLI_ASSOC)){
      echo '<tr>
        <td align="left">' . htmlspecialchars($row['id'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
        <td align="left">' . htmlspecialchars($row['username'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
        <td align="left">' . htmlspecialchars($row['roles'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
      </tr>';
    }
    echo '</table>';
    @mysqli_free_result($result);
}else{
  echo '<p class="error">There are no user record.</p>';
}

?>