<?php
/**
 * emp_operations.php
 * Final Project
 * Purpose:
 * allows employees to restock products, change prices, view stock
 * and price history, make new products, and view all products
 *
 * uses post variables from emp_main.php to determine which operation to show
 * needs:
 * emp_db.php
 * emp_main.php
 * emp_login.php
 * logo.png
 */
session_start();
//make sure employee is logged in with the correct role
if (!isset($_SESSION["username"]) || !isset($_SESSION["emp_id"]) || ($_SESSION["role"] ?? "") != "employee") {
    header("LOCATION:emp_login.php");
    exit;
}
//check if password reset is still needed
if (($_SESSION["password_reset"] ?? 1) != 0) {
    header("LOCATION:emp_login.php");
    exit;
}

//return to main page if no operation selected
if (!isset($_POST["view_products"]) && !isset($_POST["new_product"]) && !isset($_POST["confirm_new_product"]) && !isset($_POST["price_history"]) && !isset($_POST["view_price_history"]) && !isset($_POST["restock"]) && !isset($_POST["confirm_restock"]) && !isset($_POST["price_change"]) && !isset($_POST["confirm_price_change"]) && !isset($_POST["stock_history"]) && !isset($_POST["view_stock_history"])) {
    header("LOCATION:emp_main.php");
    exit;
}
//new employee db functions
require "emp_db.php"; 

