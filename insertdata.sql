-- =========================================================
-- CS3425 Phase 1B: insertdata.sql
-- Data matches the team's sample-data tables.
-- Run AFTER createTable.sql and createPSM.sql.
-- Re-runnable: DELETE at top + @reset_sample_data escape hatch.
-- =========================================================

SET @reset_sample_data = 1;
SET FOREIGN_KEY_CHECKS = 0;

DELETE FROM ProductHistory;
DELETE FROM OrderItem;
DELETE FROM `Order`;
DELETE FROM CartItem;
DELETE FROM Product;
DELETE FROM Category;
DELETE FROM Customer;
DELETE FROM Employee;

SET FOREIGN_KEY_CHECKS = 1;

-- =========================================================
-- EMPLOYEES (2)
-- 129353 kjammer: has NOT logged in (Password_Reset = 1)
-- 999999 llaster: logged in (Password_Reset = 0)
-- Hashes copied verbatim from the team data (already SHA-256).
-- =========================================================
INSERT INTO Employee
    (Emp_ID, Emp_Username, Emp_Password_hash, Emp_Email, Password_Reset)
VALUES
 (129353, 'kjammer', '787188ffa5cca48212ed291e62cb03e11c1f8279df07feb1d2b0e02e0e4aa9e4',
  'kjammer@jobco.org', 1),
 (999999, 'llaster', 'a0f3285b07c26c0dcd2191447f391170d06035e8d57e31a048ba87074f3a9a15',
  'llaster@jobco.org', 0);

-- =========================================================
-- CUSTOMERS (3)
-- Hashes copied verbatim (already SHA-256).
-- 0000001 eadopter has 3 orders (1, 5, 10) -> satisfies ">=2 orders".
-- =========================================================
INSERT INTO Customer
    (Cust_ID, Cust_Username, Cust_Password_hash,
     First_Name, Last_Name, Cust_Email, Address)
VALUES
 (1, 'eadopter', 'a0f3285b07c26c0dcd2191447f391170d06035e8d57e31a048ba87074f3a9a15',
  'Earl', 'Adopter', 'eadopter@hotmail.com',
  '202 Pennsylvania Ave NW, Washington DC, 20500'),
 (9998111, 'glamer', '37e28ac5a71c80558030679ea663cbd400624dc57b6c4729af86fad835a6730b',
  'Gamer', 'Lamer', 'glamer@gmail.com',
  '1 1st Street, Lewes, DE, 19958'),
 (7280000, 'iknow', 'ee76f6e173d84fe789a43a1042d535a423f2c06eaf971f4b1b3556ceea202aac',
  'IDont', 'Know', 'iknow@gmail.com',
  '1400 Townsend Dr, Houghton, MI, 49931');

-- =========================================================
-- CATEGORIES (5)
-- =========================================================
INSERT INTO Category (Name, Description) VALUES
 ('Real Food',
  'Healthy and fresh food that is actually good to eat and doesn''t poison you most of the time'),
 ('Fake Food',
  'Weird amalgamations of processed garbage that poisons you'),
 ('Name Brand Toys (better than Brand Name Toys)',
  'You will have to take out a second mortgage for Christmas this year and your child will still complain its not an ipad'),
 ('iPad for kids',
  'It''s what you should have bought'),
 ('Off Brand Toys',
  'Technically as good or better than the name-brand toys for about 1/10th the price but your child will be picked on for them and they will hate you forever for it');

-- =========================================================
-- PRODUCTS (10, 2-3 per category)
-- Discontinued: banana(99999), eggs(88888), Army man(19191), Blocks(29292)
-- Below threshold at end: eggs, Ninja, Grey iPad (checked below)
-- Never sold: Army man(19191), Blocks(29292), iPads, fried cereal(3)
-- NOTE: your source table had price/real_quant columns swapped for
-- the iPad rows. I use the conventional (Price, Real_Quant) order.
-- =========================================================
INSERT INTO Product
    (Prod_ID, Name, Description, Image_filepath,
     Price, Real_Quant, Sug_Quant, Discontinued, Category_Name)
