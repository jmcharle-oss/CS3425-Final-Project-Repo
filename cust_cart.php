<?php
/**
 * cust_cart.php
 * Final Project
 * Purpose:
 * veiw the cart, change quantities, delete items, and checkout
 * needs:
 * customer_db.php
 * cust_login.php
 * cust_main.php
 * Logged_In_Browse.php
 * logo.png
 */


session_start();
require "customer_db.php";
//make sure customer is logged in
if (!isset($_SESSION["cust_id"]) ||($_SESSION["role"] ?? "") != "customer") {
    header("LOCATION:cust_login.php");
    exit;
}
//get  id and any message from previous operations
$custID = $_SESSION["cust_id"];
$message = $_SESSION["cart_message"] ?? "";
//remove message so it is only shown once
unset($_SESSION["cart_message"]);

/**
 * cart security token
 * used to make sure cart changes and checkout requests contain the token generated for the customer's session
 *
 * random_bytes makes 32 random bytes
 * bin2hex makes them into a 64 character hexadecimal string
 */
if (!isset($_SESSION["cart_token"])) {
    $_SESSION["cart_token"] = bin2hex(random_bytes(32));
}

/**
 * checkout cart
 * verifies security token before calling checkoutCart
 *
 * $token - string from hidden input in checkout form
 * saves checkout result in the session and reloads the page
 */
if (isset($_POST["checkout"])) {
    $token = $_POST["token"] ?? "";

    //make sure token is a string and matches session token
    if (!is_string($token) || !hash_equals($_SESSION["cart_token"], $token)) {
        $_SESSION["cart_message"] = "Loser.";
    } else {
        $_SESSION["cart_message"] = checkoutCart($custID);
    }
     //redirect after checkout so refreshing does not submit checkout again, although that would make more money
    header("LOCATION:cust_cart.php");
    exit;
}

/**
 * change items in cart
 * gets requested cart action and calls changeCartQuantity
 *
 * $prodID
 * $quantity - quantity to add or subtract
 * $action - add, subtract, or delete
 * $token - security token from form
 *
 * saves operation message in session and reloads updated cart
 */
if (isset($_POST["cart_action"])) {

//get product id and other info from the submitted cart form
    $prodID = filter_var($_POST["prod_id"] ?? "", FILTER_VALIDATE_INT);
    $quantity = $_POST["quantity"] ?? "";
    $action = $_POST["cart_action"];
    $token = $_POST["token"] ?? "";

    //check security token
    if (!is_string($token) || !hash_equals($_SESSION["cart_token"], $token)) {
        $_SESSION["cart_message"] = "Invalid request.";
    }else {
        //make change to cart
        $_SESSION["cart_message"] = changeCartQuantity($custID, $prodID, $quantity, $action);
    }
    header("LOCATION:cust_cart.php");
    exit;
}

//get current cart items
$cartItems = getCartItems($custID);
$totalPrice = 0;
?>
<html>
<head>
    <title>Cart</title>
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
        /* table borders, alignment, and spacing */
        table, th, td {
            border: 1px solid black;
            border-collapse: collapse;
        }
        table {
            margin: auto;
        }
        th, td {
            padding: 10px;
        }
        /* formatting for buttons and quantity inputs */
        button {
            background-color: black;
            color: gold;
            padding: 10px 15px;
            font-size: 15px;
        }
        input[name="quantity"] {
            width: 60px;
            padding: 8px;
        }
        td form {
            margin: 0;
        }
    </style>
</head>
<body>
<img src="logo.png">
<h1>Cart</h1>
<?php
//display message from checkout or cart changes
if ($message != "") {
    echo "<p><b>" . htmlspecialchars($message) . "</b></p>";
}
?>
<?php

/**
 * display cart
 * if cart is empty display a message otherwise make a table of cart items
 *
 * displays current prices, quantity in cart, available stock, and subtotal
 */
if (empty($cartItems)) {
    echo "<h2>Your cart is empty!</h2>";
} else {
?>
<!--collumn names-->
<table>
    <tr>
        <th>Product Name</th>
        <th>Price Per Item</th>
        <th>Quantity in Cart</th>
        <th>Available Stock</th>
        <th>Subtotal</th>
        <th>Change Quantity</th>
        <th>Delete</th>
    </tr>

    <?php
    /**
    * cart item rows
    *
    * $row - current item in cart
    * $subtotal - product price multiplied by cart quantity
    * $totalPrice
    *
    * prices are displayed with 2 decimal places
    */

    //make a row for each item
    foreach ($cartItems as $row) {

    //calculate product subtotal and add it to total
        $subtotal = $row["Price"] * $row["Temp_Quantity"];
        $totalPrice += $subtotal;
//display item info
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row["Name"]) . "</td>";
        echo "<td>$" . number_format($row["Price"], 2) . "</td>";
        echo "<td>" . (int)$row["Temp_Quantity"] . "</td>";
        echo "<td>" . (int)$row["Real_Quant"] . "</td>";
        echo "<td>$" . number_format($subtotal, 2) . "</td>";
        /**
        * change quantity form
        * hidden inputs contain the security token and id of selected product
        * quantity is entered as a positive whole number and defaults to 1
        * + adds quantity to cart and - subtracts quantity from cart
        */

        echo "<td>";
        echo '<form method="post" action="cust_cart.php">';
        //hidden inputs needed to identify item and verify request
        echo '<input type="hidden" name="token" value="' . htmlspecialchars($_SESSION["cart_token"]) . '">';
        echo '<input type="hidden" name="prod_id" value="' . (int)$row["Prod_ID"] . '">';
        echo '<input type="number" name="quantity" min="1" value="1" step="1" required>';
        echo '<button type="submit" name="cart_action" value="add">+</button>';
        echo '<button type="submit" name="cart_action" value="subtract">-</button>';
        echo '</form>';
        echo "</td>";
        echo "<td>";
        //remove the an item
        echo '<form method="post" action="cust_cart.php">';
        echo '<input type="hidden" name="token" value="' . htmlspecialchars($_SESSION["cart_token"]) . '">';
        echo '<input type="hidden" name="prod_id" value="' . (int)$row["Prod_ID"] . '">';
        echo '<button type="submit" name="cart_action" value="delete">Delete</button>';
        echo '</form>';
        echo "</td>";
        echo "</tr>";
    }
    ?>
</table>
<!-- display total cost-->
<h2>Total Price: $<?php echo number_format($totalPrice, 2); ?></h2>
<!-- check security token-->
<form method="post" action="cust_cart.php">
    <input type="hidden" name="token" value="<?php echo htmlspecialchars($_SESSION["cart_token"]); ?>">
    <button type="submit" name="checkout">Check Out</button>
</form>

<?php
}
?>

<!-- return to browsing or main page -->
<br><br>
<a href="Logged_In_Browse.php">Continue Shopping</a>
<br><br>
<a href="cust_main.php">Main Page</a>

</body>
</html>