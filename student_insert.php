<?php 

$page_title = 'INSERT Student';
include ('./includes/header_admin.html');
    require_once ('db.php'); // Connect to the db.
    global $dbc;

$departmentOptions = mysqli_query(
    $dbc,
    "SELECT id, department FROM department ORDER BY department"
);

$supervisorOptions = mysqli_query(
    $dbc,
    "SELECT id, title, Supervisor_Name FROM supervisor ORDER BY Supervisor_Name"
);

// Check if the form has been submitted.
if (isset($_POST['submit'])) {

    $errors = array(); // Initialize error array.
    
    // Check for car name.
    if (empty($_POST['full_name'])) {
        $errors[] = 'You forgot to enter name.';
    } else {
        $full_name = $_POST['full_name'];
    }

    if (empty($_POST['department_id'])) {
        $errors[] = 'You forgot to enter the department.';
    } else {
        $department_id = (int)($_POST['department_id'] ?? 0);
    }

   // check for car manufacturer 
   if (empty($_POST['email_address'])) {
            $errors[] = 'You forgot to enter the email address.';
        } else {
            $email_address = $_POST['email_address'];
        } 
    // Check for rental price per day.
    if (empty($_POST['supervisor_id'])) {
        $errors[] = 'You forgot to enter the supervisor.';
    } else {
        $supervisor_id = (int)($_POST['supervisor_id'] ?? 0);
    }
    
    if (empty($errors)) { // If everything's okay.

        // Check for duplicate car name.
        $query = "SELECT full_name FROM student WHERE full_name ='$full_name'";
        $result = @mysqli_query ($dbc, $query); // Run the query.
        if (mysqli_num_rows($result) == 0) {

            // Insert the car into the database.
            $query = "INSERT INTO student (
            full_name,
            department_id,
            email_address,
            supervisor_id
        ) VALUES (?, ?, ?, ?)";  
        $stmt = mysqli_prepare($dbc, $query);
        mysqli_stmt_bind_param($stmt,
            "sisi",
            $full_name,
            $department_id,
            $email_address,
            $supervisor_id
        ); 
            $result = @mysqli_stmt_execute($stmt); // Run the query.
            
            if (mysqli_affected_rows($dbc) > 0) { 
                // Print a success message.
                echo '<h1 id="mainhead">Thank you!</h1>
                <p>The student ' . $full_name . ' has been added successfully.</p><p><br /></p>';    
            
                // Include the footer and quit the script (to not show the form).
                include ('./includes/footer.html'); 
                exit();
            } else { // If it did not run OK.
                echo '<h1 id="mainhead">System Error</h1>
                <p class="error">The student could not be added due to a system error. We apologize for any inconvenience.</p>'; // Public message.
                echo '<p>' . mysqli_error($dbc)  . '<br /><br />Query: ' . $query . '</p>'; // Debugging message.
                include ('./includes/footer.html'); 
                exit();
            }
                
        } else { // Car name already exists.
            echo '<h1 id="mainhead">Error!</h1>
            <p class="error">This student has already been registered.</p>';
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
<form action="student_insert.php" method="post">
    <p>Full Name: <input type="text" name="full_name" size="30" maxlength="100" value="<?php if (isset($_POST['full_name'])) echo $_POST['full_name']; ?>" /></p>
    <p>Department: <select id="department_id" name="department_id" required>
                    <option value="" ></option>
                    <?php
                        while ($row = mysqli_fetch_assoc($departmentOptions)):
                    ?>
                    <option value="<?= (int)$row['id'] ?>"> 
                        <?= htmlspecialchars($row['department']??'', ENT_QUOTES, 'UTF-8')?>
                    </option>
                    <?php endwhile; ?>
                    </select></p>
    <p>Email Address: <input type="text" name="email_address" size="20" maxlength="100" value="<?php if (isset($_POST['email_address'])) echo $_POST['email_address']; ?>" /></p>
    <p>Supervisor: <select id="supervisor_id" name="supervisor_id" required>
                    <option value="" ></option>
                    <?php
                        while ($row = mysqli_fetch_assoc($supervisorOptions)):
                    ?>
                    <option value="<?= (int)$row['id'] ?>"> 
                        <?= htmlspecialchars(trim(($row['title'] ?? '') . ' ' . ($row['Supervisor_Name']??'')), ENT_QUOTES, 'UTF-8')?>
                    </option>
                    <?php endwhile; ?>
                    </select></p>
    <p><input type="submit" name="submit" value="INSERT" /></p>
</form>




<?php
include ('./includes/footer.html');
?>
