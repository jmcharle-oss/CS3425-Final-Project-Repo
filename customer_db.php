<?php 


/**
 * customer_db.php
 * Final Project
 * Purpose:
 * allows db connection and functions needed for customer operations
 * includes customer accounts, shopping cart, checkout, and order history
 * needs:
 * PDO (PHP Data Objects)
 * MySQL database
 * final_db.ini to access the database
 * checkout stored procedure
 */



/**
 * connect database
 * start a PDO connection to db
 *
 * returns the PDO db connection object
 */
function connectDB() 
{ 
    //read from the ini file to get database connection info
    $config = parse_ini_file("/local/my_web_files/acrocker/final_db.ini"); 
    //make pdo connection using configuration values
    $dbh = new PDO($config['dsn'], $config['username'], $config['password']); 
    //configure pdo to throw exceptions for database errors
    $dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION); 
    //return connection
    return $dbh; 
} 

/**
 * sign in customer
 * verifies usernames and passwords
 *
 * param string $user username
 * param string $passwd unhashed password
 *
 * return array or false for a matching customer or incorrect credentials
 * returned record:Cust_ID, Cust_Username, First_Name, Last_Name
 */
function authenticate($user, $passwd)
{
    try {
        //connect to db and hash the password using sha-256
        $dbh = connectDB();
        $hashed = hash('sha256', $passwd);
        //prepare to find matching customer credentials
        $statement = $dbh->prepare("SELECT Cust_ID, Cust_Username, First_Name, Last_Name  FROM Customer WHERE Cust_Username = :username AND Cust_Password_hash = :password");
        
        //bind username and password hash to sql placeholders
        $statement->bindParam(":username", $user);
        $statement->bindParam(":password", $hashed);
        
        //execute the query and get customer info as an associative array
        $result = $statement->execute();
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        
        //get rid of db connection reference
        $dbh = null;

        //return customer
        return $row;
    } catch (PDOException $e) {
        print "Error!" . $e->getMessage() . "<br/>";
        die();
    }
}

/**
 * register customer
 * creates a customer account with the info from the registration form
 *
 * param string $username unique username max 50 characters
 * param string $password unhashed password at least 8 characters
 * param string $confirmPassword must match password
 * param string $firstName
 * param string $lastName
 * param string $email unique email max 100 characters
 * param string $address max 255 characters
 *
 * return true if customer is created or string error message
 */
function registerCustomer($username, $password, $confirmPassword, $firstName, $lastName, $email, $address){
    
//make sure passwords match
    if ($password !== $confirmPassword) {
        return "You can't even remember the password you just entered? Get lost.";
    }

    //remove unneeded white space
    $username = trim($username);
    $firstName = trim($firstName);
    $lastName = trim($lastName);
    $email = trim($email);
    $address = trim($address);
    try {
        $dbh = connectDB();
        //hash password
        $hashed = hash('sha256', $password);

        //prepare to insert a new customer
        $statement = $dbh->prepare("INSERT INTO Customer (Cust_Username, Cust_Password_hash, First_Name, Last_Name, Cust_Email, Address) VALUES (:username, :password, :firstName,:lastName, :email, :address)");
        
        //bind to placeholders
        $statement->bindParam(":username", $username);
        $statement->bindParam(":password", $hashed);
        $statement->bindParam(":firstName", $firstName);
        $statement->bindParam(":lastName", $lastName);
        $statement->bindParam(":email", $email);
        $statement->bindParam(":address", $address);
        $statement->execute();
        $dbh = null;
        return true;
    } catch (PDOException $e) {

        //duplicate that needs to be unique
        if (($e->errorInfo[1] ?? 0) == 1062) {
            if (strpos($e->getMessage(), "uq_cust_username") !== false) {
                return "Hah! That username is taken. You aren't special.";
            }
            if (strpos($e->getMessage(), "uq_cust_email") !== false) {
                return "Email is already registered. We can't sell your email twice man!";
            }
            return "Something is taken. Either way, you suck!";
        }
        //other db errors
        error_log($e->getMessage());
        return "Haha. You failed!";
    }
}


/**
 * change customer password
 * verifies the current password and replaces it with a new password
 *
 * param int $custID id of customer changing their password
 * param string $passwd current unhashed password
 * param string $newPassword new unhashed password
 * param string $confirmPassword
 *
 * new password must match confirmation entry and be different from old password
 *
 * return true if success or error message
 */
