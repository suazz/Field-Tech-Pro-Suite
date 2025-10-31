-- Clean up duplicate SST and Lock Tracker rows
-- Run this since the UNIQUE constraint already exists

-- Clean up SST Tracker duplicates (keeps most recent)
DELETE t1 FROM sst_tracker t1
INNER JOIN sst_tracker t2 
WHERE t1.user_id = t2.user_id 
  AND t1.customer_name = t2.customer_name
  AND t1.id < t2.id;

-- Clean up Lock Tracker duplicates (keeps most recent)
DELETE t1 FROM lock_tracker t1
INNER JOIN lock_tracker t2 
WHERE t1.user_id = t2.user_id 
  AND t1.customer_name = t2.customer_name
  AND t1.id < t2.id;

-- Check results (optional - see how many rows remain)
SELECT 'SST Tracker rows:' as info, COUNT(*) as count FROM sst_tracker;
SELECT 'Lock Tracker rows:' as info, COUNT(*) as count FROM lock_tracker;

