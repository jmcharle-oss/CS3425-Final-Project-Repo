-- =========================================================
-- CS3425 Phase 1B: createTable.sql
-- Run order: parents before children. DROP at top for idempotency.
-- =========================================================
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS ProductHistory;
DROP TABLE IF EXISTS OrderItem;
DROP TABLE IF EXISTS `Order`;
DROP TABLE IF EXISTS CartItem;
DROP TABLE IF EXISTS Product;
DROP TABLE IF EXISTS Category;
DROP TABLE IF EXISTS Customer;
DROP TABLE IF EXISTS Employee;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------- Employee ----------
CREATE TABLE Employee (
    Emp_ID            INT             NOT NULL,
    Emp_Username      VARCHAR(50)     NOT NULL,
    Emp_Password_hash CHAR(64)        NOT NULL,   -- SHA-256 hex
    Emp_Email         VARCHAR(100)    NOT NULL,
    Password_Reset    TINYINT(1)      NOT NULL DEFAULT 1,  -- 1 = must reset
    PRIMARY KEY (Emp_ID),
    UNIQUE KEY uq_emp_username (Emp_Username),
    UNIQUE KEY uq_emp_email    (Emp_Email)
) ENGINE=InnoDB;

-- ---------- Customer ----------
CREATE TABLE Customer (
    Cust_ID            INT             NOT NULL AUTO_INCREMENT,
    Cust_Username      VARCHAR(50)     NOT NULL,
    Cust_Password_hash CHAR(64)        NOT NULL,
    First_Name         VARCHAR(50)     NOT NULL,
    Last_Name          VARCHAR(50)     NOT NULL,
    Cust_Email         VARCHAR(100)    NOT NULL,
    Address            VARCHAR(255)    NOT NULL,
    PRIMARY KEY (Cust_ID),
    UNIQUE KEY uq_cust_username (Cust_Username),
    UNIQUE KEY uq_cust_email    (Cust_Email)
) ENGINE=InnoDB;

-- ---------- Category ----------
CREATE TABLE Category (
    Name        VARCHAR(50)   NOT NULL,
    Description VARCHAR(255),
    PRIMARY KEY (Name)
) ENGINE=InnoDB;

-- ---------- Product ----------
CREATE TABLE Product (
    Prod_ID      INT             NOT NULL AUTO_INCREMENT,
    Name         VARCHAR(100)    NOT NULL,
    Description  VARCHAR(500),
    Image_filepath VARCHAR(255),
    Price        DECIMAL(10,2)   NOT NULL,
    Real_Quant   INT             NOT NULL DEFAULT 0,
    Sug_Quant    INT             NOT NULL DEFAULT 0,   -- restocking threshold
    Discontinued TINYINT(1)      NOT NULL DEFAULT 0,
    Category_Name VARCHAR(50)    NOT NULL,
    PRIMARY KEY (Prod_ID),
    CONSTRAINT fk_product_category
        FOREIGN KEY (Category_Name) REFERENCES Category(Name)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------- Cart (collapsed: one row per cart line, keyed by customer) ----------
CREATE TABLE CartItem (
    Cust_ID       INT NOT NULL,
    Prod_ID       INT NOT NULL,
    Temp_Quantity INT NOT NULL,
    PRIMARY KEY (Cust_ID, Prod_ID),
    CONSTRAINT fk_cart_customer
        FOREIGN KEY (Cust_ID) REFERENCES Customer(Cust_ID)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_cart_product
        FOREIGN KEY (Prod_ID) REFERENCES Product(Prod_ID)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT chk_cart_qty CHECK (Temp_Quantity > 0)
) ENGINE=InnoDB;

-- ---------- Order ----------
CREATE TABLE `Order` (
    Order_ID   INT           NOT NULL AUTO_INCREMENT,
    Cust_ID    INT           NOT NULL,
    Order_date DATETIME      NOT NULL,
    Status     ENUM('processing','shipped','delivered','cancelled')
                             NOT NULL DEFAULT 'processing',
    Total      DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    PRIMARY KEY (Order_ID),
    CONSTRAINT fk_order_customer
        FOREIGN KEY (Cust_ID) REFERENCES Customer(Cust_ID)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------- OrderItem (price snapped at checkout) ----------
CREATE TABLE OrderItem (
    Order_ID INT           NOT NULL,
    Prod_ID  INT           NOT NULL,
    Quantity INT           NOT NULL,
    Price    DECIMAL(10,2) NOT NULL,   -- price at time of order
    PRIMARY KEY (Order_ID, Prod_ID),
    CONSTRAINT fk_oi_order
        FOREIGN KEY (Order_ID) REFERENCES `Order`(Order_ID)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_oi_product
        FOREIGN KEY (Prod_ID) REFERENCES Product(Prod_ID)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_oi_qty CHECK (Quantity > 0)
) ENGINE=InnoDB;

-- ---------- ProductHistory (collapses Insert/Update/Delete) ----------
-- Exactly one of Emp_ID / Cust_ID is non-null (enforced by CHECK).
-- Order_ID is non-null only for customer purchase/return updates.
CREATE TABLE ProductHistory (
    History_ID  INT           NOT NULL AUTO_INCREMENT,
    Prod_ID     INT           NOT NULL,
    Action      ENUM('INSERT','UPDATE','DELETE') NOT NULL,
    Who_Emp_ID  INT           NULL,
    Who_Cust_ID INT           NULL,
    Order_ID    INT           NULL,
    When_At     DATETIME      NOT NULL,
    Old_Price   DECIMAL(10,2) NULL,
    New_Price   DECIMAL(10,2) NULL,
    Old_Stock   INT           NULL,
    New_Stock   INT           NULL,
    PRIMARY KEY (History_ID),
    CONSTRAINT fk_ph_product
        FOREIGN KEY (Prod_ID) REFERENCES Product(Prod_ID)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_ph_emp
        FOREIGN KEY (Who_Emp_ID) REFERENCES Employee(Emp_ID)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_ph_cust
        FOREIGN KEY (Who_Cust_ID) REFERENCES Customer(Cust_ID)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_ph_order
        FOREIGN KEY (Order_ID) REFERENCES `Order`(Order_ID)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT chk_ph_who
        CHECK ( (Who_Emp_ID IS NOT NULL AND Who_Cust_ID IS NULL)
             OR (Who_Emp_ID IS NULL AND Who_Cust_ID IS NOT NULL) )
) ENGINE=InnoDB;
SELECT 'createTable.sql completed' AS msg;
