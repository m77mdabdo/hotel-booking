CREATE TABLE audit_logs (
    id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    actor_id     BIGINT UNSIGNED NULL,
    hotel_id     BIGINT UNSIGNED NULL,
    action       VARCHAR(60)     NOT NULL,
    subject_type VARCHAR(40)     NOT NULL,
    subject_id   BIGINT UNSIGNED NOT NULL,
    meta         TEXT            NULL,
    created_at   DATETIME        NOT NULL,
    INDEX idx_audit_hotel (hotel_id, id),
    INDEX idx_audit_subject (subject_type, subject_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
