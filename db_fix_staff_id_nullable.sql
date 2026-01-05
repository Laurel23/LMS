-- Migration to make staff_id nullable in feedback table and update foreign key constraint

ALTER TABLE feedback DROP FOREIGN KEY FK_staff_id;

ALTER TABLE feedback MODIFY COLUMN staff_id INT NULL;

ALTER TABLE feedback ADD CONSTRAINT FK_staff_id FOREIGN KEY (staff_id) REFERENCES staff_users(id) ON DELETE SET NULL;
