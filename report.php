<?php
$page_title = 'Report';
include ('./includes/header_admin.html');

?>
<!DOCTYPE html>
<html>
    <head>
        <h4>REPORT GENERATE</h4>
    </head>
    <body>
        <form id="reportForm" method="get" action="generate_sv_report.php">
            Month: <input type="number" name="month" min="1" max="12" required><br><br>
            Year: <input type="number" name="year" min="2000" required><br>

        <label for="reportType">Type:</label>
        <select id="reportType" required onchange="document.getElementById('reportForm').action = this.value">
            <option value="">Select report type</option>
            <option value="generate_sv_report.php">Supervisor</option>
            <option value="generate_student_report.php">Student</option>
            <option value="generate_department_report.php">Department</option>
            <option value="generate_instrument_report.php">Instrument</option>
        </select>
        <button type="submit">Generate</button>
    </form><br>
    </body>
</html>