<?php

require_once ('db.php'); // Connect to the db.
global $dbc;
$username = trim($_POST["username"] ?? "");
$password = $_POST["password"] ?? "";

if ($username === "" || strlen($username) > 50 || strlen($password) < 5) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Username is required (maximum 50 characters) and password must be at least 5 characters"
    ]);
    $dbc->close();
    exit();
}

$passwordHash = password_hash($password, PASSWORD_DEFAULT);

$sql = "INSERT INTO users (username, password_hash) VALUES (?, ?)";
$statement = $dbc->prepare($sql);

if ($statement === false) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Unable to prepare registration"
    ]);
    $dbc->close();
    exit();
}

$statement->bind_param("ss", $username, $passwordHash);

if ($statement->execute()) {
    http_response_code(201);
    echo json_encode([
        "success" => true,
        "message" => "Account registered successfully"
    ]);
} elseif ($statement->errno === 1062) {
    http_response_code(409);
    echo json_encode([
        "success" => false,
        "message" => "Username already exists"
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Unable to register account"
    ]);
}

$statement->close();
$dbc->close();