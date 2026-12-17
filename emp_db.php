
<?php
/**
 * emp_db.php
 * Final Project
 * Purpose:
 * allows database connectivity and functions needed by employee-side operations
 * needs:
 * PDO (PHP Data Objects)
 * MySQL database
 * final_db.ini to access the database
 * ============================================================
 */




/**
 * connect database
 * start a PDO connection to the MySQL database
 *
 * returns the PDO database connection object
 */
function connectDB() 
{ 
    //read from the ini file to get database connection info
    $config = parse_ini_file("/local/my_web_files/acrocker/final_db.ini"); 
    // make pdo connection using configuration values
    $dbh = new PDO($config['dsn'], $config['username'], $config['password']); 
    // configure the pdo for throwing exceptions for database errors
    $dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION); 
    //return the connection to the database for the calling function
    return $dbh; 
} 


/**
 * sign in employee
 * verifies  employee usernames and passwords
 *
 * param string $user employee username
 * param string $passwd unhashed employee password
 *
 * return array or false associative employee record if credentials are correct, or false if no matching employee exists
 *
 * returned record:
 * Emp_ID         
 * Emp_Username   
 * Password_Reset - 1 if a password has not been reset, otherwise 0
 */
function authenticate($user, $passwd)
{
    // try to authenticate employee
    try {
        // start db connection
        $dbh = connectDB();
        //make password into sha-256
        $hashed = hash('sha256', $passwd);
        //prepare to find employee
        $statement = $dbh->prepare("SELECT Emp_ID, Emp_Username, Password_Reset FROM Employee WHERE Emp_Username = :username AND Emp_Password_hash = :password");
        //make employee username into sql placeholder
        $statement->bindParam(":username", $user);
        //make password hash into sql placeholder
        $statement->bindParam(":password", $hashed);
        //execute the query
        $result = $statement->execute();
        //get the matching employee as an associative array
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        //stop db connection
        $dbh = null;
        // return employee or false
        return $row;
    //db exception handling
    } catch (PDOException $e) {
        print "Error!" . $e->getMessage() . "<br/>";
        die();
    }
}

/**
 * reset employee password
 * replaces the employee password and gets rid of reset tag
 *
 * param int $empID
 * param string $passwd
 *
 * return bool True if exactly one employee record was updated or false otherwise
 *
 * the employee must have Password_Reset = 1, and the new and make a new password
 */

function resetEmployeePassword($empID, $passwd){
    //try to update password
    try {
        $dbh = connectDB();
        //hash new password
        $hashed = hash('sha256', $passwd);
        //prepare to update
        $statement = $dbh->prepare("UPDATE Employee SET Emp_Password_hash = :password, Password_Reset = 0 WHERE Emp_ID = :id AND Password_Reset = 1 AND Emp_Password_hash <> :comparison");
        //make sql placeholders for variables
        $statement->bindParam(":password", $hashed);
        $statement->bindParam(":id", $empID);
        $statement->bindParam(":comparison", $hashed);
        //execute
        $statement->execute();
        //find number of emp records changed
        $rowCount = $statement->rowCount();
        //stop db connections
        $dbh = null;
        //return tru if only 1 updated
        return $rowCount == 1;


        }
        //db error handling
        catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }

}

/**
 * get all products
 * get every product from the product table in alphabetical order.
 *
 * return array or false array of product records or false if the database query fails for some reason
 */
function getProducts()
{
    // try to get products
    try {
        //connect to db
        $dbh = connectDB();
        //prepare to get all products
        $statement = $dbh->prepare("SELECT * FROM Product ORDER BY Name");
        //execute
        $statement->execute();
        //save rows as associative arrays
        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);
        //get rid of db connection reference
        $dbh = null;
        //return the product records
        return $rows;
    //db error handling
    } catch (PDOException $e) {
        error_log($e->getMessage());
        return false;
    }
}

/**
 * get product name
 * finds the name of a product using its id
 *
 * param int $prodID
 *
 * return string or false or null product name or false when no product is found, or null if a database exception occurs.
 */
