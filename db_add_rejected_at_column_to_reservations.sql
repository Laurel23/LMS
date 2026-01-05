ALTER TABLE reservations
ADD COLUMN rejected_at DATETIME NULL AFTER status;
