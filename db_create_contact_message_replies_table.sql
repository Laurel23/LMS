-- SQL script to create contact_message_replies table

CREATE TABLE IF NOT EXISTS contact_message_replies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    contact_message_id INT NOT NULL,
    reply_message TEXT NOT NULL,
    staff_id INT NOT NULL,
    replied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (contact_message_id) REFERENCES contact_messages(id) ON DELETE CASCADE,
    FOREIGN KEY (staff_id) REFERENCES staff_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
