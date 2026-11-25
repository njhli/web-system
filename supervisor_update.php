<?php 

$page_title = 'UPDATE SUPERVISOR DETAILS';
include ('./includes/header_admin.html');

require_once ('db.php'); // Connect to the db.
global $dbc;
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
if ($result && mysqli_num_rows($result)>0){
?>
    <h1>Update Supervisor Details</h1>
    <form action = "supervisor_update.php" method="post">
    <p>Select name:
        <select name="id" required>
        <option value=""></option>
        <?php 
        while ($row = mysqli_fetch_assoc($result)):
        ?>
        <option value="<?= (int)$row['id'] ?>">
        <?= htmlspecialchars(($row['title'] ?? '') . ' ' . ($row['Supervisor_Name'] ?? '')) ?>
        </option>
        <?php endwhile; ?>
        </select>
    </p>
    <p>Title: 
    		<select name="title" class="select" required>
				<option value="" selected="selected">Select role</option>
				<option value="Ms">Ms</option>
                <option value="Mr">Mr</option>
				<option value="Dr">Dr</option>
				<option value="Prof">Prof</option>
			</select>
    <p>Full Name: <input type="text" name="Supervisor_Name" size="30" maxlength="100" required/></p>
    <p>Department:
        <select name="department_id" required>
        <option value=""></option>
        <?php 
        while ($row = mysqli_fetch_assoc($departmentOptions)):
        ?>
        <option value="<?= (int)$row['dept_id'] ?>">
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
