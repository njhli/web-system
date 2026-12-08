<?php
session_start();

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("Location: login.html");
    exit;
}

$page_title = 'ANALYTICAL INSTRUMENT USAGE'; 
require_once ('db.php'); // Connect to the db.
include "./includes/header_manager.html";
global $dbc;

$search = trim($_GET ['search']??'');
$like = '%' . $search . '%';
$query = 
"SELECT
        instrument_usage.id,
        instrument_usage.student_id,
        student.full_name AS student_name,
        student.email_address AS student_email,

        instrument_usage.instrument_id,
        analytical_instrument.acronym AS instrument_acronym,
        analytical_instrument.instrument_name,

        instrument_usage.usage_date,
        instrument_usage.start_time,
        instrument_usage.end_time,
        analytical_instrument.rate AS rate,
        instrument_usage.charges,
        instrument_usage.created_at

    FROM instrument_usage

    INNER JOIN student
        ON student.id = instrument_usage.student_id

    INNER JOIN analytical_instrument
        ON analytical_instrument.id = instrument_usage.instrument_id
    WHERE (?='' OR student.full_name LIKE ? OR analytical_instrument.instrument_name LIKE ? OR analytical_instrument.acronym LIKE ?)
    ORDER BY
        instrument_usage.usage_date DESC,
        instrument_usage.start_time DESC,
        instrument_usage.id DESC
";
$stmt = mysqli_prepare($dbc, $query);
mysqli_stmt_bind_param($stmt, "ssss", $search, $like, $like, $like);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$num = @mysqli_num_rows($result);
?>
<form action = "usage_view.php" method="get">
    <p>Search: <input type="search" name="search" placeholder="search" value=" <?=htmlspecialchars($search , ENT_QUOTES, 'UTF-8')?>">
    <button type = "submit">Search</button>
    <a href="usage_view.php">Clear</a>
    </p>
</form>
<?php
if ($num>0){
  echo "<p>There are currently $num analytical instrument.</p>\n";
  echo '<table class="data-table" align="center" cellspacing="0" cellpadding="6">
      <tr>
        <td align="left"><b>Student Name</b></td>
        <td align="left"><b>Acronym</b></td>
        <td align="left"><b>Instrument Name</b></td>
        <td align="left"><b>Usage Date</b></td>
        <td align="left"><b>Start Time</b></td>
        <td align="left"><b>End Time</b></td>
        <td align="left"><b>Rate /H</b></td>
        <td align="left"><b>Charge</b></td>

    </tr>';

    while ($row = @mysqli_fetch_array($result, MYSQLI_ASSOC)){
      echo '<tr>
        <td align="left">' . htmlspecialchars($row['student_name'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
        <td align="left">' . htmlspecialchars($row['instrument_acronym'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
        <td align="left">' . htmlspecialchars($row['instrument_name'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
        <td align="left">' . htmlspecialchars($row['usage_date'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
        <td align="left">' . htmlspecialchars($row['start_time'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
        <td align="left">' . htmlspecialchars($row['end_time'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
        <td align="left">' . htmlspecialchars($row['rate'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
        <td align="left">' . htmlspecialchars($row['charges'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
      </tr>';
    }
    echo '</table>';
    @mysqli_free_result($result);
}else{
  echo '<p class="error">There are no instrument record.</p>';
}
?>
