-- Outgoing webhooks: hotels subscribe their own systems (PMS, channel manager) to booking events.
CREATE TABLE hotel_webhooks (
    id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    hotel_id   BIGINT UNSIGNED NOT NULL,
    url        VARCHAR(500)    NOT NULL,
    secret     CHAR(64)        NOT NULL,
    events     VARCHAR(255)    NOT NULL,
    is_active  TINYINT(1)      NOT NULL DEFAULT 1,
    created_at DATETIME        NOT NULL,
    updated_at DATETIME        NOT NULL,
    INDEX idx_hotel_webhooks_hotel (hotel_id, is_active),
    CONSTRAINT fk_hotel_webhooks_hotel FOREIGN KEY (hotel_id) REFERENCES hotels (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE webhook_deliveries (
    id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    webhook_id    BIGINT UNSIGNED NOT NULL,
    event         VARCHAR(60)     NOT NULL,
    payload       MEDIUMTEXT      NOT NULL,
    status        ENUM('pending', 'delivered', 'failed') NOT NULL DEFAULT 'pending',
    response_code SMALLINT UNSIGNED NULL,
    attempts      TINYINT UNSIGNED NOT NULL DEFAULT 0,
    last_error    VARCHAR(500)    NULL,
    created_at    DATETIME        NOT NULL,
    delivered_at  DATETIME        NULL,
    INDEX idx_webhook_deliveries_webhook (webhook_id, id),
    CONSTRAINT fk_webhook_deliveries_webhook FOREIGN KEY (webhook_id) REFERENCES hotel_webhooks (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