VALUES
 (99999, 'banana',
  'long yellow peelable fruit',
  '/img/banana.jpg', 1.00, 1, 2, 1, 'Real Food'),

 (88888, 'eggs',
  'little round white or brown things from a chicken',
  '/img/eggs.jpg', 3.00, 6, 7, 1, 'Real Food'),

 (1, 'sugar-covered sugar bombs',
  'sugary cereal that will give you diabetes in one bite and costs a ton but you''ll buy it anyway',
  '/img/cereal.jpg', 999.00, 0, 99999, 0, 'Fake Food'),

 (2, 'deep-fried coal mining byproduct',
  'fried some muck scraped off of the drill from a coal mine',
  '/img/coal.jpg', 99.00, 0, 99998, 0, 'Fake Food'),

 (3, 'deep-fried sugar-covered sugar bombs',
  'same old nonsense, but deep-fried and labeled new and healthy and limited edition',
  '/img/friedcereal.jpg', 1000.00, 1000, 1000, 0, 'Fake Food'),

 (4, 'Lego Star Wars Set with 4 pcs',
  'Double charge for double brand recognition',
  '/img/lego.jpg', 10000.00, 1, 10, 0,
  'Name Brand Toys (better than Brand Name Toys)'),

 (5, 'Ninja Turtles Meet Transformers',
  'Does it make sense: no. You''ll buy it anyway',
  '/img/ninja.jpg', 50000.00, 0, 5, 0,
  'Name Brand Toys (better than Brand Name Toys)'),

 (6, 'Barbenheimer Playset',
  'Ok they can''t all be winners but maybe we can make some money here',
  '/img/barbenheimer.jpg', 2000.00, 19, 20, 0,
  'Name Brand Toys (better than Brand Name Toys)'),

 (7, 'Grey iPad',
  'the classic poor man''s version',
  '/img/ipad_grey.jpg', 100000.00, 0, 1, 0, 'iPad for kids'),

 (8, 'Ever so Slightly Darker Grey iPad',
  'for the rich and refined',
  '/img/ipad_darkgrey.jpg', 5000000.00, 0, 0, 0, 'iPad for kids'),

 (19191, 'Generic Army man',
  'Perfectly good movable articulated soldier',
  '/img/armyman.jpg', 5.00, 2, 2, 1, 'Off Brand Toys'),

 (29292, 'Generic Building Blocks with 4000pcs',
  'As good as Legos with none of the expense',
  '/img/blocks.jpg', 2.00, 1, 1, 1, 'Off Brand Toys');

-- =========================================================
-- PRODUCT HISTORY - INSERT rows (one per product)
-- Starting stock/price mirror the Product table rows above.
-- Dates chosen pre-orders so the chain is coherent.
-- =========================================================
INSERT INTO ProductHistory
    (Prod_ID, Action, Who_Emp_ID, When_At, New_Price, New_Stock)
VALUES
 (99999, 'INSERT', 129353, '2000-01-01 00:00:00',      1.00,    1),
 (88888, 'INSERT', 129353, '2000-01-01 00:00:00',      3.00,    7),  -- was 7, drops to 6 on o6
 (1,     'INSERT', 129353, '2000-01-01 00:00:00',    999.00,53100),  -- starting stock (see history)
 (2,     'INSERT', 129353, '2000-01-01 00:00:00',     99.00,23003),  -- starting stock
 (3,     'INSERT', 129353, '2000-01-01 00:00:00',   1000.00, 1000),
 (4,     'INSERT', 129353, '2000-01-01 00:00:00',  10000.00,    0),
 (5,     'INSERT', 129353, '2000-01-01 00:00:00',  50000.00,    5),
 (6,     'INSERT', 129353, '2000-01-01 00:00:00',   2000.00,   20),
 (7,     'INSERT', 129353, '2000-01-01 00:00:00', 100000.00,    1),
 (8,     'INSERT', 129353, '2000-01-01 00:00:00',5000000.00,    0),
 (19191, 'INSERT', 129353, '2000-01-01 00:00:00',     15.00,    2),
 (29292, 'INSERT', 129353, '2000-01-01 00:00:00',      5.00,    1);

