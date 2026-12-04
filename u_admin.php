<?php
session_start();

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("Location: login.html");
    exit;
}

$page_title = 'Dashboard';
include ('./includes/header_user.html');
?>

<form action="a_admin.php" method="post">
	<p><h2>Online Car Rental System: </h2>
	<ol>
		<li>Develop a form for admins to add new car entries with details like name.</li>
		<li>Implement functionalities for admins to view existing cars information stored in the database.</li>
		<li>Display a list of pending car rental requests from customers and enable admins to review rentals and approve or reject requests .</li> 
	</ol></p>
	
</form>
