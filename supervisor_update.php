<?php 

$page_title = 'UPDATE SUPERVISOR DETAILS';
include ('./includes/header_admin.html');

require_once ('db.php'); // Connect to the db.
global $dbc;

$selectedId = (int)($_GET['id']?? $_POST['id']??0);
$selectedSv = null;

if($selectedId>0){
    $selectStmt = mysqli_prepare($dbc,
    "SELECT * FROM supervisor WHERE id = ?"
    );
    mysqli_stmt_bind_param($selectStmt, "i", $selectedId);
    mysqli_stmt_execute($selectStmt);
    $selectedSv = mysqli_fetch_assoc(
        mysqli_stmt_get_result($selectStmt)
    );
    mysqli_stmt_close($selectStmt);
}


$departmentOptions = mysqli_query(
    $dbc,
    "SELECT id as dept_id, department FROM department ORDER BY department"
);
// Check if the form has been submitted
if (isset($_POST['update'])) {
    $errors = [];
    
    // Validate car_id
    if (empty($_POST['id'])) {
        $errors[] = 'You forgot to select a instrument to update.';
    } else {
        $id = $_POST['id'];
    }
    
    if (empty($_POST['title'])) {
        $errors[] = 'You forgot to enter title.';
    } else {
        $title = $_POST['title'];
    }

    if (empty($_POST['Supervisor_Name'])) {
        $errors[] = 'You forgot to enter name.';
    } else {
        $Supervisor_Name = $_POST['Supervisor_Name'];
    }

    if (empty($_POST['department_id'])) {
        $errors[] = 'You forgot to enter the department.';
    } else {
        $department_id = (int)($_POST['department_id'] ?? 0);
    }
    
    if (empty($errors)) {
        // Update the car details
        $query = "UPDATE supervisor SET title = ?, Supervisor_Name = ?, department_id = ? WHERE id = ?";
        $stmt = mysqli_prepare($dbc, $query); // Run the query
        
        mysqli_stmt_bind_param($stmt,
        "ssii",
        $title,
        $Supervisor_Name,
        $department_id,
        $id
        );
        $updated = mysqli_stmt_execute($stmt);
        if ($updated) {
            echo '<h1>Car details updated successfully!</h1>';
        } else {
            echo '<h1>Error!</h1>
            <p class="error">Could not update the car details due to a system error. Please try again.</p>';
        }
    } else {
        // Report the errors
        echo '<h1>Error!</h1>
        <p class="error">The following error(s) occurred:<br />';
        foreach ($errors as $msg) {
            echo " - $msg<br />\n";
        }
        echo '</p><p>Please try again.</p>';
    }
}

// Fetch the list of cars	
$listQuery = "SELECT id, title, Supervisor_Name FROM supervisor ORDER BY Supervisor_Name";
$result = @mysqli_query($dbc, $listQuery); // Run the query

// Display the form if cars exist
if ($selectedSv){
?>
    <h1>Update Supervisor Details</h1>
    <form action = "supervisor_update.php" method="post">
        <input type="hidden" name="id" value="<?= (int)$selectedId ?>">

    <p>Title: 
    		<select name="title" class="select" required>
                <?php foreach (['Ms', 'Mr', 'Dr', 'Prof'] as $role): ?>
            <option value="<?= htmlspecialchars($role, ENT_QUOTES, 'UTF-8') ?>"
            <?= ($selectedSv['title'] ?? '') === $role ? 'selected' : '' ?>>
            <?= htmlspecialchars($role, ENT_QUOTES, 'UTF-8') ?>
        </option>
    <?php endforeach; ?>
			</select>
    <p>Full Name: <input type="text" name="Supervisor_Name" size="30" maxlength="100" value="<?= htmlspecialchars($selectedSv['Supervisor_Name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required/></p>
    <p>Department:
        <select name="department_id" required>
        <?php 
        while ($row = mysqli_fetch_assoc($departmentOptions)):
        ?>
        <option value="<?= (int)$row['dept_id'] ?>"
            <?= (int)$row['dept_id'] === (int)$selectedSv['department_id'] ? 'selected':'' ?>>
        <?= htmlspecialchars($row['department'], ENT_QUOTES, 'UTF-8') ?>
        </option>
        <?php endwhile; ?>
        </select>
    </p>
    <p><input type="submit" name="update" value="UPDATE" /></p>
    </form>;
<?php
} else { 
    echo '<p class="error">There are currently no cars to update.</p>';
}

@mysqli_close($dbc); // Close the database connection

include ('./includes/footer.html'); // Include the HTML footer.
?>
