<?php
$page_title = 'Instrument';
include ('./includes/header_admin.html');

require_once ('db.php'); // Connect to the db.
global $dbc;

echo "<h1>ANALYTICAL INSTRUMENT</h1>\n";

$query = "SELECT id, acronym, instrument_name, model, manufacturer,
               svc_contract, pm_date, rate
        FROM analytical_instrument
        ORDER BY id ASC";
$result = @mysqli_query($dbc, $query);
$num = @mysqli_num_rows($result);

if ($num>0){
  echo "<p>There are currently $num analytical instrument.</p>\n";
  echo '<table align="center" cellspacing="0" cellpadding="6">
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
            <form action="instrument_update.php" method="get">
            <input type="hidden" name="id" value="' . (int)$row['id'] . '">
            <button type="submit">Edit</button> </form>

            <button type="button" class="delete-instrument" data-id="' . (int)$row['id'] . '">DELETE</button>
        </td>
      </tr>';
    }
    echo '</table>';
    @mysqli_free_result($result);
}else{
  echo '<p class="error">There are no instrument record.</p>';
}

?>
<dialog id="delete-confirmation">
    <form action="instrument_delete.php" method="post">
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
<?php

include ('./includes/footer.html');
?>