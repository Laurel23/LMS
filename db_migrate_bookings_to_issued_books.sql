-- Migration script to migrate data from bookings and reservations tables to issued_books table

-- Insert issued books from reservations with status 'Issued'
INSERT INTO issued_books (student_id, book_id, issue_date, return_date, source, issued_via_booking)
SELECT s.id, r.book_id, r.reservation_date, NULL, 'bookings', 1
FROM reservations r
JOIN students s ON s.email = r.student_email
WHERE r.status = 'Issued'
AND NOT EXISTS (
    SELECT 1 FROM issued_books ib WHERE ib.student_id = s.id AND ib.book_id = r.book_id AND ib.return_date IS NULL
);

-- Optional: Clean up bookings table if redundant
-- DROP TABLE IF EXISTS bookings;

-- Optional: Update reservations status to 'Returned' where issued_books have return_date set
UPDATE reservations r
JOIN students s ON s.email = r.student_email
JOIN issued_books ib ON ib.student_id = s.id AND ib.book_id = r.book_id
SET r.status = 'Returned'
WHERE ib.return_date IS NOT NULL AND r.status = 'Issued';
