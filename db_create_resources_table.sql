CREATE TABLE IF NOT EXISTS resources (
    id INT AUTO_INCREMENT PRIMARY KEY,
    resource_type ENUM('notes', 'past_papers', 'videos') NOT NULL,
    title VARCHAR(255) NOT NULL,
    file_path VARCHAR(255) DEFAULT NULL,
    video_url VARCHAR(255) DEFAULT NULL,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    uploaded_by INT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
