-- =====================================================================================================================
-- Fix product GST rates saved as fractions (0.18 instead of 18).
--
-- Why: a GST % column formatted as a percentage in Excel stores 18% as 0.18, and the old bulk upload saved that raw
-- value. The app reads gst_pct as a whole-number percentage, so 0.18 meant 0.18% and plans showed almost no GST.
-- The upload and the product form now only accept the GST slabs 0, 5, 12, 18, 28 and 40 (App\Support\Gst::RATES);
-- this script brings existing rows in line with that.
--
-- What it changes: products.gst_pct only, and only where the rate is between 0 and 1 and x100 is a GST slab
-- (0.05 -> 5, 0.12 -> 12, 0.18 -> 18, 0.28 -> 28, 0.40 -> 40). Nothing else is touched.
-- What it does NOT change: orders.gst_amount and credit_notes.gst_amount. Those are invoices already issued; step 6
-- only lists orders whose GST looks too low so they can be reviewed by Finance.
--
-- How to run (MySQL 8):
--   mysql -u <user> -p <database> < fix_gst_fraction_rates.sql
-- or paste it into HeidiSQL / phpMyAdmin with the right database selected. It is safe to run more than once: a second
-- run finds nothing to change.
--
-- Note: changes made here bypass the app, so they do not appear in the admin Audit Log.
-- =====================================================================================================================


-- 1. PREVIEW: what will change (read-only).
SELECT id, sku, name, gst_pct AS current_rate, ROUND(gst_pct * 100, 2) AS new_rate
FROM products
WHERE gst_pct > 0 AND gst_pct < 1 AND ROUND(gst_pct * 100, 2) IN (5, 12, 18, 28, 40)
ORDER BY sku;


-- 2. BACKUP: a copy of every product's current rate, kept until you drop it (see step 7 to undo). Made only on the
--    first run: running the script again keeps the original copy, so undo still restores the rates from before.
CREATE TABLE IF NOT EXISTS products_gst_backup_20261217 AS
SELECT id, sku, gst_pct, updated_at, NOW() AS backed_up_at FROM products;


-- 3. UPDATE: one transaction.
START TRANSACTION;

UPDATE products
SET gst_pct = ROUND(gst_pct * 100, 2),
    updated_at = NOW()
WHERE gst_pct > 0 AND gst_pct < 1 AND ROUND(gst_pct * 100, 2) IN (5, 12, 18, 28, 40);

SELECT ROW_COUNT() AS products_updated;

COMMIT;


-- 4. CHECK: rates in use afterwards. Every rate should now be 0, 5, 12, 18, 28 or 40.
SELECT gst_pct, COUNT(*) AS products
FROM products
GROUP BY gst_pct
ORDER BY gst_pct;


-- 5. STILL WRONG: products this script could not fix safely (a rate that is not a GST slab, e.g. 15 or 0.15, or
--    no rate at all). Fix these by hand on the product's edit page; the form now only accepts the GST slabs.
SELECT id, sku, name, gst_pct
FROM products
WHERE gst_pct IS NULL OR gst_pct NOT IN (0, 5, 12, 18, 28, 40)
ORDER BY sku;


-- 6. REVIEW ONLY: orders whose GST is below 1% of the taxable amount, i.e. probably billed with a fraction rate.
--    Nothing is changed; correct an issued invoice with a credit note, not by editing the order.
SELECT id, plan_id, status, taxable_amount, gst_amount,
       ROUND(gst_amount / NULLIF(taxable_amount, 0) * 100, 2) AS effective_gst_pct, created_at
FROM orders
WHERE taxable_amount > 0 AND gst_amount < taxable_amount * 0.01
ORDER BY created_at;


-- 7. UNDO (only if needed): puts every product's rate back exactly as it was before step 3.
-- UPDATE products p JOIN products_gst_backup_20261217 b ON b.id = p.id
-- SET p.gst_pct = b.gst_pct, p.updated_at = b.updated_at;

-- When you are happy with the result, remove the backup table:
-- DROP TABLE products_gst_backup_20261217;
