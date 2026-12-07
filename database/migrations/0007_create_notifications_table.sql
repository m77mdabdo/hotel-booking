-- In-app notifications (the bell). Emails are sent separately through the queue.
CREATE TABLE notifications (
    id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    BIGINT UNSIGNED NOT NULL,
    type       VARCHAR(60)     NOT NULL,
    title      VARCHAR(160)    NOT NULL,
    body       VARCHAR(500)    NOT NULL,
    url        VARCHAR(255)    NULL,
    read_at    DATETIME        NULL,
    created_at DATETIME        NOT NULL,
    INDEX idx_notifications_user_unread (user_id, read_at, id),
    INDEX idx_notifications_user (user_id, id),
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
