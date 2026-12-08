<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("Location: login.html");
    exit;
}

$userId = (int)($_SESSION["id"] ?? 0);
if ($userId < 1) {
    session_destroy();
    header("Location: login.html");
    exit;
}

require_once __DIR__ . "/../db.php";

$stmt = mysqli_prepare(
    $dbc,
    "SELECT u.profile_completed, r.role_name
     FROM users u
     JOIN roles r ON r.id = u.role_id
     WHERE u.id = ? AND u.is_active = 1
     LIMIT 1"
);

if ($stmt === false) {
    error_log("Profile guard query preparation failed: " . mysqli_error($dbc));
    http_response_code(500);
    exit("Unable to verify your profile.");
}

mysqli_stmt_bind_param($stmt, "i", $userId);

if (!mysqli_stmt_execute($stmt)) {
    error_log("Profile guard query failed: " . mysqli_stmt_error($stmt));
    mysqli_stmt_close($stmt);
    http_response_code(500);
    exit("Unable to verify your profile.");
}

mysqli_stmt_bind_result($stmt, $profileCompleted, $roleName);
$accountFound = mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);

if (!$accountFound) {
    session_destroy();
    header("Location: login.html");
    exit;
}

$rolesRequiringProfile = ["student", "operator", "academic_staff"];

if (
    in_array($roleName, $rolesRequiringProfile, true) &&
    (int)$profileCompleted !== 1
) {
    header("Location: complete_profile.php");
    exit;
}