<?php
session_start();

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("Location: login.html");
    exit;
}

$page_title = 'ANALYTICAL INSTRUMENT'; 
require_once ('db.php'); // Connect to the db.
include "./includes/header_admin.html";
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
<form action="a_instrument_view.php" method="get">
  <p>Search: <input type="search" name="search" placeholder="search" value="<?= htmlspecialchars($search , ENT_QUOTES, 'UTF-8') ?>">
  <button type="submit">Search</button>
  <a href="a_instrument_view.php">Clear</a>
  <button type="button" class="insert-instrument">Add</button>
  <button type="button" class="insert-analysis-method">Add Analysis Method</button>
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
        <td align="left"><b>Action</b></td>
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
        <td>
            <form action="a_instrument_update.php" method="get">
            <input type="hidden" name="id" value="' . (int)$row['id'] . '">
            <button type="button" class="update-instrument" data-id="' . (int)$row['id'] . '">Edit</button> </form></br>
            <button type="button" class="delete-instrument" data-id="' . (int)$row['id'] . '">DELETE</button>
          </form>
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
    <iframe src="a_instrument_insert.php" title="Add instrument" width="700" height="600"></iframe>

</dialog>
<script>
const insertDialog = document.getElementById('insert');

document.querySelectorAll('.insert-instrument').forEach((button) => {
    button.addEventListener('click', () => {
        insertDialog.showModal();
    });
});

document.getElementById('cancel').addEventListener('click', () => {
    insertDialog.close();
});
</script>

<!--add analysis method-->
<dialog id="insert-analysis-method">
  <button type="button" id="cancel-analysis-method">Close</button>
  <iframe src="a_analysis_method_insert.php" title="Add analysis method" width="700" height="600"></iframe>
</dialog>
<script>
const insertAnalysisMethodDialog = document.getElementById('insert-analysis-method');

document.querySelectorAll('.insert-analysis-method').forEach((button) => {
    button.addEventListener('click', () => {
        insertAnalysisMethodDialog.showModal();
    });
});

document.getElementById('cancel-analysis-method').addEventListener('click', () => {
    insertAnalysisMethodDialog.close();
});
</script>

<!--edit-->
<dialog id="update">
  <button type="button" id="cancel-update">Close</button>
    <iframe id="update-frame" src="about:blank" title="Update" width="700" height="600"></iframe>

</dialog>
<script>
const updateDialog = document.getElementById('update');

document.querySelectorAll('.update-instrument').forEach((button) => {
    button.addEventListener('click', () => {
        document.getElementById('update-frame').src=
        'a_instrument_update.php?id=' + encodeURIComponent(button.dataset.id);
        updateDialog.showModal();
    });
});

document.getElementById('cancel-update').addEventListener('click', () => {
    updateDialog.close();
});
</script>

<!--delete-->
<dialog id="delete-confirmation">
    <form action="a_instrument_delete.php" method="post">
        <h2>Delete Instrument</h2>
        <p>Are you sure you want to delete this instrument?</p>
        <input type="hidden" name="id" id="delete-instrument-id">
        <button type="submit" name="delete" value="1">Delete</button>
        <button type="button" id="cancel-delete">Cancel</button>
    </form>
</dialog>
<script>
const deleteDialog = document.getElementById('delete-confirmation');
const deleteInstrumentId = document.getElementById('delete-instrument-id');

document.querySelectorAll('.delete-instrument').forEach((button) => {
    button.addEventListener('click', () => {
        deleteInstrumentId.value = button.dataset.id;
        deleteDialog.showModal();
    });
});

document.getElementById('cancel-delete').addEventListener('click', () => {
    deleteDialog.close();
});
</script>
