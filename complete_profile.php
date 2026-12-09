<?php
session_start();

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("Location: login.html");
    exit;
}

require_once __DIR__ . "/db.php";

$userId = (int)($_SESSION["id"] ?? 0);
if ($userId < 1) {
    header("Location: login.html");
    exit;
}

$accountStmt = mysqli_prepare(
    $dbc,
    "SELECT u.profile_completed, r.role_name
     FROM users u
     JOIN roles r ON r.id = u.role_id
     WHERE u.id = ? AND u.is_active = 1
     LIMIT 1"
);
if ($accountStmt === false) {
    error_log("Profile account query preparation failed: " . mysqli_error($dbc));
    http_response_code(500);
    exit("Unable to load your account.");
}

mysqli_stmt_bind_param($accountStmt, "i", $userId);
if (!mysqli_stmt_execute($accountStmt)) {
    error_log("Profile account query execution failed: " . mysqli_stmt_error($accountStmt));
    mysqli_stmt_close($accountStmt);
    http_response_code(500);
    exit("Unable to load your account.");
}

mysqli_stmt_bind_result($accountStmt, $profileCompleted, $roleName);
if (!mysqli_stmt_fetch($accountStmt)) {
    mysqli_stmt_close($accountStmt);
    session_destroy();
    header("Location: login.html");
    exit;
}
mysqli_stmt_close($accountStmt);

$profileRoles = ["student", "operator", "academic_staff"];
if (!in_array($roleName, $profileRoles, true)) {
    header("Location: main.php");
    exit;
}

if ((int)$profileCompleted === 1) {
    header("Location: main.php");
    exit;
}

$departments = [];
$departmentResult = mysqli_query(
    $dbc,
    "SELECT id, department_name FROM department ORDER BY department_name"
);
if ($departmentResult === false) {
    error_log("Profile department query failed: " . mysqli_error($dbc));
    http_response_code(500);
    exit("Unable to load profile options.");
}
while ($row = mysqli_fetch_assoc($departmentResult)) {
    $departments[(int)$row["id"]] = $row["department_name"];
}
mysqli_free_result($departmentResult);

$academicStaff = [];
$academicStaffResult = mysqli_query(
    $dbc,
    "SELECT id, full_name FROM academic_staff ORDER BY full_name"
);
if ($academicStaffResult === false) {
    error_log("Profile academic staff query failed: " . mysqli_error($dbc));
    http_response_code(500);
    exit("Unable to load profile options.");
}
while ($row = mysqli_fetch_assoc($academicStaffResult)) {
    $academicStaff[(int)$row["id"]] = $row["full_name"];
}
mysqli_free_result($academicStaffResult);

$instruments = [];
$instrumentResult = mysqli_query(
    $dbc,
    "SELECT id, acronym, instrument_name
     FROM analytical_instrument
     ORDER BY instrument_name"
);
if ($instrumentResult === false) {
    error_log("Profile instrument query failed: " . mysqli_error($dbc));
    http_response_code(500);
    exit("Unable to load profile options.");
}
while ($row = mysqli_fetch_assoc($instrumentResult)) {
    $instrumentLabel = trim(
        ($row["acronym"] ?? "") . " " . $row["instrument_name"]
    );
    $instruments[(int)$row["id"]] = $instrumentLabel;
}
mysqli_free_result($instrumentResult);

if (!isset($_SESSION["profile_csrf_token"])) {
    $_SESSION["profile_csrf_token"] = bin2hex(random_bytes(32));
}

$errors = [];
$fullName = trim($_POST["full_name"] ?? "");
$title = trim($_POST["title"] ?? "");
$emailAddress = trim($_POST["email_address"] ?? "");
$departmentId = filter_var($_POST["department_id"] ?? "", FILTER_VALIDATE_INT);
$academicStaffId = filter_var($_POST["academic_staff_id"] ?? "", FILTER_VALIDATE_INT);

$instrumentId = filter_var($_POST["instrument_id"] ?? "", FILTER_VALIDATE_INT);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!hash_equals(
        $_SESSION["profile_csrf_token"],
        (string)($_POST["csrf_token"] ?? "")
    )) {
        $errors[] = "Your session expired. Please reload the page and try again.";
    }

    if ($fullName === "" || strlen($fullName) > 100) {
        $errors[] = "Please enter your full name (up to 100 characters).";
    }

