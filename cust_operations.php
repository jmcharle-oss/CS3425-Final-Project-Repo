<?php
/**
 * cust_operations.php
 * Final Project
 * Purpose:
 * allows customers to see all of their previous orders
 * needs:
 * customer_db.php
 * cust_login.php
 * cust_main.php
 * logo.png
 * 
 */
session_start();
require "customer_db.php";
//make sure customer is logged in and has correct role
if (!isset($_SESSION["username"]) ||!isset($_SESSION["cust_id"]) || ($_SESSION["role"] ?? "") != "customer") {
    header("LOCATION:cust_login.php");
    exit;
}
//get id and all their orders
$custID = $_SESSION["cust_id"];
$orders = getCustomerOrders($custID);
?>




<html>
<head>
    <title>Order History</title>
     <!-- formatting-->
    <style>
        body {
            background-color: gold;
            font-family: Arial;
            text-align: center;
        }
        img {
            position: absolute;
            top: 10px;
            left: 10px;
            width: 150px;
            height: auto;
        }
        h1 {
            font-size: 50px;
            color: black;
        }
        /* formatting for order item tables */
        table, th, td {
            border: 1px solid black;
            border-collapse: collapse;
        }
        table {
            margin: auto;
            width: 80%;
        }
        th, td {
            padding: 10px;
        }
        button {
            background-color: black;
            color: gold;
            padding: 10px 15px;
            font-size: 15px;
        }
        /* pive each order  its own box */
        .order {
            border: 2px solid black;
            padding: 20px;
            margin: 30px auto;
            width: 85%;
        }
        /* formatting for expandable details */
        summary {
            cursor: pointer;
            font-weight: bold;
            padding: 10px;
        }
    </style>
</head>
<body>
<img src="logo.png">
<h1>Orders</h1>
<?php

/**
 * display customer orders
 * checks if the customer has any orders and them
 *
 * $orders - false if query failed
 * $order - current order record
 * $orderID
 * $orderItems
 *
 * displays order id, date, status, and total for each order
 */

//check if order query failed or customer has no orders
if ($orders === false) {
    echo "<h2>Unable to retrieve your orders.</h2>";
} elseif (empty($orders)) {
    echo "<h2>You haven't bought anything yet!</h2>";
} else {
    //go through each order
    foreach ($orders as $order) {
        //get order id and all items in it
        $orderID = $order["Order_ID"];
        $orderItems = getOrderItems($custID, $orderID);
        //make a separate box with the general info
        echo '<div class="order">';
        echo "<h2>Order #" . (int)$orderID . "</h2>";
        echo "<p>Order Date: " . htmlspecialchars($order["Order_date"]) . "</p>";
        echo "<p>Status: " . htmlspecialchars(ucfirst($order["Status"])) . "</p>";
        echo "<p><b>Total: $" . number_format($order["Total"], 2) . "</b></p>";
        //expand for items in orfer
        echo "<details>";
        echo "<summary>View Order Items</summary>";

        //check if getting items failed
        if ($orderItems === false) {
            echo "<p>Unable to retrieve order items.</p>";
        } else {
            /**
            * display order items
            * makes a table of all items an order
            *
            * columns:
            * product id, product name, price at time of purchase,purchased quantity, and subtotal
            *
            * $subtotal = Price*Quantity
            */

            //make the table and column names
            echo "<table>";
            echo "<tr>";
            echo "<th>Product ID</th>";
            echo "<th>Product Name</th>";
            echo "<th>Price Per Item</th>";
            echo "<th>Quantity</th>";
            echo "<th>Subtotal</th>";
            echo "</tr>";
            //make a row for each item
            foreach ($orderItems as $row) {
                $subtotal = $row["Price"] * $row["Quantity"];
                //display product info with prices with 2 decimal places
                echo "<tr>";
                echo "<td>" . (int)$row["Prod_ID"] . "</td>";
                echo "<td>" . htmlspecialchars($row["Name"]) . "</td>";
                echo "<td>$" . number_format($row["Price"], 2) . "</td>";
                echo "<td>" . (int)$row["Quantity"] . "</td>";
                echo "<td>$" . number_format($subtotal, 2) . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
        //close expandable details
        echo "</details>";
        echo "</div>";
    }
}
?><!--return to main-->
<br><br>
<a href="cust_main.php">Return to Main Page</a>
</body>
</html>