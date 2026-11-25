<?php 

$page_title = 'INSERT Supervisor';
include ('./includes/header_admin.html');
    require_once ('db.php'); // Connect to the db.
    global $dbc;

$departmentOptions = mysqli_query(
    $dbc,
    "SELECT id, department FROM department ORDER BY department"
);

// Check if the form has been submitted.
if (isset($_POST['submit'])) {

    $errors = array(); // Initialize error array.
    
    // Check for car name.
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
    
    if (empty($errors)) { // If everything's okay.

        // Check for duplicate car name.
        $query = "SELECT Supervisor_Name FROM supervisor WHERE Supervisor_Name ='$Supervisor_Name'";
        $result = @mysqli_query ($dbc, $query); // Run the query.
        if (mysqli_num_rows($result) == 0) {

            // Insert the car into the database.
            $query = "INSERT INTO supervisor (
            title,
            Supervisor_Name,
            department_id
        ) VALUES (?, ?, ?)";  
        $stmt = mysqli_prepare($dbc, $query);
        mysqli_stmt_bind_param($stmt,
            "ssi",
            $title,
            $Supervisor_Name,
            $department_id
        ); 
            $result = @mysqli_stmt_execute($stmt); // Run the query.
            
            if (mysqli_affected_rows($dbc) > 0) { 
                // Print a success message.
                echo '<h1 id="mainhead">Thank you!</h1>
                <p> '. $title .' '. $Supervisor_Name .' has been added successfully.</p><p><br /></p>';    
            
                // Include the footer and quit the script (to not show the form).
                include ('./includes/footer.html'); 
                exit();
            } else { // If it did not run OK.
                echo '<h1 id="mainhead">System Error</h1>
                <p class="error">The information could not be added due to a system error. We apologize for any inconvenience.</p>'; // Public message.
                echo '<p>' . mysqli_error($dbc)  . '<br /><br />Query: ' . $query . '</p>'; // Debugging message.
                include ('./includes/footer.html'); 
                exit();
            }
                
        } else { // Car name already exists.
            echo '<h1 id="mainhead">Error!</h1>
            <p class="error">This supervisor has already been registered.</p>';
        }
        
    } else { // Report the errors.
    
        echo '<h1 id="mainhead">Error!</h1>
        <p class="error">The following error(s) occurred:<br />';
        foreach ($errors as $msg) { // Print each error.
            echo " - $msg<br />\n";
        }
        echo '</p><p>Please try again.</p><p><br /></p>';
        
    } // End of if (empty($errors)) IF.

    mysqli_close($dbc); // Close the database connection.
        
} // End of the main Submit conditional.
?>

<h2>INSERT NEW STUDENT</h2>
<form action="supervisor_insert.php" method="post">
    <p>Title: 
    		<select name="title" class="select" required>
				<option value="Select title" selected="selected">Select role</option>
				<option value="Ms">Ms</option>
                <option value="Mr">Mr</option>
				<option value="Dr">Dr</option>
				<option value="Prof">Prof</option>
			</select>
            <?php if (isset($_POST['title'])) echo $_POST['title']; ?></p>
    <p>Supervisor Name: <input type="text" name="Supervisor_Name" size="30" maxlength="100" value="<?php if (isset($_POST['Supervisor_Name'])) echo $_POST['Suervisor_Name']; ?>" /></p>
    <p>Department: <select id="department_id" name="department_id" required>
                    <option value="Select Department" selected="selected">Select dept</option>
                    <option value="" ></option>
                    <?php
                        while ($row = mysqli_fetch_assoc($departmentOptions)):
                    ?>
                    <option value="<?= (int)$row['id'] ?>"> 
                        <?= htmlspecialchars($row['department']??'', ENT_QUOTES, 'UTF-8')?>
                    </option>
                    <?php endwhile; ?>
                    </select></p>
    <p><input type="submit" name="submit" value="INSERT" /></p>
</form>




<?php
include ('./includes/footer.html');
?>
