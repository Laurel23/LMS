UPDATE issued_books ib
JOIN reservations r ON ib.student_id = (SELECT id FROM students WHERE email = r.student_email LIMIT 1)
  AND ib.book_id = r.book_id
SET ib.source = 'bookings'
WHERE r.status = 'Issued' AND (ib.source IS NULL OR ib.source = 'manual');
