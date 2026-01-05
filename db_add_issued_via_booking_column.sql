ALTER TABLE issued_books
ADD COLUMN issued_via_booking BOOLEAN NOT NULL DEFAULT 0;
