CREATE TABLE payments (
    id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id   BIGINT UNSIGNED NOT NULL,
    provider     VARCHAR(30)     NOT NULL,
    provider_ref VARCHAR(100)    NOT NULL COMMENT 'gateway order id',
    capture_ref  VARCHAR(100)    NULL COMMENT 'gateway capture id, used for refunds',
    amount       INT UNSIGNED    NOT NULL,
    currency     CHAR(3)         NOT NULL,
    status       ENUM('created', 'captured', 'failed', 'refunded') NOT NULL,
    created_at   DATETIME        NOT NULL,
    updated_at   DATETIME        NOT NULL,
    UNIQUE KEY uq_payments_provider_ref (provider, provider_ref),
    INDEX idx_payments_booking (booking_id),
    CONSTRAINT fk_payments_booking FOREIGN KEY (booking_id) REFERENCES bookings (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
