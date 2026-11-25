<?php
$page_title = 'Instrument';
include ('./includes/header_admin.html');

require_once ('db.php'); // Connect to the db.
global $dbc;

echo "<h1>LECTURER</h1>\n";

$query = "SELECT
            s.id,
            s.title AS supervisor_title,
            s.Supervisor_Name AS supervisor_name,
            s.department_id,
            d.department AS department_name
        FROM supervisor AS s
        LEFT JOIN department AS d
            ON d.id = s.department_id
        ORDER BY s.id DESC";

$result = @mysqli_query($dbc, $query);
$num = @mysqli_num_rows($result);

if ($num>0){
  echo "<p>There are currently $num lecturer.</p>\n";
  echo '<table align="center" cellspacing="0" cellpadding="6">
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
            <button type="submit">Edit</button> </form>
        </td>
      </tr>';
    }
    echo '</table>';
    @mysqli_free_result($result);
}else{
  echo '<p class="error">There are no lecturer record.</p>';
}

include ('./includes/footer.html');
?>