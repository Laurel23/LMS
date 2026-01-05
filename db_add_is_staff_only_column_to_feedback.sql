ALTER TABLE feedback
ADD COLUMN is_staff_only TINYINT(1) NOT NULL DEFAULT 0 AFTER submitted_at;