function getProductName($prodID)
{
    //try to get name
    try {
        //db connect
        $dbh = connectDB();
        //prepare to get name
        $statement = $dbh->prepare("SELECT Name FROM Product WHERE Prod_ID = :prodID");
        //bind id as int
        $statement->bindParam(":prodID", $prodID, PDO::PARAM_INT);
        $statement->execute();
        //get name
        $name = $statement->fetchColumn();
        $dbh = null;
        return $name;
    //db error handling
    } catch (PDOException $e) {
        error_log($e->getMessage());
    }
}

/**
 * restock products
 * sets a product's current inventory and records the change in the product history
 *
 * param int $prodID
 * param int or string $newStock as a nonnegative whole number
 * param int $empID ID of the employee making the update
 *
 * return string operation message
 *
 * needed variables:
 * $oldStock   - inventory quantity before update
 * $totalStock - inventory quantity after update
 */
function restockProduct($prodID, $newStock, $empID)
{
    
    //stock must be 0 or greater
    if ($newStock < 0) {
        return "It has to be positive, moron";
    }
        try {
        $dbh = connectDB();
        //transaction to update history and inventory
        $dbh->beginTransaction();
        // get existing inventory
        $statement = $dbh->prepare("SELECT Real_Quant FROM Product WHERE Prod_ID = :prodID FOR UPDATE");
        $statement->bindParam(":prodID", $prodID, PDO::PARAM_INT);
        $statement->execute();
        // get product record
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        //stop cursor for current query
        $statement->closeCursor();
        //get old stock as int
        $oldStock = (int)$row["Real_Quant"];
        //save new stock
        $totalStock = $newStock;
        //update the inventory
        $statement = $dbh->prepare("UPDATE Product SET Real_Quant = :newStock WHERE Prod_ID = :prodID");
        $statement->bindParam(":newStock", $totalStock, PDO::PARAM_INT);
        $statement->bindParam(":prodID", $prodID, PDO::PARAM_INT);
        $statement->execute();

        //add to stock history
        $statement = $dbh->prepare("CALL log_product_update(:prodID, 'UPDATE', NULL, NULL, :oldStock, :newStock, :empID, NULL, NULL)");
        $statement->bindParam(":prodID", $prodID, PDO::PARAM_INT);
        $statement->bindParam(":oldStock", $oldStock, PDO::PARAM_INT);
        $statement->bindParam(":newStock", $totalStock, PDO::PARAM_INT);
        $statement->bindParam(":empID", $empID, PDO::PARAM_INT);
        $statement->execute();
        //stop cursor for current query
        $statement->closeCursor();
        //commit the changes
        $dbh->commit();
        //end message for success
        return "I wasn't expecting someone as stupid as you to accomplish this.";

    } catch (Exception $e) {
        if (isset($dbh) && $dbh->inTransaction()) {
            $dbh->rollBack();
        }

        error_log($e->getMessage());
        return "You failed Moron, just like I expected.";

    }
    
}

/**
 * edit price
 * replaces a product price and records the original and new prices in ProductHistory table
 *
 * param int $prodID
 * param string $newPrice new price as a decimal string max: 8 digits before the decimal and two after
 * param int $empID employee making the price change
 *
 * return string success or failure message.
 */
