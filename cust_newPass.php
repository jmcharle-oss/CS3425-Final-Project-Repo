<?php
/**
 * cust_newPass.php
 * Final Project
 * Purpose:
 * allows customers to change their password
 * needs:
 * customer_db.php
 * cust_login.php
 * cust_main.php
 * logo.png
 */
session_start();
require "customer_db.php";
//make sure customer is logged in
if (!isset($_SESSION["cust_id"]) || ($_SESSION["role"] ?? "") != "customer") {
    header("LOCATION:cust_login.php");
    exit;
}

$message = "";
$success = false;
/**
 * reset customer password
 * gets the current and new passwords and passes them to newPassword
 *
 * $custID
 * $passwd - current password
 * $newPassword - new password at least 8 characters from form
 * $confirmPassword -  that must match new password
 * $result - true if password was changed or an error message
 * $success - determine message color
 */
if (isset($_POST["reset_password"])) {
    //get customer id from session and passwords from form
    $custID = $_SESSION["cust_id"];
    $passwd = $_POST["current_password"] ?? "";
    $newPassword = $_POST["new_password"] ?? "";
    $confirmPassword = $_POST["confirm_password"] ?? "";
//verify current password and try to update it
    $result = newPassword($custID, $passwd, $newPassword, $confirmPassword);
//set success or failure message
    if ($result === true) {
        $message = "Password successfully changed.";
        $success = true;
        session_regenerate_id(true);
    } else {
        $message = $result;
    }
}
?>

<html>
<head>
    <title>Reset Password</title>
    <!-- formatting for page -->
    <style>
        body {
            background-color: gold;
            font-family: Arial;
            text-align: center;
            padding-top: 150px;
        }
        img {
            position: absolute;
            top: 10px;
            left: 10px;
            width: 150px;
        }
        h1 {
            font-size: 50px;
        }
        input {
            padding: 10px;
            margin: 5px;
        }
        button {
            background-color: black;
            color: gold;
            padding: 10px 25px;
            font-size: 25px;
            margin-top: 25px;
        }
    </style>
</head>
<body>
<img src="logo.png">
<h1>Reset Password</h1>
<?php
//display success message in green or failure message in red. hey. christmas
if ($message != "") {
    if ($success) {
        echo '<p style="color:green; font-weight:bold;">' . htmlspecialchars($message) . '</p>';
    } else {
        echo '<p style="color:red; font-weight:bold;">' . htmlspecialchars($message) . '</p>';
    }
}
?>

<!-- form with all requirements mandated-->
<form method="post" action="cust_newPass.php">
    Current Useless Password:
    <input type="password" name="current_password" required><br><br>
    New  Useless Password:
    <input type="password" name="new_password" minlength="8" required><br><br>
    Confirm New Braindead Password:
    <input type="password" name="confirm_password" minlength="8" required><br><br>
    <button type="submit" name="reset_password">Change Password</button>
</form>
<!--return to main page-->
<br><br>
<a href="cust_main.php">Return to Main Page</a>
</body>
</html>