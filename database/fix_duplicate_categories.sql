-- Fix duplicate categories in the database
-- This script removes duplicate category names and keeps only the one with the lowest ID

-- Step 1: Create a temporary table with unique categories
CREATE TEMPORARY TABLE temp_unique_categories AS
SELECT MIN(category_id) as category_id, category_name
FROM categories
GROUP BY category_name;

-- Step 2: Delete all categories that are not in the temporary table
DELETE FROM categories
WHERE category_id NOT IN (SELECT category_id FROM temp_unique_categories);

-- Step 3: Drop the temporary table
DROP TEMPORARY TABLE temp_unique_categories;

-- Verify the result
SELECT * FROM categories ORDER BY category_name;
