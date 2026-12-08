<?php
// Initialize the session
session_start();
require_once "db.php";

// 1) Must be logged in
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

require_once __DIR__ . "/includes/profile1.php";

// 2) Redirect based on exact role strings (lowercase)
switch ($_SESSION["role"]) {
    case "admin":
        header("Location: a_admin.php");
        exit;
    case "manager":
        header("Location: m_dashboard.php");
        exit;
    case "operator":
        header("Location: o_admin.php");
        exit;
    case "student":
        header("Location: u_admin.php");
        exit;
    case "academic_staff":
        header("Location: s_admin.php");
        exit;
    default:
        // Unexpected role → logout or back to login
        session_destroy();
        header("Location: login.php");
        exit;
}
?>
