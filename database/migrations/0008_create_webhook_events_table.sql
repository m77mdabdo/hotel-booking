-- Inbound webhooks from payment providers. UNIQUE(provider, event_id) makes redelivered events no-ops.
CREATE TABLE webhook_events (
    id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    provider     VARCHAR(30)     NOT NULL,
    event_id     VARCHAR(120)    NOT NULL,
    event_type   VARCHAR(80)     NOT NULL,
    payload      MEDIUMTEXT      NOT NULL,
    status       ENUM('received', 'processed', 'ignored', 'failed') NOT NULL DEFAULT 'received',
    attempts     TINYINT UNSIGNED NOT NULL DEFAULT 0,
    last_error   VARCHAR(1000)   NULL,
    received_at  DATETIME        NOT NULL,
    processed_at DATETIME        NULL,
    UNIQUE KEY uq_webhook_events_provider_event (provider, event_id),
    INDEX idx_webhook_events_status (status, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