function newPassword($custID, $passwd, $newPassword, $confirmPassword)
{
    //make sure the passwords match
    if ($newPassword !== $confirmPassword) {
        return "You can't even remember the password you just entered? Get lost.";
    }
    // password needs to be differnt
    if ($passwd === $newPassword) {
        return "NO! YOU DO NOT USE THE SAME THING AGAIN YOU MORON!!!!";
    }
    try {
        $dbh = connectDB();
        //hash passwords
        $hashed = hash('sha256', $passwd);
        $newHashed = hash('sha256', $newPassword);
        //update password if id and the old password match
        $statement = $dbh->prepare("UPDATE Customer SET Cust_Password_hash = :newPassword WHERE Cust_ID = :custID AND Cust_Password_hash = :oldPassword");
        $statement->bindParam(":custID", $custID, PDO::PARAM_INT);
        $statement->bindParam(":oldPassword", $hashed);
        $statement->bindParam(":newPassword", $newHashed);
        $statement->execute();
        //number of passwords changed
        $rowCount = $statement->rowCount();
        $dbh = null;
        //only one password should change
        if ($rowCount == 1) {
            return true;
        } else {
            return "Your current password is incorrect.";
        }
    } catch (PDOException $e) {
        error_log($e->getMessage());
        return "Haha. You failed!";
    }
}


/**
 * add product to cart
 * adds a product to a customer's cart or increases the quantity if the product is already in the cart
 *
 * param int $custID
 * param int $prodID
 * param int or string $quantity positive whole number
 *
 * return string operation message or null if error occurs
 *
 * needed variables:
 * $currentQuantity - quantity already in cart
 * $totalQuantity - current quantity plus requested quantity
 */
function addToCart($custID, $prodID, $quantity)
{
    //make quantity into int or false if invalid
    $quantity = filter_var($quantity, FILTER_VALIDATE_INT);

    //quantity must be a positive whole number
    if ($quantity === false || $quantity <= 0) {
        return "Enter a positive whole number.";
    }

    try {
        $dbh = connectDB();
        //start transaction for cart changes
        $dbh->beginTransaction();
        //get product info and lock product record until transaction ends
        $statement = $dbh->prepare("SELECT Real_Quant, Discontinued FROM Product WHERE Prod_ID = :prodID FOR UPDATE");
        $statement->bindParam(":prodID", $prodID, PDO::PARAM_INT);
        $statement->execute();
        $product = $statement->fetch(PDO::FETCH_ASSOC);


        //close cursor before running next query
        $statement->closeCursor();
        //get the quantity of the product already in the cart
        $statement = $dbh->prepare("SELECT Temp_Quantity FROM CartItem WHERE Cust_ID = :custID AND Prod_ID = :prodID FOR UPDATE");
        $statement->bindParam(":custID", $custID, PDO::PARAM_INT);
        $statement->bindParam(":prodID", $prodID, PDO::PARAM_INT);
        $statement->execute();
        $currentQuantity = $statement->fetchColumn();
        $statement->closeCursor();
        //get new cart quantity false becomes 0 if product not already in cart
        $totalQuantity = (int)$currentQuantity + $quantity;
        //insert new item or update existing ammount
        if ($currentQuantity === false) {
            $statement = $dbh->prepare("INSERT INTO CartItem (Cust_ID, Prod_ID, Temp_Quantity) VALUES (:custID, :prodID, :quantity)");
        } else {
            $statement = $dbh->prepare("UPDATE CartItem SET Temp_Quantity = :quantity WHERE Cust_ID = :custID AND Prod_ID = :prodID");
        }
        $statement->bindParam(":custID", $custID, PDO::PARAM_INT);
        $statement->bindParam(":prodID", $prodID, PDO::PARAM_INT);
        $statement->bindParam(":quantity", $totalQuantity, PDO::PARAM_INT);
        $statement->execute();

        //commit changes
        $dbh->commit();
        $dbh = null;
        return "Added it to the cart. Now buy it you mindless consumer.";
    //undo if db error happens
    } catch (Exception $e) {
        if (isset($dbh) && $dbh->inTransaction()) {
            $dbh->rollBack();
        }
        error_log($e->getMessage());
        return;
    }
}


