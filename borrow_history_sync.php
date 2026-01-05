<?php
session_start();
include 'connection.php';

// 1. Insert from RESERVATIONS (issued & returned) with signature_hash to avoid duplicates
$insert_from_reservations = "
REPLACE INTO borrow_history (book_id, student_email, borrowed_date, returned_date, status, signature_hash)
SELECT 
    r.book_id,
    r.student_email,
    r.reservation_date,
    CASE WHEN r.status = 'Returned' THEN r.returned_at ELSE NULL END,
    CASE WHEN r.status = 'Issued' THEN 'Issued' ELSE 'Returned' END,
    SHA2(CONCAT(r.book_id, r.student_email, r.reservation_date), 256)
FROM reservations r
WHERE r.status IN ('Issued', 'Returned')
";
mysqli_query($db, $insert_from_reservations);

// 2. Insert from ISSUED_BOOKS (issued & returned) with signature_hash to avoid duplicates
$insert_from_issued = "
REPLACE INTO borrow_history (book_id, student_email, borrowed_date, returned_date, status, signature_hash)
SELECT 
    ib.book_id,
    s.email,
    ib.issue_date,
    ib.return_date,
    CASE WHEN ib.return_date IS NULL THEN 'Issued' ELSE 'Returned' END,
    SHA2(CONCAT(ib.book_id, s.email, ib.issue_date), 256)
FROM issued_books ib
JOIN students s ON ib.student_id = s.id
";
mysqli_query($db, $insert_from_issued);

echo "✅ Borrow history sync complete with signature hash deduplication.";
?>
