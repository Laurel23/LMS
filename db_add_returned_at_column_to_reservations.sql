ALTER TABLE reservations
ADD COLUMN returned_at DATETIME NULL AFTER status;
