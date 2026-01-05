ALTER TABLE feedback
ADD COLUMN parent_feedback_id INT NULL AFTER id,
ADD FOREIGN KEY (parent_feedback_id) REFERENCES feedback(id) ON DELETE CASCADE;