-- =========================================================
-- ORDERS (10)
-- Spread Mar-May 2026 (>= 2 months).
-- Order 2 is cancelled; its item is returned below.
-- Totals recomputed from OrderItem at the end of the script.
-- Order 10 only has 1 product - the "several products" case is
-- met by orders 1 and 5.
-- =========================================================
INSERT INTO `Order` (Order_ID, Cust_ID, Order_date, Status, Total) VALUES
 (1,  1,       '2026-03-02 09:00:00', 'delivered',  0.00),
 (2,  9998111, '2026-03-07 10:37:00', 'cancelled',  0.00),
 (3,  7280000, '2026-03-12 11:47:00', 'delivered',  0.00),
 (4,  9998111, '2026-03-23 08:43:00', 'delivered',  0.00),
 (5,  1,       '2026-04-05 15:12:00', 'delivered',  0.00),
 (6,  7280000, '2026-04-07 07:14:00', 'delivered',  0.00),
 (7,  9998111, '2026-04-09 09:26:00', 'delivered',  0.00),
 (8,  7280000, '2026-04-16 12:32:00', 'delivered',  0.00),
 (9,  7280000, '2026-04-23 17:56:00', 'delivered',  0.00),
 (10, 1,       '2026-05-03 06:23:00', 'delivered',  0.00);

-- =========================================================
-- ORDER ITEMS (prices from the Product table at order time)
-- =========================================================
INSERT INTO OrderItem (Order_ID, Prod_ID, Quantity, Price) VALUES
 (1,  4,     5, 10000.00),
 (2,  4,     1, 10000.00),   -- cancelled, returned below
 (3,  4,     2, 10000.00),
 (3,  6,     1,  2000.00),
 (4,  4,     2, 10000.00),
 (4,  5,     3, 50000.00),
 (5,  5,     2, 50000.00),
 (5,  2,     3,    99.00),
 (6,  1,   100,   999.00),
 (6,  88888, 1,     3.00),
 (7,  1,  1000,   999.00),
 (7,  2,  1000,    99.00),
 (8,  1,  2000,   999.00),
 (8,  2,  2000,    99.00),
 (8,  99999,1,      1.00),
 (9,  2, 20000,    99.00),
 (10, 1, 50000,   999.00);

-- Recompute totals (guarantees consistency with order items)
UPDATE `Order` o
JOIN (
    SELECT Order_ID, SUM(Quantity * Price) AS T
    FROM OrderItem
    GROUP BY Order_ID
) x ON x.Order_ID = o.Order_ID
SET o.Total = x.T;

-- =========================================================
-- PRODUCT HISTORY - PRICE CHANGES (verbatim from team table)
-- =========================================================
INSERT INTO ProductHistory
    (Prod_ID, Action, Who_Emp_ID, When_At, Old_Price, New_Price)
VALUES
 (19191, 'UPDATE', 129353, '2000-05-03 08:32:00',   15.00,   10.00),
 (19191, 'UPDATE', 129353, '2012-07-27 17:45:00',   10.00,    5.00),
 (29292, 'UPDATE', 129353, '2025-11-13 13:54:00',    5.00,    2.00),
 (4,     'UPDATE', 129353, '2026-03-01 12:15:00', 5000.00,10000.00),
 (4,     'UPDATE', 129353, '2026-03-01 11:32:00',   NULL,    NULL);  -- stock row added below

-- remove the placeholder above and insert the real stock restock cleanly
DELETE FROM ProductHistory
 WHERE Prod_ID = 4 AND Action = 'UPDATE' AND Old_Price IS NULL
   AND New_Price IS NULL AND Old_Stock IS NULL AND New_Stock IS NULL;

INSERT INTO ProductHistory
    (Prod_ID, Action, Who_Emp_ID, When_At, Old_Stock, New_Stock)
VALUES
 (4, 'UPDATE', 129353, '2026-03-01 11:32:00',  0, 10);   -- restock by employee

-- =========================================================
-- PRODUCT HISTORY - STOCK CHANGES (every order item + returns)
-- Customer actions carry Order_ID; verbatim from team table.
-- =========================================================
INSERT INTO ProductHistory
    (Prod_ID, Action, Who_Cust_ID, Order_ID, When_At, Old_Stock, New_Stock)