/**
 * get cart items
 * get all products in a cart with their current product info
 *
 * param int $custID
 *
 * return array of cart items in alphabetical order by product name
 *
 * returned columns:Prod_ID, Name, Price, Real_Quant, Discontinued, Temp_Quantity
 *
 * Real_Quant - actual inventory
 * Temp_Quantity - quantity customer wants
 */
function getCartItems($custID)
{
    $dbh = connectDB();
    //join product and cart item tables using product id
    $statement = $dbh->prepare("SELECT Product.Prod_ID, Product.Name, Product.Price, Product.Real_Quant, Product.Discontinued, CartItem.Temp_Quantity FROM CartItem JOIN Product ON CartItem.Prod_ID = Product.Prod_ID WHERE CartItem.Cust_ID = :custID ORDER BY Product.Name");
    $statement->bindParam(":custID", $custID, PDO::PARAM_INT);
    $statement->execute();
    //get all of the in cart items
    $cartItems = $statement->fetchAll(PDO::FETCH_ASSOC);
    $dbh = null;
    return $cartItems;
}




/**
 * change cart quantity
 * allows customers to add, subtract, or delete products from their cart
 *
 * param int $custID
 * param int $prodID
 * param int or string $quantity number of items to add or subtract
 * param string $action
 *
 * action:
 * add - add to current quantity
 * subtract - subtract from current quantity
 * delete - remove from cart
 *
 * $currentQuantity - quantity in cart before change
 * $newQuantity - quantity in cart after change
 *
 * return success or failure message
 */
function changeCartQuantity($custID, $prodID, $quantity, $action)
{
    try {
        $dbh = connectDB();
        $dbh->beginTransaction();

        //get and lock product record
        $statement = $dbh->prepare("SELECT Real_Quant, Discontinued FROM Product WHERE Prod_ID = :prodID FOR UPDATE");
        $statement->bindParam(":prodID", $prodID, PDO::PARAM_INT);
        $statement->execute();
        $product = $statement->fetch(PDO::FETCH_ASSOC);
        $statement->closeCursor();

        //get current ammount of product in cart
        $statement = $dbh->prepare("SELECT Temp_Quantity FROM CartItem WHERE Cust_ID = :custID AND Prod_ID = :prodID FOR UPDATE");
        $statement->bindParam(":custID", $custID, PDO::PARAM_INT);
        $statement->bindParam(":prodID", $prodID, PDO::PARAM_INT);
        $statement->execute();
        $currentQuantity = $statement->fetchColumn();
        $statement->closeCursor();
        //calculate new ammount
        if ($action == "add") {
            $newQuantity = (int)$currentQuantity + $quantity;
        } elseif ($action == "subtract") {
            $newQuantity = (int)$currentQuantity - $quantity;
        } else {
            //set to 0 for delete or other actions
            $newQuantity = 0;
        }

        //remove from cart if ammount is >=0
        if ($newQuantity <= 0) {
            $statement = $dbh->prepare("DELETE FROM CartItem WHERE Cust_ID = :custID AND Prod_ID = :prodID");
            $statement->bindParam(":custID", $custID, PDO::PARAM_INT);
            $statement->bindParam(":prodID", $prodID, PDO::PARAM_INT);
            $statement->execute();
            $dbh->commit();
            $dbh = null;
            return "No. Stop. Buy more. Not less. Give us more money!";
        }
        //update cart with new ammount
        $statement = $dbh->prepare("UPDATE CartItem SET Temp_Quantity = :quantity WHERE Cust_ID = :custID AND Prod_ID = :prodID");
        $statement->bindParam(":quantity", $newQuantity, PDO::PARAM_INT);
        $statement->bindParam(":custID", $custID, PDO::PARAM_INT);
        $statement->bindParam(":prodID", $prodID, PDO::PARAM_INT);
        $statement->execute();
        $dbh->commit();
        $dbh = null;
        return "YES! YES! Buy more!";

    } catch (Exception $e) {
        if (isset($dbh) && $dbh->inTransaction()) {
            $dbh->rollBack();
        }
        error_log($e->getMessage());
        return "Haha. You failed!";
    }
}



