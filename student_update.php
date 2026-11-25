<?php 

$page_title = 'UPDATE Student';
include ('./includes/header_admin.html');

require_once ('db.php'); // Connect to the db.
global $dbc;

$selectedId = (int)($_GET['id']?? $_POST['id']??0);
$selectedName = null;

if($selectedId>0){
    $selectStmt = mysqli_prepare($dbc,
    "SELECT * FROM student WHERE id = ?"
    );
    mysqli_stmt_bind_param($selectStmt, "i", $selectedId);
    mysqli_stmt_execute($selectStmt);
    $selectedName = mysqli_fetch_assoc(
        mysqli_stmt_get_result($selectStmt)
    );
    mysqli_stmt_close($selectStmt);
}

$departmentOptions = mysqli_query(
    $dbc,
    "SELECT id as dept_id, department FROM department ORDER BY department"
);

$supervisorOptions = mysqli_query(
    $dbc,
    "SELECT id, title, Supervisor_Name FROM supervisor ORDER BY Supervisor_Name"
);
// Check if the form has been submitted
if (isset($_POST['update'])) {
    $errors = [];
    
    if (empty($_POST['id'])) {
        $errors[] = 'You forgot to select a instrument to update.';
    } else {
        $id = (int)($_POST['id'] ?? 0);
    }

    // Validate car_id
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
    
    if (empty($errors)) {
        
        // Update the car details
        $query = "UPDATE student SET full_name = ?, department_id = ?, email_address = ?, supervisor_id = ? WHERE id = ?";
        $stmt = mysqli_prepare($dbc, $query); // Run the query
        
        mysqli_stmt_bind_param($stmt,
        "sisii",
        $full_name,
        $department_id,
        $email_address,
        $supervisor_id,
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
$listQuery = "SELECT id, full_name FROM student ORDER BY full_name";
$result = @mysqli_query($dbc, $listQuery); // Run the query

// Display the form if cars exist
if ($selectedName){
?>
    <h1>Update Student Details</h1>
    <form action = "student_update.php" method="post">
        <input type="hidden" name="id" value="<?= (int)$selectedId ?>">
    <p>Full Name: <input type="text" name="full_name" size="30" maxlength="100" value="<?= htmlspecialchars($selectedName['full_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required/></p>
    <p>Email Address: <input type="email" name="email_address" size="30" maxlength="100" value="<?= htmlspecialchars($selectedName['email_address'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required/></p>
    <p>Supervisor:
        <select name="supervisor_id" required>
        <option value=""></option>
        <?php 
        while ($row = mysqli_fetch_assoc($supervisorOptions)):
        ?>
        <option value="<?= (int)$row['id'] ?>">
          <?= (int)$row['id'] === (int)$selectedName['supervisor_id'] ?>>
          <?= htmlspecialchars(trim(($row['title'] ?? '') . ' ' . ($row['Supervisor_Name'] ?? '')), ENT_QUOTES, 'UTF-8') ?>
        </option>
        <?php endwhile; ?>
        </select>
    </p>
        <p>Department:
        <select name="department_id" required>
        <option value=""></option>
        <?php 
        while ($row = mysqli_fetch_assoc($departmentOptions)):
        ?>
        <option value="<?= (int)$row['dept_id'] ?>">
        <?= (int)$row['dept_id'] === (int)$selectedName['department_id'] ?>>
        <?= htmlspecialchars($row['department'], ENT_QUOTES, 'UTF-8') ?>
        </option>
        <?php endwhile; ?>
        </select>
    </p>
    <p><input type = "submit" name="update" value="UPDATE"></p>
    </form>
<?php
} else {
    echo '<p class="error">There are currently no students to update.</p>';
}

@mysqli_close($dbc); // Close the database connection

include ('./includes/footer.html'); // Include the HTML footer.
?>