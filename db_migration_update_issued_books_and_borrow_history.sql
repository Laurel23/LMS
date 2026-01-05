-- Migration to change issue_date and return_date columns to DATETIME in issued_books and borrow_history tables

ALTER TABLE issued_books 
MODIFY COLUMN issue_date DATETIME NOT NULL,
MODIFY COLUMN return_date DATETIME NULL;

ALTER TABLE borrow_history 
MODIFY COLUMN borrowed_date DATETIME NOT NULL,
MODIFY COLUMN returned_date DATETIME NULL;

-- Optional: Remove status column from borrow_history if you want to derive it from returned_date
-- ALTER TABLE borrow_history DROP COLUMN status;

-- Add unique index to prevent duplicate active borrowings of the same book
CREATE UNIQUE INDEX idx_unique_active_borrowing 
ON issued_books(book_id) 
WHERE return_date IS NULL;