?> 
<html>
<head>
    <title>Employee Operations</title>
    <!--formatting-->
    <style>
    .logo{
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

    /* give the tables black borders and combine adjacent borders */
    table, th, td {
        border: 1px solid black;
        border-collapse: collapse;
    }
    </style>
</head>

<body>
<img src="logo.png" class="logo">


<?php
/**
 * restock products
 * displays a dropdown of products and stock
 * allows employee to enter the new quantity
 *
 * 
 * inputs:
 * prod_id
 * new_stock - nonnegative whole number for the new stock total
 */


//check if restock was selected on the main page
if (isset($_POST["restock"])) {
    $products = getProducts();
?>
    <h1>Restock Products</h1>
    <!-- form to select product and new stock -->
    <form method="post" action="emp_operations.php">
        Product:
        <select name="prod_id" required>
            <option value="">Select a product Idiot</option>
            <?php
            //fill the dropdown
            foreach ($products as $row) {
                //use product id as the option value
                echo '<option value="' . (int)$row["Prod_ID"] . '">';

                echo htmlspecialchars($row["Name"]);


                //mark discontinued products
                echo " (Current stock: " . (int)$row["Real_Quant"] . ")";
                if ($row["Discontinued"] == 1) {
                    echo " - Discontinued";
                }
                echo "</option>";
            }
            ?>
        </select><br><br>

        <!-- input for new total quantity -->
        Stock Change Quantity:
        <input type="number" name="new_stock" min="0" step="1" required>
        <button type="submit" name="confirm_restock">Confirm Restock</button>
    </form>
<?php
}
?>

<?php
/**
 * confirm restock
 * takes the inputs from the restock form and passes them to restockProduct
 *
 * $prodID 
 * $newStock - new total quantity
 * $empID - employee making the change
 * $result - success or fail message
 */
if (isset($_POST["confirm_restock"])) {
    //get product and stock from form and employee id from session
    $prodID = $_POST["prod_id"] ?? "";
    $newStock = $_POST["new_stock"] ?? "";
    $empID = $_SESSION["emp_id"];

    //update inventory and stock history
    $result = restockProduct($prodID, $newStock, $empID);
    //display result of the operation
    echo htmlspecialchars($result);
}
?>

<?php
/**
 * change product price
 * displays products with their current prices and allows employee
 * to enter a new price for a product
 *
 * ins:
 * prod_id 
 * new_price - nonnegative price with up to 2 decimal places
 */
if (isset($_POST["price_change"])) {
    $products = getProducts();
?>
    <h1>Change Product Price</h1>
    <form method="post" action="emp_operations.php">
        Product:
        <select name="prod_id" required>
            <option value="">Select a product Moron</option>
            <?php
            //fill dropdown with product names prices and if discontinued
            foreach ($products as $row) {
                echo '<option value="' . (int)$row["Prod_ID"] . '">';
                echo htmlspecialchars($row["Name"]);
                echo " (Current price: $" . number_format($row["Price"], 2) . ")";
                if ($row["Discontinued"] == 1) {
                    echo " - Discontinued";
                }
                echo "</option>";
            }
            ?>
        </select><br><br>
        <!-- price input-->
        New price and it better be higher:
        <input type="number" name="new_price" min="0" step="0.01" required>
        <br><br>
        <button type="submit" name="confirm_price_change">Confirm Price Change</button>
    </form>

<?php
}
?>
<?php
/**
 * confirm price change
 * gets the new price and calls changePrice to update the price and history
 *
 * $prodID
 * $newPrice - new price as a decimal string
 * $empID - employee making the change
 */
if (isset($_POST["confirm_price_change"])) {
    $prodID = $_POST["prod_id"] ?? "";
    $newPrice = $_POST["new_price"] ?? "";
    $empID = $_SESSION["emp_id"];
    $result = changePrice($prodID, $newPrice, $empID);
    echo htmlspecialchars($result);
}
?>





<?php
/*
 * stock history
 * allows employee to select a product to view its inventory history
 *
 * input: prod_id from dropdown
 */
if (isset($_POST["stock_history"])) {
    $products = getProducts();
?>
    <h1>Stock History</h1>
    <form method="post" action="emp_operations.php">
        Product:
        <select name="prod_id" required>
            <option value="">Select a product moron</option>
            <?php
            //fill product dropdown
            foreach ($products as $row) {
                echo '<option value="' . (int)$row["Prod_ID"] . '">';
                echo htmlspecialchars($row["Name"]);
                echo " (Current stock: " . (int)$row["Real_Quant"] . ")";
                if ($row["Discontinued"] == 1) {
                    echo " - Discontinued";
                }
                echo "</option>";
            }
            ?>
        </select><br><br>
        <button type="submit" name="view_stock_history">View Stock History</button>
    </form>
<?php
}
?>

<?php
/**
 * display stock history
 * gets all inventory changes for the selected product
 *
 * $prodID
 * $history - array of stock history
 * $productName
 * $change - difference between new and old stock
 *
 * displays a table with the date, action, employee, customer, order, old stock, new stock, and difference in stock
 */
if (isset($_POST["view_stock_history"])) {
    $prodID = $_POST["prod_id"] ?? "";
    $history = getStockHistory($prodID);
    $productName = getProductName($prodID);
?>
<!-- formatting for table -->
<style>
table, th, td {
    border: 1px solid black;
    border-collapse: collapse;
    padding: 8px;
}
</style>
<h2>Stock History for <?php echo htmlspecialchars($productName); ?></h2>
<h3>Product ID: <?php echo (int)$prodID; ?></h3>
<!-- column names -->
<table style="margin-top: 100px;">
    <tr>
        <th>Date and Time</th>
        <th>Action</th>
        <th>Employee ID</th>
        <th>Customer ID</th>
        <th>Order ID</th>
        <th>Old Stock</th>
        <th>New Stock</th>
        <th>Stock Change</th>
    </tr>
<?php
//make a row for each change
        foreach ($history as $row) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($row["When_At"]) . "</td>";
            echo "<td>" . htmlspecialchars($row["Action"]) . "</td>";
            //display a dash if there is no value for a column
            echo "<td>" . htmlspecialchars($row["Who_Emp_ID"] ?? "-") . "</td>";
            echo "<td>" . htmlspecialchars($row["Who_Cust_ID"] ?? "-") . "</td>";
            echo "<td>" . htmlspecialchars($row["Order_ID"] ?? "-") . "</td>";
            echo "<td>" . htmlspecialchars($row["Old_Stock"] ?? "-") . "</td>";
            echo "<td>" . htmlspecialchars($row["New_Stock"] ?? "-") . "</td>";
            
            //get the change in inventory calculated in getStockHistory
            $change = $row["Stock_Change"];
            //make increases green decreases red and null values a dash
            if ($change === null) {
                echo "<td>-</td>";
            } elseif ($change > 0) {
                echo '<td style="color:green">+' . (int)$change . '</td>';
            } elseif ($change < 0) {
                echo '<td style="color:red">' . (int)$change . '</td>';
            } else {
                echo "<td>0</td>";
            }
            echo "</tr>";
        }
        echo "</table>";
}
?>







<?php

/**
 * price history
 * allows employee to select a product to view its price history
 *
 * input: prod_id from dropdown
 */
