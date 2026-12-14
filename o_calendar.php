<?php
session_start();

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("Location: login.html");
    exit;
}

$page_title = 'ANALYTICAL INSTRUMENT USAGE'; 
require_once ('db.php'); // Connect to the db.
include "./includes/header_operator.html";
global $dbc;

$events = [];

$query = "
    SELECT
        instrument_usage.id,
        instrument_usage.usage_date,
        instrument_usage.start_time,
        instrument_usage.end_time,

        student.full_name AS student_name,

        analytical_instrument.acronym AS instrument_acronym,
        analytical_instrument.instrument_name

    FROM instrument_usage

    INNER JOIN student
        ON student.user_id = instrument_usage.user_id

    INNER JOIN analytical_instrument
        ON analytical_instrument.id = instrument_usage.instrument_id

    ORDER BY
        instrument_usage.usage_date ASC,
        instrument_usage.start_time ASC
";

$result = mysqli_query($dbc, $query);

if (!$result) {
    http_response_code(500);
    echo '<p class="error">Unable to retrieve calendar data.</p>';
    exit;
}

while ($row = mysqli_fetch_assoc($result)) {

    $events[] = [
        "id" => (int)$row["id"],

        "title" =>
            $row["instrument_acronym"] .
            " - " .
            $row["student_name"],

        "start" =>
            $row["usage_date"] .
            "T" .
            $row["start_time"],

        "end" =>
            $row["usage_date"] .
            "T" .
            $row["end_time"],

        "extendedProps" => [
            "student_name" => $row["student_name"],
            "instrument_acronym" => $row["instrument_acronym"],
            "instrument_name" => $row["instrument_name"],
            "start_time" => $row["start_time"],
            "end_time" => $row["end_time"]
        ]
    ];
}

mysqli_free_result($result);
mysqli_close($dbc);

$eventsJson = json_encode(
    $events,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
);

if ($eventsJson === false) {
    http_response_code(500);
    echo '<p class="error">Unable to prepare calendar data.</p>';
    exit;
}
?>
<main class="calendar-container">

    <h1>Instrument Usage Calendar</h1>

    <div id="calendar"></div>

</main>

<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.17/index.global.min.js"></script>

<script>
document.addEventListener("DOMContentLoaded", function () {

    const calendarElement = document.getElementById("calendar");

    const calendar = new FullCalendar.Calendar(calendarElement, {

        initialView: "dayGridMonth",

        headerToolbar: {
            left: "prev,next today",
            center: "title",
            right: "dayGridMonth,timeGridWeek,timeGridDay"
        },

        events: <?php echo $eventsJson; ?>,

        eventClick: function (info) {

            const event = info.event;
            const details = event.extendedProps;

            alert(
                "Student: " + details.student_name +
                "\nInstrument: " + details.instrument_acronym +
                " - " + details.instrument_name +
                "\nStart Time: " + details.start_time +
                "\nEnd Time: " + details.end_time
            );
        },

        eventSourceFailure: function () {
            alert("Calendar data could not be loaded.");
        }
    });

    calendar.render();

});
</script>