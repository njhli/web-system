<?php
session_start();
require_once ('db.php'); // Connect to the db.
global $dbc;

//define
$username = $password = $selected_role = "";
$username_err = $password_err = $selected_role_err = $login_err = "";
$roleOptions = mysqli_query(
    $dbc,
    "SELECT id, role_name FROM roles ORDER by role_name"
);

// When form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST["username"]);
    $password = trim($_POST["password"]);
    $selected_role = (int)($_POST["role"]);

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
        $sql = "SELECT u.id, u.username, u.password_hash, r.id AS role_id, r.role_name AS role, u.profile_completed
                FROM users u
                JOIN roles r ON u.role_id = r.id
                WHERE u.username = ? AND u.is_active = 1
                LIMIT 1";
        if ($stmt = mysqli_prepare($dbc, $sql)) {
            mysqli_stmt_bind_param($stmt, "s", $username);
            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_store_result($stmt);

                if (mysqli_stmt_num_rows($stmt) == 1) {
                    mysqli_stmt_bind_result($stmt, $id, $username, $password_hash, $role_id, $role_name, $profile_completed);
                    if (mysqli_stmt_fetch($stmt)) {
                        if (is_string($password_hash) && password_verify($password, $password_hash))  {
                            if ($selected_role == $role_id) {
                                $_SESSION["loggedin"] = true;
                                $_SESSION["username"] = $username;
                                $_SESSION["role"] = $role_name;
                                $_SESSION["role_id"] = $role_id;
								$_SESSION["id"] = $id;
                                $needsProfile = in_array($role_name, ['student', 'operator','academic_staff'], true);
                                if ($needsProfile && (int)$profile_completed === 0){
                                    header("location: complete_profile.php");
                                    exit;
                                }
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