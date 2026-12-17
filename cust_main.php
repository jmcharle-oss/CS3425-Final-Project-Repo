<?php


/**
 * cust_main.php
 * Final Project
 * Purpose:
 * main page for customers to access shopping, cart, order history, password reset,  logout functions
 * needs:
 * cust_login.php
 * cust_newPass.php
 * Logged_In_Browse.php
 * cust_cart.php
 * cust_operations.php
 * logo.png
 */


session_start();

//make sure customer is logged in and is customer and not employee
if (!isset($_SESSION["username"]) ||
    !isset($_SESSION["cust_id"]) ||
    ($_SESSION["role"] ?? "") != "customer") {
    header("LOCATION:cust_login.php");
    exit();
} else {
?>


<html>
  <head>
    <title>Customer Main Page</title>

    <!-- formatting -->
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

      /* put account info and buttons in upper right */
      .logout{
        position: absolute;
        top: 10px;
        right: 10px;
        text-align: right;
      }
      .logout p{
        margin: 5px;
      }

      /* make buttons appear next to each other */
      .operations form {
        display: inline-block;
        margin: 10px;
      }
    </style>
</head>
<h1>Customer Main Page</h1>

<!-- customer account info, logout, and password reset -->
<div class="logout">
    <?php
    //display username
        echo '<p>You Suck! ' . htmlspecialchars($_SESSION["username"]) . '</p>';
    ?>

    <!--logout-->
    <form method="post" action="cust_login.php">
        <input type="submit" value="Logout" name="logout">
    </form>
    <!-- go to password reset page -->
    <form method="get" action="cust_newPass.php">
        <input type="submit" value="Reset Password">
    </form>
</div>

<body style="background-color: gold;">
  <img src="logo.png">
<!-- customer welcome message -->
<p>Welcome you Mindless Consumer!</p>
<p>This is where you give us money for useless overpriced garbage.</p>
<p>Click one of the buttons. If you can't figure out which one, then you are too stupid to buy our stuff, and that is saying something.</p>

<!--operation buttons-->
<div class="operations">
    <form method="post" action="Logged_In_Browse.php">
        <button type="submit" name="browse">Shop</button>
    </form>

    <form method="post" action="cust_cart.php">
        <button type="submit" name="cart">Cart</button>
    </form>

    <form method="post" action="cust_operations.php">
        <button type="submit" name="orders">Orders</button>
    </form>
</div>
</body>
</html>
<?php
}
?>