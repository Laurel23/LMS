CREATE TABLE IF NOT EXISTS staff_reminders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_reg_no VARCHAR(50) NOT NULL,
    staff_id INT NOT NULL,
    reminder_message TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (staff_id) REFERENCES staff_users(id),
    FOREIGN KEY (student_reg_no) REFERENCES users(registration_no)
);
