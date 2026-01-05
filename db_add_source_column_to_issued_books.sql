ALTER TABLE issued_books ADD COLUMN source ENUM('bookings', 'manual') NOT NULL DEFAULT 'manual';
