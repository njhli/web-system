<?php 

$page_title = 'INSERT Instrument';
include ('./includes/header_admin.html');

// Check if the form has been submitted.
if (isset($_POST['submit'])) {

    require_once ('db.php'); // Connect to the db.
    global $dbc;

    $errors = array(); // Initialize error array.
    
    // Check for car name.
    if (empty($_POST['acronym'])) {
        $errors[] = 'You forgot to enter the acronym.';
    } else {
        $acronym = $_POST['acronym'];
    }

    if (empty($_POST['instrument_name'])) {
        $errors[] = 'You forgot to enter the instrument name.';
    } else {
        $instrument_name = $_POST['instrument_name'];
    }

   // check for car manufacturer 
   if (empty($_POST['model'])) {
            $errors[] = 'You forgot to enter the instrument model.';
        } else {
            $model = $_POST['model'];
        } 
    // Check for rental price per day.
    if (empty($_POST['manufacturer'])) {
        $errors[] = 'You forgot to enter the manufacturer.';
    } else {
        $manufacturer = $_POST['manufacturer'];
    }

    // Check for car features.
    if (empty($_POST['svc_contract'])) {
       // $errors[] = 'You forgot to enter the svc contract.';
    } else {
        $svc_contract = $_POST['svc_contract'];
    }

    // Check for availability status.
    if (empty($_POST['pm_date'])) {
      //  $errors[] = 'You forgot to select the PM date.';
    } else {
        $pm_date = $_POST['pm_date'];
    }

    if (empty($_POST['rate'])) {
        $errors[] = 'You forgot to enter instrument rate.';
    } else {
        $rate = $_POST['rate'];
    }
    
    if (empty($errors)) { // If everything's okay.

        // Check for duplicate car name.
        $query = "SELECT acronym FROM analytical_instrument WHERE acronym='$acronym'";
        $result = @mysqli_query ($dbc, $query); // Run the query.
        if (mysqli_num_rows($result) == 0) {

            // Insert the car into the database.
            $query = 
            "INSERT INTO analytical_instrument (
            acronym,
            instrument_name,
            model,
            manufacturer,
            svc_contract,
            pm_date,
            rate
        ) VALUES (?, ?, ?, ?, ?, ?, ?)";    
        $stmt = mysqli_prepare($dbc, $query);
        mysqli_stmt_bind_param($stmt,
            "ssssssd",
            $acronym,
            $instrument_name,
            $model,
            $manufacturer,
            $svc_contract,
            $pm_date,
            $rate
        ); 
            $result = @mysqli_stmt_execute($stmt); // Run the query.
            
            if (mysqli_affected_rows($dbc) > 0) { 
                // Print a success message.
                echo '<h1 id="mainhead">Thank you!</h1>
                <p>The instrument ' . $instrument_name . ' has been added successfully.</p><p><br /></p>';    
            
                // Include the footer and quit the script (to not show the form).
                include ('./includes/footer.html'); 
                exit();
            } else { // If it did not run OK.
                echo '<h1 id="mainhead">System Error</h1>
                <p class="error">The instrument could not be added due to a system error. We apologize for any inconvenience.</p>'; // Public message.
                echo '<p>' . mysqli_error($dbc)  . '<br /><br />Query: ' . $query . '</p>'; // Debugging message.
                include ('./includes/footer.html'); 
                exit();
            }
                
        } else { // Car name already exists.
            echo '<h1 id="mainhead">Error!</h1>
            <p class="error">This instrument model has already been registered.</p>';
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

<h2>INSERT NEW INSTRUMENT</h2>
<form action="instrument_insert.php" method="post">
    <p>Acronym: <input type="text" name="acronym" size="30" maxlength="30" value="<?php if (isset($_POST['acronym'])) echo $_POST['acronym']; ?>" /></p>
    <p>Instrument Name: <input type="text" name="instrument_name" size="20" maxlength="15" value="<?php if (isset($_POST['instrument_name'])) echo $_POST['instrument_name']; ?>" /></p>
    <p>Model: <input type="text" name="model" size="20" maxlength="15" value="<?php if (isset($_POST['model'])) echo $_POST['model']; ?>" /></p>
    <p>Manufacturer: <input type="text" name="manufacturer" size="20" maxlength="15" value="<?php if (isset($_POST['manufacturer'])) echo $_POST['manufacturer']; ?>" /></p>
    <p>svc contract: <input type="text" name="svc_contract" size="30" maxlength="30" value="<?php if (isset($_POST['svc_contract'])) echo $_POST['svc_contract']; ?>" /></p>
    <p>PM Date: <input type="date" name="pm_date" size="30" maxlength="30" value="<?php if (isset($_POST['pm_date'])) echo $_POST['pm_date']; ?>" /></p>
    <p>Rate: RM <input type="text" name="rate" size="10" maxlength="10" value="<?php if (isset($_POST['rate'])) echo $_POST['rate']; ?>" /></p>
    <p><input type="submit" name="submit" value="INSERT INSTRUMENT" /></p>
</form>




<?php
include ('./includes/footer.html');
?>
