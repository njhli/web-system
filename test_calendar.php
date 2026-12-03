<?php
session_start();

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("Location: login.html");
    exit;
}

$page_title = 'Test Calendar'; 
require_once ('db.php'); // Connect to the db.
include "./includes/header_operator.html";
global $dbc;
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Schedule Calendar</title>
<link rel="stylesheet" href="includes/layout.css">
</head>
<body>
<main class= "calendar-container">
    <h1>Schedule Calendar</h1>
    <div id="calendar"></div>
</main>

<script>

document.addEventListener('DOMContentLoaded', function() {

    var calendarEl = document.getElementById('calendar');

    var calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth'
    });

    calendar.render();

});

</script>

</body>
</html>
