<?php


/**
 * cust_registration.php
 * Final Project
 * allows new customers to make an account and adds info to the database
 * needs:
 * customer_db.php
 * cust_login.php
 * logo.png
 */



session_start();
require "customer_db.php";
$message = "";

/**
 * register new customer
 * gets the customer's info from the form
 *
 * inputs:
 * username - max 50 characters
 * password -  at least 8 characters
 * confirmPassword - must match password
 * firstName - max 50 characters
 * lastName - max 50 characters
 * email - max 100 characters
 * address - max 255 characters
 *
 * $result - true if customer was registered or a error message
 */
if (isset($_POST["register"])) {

//get the  info from the form
    $username = $_POST["username"] ?? "";
    $password = $_POST["password"] ?? "";
    $confirmPassword = $_POST["confirm_password"] ?? "";
    $firstName = $_POST["first_name"] ?? "";
    $lastName = $_POST["last_name"] ?? "";
    $email = $_POST["email"] ?? "";
    $address = $_POST["address"] ?? "";

//pass info to registerCustomer to make a new account
    $result = registerCustomer($username, $password, $confirmPassword, $firstName, $lastName, $email, $address);
    //go to login on success
    if ($result === true) {
        //show success message
        $_SESSION["customer_registered"] = true;
        header("LOCATION:cust_login.php");
        exit;
    } else {
        $message = $result;
    }
}
?>

<html>
<head>
    <title>Create New Account You Free Money Pinata</title>
</head>

<!-- formatting for page, logo, and heading -->
<body style="background-color: gold; font-family: Arial; text-align: center; padding-top: 150px;">
<img src="logo.png" style="position: absolute; top: 10px; left: 10px; width: 150px;">
<h1 style="font-size: 50px;">Create New Account. Do It!</h1>

<?php
//display error message
if ($message != "") {
    echo '<p style="color:red; font-weight:bold;">' . htmlspecialchars($message) . '</p>';
}
?>

<!-- registration form with set requirements needed for each feild-->
<form method="post">
    Idiotic Username:
    <input type="text" name="username" maxlength="50" required><br><br>
    Useless Password:
    <input type="password" name="password" minlength="8" required><br><br>
    Confirm Password:
    <input type="password" name="confirm_password" required><br><br>
    First Name of the Idiot Consumer:
    <input type="text" name="first_name" maxlength="50" required><br><br>
    Last Name of the Moron Consumer:
    <input type="text" name="last_name" maxlength="50" required><br><br>

    Email So We Can Sell It:
    <input type="email" name="email" maxlength="100" required><br><br>
    Address. It's Very Valuable:
    <input type="text" name="address" maxlength="255" required><br><br>
    
    <!--submit info-->
    <button type="submit" name="register"
        style="background-color: black; color: gold; padding: 10px 25px;">
        Create Account So You Can Give Us Money For Garbage
    </button>
</form>

<!-- cancel and go to login page -->
<form method="get" action="cust_login.php">
    <button type="submit"
        style="background-color: black; color: gold; padding: 10px 25px;">
        You Can Legally Cancel, But We Will Hunt You Down If You Do
    </button>
</form>
</body>
</html>