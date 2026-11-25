<?php
$page_title = 'Instrument';
include ('./includes/header_admin.html');

require_once ('db.php'); // Connect to the db.
global $dbc;

echo "<h1>STUDENT INFORMATION</h1>\n";

$query = "SELECT
            s.id,
            s.full_name,
            s.department_id,
            d.department AS department_name,
            s.email_address,
            s.supervisor_id,
            sp.title AS supervisor_title,
            sp.Supervisor_Name AS supervisor_name,
            s.created_at
        FROM student AS s
        LEFT JOIN department AS d
            ON d.id = s.department_id
        LEFT JOIN supervisor AS sp
            ON sp.id = s.supervisor_id
        ORDER BY s.id DESC";

$result = @mysqli_query($dbc, $query);
$num = @mysqli_num_rows($result);

if ($num>0){
  echo "<p>There are currently $num student.</p>\n";
  echo '<table align="center" cellspacing="0" cellpadding="6">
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
            <button type="submit">Edit</button> </form>
        </td>
      </tr>';
    }
    echo '</table>';
    @mysqli_free_result($result);
}else{
  echo '<p class="error">There are no student record.</p>';
}

include ('./includes/footer.html');
?>