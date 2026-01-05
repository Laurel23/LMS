-- SQL script to create borrow_history table in library_db database

CREATE TABLE IF NOT EXISTS borrow_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    book_id INT NOT NULL,
    student_email VARCHAR(255) NOT NULL,
    borrowed_date DATETIME NOT NULL,
    returned_date DATETIME DEFAULT NULL,
    status VARCHAR(50) DEFAULT 'borrowed',
    FOREIGN KEY (book_id) REFERENCES books(id),
    INDEX idx_student_email (student_email)
);
