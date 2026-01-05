-- SQL script to create the issued_books table to track currently issued books

CREATE TABLE IF NOT EXISTS issued_books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    book_id INT NOT NULL,
    issue_date DATETIME NOT NULL,
    return_date DATETIME DEFAULT NULL,
    source VARCHAR(50) DEFAULT NULL,
    issued_via_booking TINYINT(1) DEFAULT 0,
    FOREIGN KEY (student_id) REFERENCES students(id),
    FOREIGN KEY (book_id) REFERENCES books(id),
    UNIQUE KEY unique_active_issue (book_id, student_id, return_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- This table tracks books currently issued to students.
-- The unique key ensures a student cannot have multiple active issues of the same book.
