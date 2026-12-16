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

$query = 
"SELECT
    iu.id,
    iu.usage_date,
    iu.start_time,
    iu.end_time,

    CASE
        WHEN booking_staff.user_id IS NOT NULL
            THEN CONCAT_WS(' ', NULLIF(booking_staff.title, ''), booking_staff.full_name)
        ELSE s.full_name
    END AS person_name,

    supervisor.title AS supervisor_title,
    supervisor.full_name AS supervisor_name,

    ai.acronym AS instrument_acronym,
    ai.instrument_name

FROM instrument_usage AS iu

LEFT JOIN student AS s
    ON s.user_id = iu.user_id

LEFT JOIN academic_staff AS booking_staff
    ON booking_staff.user_id = iu.user_id

LEFT JOIN academic_staff AS supervisor
    ON supervisor.id = COALESCE(iu.academic_staff_id, s.academic_staff_id)

INNER JOIN analytical_instrument AS ai
    ON ai.id = iu.instrument_id

WHERE iu.status = 'processing'

ORDER BY iu.usage_date ASC, iu.start_time ASC";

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
            $row["person_name"] .
            ($row["supervisor_title"] ? " (" . $row["supervisor_title"] . " " . $row["supervisor_name"] . ")" : ""),

        "start" =>
            $row["usage_date"] .
            "T" .
            $row["start_time"],

        "end" =>
            $row["usage_date"] .
            "T" .
            $row["end_time"],

        "extendedProps" => [
            "person_name" => $row["person_name"].
            ($row["supervisor_title"] ? " (" . $row["supervisor_title"] . " " . $row["supervisor_name"] . ")" : ""),
            "supervisor_title" => $row["supervisor_title"],
            "supervisor_name" => $row["supervisor_name"],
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
                "User: " + details.person_name +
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