if (isset($_POST["price_history"])) {
    $products = getProducts();
?>
    <h1>Price History</h1>
    <form method="post" action="emp_operations.php">
        Product:
        <select name="prod_id" required>
            <option value="">Oi, you idiot, select a product</option>
            <?php
            //fill product dropdown with current prices
            foreach ($products as $row) {
                echo '<option value="' . (int)$row["Prod_ID"] . '">';
                echo htmlspecialchars($row["Name"]);
                echo " (Current price: $" . number_format($row["Price"], 2) . ")";
                if ($row["Discontinued"] == 1) {
                    echo " - Discontinued";
                }
                echo "</option>";
            }
            ?>
        </select><br><br>
        <button type="submit" name="view_price_history">View Price History</button>
    </form>
<?php
}
?>



<?php
/**
 * display price history
 * gets all price changes for the selected product
 *
 * $prodID
 * $history - array of price history
 * $productName 
 * $change - new price minus old price
 * $percentage - percentage change
 *
 * percentage = ((new price-old price)/old price)*100
 * prices and percentages are displayed with 2 decimals
 */
if (isset($_POST["view_price_history"])) {
    $prodID = $_POST["prod_id"] ?? "";
    $history = getPriceHistory($prodID);
    $productName = getProductName($prodID);
?>
<style>
table, th, td {
    border: 2px solid black;
    border-collapse: collapse;
    padding: 10px;
}

</style>
<!-- formatting table -->
<h2>Price History for <?php echo htmlspecialchars($productName); ?></h2>
<h3>Product ID: <?php echo (int)$prodID; ?></h3>
<table style="margin-top: 100px;">
    <!-- column names -->
    <tr>
        <th>Date and Time</th>
        <th>Action</th>
        <th>Employee ID</th>
        <th>Old Price</th>
        <th>New Price</th>
        <th>Price Change</th>
        <th>Percentage Change</th>
    </tr>
<?php
//make a row for every price change
        foreach ($history as $row) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($row["When_At"]) . "</td>";
            echo "<td>" . htmlspecialchars($row["Action"]) . "</td>";
            echo "<td>" . htmlspecialchars($row["Who_Emp_ID"] ?? "-") . "</td>";
            
            //display old price or a dash if none
            if ($row["Old_Price"] === null) {
                echo "<td>-</td>";
            } else {
                echo "<td>$" . number_format($row["Old_Price"], 2) . "</td>";
            }
            echo "<td>$" . number_format($row["New_Price"], 2) . "</td>";
            
            //display the dollar amount that the price changed by
            $change = $row["Price_Change"];
            if ($change === null) {
                echo "<td>-</td>";
            } elseif ($change > 0) {
                echo '<td style="color:green">+$' . number_format($change, 2) . '</td>';
            } elseif ($change < 0) {
                echo '<td style="color:red">-$' . number_format(abs($change), 2) . '</td>';
            }

            //display the percentage change calculated in getPriceHistory
            $percentage = $row["Percentage_Change"];

            if ($percentage === null) {
                echo "<td>-</td>";
            } elseif ($percentage > 0) {
                echo '<td style="color:green">+' . number_format($percentage, 2) . '%</td>';
            } elseif ($percentage < 0) {
                echo '<td style="color:red">' . number_format($percentage, 2) . '%</td>';
            } else {
                echo "<td>0.00%</td>";
            }
            echo "</tr>";
        }
        echo "</table>";
}
?>






<?php
/**
 * make new product
 * form to get all needed info to insert a new product into the database
 *
 * inputs:
 * product_name - string max: 100 characters
 * description - string max of 500 characters
 * image - image filepath max 255 characters
 * price - nonnegative decimal max of 8 digits before decimal and 2 after
 * real_quant - initial inventory as a nonnegative int
 * sug_quant - suggested inventory as a nonnegative int
 * category 
 */
if (isset($_POST["new_product"])) {
    //get available categories for the dropdown
    $categories = getCategories();
?>
    <h2>Create New Product</h2>
    <!-- form for new product info -->
    <form method="post" action="emp_operations.php">
        Product name:
        <input type="text" name="product_name" maxlength="100" required><br><br>
        Description:
        <textarea name="description" maxlength="500" rows="4" cols="40"></textarea><br><br>
        Image filepath:
        <input type="text" name="image" maxlength="255"><br><br>
        Price:
        <input type="number" name="price" min="0" max="99999999.99" step="0.01" required><br><br>
        <!-- make sure inventory quantities are whole numbers within int range -->
        Initial stock quantity:
        <input type="number" name="real_quant" min="0" max="2147483647" step="1" required><br><br>
        Suggested stock quantity:
        <input type="number" name="sug_quant" min="0" max="2147483647" step="1" required><br><br>
        Category:
        <select name="category" required>
            <option value="">Select a category</option>
            <?php
            //fill dropdown with existing category names
            foreach ($categories as $row) {
                echo '<option value="' . htmlspecialchars($row["Name"]) . '">';
                echo htmlspecialchars($row["Name"]);
                echo "</option>";
            }
            ?>
        </select><br><br>
        <button type="submit" name="confirm_new_product">Create Product</button>
    </form>
<?php
}
?>
<?php
/**
 * confirm new product
 * gets the new product info from the form and calls insertProduct
 * returns a message with the new product id or an error message
 */
