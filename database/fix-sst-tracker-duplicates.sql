-- Fix SST Tracker and Lock Tracker duplicate data issue
-- This adds UNIQUE constraints so ON DUPLICATE KEY UPDATE works correctly

-- STEP 1: Remove duplicate records (keep only the most recent one for each user+customer)
-- For SST Tracker
DELETE t1 FROM sst_tracker t1
INNER JOIN sst_tracker t2 
WHERE t1.user_id = t2.user_id 
  AND t1.customer_name = t2.customer_name
  AND t1.id < t2.id;

-- For Lock Tracker  
DELETE t1 FROM lock_tracker t1
INNER JOIN lock_tracker t2 
WHERE t1.user_id = t2.user_id 
  AND t1.customer_name = t2.customer_name
  AND t1.id < t2.id;

-- STEP 2: Add UNIQUE constraints to prevent duplicates
-- For SST Tracker
ALTER TABLE sst_tracker
ADD UNIQUE KEY unique_user_customer (user_id, customer_name);

-- For Lock Tracker
ALTER TABLE lock_tracker
ADD UNIQUE KEY unique_user_customer (user_id, customer_name);

-- Done! Now ON DUPLICATE KEY UPDATE will work correctly

