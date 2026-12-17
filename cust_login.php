<?php


/**
 * cust_login.php
 * Final Project
 * Purpose:
 * allows customers to log in, log out, browse products without logging inand access customer registration
 * needs:
 * customer_db.php
 * cust_main.php
 * cust_registration.php
 * Logged_Out_Browse.php
 * logo.png
 */


session_start();
require "customer_db.php";
$message = "";

//check if customer just made a new account and display confirmation
if (isset($_SESSION["customer_registered"])) {
    $message = "Yeah. Now buy stuff!";
    //remove the flag so message isn't repeated
    unset($_SESSION["customer_registered"]);
}

//remove customer session info and return to login
if (isset($_POST["logout"])) {
    if (($_SESSION["role"] ?? "") == "customer") {
        $_SESSION = [];
        session_destroy();
    }
    header("LOCATION:cust_main.php");
    exit;
}

/**
 * customer login
 * verifies customer credentials and saves customer info in the session
 *
 * inputs: username and password from form
 *
 * session variables:
 * username
 * cust_id
 * first_name
 * role - is set to customer
 *
 * goes to customer main page
 */
if (isset($_POST["login"])) {
    //check customer credentials using the customer authenticate
    $customer = authenticate(
        $_POST["username"] ?? "",
        $_POST["password"] ?? "");

    //if there is a matching customer
    if ($customer) {

    //clear old session info and make a new session
        $_SESSION = [];
        session_regenerate_id(true);
        //save customer info for session
        $_SESSION["username"] = $customer["Cust_Username"];
        $_SESSION["cust_id"] = $customer["Cust_ID"];
        $_SESSION["first_name"] = $customer["First_Name"];
        $_SESSION["role"] = "customer";
        header("LOCATION:cust_main.php");
        exit;
    } else {
        $message = "Hey! Moron! Wrong!";
    }
}
?>

<html>
<head>
    <title>Customer Login</title>
    <!-- format the buttons-->
    <style>
        
      button{
        background-color: black;
        color: gold;
        padding: 10px 25px;
        font-size: 25px;
        margin-top: 25px;
      }
    </style>
</head>
<!-- format page and logo-->
<body style="background-color: gold; font-family: Arial; text-align: center; padding-top: 150px;">
<img src="logo.png" style="position: absolute; top: 10px; left: 10px; width: 150px;">
<h1 style="font-size: 50px;">Customer Login</h1>
<?php
//display registration or error message
if ($message != "") {
    echo "<p>" . htmlspecialchars($message) . "</p>";
}
?>

<!--login form -->
<!-- hide characters while typing -->
<form method="post" action="cust_login.php">
    Sucker's Username:
    <input type="text" name="username" required><br><br>
    Sucker's Password:
    <input type="password" name="password" required><br><br>
    <button type="submit" name="login"
        style="background-color: black; color: gold; padding: 10px 25px;">
        Login
    </button>
</form>

<!--logged out browsing-->
<form method="get" action="Logged_Out_Browse.php">
    <button type="submit">Browse</button>
</form>

<!--go to registration-->
<form method="get" action="cust_registration.php">
    <button type="submit"
        style="background-color: black; color: gold; padding: 10px 25px;">
        Make New Account You Mindless Consumer
    </button>
</form>
</body>
</html>
