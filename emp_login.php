<?php
/**
 * emp_login.php
 * Final Project
 * Purpose:
 * allows employees to log in, log out, and reset their password on first login
 * needs:
 * emp_db.php
 * emp_main.php
 * logo.png
 */
require "emp_db.php";
//start or resume a session
session_start();
$message = "";
/**
 * employee logout
 * gets rid of session info and returns employee to login page
 */
if (isset($_POST["logout"])) {
    $_SESSION = [];
    session_destroy();
    header("LOCATION:emp_login.php");
    exit;
}

/**
 * employee login
 * uses the username and password from the form to authenticate the employee
 *
 * $employee - associative array containing employee info or false
 *
 * session variables:
 * username - employee username
 * emp_id - employee id
 * role - employee or customer
 * password_reset - 1 if password needs to be reset otherwise 0
 */
if (isset($_POST["login"])) {
  //check credentials
    $employee = authenticate($_POST["username"], $_POST["password"]);

    //credntials are correct
    if ($employee !== false) {
      //make a new session id for security reasons
        session_regenerate_id(true);
        //save employee info in session
        $_SESSION["username"] = $employee["Emp_Username"];
        $_SESSION["emp_id"] = $employee["Emp_ID"];
        $_SESSION["role"] = "employee";
        $_SESSION["password_reset"] = (int)$employee["Password_Reset"];
        //reset password if needed
        if ($_SESSION["password_reset"] == 1) {
            header("LOCATION:emp_login.php");
            exit;
        }
        //go to main page
        header("LOCATION:emp_main.php");
        exit;
    } else {
        echo '<p style="color:red">Idiot. You forgot your username or password.</p>';
    }
}


/**
 * reset employee password
 * makes sure employee makes a new password before getting to other functions
 *
 * $newPassword - string at least 8 characters long
 * $confirmPassword - match new password
 */
if (isset($_POST["set_password"])){
  //ensure employee is loggged in and pasword does need reset
  if(($_SESSION["role"] ?? "") != "employee" || ($_SESSION["password_reset"] ?? 0) != 1){
    header("LOCATION:emp_login.php");
    exit;
  }
  //get the passwords from the form 
  $newPassword = $_POST["new_password"] ?? "";
  $confirmPassword = $_POST["confirm_password"] ?? "";
  //check lengths and that they match
  if (strlen($newPassword) < 8) {
    $message = "Password must be at least 8 characters";
  }
  elseif ($newPassword != $confirmPassword) {
    $message = "Really Idiot? They do not match!";
  }
  //set password and remove requirement to reset
  elseif (resetEmployeePassword($_SESSION["emp_id"], $newPassword)) {
    $_SESSION["password_reset"] = 0;
    session_regenerate_id(true);
    header("LOCATION:emp_main.php");
    exit;
  }else {
    $message = "You stupid maggot. You broke something. ";
  }
}
?>



<html>
<head>
    <title>Employee Login</title>
    <!-- formatting for the login page -->
    <style>
      /*logo in the upper left corner */
      img{
        position: absolute;
        top: 10px;
        left: 10px;
        width: 150px;
        height: auto;
      }
      /* background color font and alignment*/
      body{
        background-color: gold;
        font-family: Arial;
        text-align: center;
      }
      /* heading color and size */
      h1{
        color: black;
        font-size: 50px;
      }

      /* input spacing*/
      input{
        padding: 10px;
        margin: 5px;
      }
      /*spacing color size for buttons*/
      button{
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
<!--show reset form if needed-->
<?php if (($_SESSION["role"] ?? "") == "employee" && ($_SESSION["password_reset"] ?? 0) == 1) { ?>
  <h1>Reset Employee Password You Grub</h1>
<?php
if ($message != "") {
    echo '<p style="color:red">' . htmlspecialchars($message) . '</p>';
}
?>
  <!-- password reset form so send password to php section above -->
  <form method="post">
    New password: <input type="password" name="new_password" minlength="8" required><br>
    Confirm password: <input type="password" name="confirm_password" required><br>
    <button type="submit" name="set_password">Set Password</button>
  </form>
  <!-- allow employee to log out without resetting password -->
    <form method="post">
    <button type="submit" name="logout">Logout</button>
  </form>

  <?php } else { ?>


<!-- regular login form-->
<h1>Employee Login</h1>
<form method="post">
  username: <input type="text" name="username"><br>
  password: <input type="password" name="password"><br>
  <button type="submit" name="login">Login</button>
</form>
<?php } ?>
</body>
</html>