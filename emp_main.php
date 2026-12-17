<?php

/**
 * emp_main.php
 * Purpose:
 * main page for employees to access all employee functions
 * makes sure employees are logged in and have reset their password
 * needs:
 * emp_login.php
 * emp_operations.php
 * logo.png
 * ============================================================
 */
session_start();
//check employee session and makes sure the employee is allowed to access the main page
//check for username, employee id, and correct role
if (!isset($_SESSION["username"]) ||!isset($_SESSION["emp_id"]) || ($_SESSION["role"] ?? "") != "employee") {
  header("LOCATION:emp_login.php");
  exit();
//check if password reset is still needed
} elseif (($_SESSION["password_reset"] ?? 1) != 0) {

  header("LOCATION:emp_login.php");
  exit();
} else {
?>


<html>
  <head>
    <title>Employee Main Page</title>
    <!-- format the main page -->
    <style>
      img{
        position: absolute;
        top: 10px;
        left: 10px;
        width: 150px;
        height: auto;
      }
      body{
        background-color: gold;
        font-family: Arial;
        text-align: center;
      }
      h1{
        color: black;
        font-size: 50px;
      }
      input{
        padding: 10px;
        margin: 5px;
      }
      button{
        background-color: black;
        color: gold;
        padding: 10px 25px;
        font-size: 25px;
        margin-top: 25px;
      }
      /* put username logout button in upper right corner */
      .logout{
        position: absolute;
        top: 10px;
        right: 10px;
        text-align: right;
      }
      .logout p{
        margin: 5px;
      }
    </style>
</head>
<h1>Employee Main Page</h1>
<!-- username and logout section -->
<div class="logout">
    <?php
        echo '<p>You Suck! ' . htmlspecialchars($_SESSION["username"]) . '</p>';
        //display the username and escape any html characters in it
    ?>
    <!-- send logout to emp_login.php -->
    <form method="post" action="emp_login.php">
        <input type="submit" value="Logout" name="logout">
    </form>
</div>
<body style="background-color: gold;">
  <img src="logo.png">
<!-- welcome message -->
<p>Welcome you dirty little grub</p>
<p>This is where you do your job that we are forced UNWILLINGLY by law to pay you for.</p>
<p>Click one of the buttons. If you can't figure out which one, then you are stupid.</p>
<!--employee operations each button sends a different post variable to emp_operations.php the button name determines which operation is displayed -->
<form method="post" action="emp_operations.php">
  <button type="submit" name="restock">Restock</button>
  <button type="submit" name="price_change">Price Change</button>
  <button type="submit" name="stock_history">Stock History</button>
  <button type="submit" name="price_history"> Price History</button>
  <button type="submit" name="new_product">New Product</button>
  <button type="submit" name="view_products">View Products</button>
</form>
</body>
</html>
<?php
}
?>