ALTER TABLE feedback_replies
ADD COLUMN is_staff_only TINYINT(1) NOT NULL DEFAULT 0 AFTER replied_at;