if (isset($_POST["confirm_new_product"])) {
    //get all of the product info from the form
    $name = $_POST["product_name"] ?? "";
    $description = $_POST["description"] ?? "";
    $image = $_POST["image"] ?? "";
    $price = $_POST["price"] ?? "";
    $realQuant = $_POST["real_quant"] ?? "";
    $sugQuant = $_POST["sug_quant"] ?? "";
    $category = $_POST["category"] ?? "";
    $empID = $_SESSION["emp_id"];
    //pass product info and employee id to the database function
    $result = insertProduct($name, $description, $image, $price, $realQuant, $sugQuant, $category, $empID);
    echo htmlspecialchars($result);
}
?>
<?php
/**
 * view all products
 * gets all products from the database and displays their current info
 * highlights stock in red when it is below suggested stock
 * also shows product images if there is a valid image file
 */
if (isset($_POST["view_products"])) {

    $products = getProducts();

    //check if query failed or no product exist
    if ($products === false) {

        echo "Unable to retrieve products";
    } elseif (empty($products)) {

        echo "No products available";

    } else {
?>

<h1>All Products</h1>
<!-- columns for all current info -->
<table>
    <tr>
        <th>Product ID</th>
        <th>Image</th>
        <th>Name</th>
        <th>Description</th>
        <th>Price</th>
        <th>Current Stock</th>
        <th>Suggested Stock</th>
        <th>Discontinued</th>
        <th>Category</th>
        <th>Image Filepath</th>
    </tr>

<?php
//make a row for each product
    foreach ($products as $row) {
        echo "<tr>";
        echo "<td>" . (int)$row["Prod_ID"] . "</td>";
        //get image path and remove leading slashes for relative path
        $imagePath = $row["Image_filepath"] ?? "";
        $relativePath = ltrim($imagePath, "/");
        $imageSrc = "";
        //make sure path is not empty, does not contain .., and is an image file format
        if ($relativePath != "" &&strpos($relativePath, "..") === false &&preg_match('~\A[a-zA-Z0-9_./ -]+\.(png|jpg|jpeg|gif|webp|svg|avif)\z~i', $relativePath)) {
            if (is_file(__DIR__ . "/" . $relativePath)) {
                $imageSrc = $relativePath;
                //otherwise check if it exists relative to the website root
                }elseif (substr($imagePath, 0, 1) == "/" && is_file($_SERVER["DOCUMENT_ROOT"] . $imagePath)) {
                    $imageSrc = $imagePath;
                }
            }
            //display the image if a valid file was found
            echo "<td>";
            if ($imageSrc != "") {
                echo '<img src="' . htmlspecialchars($imageSrc) . '" width="100" alt="Product image">';
            } else {
                echo "No image available";
            }
            echo "</td>";
            //display general product info
            echo "<td>" . htmlspecialchars($row["Name"]) . "</td>";
            echo "<td>" . htmlspecialchars($row["Description"] ?? "-") . "</td>";
            echo "<td>$" . number_format($row["Price"], 2) . "</td>";
            //make stock red and bold if there is less than suggested stock
            if ($row["Real_Quant"] < $row["Sug_Quant"]) {
                echo '<td style="color:red"><b>' . (int)$row["Real_Quant"] . '</b></td>';
            } else {
                echo "<td>" . (int)$row["Real_Quant"] . "</td>";
            }
            echo "<td>" . (int)$row["Sug_Quant"] . "</td>";
            //display discontinued status
            if ($row["Discontinued"] == 1) {
                echo '<td style="color:red">Yes</td>';
            } else {
                echo "<td>No</td>";
            }
            //display remaining  info
            echo "<td>" . htmlspecialchars($row["Category_Name"]) . "</td>";
            echo "<td>" . htmlspecialchars($row["Image_filepath"] ?? "-") . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
}
?>

<!-- return to employee main page -->
<br><br>
<a href="emp_main.php">Return to Main Page</a>