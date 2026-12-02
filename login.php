<?php
session_start();
require_once ('db.php'); // Connect to the db.
global $dbc;

//define
$username = $password = $selected_role = "";
$username_err = $password_err = $selected_role_err = $login_err = "";

// When form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST["username"]);
    $password = trim($_POST["password"]);
    $selected_role = trim($_POST["role"]);

    // Email validation
    if (empty($username)) {
        $username_err = "Please enter your username.";
    }

    // Password validation
    if (empty($password)) {
        $password_err = "Please enter your password.";
    }

    // Role validation
    if (empty($selected_role)) {
        $selected_role_err = "Please select a role.";
    }

    // If no errors, proceed
    if (empty($username_err) && empty($password_err) && empty($selected_role_err)) {
        $sql = "SELECT id, username, password_hash, role FROM users WHERE username = ? AND is_active = 1 LIMIT 1";
        if ($stmt = mysqli_prepare($dbc, $sql)) {
            mysqli_stmt_bind_param($stmt, "s", $username);
            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_store_result($stmt);

                if (mysqli_stmt_num_rows($stmt) == 1) {
                    mysqli_stmt_bind_result($stmt, $id, $username, $password_hash, $role);
                    if (mysqli_stmt_fetch($stmt)) {
                        if (is_string($password_hash) && password_verify($password, $password_hash))  {
                            if (strcasecmp($selected_role, $role) == 0) {
                                $_SESSION["loggedin"] = true;
                                $_SESSION["username"] = $username;
                                $_SESSION["role"] = $role;
								$_SESSION["id"] = $id;
                                header("location: main.php");
                                exit;
                            } else {
                                $login_err = "Selected role does not match your account.";
                            }
                        } else {
                            $login_err = "Invalid username or password.";
                        }
                    }
                } else {
                    $login_err = "No account found with that username.";
                }
            } else {
                echo "Something went wrong. Please try again later.";
            }
            mysqli_stmt_close($stmt);
        }
        mysqli_close($dbc);
    }
}

$message = $login_err ?: ($username_err ?: ($password_err ?: $selected_role_err));

if ($message !== "") {
    echo '<p>' . htmlspecialchars($message, ENT_QUOTES, "UTF-8") . '</p>';
    echo '<p><a href="login.html">Try again</a></p>';
}
?>