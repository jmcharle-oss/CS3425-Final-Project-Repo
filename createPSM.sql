-- =========================================================
-- CS3425 Phase 1B: createPSM.sql
-- =========================================================
DROP TRIGGER IF EXISTS trg_product_before_update;
DROP TRIGGER IF EXISTS trg_product_before_delete;

DROP PROCEDURE IF EXISTS create_employee;
DROP PROCEDURE IF EXISTS insert_category;
DROP PROCEDURE IF EXISTS insert_product;
DROP PROCEDURE IF EXISTS log_product_update;
DROP PROCEDURE IF EXISTS checkout;

-- ---------- create_employee ----------
DELIMITER //
CREATE PROCEDURE create_employee(
    IN  p_emp_id     INT,
    IN  p_username   VARCHAR(50),
    IN  p_temp_pass  VARCHAR(100),
    IN  p_email      VARCHAR(100)
)
BEGIN
    INSERT INTO Employee (Emp_ID, Emp_Username, Emp_Password_hash, Emp_Email, Password_Reset)
    VALUES (p_emp_id, p_username, SHA2(p_temp_pass, 256), p_email, 1);
END//
DELIMITER ;

-- ---------- insert_category ----------
DELIMITER //
CREATE PROCEDURE insert_category(
    IN p_name VARCHAR(50),
    IN p_description VARCHAR(255)
)
BEGIN
    INSERT INTO Category (Name, Description) VALUES (p_name, p_description);
END//
DELIMITER ;

-- ---------- insert_product (also logs INSERT history) ----------
DELIMITER //
CREATE PROCEDURE insert_product(
    IN p_name        VARCHAR(100),
    IN p_description VARCHAR(500),
    IN p_image       VARCHAR(255),
    IN p_price       DECIMAL(10,2),
    IN p_real_quant  INT,
    IN p_sug_quant   INT,
    IN p_category    VARCHAR(50),
    IN p_emp_id      INT,
    OUT p_new_prod_id INT
)
BEGIN
    INSERT INTO Product (Name, Description, Image_filepath, Price, Real_Quant, Sug_Quant, Category_Name)
    VALUES (p_name, p_description, p_image, p_price, p_real_quant, p_sug_quant, p_category);

    SET p_new_prod_id = LAST_INSERT_ID();

    INSERT INTO ProductHistory
        (Prod_ID, Action, Who_Emp_ID, When_At, New_Price, New_Stock)
    VALUES
        (p_new_prod_id, 'INSERT', p_emp_id, NOW(), p_price, p_real_quant);
END//
DELIMITER ;

-- ---------- log_product_update ----------
-- Exactly one of p_emp_id / p_cust_id should be non-null.
DELIMITER //
CREATE PROCEDURE log_product_update(
    IN p_prod_id    INT,
    IN p_action     ENUM('INSERT','UPDATE','DELETE'),
    IN p_old_price  DECIMAL(10,2),
    IN p_new_price  DECIMAL(10,2),
    IN p_old_stock  INT,
    IN p_new_stock  INT,
    IN p_emp_id     INT,
    IN p_cust_id    INT,
    IN p_order_id   INT
)
BEGIN
    INSERT INTO ProductHistory
        (Prod_ID, Action, Who_Emp_ID, Who_Cust_ID, Order_ID, When_At,
         Old_Price, New_Price, Old_Stock, New_Stock)
    VALUES
        (p_prod_id, p_action, p_emp_id, p_cust_id, p_order_id, NOW(),
         p_old_price, p_new_price, p_old_stock, p_new_stock);
END//
DELIMITER ;

-- ---------- Triggers ----------
DELIMITER //
CREATE TRIGGER trg_product_before_update
BEFORE UPDATE ON Product
FOR EACH ROW
BEGIN
    IF OLD.Prod_ID <> NEW.Prod_ID THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'The prod id is not allowed to be changed';
    END IF;
END//
DELIMITER ;

DELIMITER //
CREATE TRIGGER trg_product_before_delete
BEFORE DELETE ON Product
FOR EACH ROW
BEGIN
    IF @reset_sample_data IS NULL OR @reset_sample_data <> 1 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Products cannot be deleted; mark as discontinued instead';
    END IF;
END//
DELIMITER ;

-- ---------- checkout ----------
DELIMITER //
CREATE PROCEDURE checkout(
    IN  p_customer_id        INT,
    OUT p_order_id           INT,
    OUT p_out_of_stock_prod  INT
)
BEGIN
    DECLARE v_done        INT DEFAULT 0;
    DECLARE v_prod_id     INT;
    DECLARE v_qty         INT;
    DECLARE v_price       DECIMAL(10,2);
    DECLARE v_stock       INT;
    DECLARE v_disc        TINYINT(1);
    DECLARE v_total       DECIMAL(12,2) DEFAULT 0;
    DECLARE v_new_order   INT;

    DECLARE cur CURSOR FOR
        SELECT Prod_ID, Temp_Quantity FROM CartItem WHERE Cust_ID = p_customer_id;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_done = 1;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    SET p_order_id = NULL;
    SET p_out_of_stock_prod = NULL;

    START TRANSACTION;

    -- Guard: empty cart
    IF NOT EXISTS (SELECT 1 FROM CartItem WHERE Cust_ID = p_customer_id) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cart is empty';
    END IF;

    INSERT INTO `Order` (Cust_ID, Order_date, Status, Total)
    VALUES (p_customer_id, NOW(), 'processing', 0);
    SET v_new_order = LAST_INSERT_ID();

    OPEN cur;
    read_loop: LOOP
        FETCH cur INTO v_prod_id, v_qty;
        IF v_done = 1 THEN
            LEAVE read_loop;
        END IF;

        SELECT Price, Real_Quant, Discontinued
          INTO v_price, v_stock, v_disc
          FROM Product
         WHERE Prod_ID = v_prod_id
         FOR UPDATE;

        IF v_disc = 1 OR v_stock < v_qty THEN
            SET p_out_of_stock_prod = v_prod_id;
            ROLLBACK;
            CLOSE cur;
            LEAVE read_loop;
        END IF;

        INSERT INTO OrderItem (Order_ID, Prod_ID, Quantity, Price)
        VALUES (v_new_order, v_prod_id, v_qty, v_price);

        UPDATE Product
           SET Real_Quant = Real_Quant - v_qty
         WHERE Prod_ID = v_prod_id;

        CALL log_product_update(
            v_prod_id, 'UPDATE',
            NULL, NULL,
            v_stock, v_stock - v_qty,
            NULL, p_customer_id, v_new_order
        );

        SET v_total = v_total + (v_price * v_qty);
    END LOOP;
    CLOSE cur;

    -- If out-of-stock occurred, we already rolled back and left.
    IF p_out_of_stock_prod IS NOT NULL THEN
        SET p_order_id = NULL;
    ELSE
        UPDATE `Order` SET Total = v_total WHERE Order_ID = v_new_order;
        DELETE FROM CartItem WHERE Cust_ID = p_customer_id;
        COMMIT;
        SET p_order_id = v_new_order;
    END IF;
END//
DELIMITER ;

SELECT 'createPSM.sql completed' AS msg;
