<?php
session_start();
require_once ('db.php'); // Connect to the db.
global $dbc;

$username = trim($_POST["username"] ?? "");
$password = $_POST["password"] ?? "";

if ($username === "" || $password === "") {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Username and password are required"]);
    exit();
}

$statement = $dbc->prepare(
    "SELECT id, username, password_hash FROM users WHERE username = ? AND is_active = 1 LIMIT 1"
);

if ($statement === false) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Unable to process login"]);
    exit();
}

$statement->bind_param("s", $username);
$statement->execute();
$result = $statement->get_result();
$user = $result->fetch_assoc();

if ($user && password_verify($password, $user["password_hash"])) {
    session_regenerate_id(true);
    $_SESSION['admin_id'] = (int)$user['id'];
    header('Location: admin.php');
    exit;
} else {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Invalid username or password"]);
}

$statement->close();
$dbc->close();