if ($roleName === "academic_staff" &&
    !in_array($title, ["Ms", "Mr", "Dr", "Prof"], true)) {
    $errors[] = "Please select a valid title.";
}

    if ($roleName === "student" || $roleName === "academic_staff") {
        if ($emailAddress === "" || strlen($emailAddress) > 255 ||
            filter_var($emailAddress, FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = "Please enter a valid email address.";
        }

        if ($departmentId === false || !isset($departments[(int)$departmentId])) {
            $errors[] = "Please select a valid department.";
        }
    }

    if ($roleName === "student" &&
        ($academicStaffId === false || !isset($academicStaff[(int)$academicStaffId]))) {
        $errors[] = "Please select a valid academic staff member.";
    }

    if ($roleName === "operator" &&
        ($instrumentId === false || !isset($instruments[(int)$instrumentId]))) {
        $errors[] = "Please select a valid analytical instrument.";
    }

    if (empty($errors)) {
        mysqli_begin_transaction($dbc);
        $saveSucceeded = false;

        if ($roleName === "student") {
            $saveStmt = mysqli_prepare(
                $dbc,
                "INSERT INTO student
                    (user_id, full_name, department_id, email_address, academic_staff_id)
                 VALUES (?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE
                    full_name = VALUES(full_name),
                    department_id = VALUES(department_id),
                    email_address = VALUES(email_address),
                    academic_staff_id = VALUES(academic_staff_id)"
            );
            if ($saveStmt !== false) {
                mysqli_stmt_bind_param(
                    $saveStmt,
                    "isisi",
                    $userId,
                    $fullName,
                    $departmentId,
                    $emailAddress,
                    $academicStaffId
                );
                $saveSucceeded = mysqli_stmt_execute($saveStmt);
                if (!$saveSucceeded) {
                    error_log("Student profile save failed: " . mysqli_stmt_error($saveStmt));
                }
                mysqli_stmt_close($saveStmt);
            } else {
                error_log("Student profile query preparation failed: " . mysqli_error($dbc));
            }
        } elseif ($roleName === "academic_staff") {
            $saveStmt = mysqli_prepare(
                $dbc,
                "INSERT INTO academic_staff (user_id, title, full_name, department_id, email_address)
                 VALUES (?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE
                    title = VALUES(title),
                    full_name = VALUES(full_name),
                    department_id = VALUES(department_id),
                    email_address = VALUES(email_address)"
            );
            if ($saveStmt !== false) {
                mysqli_stmt_bind_param(
                    $saveStmt,
                    "isiss",
                    $userId,
                    $title,
                    $fullName,
                    $departmentId,
                    $emailAddress
                );
                $saveSucceeded = mysqli_stmt_execute($saveStmt);
                if (!$saveSucceeded) {
                    error_log("Academic staff profile save failed: " . mysqli_stmt_error($saveStmt));
                }
                mysqli_stmt_close($saveStmt);
            } else {
                error_log("Academic staff profile query preparation failed: " . mysqli_error($dbc));
            }
        } else {
            $saveStmt = mysqli_prepare(
                $dbc,
                "INSERT INTO operator (user_id, full_name)
                 VALUES (?, ?)
                 ON DUPLICATE KEY UPDATE full_name = VALUES(full_name)"
            );
            if ($saveStmt !== false) {
                mysqli_stmt_bind_param($saveStmt, "is", $userId, $fullName);
                $saveSucceeded = mysqli_stmt_execute($saveStmt);
                if (!$saveSucceeded) {
                    error_log("Operator profile save failed: " . mysqli_stmt_error($saveStmt));
                }
                mysqli_stmt_close($saveStmt);
            } else {
                error_log("Operator profile query preparation failed: " . mysqli_error($dbc));
            }

            if ($saveSucceeded) {
                $operatorStmt = mysqli_prepare(
                    $dbc,
                    "SELECT id FROM operator WHERE user_id = ? LIMIT 1"
                );
                if ($operatorStmt !== false) {
                    mysqli_stmt_bind_param($operatorStmt, "i", $userId);
                    if (mysqli_stmt_execute($operatorStmt)) {
                        mysqli_stmt_bind_result($operatorStmt, $operatorId);
                        $saveSucceeded = mysqli_stmt_fetch($operatorStmt);
                    } else {
                        $saveSucceeded = false;
                        error_log("Operator lookup failed: " . mysqli_stmt_error($operatorStmt));
                    }
                    mysqli_stmt_close($operatorStmt);
                } else {
                    $saveSucceeded = false;
                    error_log("Operator lookup preparation failed: " . mysqli_error($dbc));
                }
            }

            if ($saveSucceeded) {
                $deleteStmt = mysqli_prepare(
                    $dbc,
                    "DELETE FROM operator_instrument WHERE operator_id = ?"
                );
                if ($deleteStmt !== false) {
                    mysqli_stmt_bind_param($deleteStmt, "i", $operatorId);
                    $saveSucceeded = mysqli_stmt_execute($deleteStmt);
                    if (!$saveSucceeded) {
                        error_log("Operator instrument update failed: " . mysqli_stmt_error($deleteStmt));
                    }
                    mysqli_stmt_close($deleteStmt);
                } else {
                    $saveSucceeded = false;
                    error_log("Operator instrument query preparation failed: " . mysqli_error($dbc));
                }
            }

            if ($saveSucceeded) {
                $instrumentStmt = mysqli_prepare(
                    $dbc,
                    "INSERT INTO operator_instrument (operator_id, instrument_id)
                     VALUES (?, ?)"
                );
                if ($instrumentStmt !== false) {
                    mysqli_stmt_bind_param(
                        $instrumentStmt,
                        "ii",
                        $operatorId,
                        $instrumentId
                    );
                    $saveSucceeded = mysqli_stmt_execute($instrumentStmt);
                    if (!$saveSucceeded) {
                        error_log("Operator instrument save failed: " . mysqli_stmt_error($instrumentStmt));
                    }
                    mysqli_stmt_close($instrumentStmt);
                } else {
                    $saveSucceeded = false;
                    error_log("Operator instrument query preparation failed: " . mysqli_error($dbc));
                }
            }
        }

        if ($saveSucceeded) {
            $completeStmt = mysqli_prepare(
                $dbc,
                "UPDATE users SET profile_completed = 1 WHERE id = ?"
            );
            if ($completeStmt !== false) {
                mysqli_stmt_bind_param($completeStmt, "i", $userId);
                $saveSucceeded = mysqli_stmt_execute($completeStmt);
                if (!$saveSucceeded) {
                    error_log("Profile completion update failed: " . mysqli_stmt_error($completeStmt));
                }
                mysqli_stmt_close($completeStmt);
            } else {
                $saveSucceeded = false;
                error_log("Profile completion query preparation failed: " . mysqli_error($dbc));
            }
        }

        if ($saveSucceeded) {
            mysqli_commit($dbc);
            unset($_SESSION["profile_csrf_token"]);
            header("Location: main.php");
            exit;
        }

        mysqli_rollback($dbc);
        $errors[] = "Unable to save your profile. Please try again.";
    }
}

function profileHtml($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="includes/layout.css">
    <title>Complete Profile</title>
</head>
<body>
<main class="login-page">
    <section class="login-card">
        <h1>Complete Your Profile</h1>
        <p>Please complete the required details before continuing.</p>

        <?php if (!empty($errors)): ?>
            <div class="error" role="alert">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo profileHtml($error); ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form action="complete_profile.php" method="post">
            <input type="hidden" name="csrf_token"
                   value="<?php echo profileHtml($_SESSION["profile_csrf_token"]); ?>">

            <label for="full_name">Full Name</label>
            <input id="full_name" name="full_name" type="text" maxlength="100"
                   value="<?php echo profileHtml($fullName); ?>" required>

            <?php if ($roleName === "academic_staff"): ?>
                <label for="title">Title</label>
                <select id="title" name="title" required>
                    <option value="">Select role</option>
				    <option value="Ms">Ms</option>
                    <option value="Mr">Mr</option>
				    <option value="Dr">Dr</option>
				    <option value="Prof">Prof</option>
			    </select>
            <?php endif; ?>

            <?php if ($roleName === "student" || $roleName === "academic_staff"): ?>
                <label for="department_id">Department</label>
                <select id="department_id" name="department_id" required>
                    <option value="">Select department</option>
                    <?php foreach ($departments as $id => $departmentName): ?>
                        <option value="<?php echo (int)$id; ?>"
                            <?php echo (string)$departmentId === (string)$id ? "selected" : ""; ?>>
                            <?php echo profileHtml($departmentName); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label for="email_address">Email</label>
                <input id="email_address" name="email_address" type="email" maxlength="255"
                       value="<?php echo profileHtml($emailAddress); ?>" required>
            <?php endif; ?>

            <?php if ($roleName === "student"): ?>
                <label for="academic_staff_id">Supervisor</label>
                <select id="academic_staff_id" name="academic_staff_id" required>
                    <option value="">Select supervisor</option>
                    <?php foreach ($academicStaff as $id => $academicStaffName): ?>
                        <option value="<?php echo (int)$id; ?>"
                            <?php echo (string)$academicStaffId === (string)$id ? "selected" : ""; ?>>
                            <?php echo profileHtml($academicStaffName); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>

            <?php if ($roleName === "operator"): ?>
                <label for="instrument_id">Analytical Instrument</label>
                <select id="instrument_id" name="instrument_id" required>
                    <option value="">Select instrument</option>
                    <?php foreach ($instruments as $id => $instrumentName): ?>
                        <option value="<?php echo (int)$id; ?>"
                            <?php echo (string)$instrumentId === (string)$id ? "selected" : ""; ?>>
                            <?php echo profileHtml($instrumentName); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>

            <button type="submit">Save Profile</button>
        </form>
    </section>
</main>
</body>
</html>
