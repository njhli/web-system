<?php
session_start();

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("Location: login.html");
    exit;
}

$page_title = 'STUDENT LIST'; 
require_once ('db.php'); // Connect to the db.
include "./includes/header_manager.html";
global $dbc;

$search = trim($_GET ['search']??'');
$like = '%' . $search . '%';
$query = "SELECT
            s.id,
            s.full_name,
            s.department_id,
            d.department_name,
            s.email_address,
            s.academic_staff_id,
            a.full_name AS academic_staff_name,
            a.title AS academic_staff_title,
            s.created_at
        FROM student AS s
        LEFT JOIN department AS d
            ON d.id = s.department_id
        LEFT JOIN academic_staff AS a
            ON a.id = s.academic_staff_id
        WHERE (?= '' OR s.full_name LIKE ? OR d.department_name LIKE ? OR a.full_name LIKE ? OR a.title LIKE ?)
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
<form action = "m_student.php" method="get">
    <p>Search: <input type="search" name="search" placeholder="search" value=" <?=htmlspecialchars($search , ENT_QUOTES, 'UTF-8')?>">
    <button type = "submit">Search</button>
    <a href="m_student.php">Clear</a>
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
    </tr>';

    while ($row = @mysqli_fetch_array($result, MYSQLI_ASSOC)){
      echo '<tr>
        <td align="left">' . htmlspecialchars($row['full_name'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
        <td align="left">' . htmlspecialchars($row['department_name'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
        <td align="left">' . htmlspecialchars($row['email_address'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
        <td align="left">' . htmlspecialchars(trim(($row['academic_staff_title']??'').' '.($row['academic_staff_name'] ?? '')), ENT_QUOTES, 'UTF-8') . '</td>
      </tr>';
    }
    echo '</table>';
    @mysqli_free_result($result);
}else{
  echo '<p class="error">There are no student record.</p>';
}

?>

