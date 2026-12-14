<?php
session_start();

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("Location: login.html");
    exit;
}

$page_title = 'ANALYTICAL INSTRUMENT'; 
require_once ('db.php'); // Connect to the db.
include "./includes/header_staff.html";
global $dbc;

$search = trim($_GET['search'] ?? '');
$like = '%' . $search . '%';
$query = "SELECT id, acronym, instrument_name, model, manufacturer,
                 svc_contract, pm_date, rate
          FROM analytical_instrument
          WHERE (? = '' OR acronym LIKE ? OR instrument_name LIKE ?
                 OR model LIKE ? OR manufacturer LIKE ?)
          ORDER BY id DESC";

$stmt = mysqli_prepare($dbc, $query);
mysqli_stmt_bind_param($stmt, "sssss", $search, $like, $like, $like, $like);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$num = @mysqli_num_rows($result);
?>
<form action="s_instrument_view.php" method="get">
  <p>Search: <input type="search" name="search" placeholder="search" value="<?= htmlspecialchars($search , ENT_QUOTES, 'UTF-8') ?>">
  <button type="submit">Search</button>
  <a href="s_instrument_view.php">Clear</a>
  </p>
</form>


<?php
if ($num>0){
  echo "<p>There are currently $num analytical instrument.</p>\n";
  echo '<table class="data-table" align="center" cellspacing="0" cellpadding="6"> 
      <tr>
        <td align="left"><b>Acronym</b></td>
        <td align="left"><b>Instrument Name</b></td>
        <td align="left"><b>Model</b></td>
        <td align="left"><b>Manufacturer</b></td>
        <td align="left"><b>svc_contract</b></td>
        <td align="left"><b>PM date</b></td>
        <td align="left"><b>Rate</b></td>
    </tr>';

    while ($row = @mysqli_fetch_array($result, MYSQLI_ASSOC)){
      echo '<tr>
        <td align="left">' . htmlspecialchars($row['acronym'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
        <td align="left">' . htmlspecialchars($row['instrument_name'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
        <td align="left">' . htmlspecialchars($row['model'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
        <td align="left">' . htmlspecialchars($row['manufacturer'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
        <td align="left">' . htmlspecialchars($row['svc_contract'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
        <td align="left">' . htmlspecialchars($row['pm_date'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
        <td align="left">' . htmlspecialchars($row['rate'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
      </tr>';
    }
    echo '</table>';
    @mysqli_free_result($result);
}else{
  echo '<p class="error">There are no instrument record.</p>';
}

?>