/**
 * checkout cart
 * checks stock of products in cart and calls checkout
 *
 * param int $custID
 *
 * return success message with order id or an error message
 * returns null if a database error occurs
 *
 * needed variables:
 * $cartItems - array of items cart
 * $errors - array of products with too little stock messages
 * $result - outputs of checkout stored procedure
 * $orderID - id of the order
 *
 * stored procedure output:
 * @orderID - id assigned to order
 * @outOfStockProd - id of product that is not available
 *
 */
function checkoutCart($custID)
{
    try {
        //get items and make sure cart has stuff
        $cartItems = getCartItems($custID);
        if (empty($cartItems)) {
            return "Hey! MORON! You're cart is empty!";
        }
        //check stock ammounts for enough quantity
        $errors = [];
        foreach ($cartItems as $row) {
            if ($row["Temp_Quantity"] > $row["Real_Quant"]) {
                //add product name requested quantity and stock to errors
                $errors[] = $row["Name"] . ": You greedy moron. You tried to get " . $row["Temp_Quantity"] . ", but only " . $row["Real_Quant"] . " are available. Stop being so greedy, and stupid for that matter";
            }
        }
//stop if there are errors
        if (!empty($errors)) {
            return "You failed, loser. " . implode(" ", $errors);
        }
        $dbh = connectDB();
        //call stored procedure to checkout customer
        $statement = $dbh->prepare("CALL checkout(:custID, @orderID, @outOfStockProd)");
        $statement->bindParam(":custID", $custID, PDO::PARAM_INT);
        $statement->execute();
        $statement->closeCursor();
        //get output variables from checkout procedure
        $statement = $dbh->prepare("SELECT @orderID AS Order_ID, @outOfStockProd AS Out_Of_Stock_Prod");
        $statement->execute();
        $result = $statement->fetch(PDO::FETCH_ASSOC);
        $statement->closeCursor();
        //check if products became unavailable during checkout
        if ($result["Out_Of_Stock_Prod"] !== null) {
            return "Haha. Someone beat you to it! Loser!";
        }


        //return the order # if checkout worked
        if ($result["Order_ID"] !== null) {
            $orderID = (int)$result["Order_ID"];
            $dbh = null;
            return "Checkout successful! Your order number is #" . $orderID . ".";
            }

        return "You failed. Make a different order, you moron!";
    } catch (PDOException $e) {
        error_log($e->getMessage());
        return ;
    }
}

/**
 * get customer orders
 * gets every order belonging to the customer including cancelled ones
 *
 * param int $custID
 *
 * return array of order records newest to oldest or false if query fails
 */
function getCustomerOrders($custID)
{
    try {
        $dbh = connectDB();
        $statement = $dbh->prepare("SELECT * FROM `Order` WHERE Cust_ID = :custID ORDER BY Order_date DESC, Order_ID DESC");
        $statement->bindParam(":custID", $custID, PDO::PARAM_INT);
        $statement->execute();
        $orders = $statement->fetchAll(PDO::FETCH_ASSOC);
        $dbh = null;
        return $orders;
    } catch (PDOException $e) {
        error_log($e->getMessage());
        return false;
    }
}


/**
 * get order items
 * gets all the products purchased in an order
 *
 * param int $custID
 * param int $orderID
 *
 * return array of order items or false if query fails
 *
 * returned columns: Prod_ID, Name, Quantity, Price
 *
 */
function getOrderItems($custID, $orderID)
{
    try {
        $dbh = connectDB();
        //join order item product and order tables
        $statement = $dbh->prepare("SELECT OrderItem.Prod_ID, Product.Name, OrderItem.Quantity, OrderItem.Price FROM OrderItem JOIN Product ON OrderItem.Prod_ID = Product.Prod_ID JOIN `Order` ON OrderItem.Order_ID = `Order`.Order_ID WHERE OrderItem.Order_ID = :orderID AND `Order`.Cust_ID = :custID ORDER BY Product.Name");
        $statement->bindParam(":orderID", $orderID, PDO::PARAM_INT);
        $statement->bindParam(":custID", $custID, PDO::PARAM_INT);
        $statement->execute();
        $orderItems = $statement->fetchAll(PDO::FETCH_ASSOC);
        $dbh = null;
        return $orderItems;
    } catch (PDOException $e) {
        error_log($e->getMessage());
        return false;
    }
}



?>