function changePrice($prodID, $newPrice, $empID)
{
    //make sure the price is in correct format
    if (!is_string($newPrice) || !preg_match('/\A[0-9]{1,8}(\.[0-9]{1,2})?\z/', $newPrice)) {
        return "How did you enter a wrong price you moron!";
    }
    try{
        $dbh = connectDB();
        //start transaction for price and history changes
        $dbh->beginTransaction();
        //get the current price
        $statement = $dbh->prepare("SELECT Price FROM Product WHERE Prod_ID = :prodID FOR UPDATE");
        $statement->bindParam(":prodID", $prodID, PDO::PARAM_INT);
        $statement->execute();
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        $statement->closeCursor();
        $oldPrice = $row["Price"];
        // if no price change
        if ($oldPrice == $newPrice) {
            $dbh->rollBack();
            return "That is the same price you moron!";
        }
        //update the price
        $statement = $dbh->prepare("UPDATE Product SET Price = :newPrice WHERE Prod_ID = :prodID");
        $statement->bindParam(":newPrice", $newPrice, PDO::PARAM_STR);
        $statement->bindParam(":prodID", $prodID, PDO::PARAM_INT);
        $statement->execute();
        // get the number of products whos price changed
        $rowCount = $statement->rowCount();

        //add to price change history
        $statement = $dbh->prepare("CALL log_product_update(:prodID, 'UPDATE', :oldPrice, :newPrice, NULL, NULL, :empID, NULL, NULL)");
        $statement->bindParam(":prodID", $prodID, PDO::PARAM_INT);
        $statement->bindParam(":oldPrice", $oldPrice, PDO::PARAM_STR);
        $statement->bindParam(":newPrice", $newPrice, PDO::PARAM_STR);
        $statement->bindParam(":empID", $empID, PDO::PARAM_INT);
        $statement->execute();
        $statement->closeCursor();

        //commit changes
        $dbh->commit();
        //success message
        return "Oh. Congradulations. You actually managed to do something right for once";
        

    }catch (Exception $e) {
        if (isset($dbh) && $dbh->inTransaction()) {
            $dbh->rollBack();
        }
        error_log($e->getMessage());
        return "Of course you failed. I would expect nothing more.";
    }   
}

/**
 * get stock history
 * get historical inventory changes for a product
 *
 * param int $prodID
 *
 * return array or string associative history records or an error message if the query fails
 *
 * return columns: Prod_ID, Action, Who_Emp_ID, Who_Cust_ID, Order_ID, When_At, Old_Stock, New_Stock, Stock_Change
 *
 * Stock_Change = New_Stock - Old_Stock.
 */
function getStockHistory($prodID)
{
    //make product id into int or false if not valid
    $prodID = filter_var($prodID, FILTER_VALIDATE_INT);
    try {
        $dbh = connectDB();
        //get stock related history ordered newest to oldest
        $statement = $dbh->prepare("SELECT Prod_ID, Action, Who_Emp_ID, Who_Cust_ID, Order_ID, When_At, Old_Stock, New_Stock, New_Stock - Old_Stock AS Stock_Change FROM ProductHistory WHERE Prod_ID = :prodID AND New_Stock IS NOT NULL ORDER BY When_At DESC, History_ID DESC");
        $statement->bindParam(":prodID", $prodID, PDO::PARAM_INT);
        $statement->execute();
        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);
        $dbh = null;
        //return the history
        return $rows;
    } catch (PDOException $e) {
        error_log($e->getMessage());
        return "How did you mess up this time?";
    }
}

/**
 * get price history-
 * get historical price changes for a product
 *
 * param int $prodID
 *
 * return array or string associative price history records or an error message if retrieval fails
 *
 * returned columns:Prod_ID, Action, Who_Emp_ID, When_At, Old_Price, New_Price, Price_Change, Percentage_Change
 * Price_Change = New_Price - Old_Price.
 * Percentage_Change = ((New_Price - Old_Price)/Old_Price)*100.
 *
 * percentage change is null when the original price is null or zero to avoid division by zero
 */
function getPriceHistory($prodID)
{
    //make valid id into an int or false if not valid
    $prodID = filter_var($prodID, FILTER_VALIDATE_INT);
    try {
        $dbh = connectDB();
        //get the price history
        $statement = $dbh->prepare("SELECT Prod_ID, Action, Who_Emp_ID, When_At, Old_Price, New_Price, New_Price - Old_Price AS Price_Change, CASE WHEN Old_Price IS NULL OR Old_Price = 0 THEN NULL ELSE ROUND(((New_Price - Old_Price) / Old_Price) * 100, 2) END AS Percentage_Change FROM ProductHistory WHERE Prod_ID = :prodID AND New_Price IS NOT NULL ORDER BY When_At DESC, History_ID DESC");
        $statement->bindParam(":prodID", $prodID, PDO::PARAM_INT);
        $statement->execute();
        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);
        $dbh = null;
        //return price history
        return $rows;
    } catch (PDOException $e) {
        error_log($e->getMessage());
        return "Now I know for a fact you are stupid.";
    }
}

