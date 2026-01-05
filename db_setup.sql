-- For the cart (books a student has added)
CREATE TABLE IF NOT EXISTS cart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_email VARCHAR(255),
    book_id INT,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- For booked/borrowed books
CREATE TABLE IF NOT EXISTS bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_email VARCHAR(255),
    book_id INT,
    status ENUM('booked', 'borrowed', 'returned') DEFAULT 'booked',
    booked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
