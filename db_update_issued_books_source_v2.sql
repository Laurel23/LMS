UPDATE issued_books ib
JOIN students s ON ib.student_id = s.id
JOIN reservations r ON s.email = r.student_email AND ib.book_id = r.book_id
SET ib.source = 'bookings'
WHERE r.status = 'Issued' AND (ib.source IS NULL OR ib.source = 'manual');
