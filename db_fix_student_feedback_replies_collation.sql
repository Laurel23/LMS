-- Fix collation conflict by setting student_reg_no column collation to utf8mb4_general_ci

ALTER TABLE student_feedback_replies
MODIFY student_reg_no VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL;
