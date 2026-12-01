<?php

$username = trim($_POST["username"] ?? "");
$password = $_POST["password"] ?? "";
$message = "";
$statusCode = 200;

if ($_SERVER["REQUEST_METHOD"] !== "GET" && $_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    header("Allow: GET, POST");
    exit("Method not allowed");
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if ($username === "" || strlen($username) > 50 || strlen($password) < 5) {
        $statusCode = 400;
        $message = "Username is required (maximum 50 characters) and password must be at least 5 characters.";
    } else {
        require_once "db.php";
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        $statement = $dbc->prepare(
            "INSERT INTO users (username, password_hash) VALUES (?, ?)"
        );

        if ($statement === false) {
            $statusCode = 500;
            $message = "Unable to prepare registration.";
        } else {
            $statement->bind_param("ss", $username, $passwordHash);

            try {
                if ($statement->execute()) {
                    $statement->close();
                    $dbc->close();
                    header("Location: login.html?registered=1");
                    exit();
                }

                $statusCode = 500;
                $message = "Unable to register account.";
            } catch (mysqli_sql_exception $exception) {
                if ($exception->getCode() === 1062) {
                    $statusCode = 409;
                    $message = "Username already exists.";
                } else {
                    $statusCode = 500;
                    $message = "Unable to register account.";
                }
            }

            $statement->close();
        }

        $dbc->close();
    }
}

http_response_code($statusCode);
$safeUsername = htmlspecialchars($username, ENT_QUOTES, "UTF-8");
$safeMessage = htmlspecialchars($message, ENT_QUOTES, "UTF-8");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="includes/layout.css">
    <title>Register</title>
</head>
<body>
<main class="login-page">
    <section class="login-card">
        <h1>Register</h1>
        <?php if ($safeMessage !== ""): ?>
            <p class="error" role="alert"><?php echo $safeMessage; ?></p>
        <?php endif; ?>
        <form action="register.php" method="post">
            <label for="username">Username</label>
            <input id="username" type="text" name="username" maxlength="50" value="<?php echo $safeUsername; ?>" required>

            <label for="password">Password (at least 5 characters)</label>
            <input id="password" type="password" name="password" minlength="5" required>

            <button type="submit">Register</button>
        </form>
        <p><a href="login.html">Login here</a></p>
    </section>
</main>
</body>
</html>