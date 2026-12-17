-- =========================================================
-- CS3425 Phase 1B: genReport.sql
-- =========================================================

-- (a) Historic prices for a given product (change :pid)
SET @pid = 3;
SELECT
    h.When_At,
    h.Action,
    h.Old_Price,
    h.New_Price
FROM ProductHistory h
WHERE h.Prod_ID = @pid
  AND (h.Old_Price IS NOT NULL OR h.New_Price IS NOT NULL)
ORDER BY h.When_At, h.History_ID;

-- (b) Highest and lowest price within a period for all products,
--     including the price in effect when the period started.
SET @start = '2026-10-01 00:00:00';
SET @end   = '2026-10-31 23:59:59';

WITH
-- price in effect at @start: latest New_Price on or before start
price_at_start AS (
  SELECT ph.Prod_ID, ph.New_Price
  FROM ProductHistory ph
  JOIN (
    SELECT Prod_ID, MAX(When_At) AS mx
    FROM ProductHistory
    WHERE New_Price IS NOT NULL AND When_At <= @start
    GROUP BY Prod_ID
  ) m ON m.Prod_ID = ph.Prod_ID AND m.mx = ph.When_At
),
-- prices introduced within the window
in_window AS (
  SELECT Prod_ID, New_Price AS Price
  FROM ProductHistory
  WHERE New_Price IS NOT NULL
    AND When_At > @start AND When_At <= @end
),
combined AS (
  SELECT Prod_ID, New_Price AS Price FROM price_at_start
  UNION ALL
  SELECT Prod_ID, Price FROM in_window
)
SELECT
  p.Prod_ID,
  p.Name,
  MIN(c.Price) AS Min_Price,
  MAX(c.Price) AS Max_Price
FROM Product p
LEFT JOIN combined c ON c.Prod_ID = p.Prod_ID
GROUP BY p.Prod_ID, p.Name
ORDER BY p.Prod_ID;

-- (c) Quantity sold per product in a time frame, excluding cancelled orders.
SET @start2 = '2026-10-01 00:00:00';
SET @end2   = '2026-11-30 23:59:59';

SELECT
  oi.Prod_ID,
  p.Name,
  SUM(oi.Quantity) AS Qty_Sold
FROM OrderItem oi
JOIN `Order` o ON o.Order_ID = oi.Order_ID
JOIN Product p ON p.Prod_ID = oi.Prod_ID
WHERE o.Status <> 'cancelled'
  AND o.Order_date BETWEEN @start2 AND @end2
GROUP BY oi.Prod_ID, p.Name
ORDER BY oi.Prod_ID;

-- (d) Products below restocking threshold and units needed.
SELECT
  Prod_ID,
  Name,
  Real_Quant,
  Sug_Quant,
  (Sug_Quant - Real_Quant) AS Qty_Needed
FROM Product
WHERE Discontinued = 0
  AND Real_Quant < Sug_Quant
ORDER BY Qty_Needed DESC;