VALUES
 -- Order 1 (eadopter buys 5 Lego)
 (4,     'UPDATE', 1,       1, '2026-03-02 09:00:00', 10,  5),
 -- Order 2 (glamer buys 1 Lego, CANCELLED -> return logged separately)
 (4,     'UPDATE', 9998111, 2, '2026-03-07 10:37:00',  5,  4),
 -- Order 2 return
 (4,     'UPDATE', 9998111, 2, '2026-03-08 11:31:00',  4,  5),
 -- Order 3 (iknow buys 2 Lego + 1 Barbenheimer)
 (4,     'UPDATE', 7280000, 3, '2026-03-12 11:47:00',  5,  3),
 (6,     'UPDATE', 7280000, 3, '2026-03-12 11:47:00', 20, 19),
 -- Order 4 (glamer buys 2 Lego + 3 Ninja)
 (4,     'UPDATE', 9998111, 4, '2026-03-23 08:43:00',  3,  1),
 (5,     'UPDATE', 9998111, 4, '2026-03-23 08:43:00',  5,  2),
 -- Order 5 (eadopter buys 2 Ninja + 3 coal)
 (5,     'UPDATE', 1,       5, '2026-04-05 15:12:00',  2,  0),
 (2,     'UPDATE', 1,       5, '2026-04-05 15:12:00',23003,23000),
 -- Order 6 (iknow buys 100 cereal + 1 eggs)
 (1,     'UPDATE', 7280000, 6, '2026-04-07 07:14:00',53100,53000),
 (88888, 'UPDATE', 7280000, 6, '2026-04-07 07:14:00',  7,  6),
 -- Order 7 (glamer buys 1000 cereal + 1000 coal)
 (1,     'UPDATE', 9998111, 7, '2026-04-09 09:26:00',53000,52000),
 (2,     'UPDATE', 9998111, 7, '2026-04-09 09:26:00',23000,22000),
 -- Order 8 (iknow buys 2000 cereal + 2000 coal + 1 banana)
 (1,     'UPDATE', 7280000, 8, '2026-04-16 12:32:00',52000,50000),
 (2,     'UPDATE', 7280000, 8, '2026-04-16 12:32:00',22000,20000),
 (99999, 'UPDATE', 7280000, 8, '2026-04-16 12:32:00',  2,  1),
 -- Order 9 (iknow buys 20000 coal)
 (2,     'UPDATE', 7280000, 9, '2026-04-23 17:56:00',20000,    0),
 -- Order 10 (eadopter buys 50000 cereal)
 (1,     'UPDATE', 1,      10, '2026-05-03 06:23:00',50000,    0);

-- =========================================================
-- SHOPPING CARTS
-- eadopter (1): cereal + coal
-- iknow (7280000): cereal + coal
-- glamer (9998111): empty
-- =========================================================
INSERT INTO CartItem (Cust_ID, Prod_ID, Temp_Quantity) VALUES
 (1,     1, 1),
 (1,     2, 1),
 (7280000, 1, 1),
 (7280000, 2, 1);

-- =========================================================
-- RECONCILE current stock to last history New_Stock
-- (keeps Product.Real_Quant consistent with history's final state)
-- =========================================================
UPDATE Product p
SET Real_Quant = (
    SELECT h.New_Stock
    FROM ProductHistory h
    WHERE h.Prod_ID = p.Prod_ID AND h.New_Stock IS NOT NULL
    ORDER BY h.When_At DESC, h.History_ID DESC
    LIMIT 1
);

-- =========================================================
-- VERIFY
-- =========================================================
SET @reset_sample_data = NULL;
SET FOREIGN_KEY_CHECKS = 1;

SELECT * FROM Employee;
SELECT * FROM Customer;
SELECT * FROM Category;
SELECT * FROM Product;
SELECT * FROM `Order`;
SELECT * FROM OrderItem;
SELECT * FROM ProductHistory ORDER BY History_ID;
SELECT * FROM CartItem;