/**
 * get the product categories
 * retrieves all available category names in alphabetical order
 *
 * return array or false for associative category records containing the Name column or false if query fails
 */
function getCategories()
{
    try {
        $dbh = connectDB();
        //get categories
        $statement = $dbh->prepare("SELECT Name FROM Category ORDER BY Name");
        $statement->execute();
        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);
        $dbh = null;
        //return categories
        return $rows;
    } catch (PDOException $e) {
        error_log($e->getMessage());
        return false;
    }
}

/**
 * make a new product
 * validates product info and calls the insert_product stored procedure to make a new product
 *
 * param string $name limited to 1-100 bytes
 * param string $description max: 500 bytes
 * param string $image max 255 bytes.
 * param string $price nonnegative decimal price
 * param int or string $realQuant initial inventory
 * param int or string $sugQuant suggested inventory
 * param string $category existing category name
 * param int $empID employee making the product
 *
 *
 * return string success message with the new product ID or an error message
 *
 * stored procedure output:
 * @new_prod_id  id assigned to new product
 */
function insertProduct($name, $description, $image, $price, $realQuant, $sugQuant, $category, $empID)
{
    //make sure text-based inputs are strings
    if (!is_string($name) || !is_string($description) || !is_string($image) || !is_string($category)) {
        return "Invalid product information";
    }
    //remove unneeded whtie space
    $name = trim($name);
    //name is not empty
    if ($name == "" || strlen($name) > 100) {
        return "Invalid product name";
    }
    //inputs is not too big
    if (strlen($description) > 500) {
        return "Product description is too long";
    }
    if (strlen($image) > 255) {
        return "Image filepath is too long";
    }
    if ($category == "" || strlen($category) > 50) {
        return "Invalid category";
    }
    //price is formatedd correctly
    if (!is_string($price) || !preg_match('/\A[0-9]{1,8}(\.[0-9]{1,2})?\z/', $price)) {
        return "Invalid product price";
    }
    //make valid suggested and real inventory into ins or false if invalid
    $realQuant = filter_var($realQuant, FILTER_VALIDATE_INT);
    $sugQuant = filter_var($sugQuant, FILTER_VALIDATE_INT);
    //throw error messages if inventory inputs are wrong
    if ($realQuant === false || $realQuant < 0 || $realQuant > 2147483647) {
        return "Wrong initial stock quantity you worthless grub!";
    }
    if ($sugQuant === false || $sugQuant < 0 || $sugQuant > 2147483647) {
        return "Wrong suggested stock quantity you coomplete moron!";
    }
    try {
        $dbh = connectDB();
        //used for stored procudre to add products
        $dbh->beginTransaction();
        $statement = $dbh->prepare("CALL insert_product(:name, :description, :image, :price, :realQuant, :sugQuant, :category, :empID, @new_prod_id)");
        $statement->bindParam(":name", $name, PDO::PARAM_STR);
        $statement->bindParam(":description", $description, PDO::PARAM_STR);
        $statement->bindParam(":image", $image, PDO::PARAM_STR);
        $statement->bindParam(":price", $price, PDO::PARAM_STR);
        $statement->bindParam(":realQuant", $realQuant, PDO::PARAM_INT);
        $statement->bindParam(":sugQuant", $sugQuant, PDO::PARAM_INT);
        $statement->bindParam(":category", $category, PDO::PARAM_STR);
        $statement->bindParam(":empID", $empID, PDO::PARAM_INT);
        $statement->execute();
        $statement->closeCursor();
        //get the new id
        $statement = $dbh->prepare("SELECT @new_prod_id");
        $statement->execute();
        $newProdID = $statement->fetchColumn();
        $statement->closeCursor();
        //make sure product id is valid
        if (!$newProdID) {
            $dbh->rollBack();
            return "What did you do this time idiot?";
        }
        $dbh->commit();
        //success message
        return "Wow. The dung beatle did soemthing right. Product ID: " . $newProdID;
    } catch (Exception $e) {
        if (isset($dbh) && $dbh->inTransaction()) {
            $dbh->rollBack();
        }
        error_log($e->getMessage());
        return "Unable to create product";
    }
}

?>