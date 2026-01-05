-- SQL script to create the reservations table

CREATE TABLE IF NOT EXISTS reservations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_name VARCHAR(255) NOT NULL,
    student_email VARCHAR(255) NOT NULL,
    book_id INT NOT NULL,
    status VARCHAR(50) NOT NULL DEFAULT 'booked',
    reservation_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (book_id) REFERENCES books(id),
    FOREIGN KEY (student_email) REFERENCES students(email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
