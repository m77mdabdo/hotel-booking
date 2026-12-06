-- Messages sent from the public contact page; read by the platform team in the admin area.
CREATE TABLE contact_messages (
    id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100)  NOT NULL,
    email      VARCHAR(190)  NOT NULL,
    topic      ENUM('booking', 'partner', 'billing', 'other') NOT NULL,
    reference  CHAR(10)      NULL,
    message    VARCHAR(3000) NOT NULL,
    user_id    BIGINT UNSIGNED NULL,
    ip         VARCHAR(45)   NOT NULL,
    handled_at DATETIME      NULL,
    created_at DATETIME      NOT NULL,
    INDEX idx_contact_messages_open (handled_at, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
