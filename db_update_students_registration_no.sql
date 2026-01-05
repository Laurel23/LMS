-- Update students table to add registration_no values
UPDATE students SET registration_no = CONCAT('REG', LPAD(id, 4, '0')) WHERE registration_no IS NULL OR registration_no = '';
