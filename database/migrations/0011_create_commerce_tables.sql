-- Commerce: add-on services, promo codes, loyalty points, guest reviews and VAT invoices.
-- Amounts are in minor units (halalas), like the rest of the schema.

ALTER TABLE hotels
    ADD COLUMN legal_name   VARCHAR(150)     NULL AFTER email,
    ADD COLUMN vat_number   CHAR(15)         NULL AFTER legal_name,
    ADD COLUMN rating_avg   DECIMAL(3, 2)    NULL AFTER vat_number,
    ADD COLUMN rating_count INT UNSIGNED     NOT NULL DEFAULT 0 AFTER rating_avg;

-- total_amount stays the amount to pay; the parts below explain it on the booking page and the invoice.
ALTER TABLE bookings
    ADD COLUMN room_amount     INT UNSIGNED NOT NULL DEFAULT 0 AFTER nightly_rate,
    ADD COLUMN extras_amount   INT UNSIGNED NOT NULL DEFAULT 0 AFTER room_amount,
    ADD COLUMN discount_amount INT UNSIGNED NOT NULL DEFAULT 0 AFTER extras_amount,
    ADD COLUMN points_redeemed INT UNSIGNED NOT NULL DEFAULT 0 AFTER discount_amount,
    ADD COLUMN points_amount   INT UNSIGNED NOT NULL DEFAULT 0 AFTER points_redeemed,
    ADD COLUMN promo_code      VARCHAR(40)  NULL AFTER points_amount,
    ADD COLUMN company_name    VARCHAR(150) NULL AFTER special_requests,
    ADD COLUMN company_vat     CHAR(15)     NULL AFTER company_name,
    ADD COLUMN group_reference CHAR(10)     NULL AFTER reference,
    ADD INDEX idx_bookings_group (group_reference);

UPDATE bookings SET room_amount = total_amount WHERE room_amount = 0;

CREATE TABLE hotel_extras (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    hotel_id    BIGINT UNSIGNED NOT NULL,
    name        VARCHAR(80)     NOT NULL,
    description VARCHAR(200)    NULL,
    price       INT UNSIGNED    NOT NULL,
    pricing     ENUM('per_stay', 'per_night', 'per_guest', 'per_guest_night') NOT NULL,
    is_active   TINYINT(1)      NOT NULL DEFAULT 1,
    created_at  DATETIME        NOT NULL,
    updated_at  DATETIME        NOT NULL,
    INDEX idx_hotel_extras_hotel (hotel_id, is_active),
    CONSTRAINT fk_hotel_extras_hotel FOREIGN KEY (hotel_id) REFERENCES hotels (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- A snapshot: later price or name changes never alter an existing booking.
CREATE TABLE booking_extras (
    id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id BIGINT UNSIGNED NOT NULL,
    extra_id   BIGINT UNSIGNED NULL,
    name       VARCHAR(80)     NOT NULL,
    pricing    VARCHAR(20)     NOT NULL,
    unit_price INT UNSIGNED    NOT NULL,
    quantity   SMALLINT UNSIGNED NOT NULL,
    amount     INT UNSIGNED    NOT NULL,
    INDEX idx_booking_extras_booking (booking_id),
    CONSTRAINT fk_booking_extras_booking FOREIGN KEY (booking_id) REFERENCES bookings (id) ON DELETE CASCADE,
    CONSTRAINT fk_booking_extras_extra FOREIGN KEY (extra_id) REFERENCES hotel_extras (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- hotel_id NULL = platform-wide code (created by the platform team).
CREATE TABLE promo_codes (
    id                BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    hotel_id          BIGINT UNSIGNED NULL,
    code              VARCHAR(40)     NOT NULL,
    description       VARCHAR(150)    NULL,
    discount_type     ENUM('percent', 'fixed') NOT NULL,
    discount_value    INT UNSIGNED    NOT NULL,
    max_discount      INT UNSIGNED    NULL,
    min_nights        TINYINT UNSIGNED NOT NULL DEFAULT 1,
    starts_on         DATE            NULL,
    ends_on           DATE            NULL,
    max_uses          INT UNSIGNED    NULL,
    max_uses_per_user INT UNSIGNED    NULL,
    uses              INT UNSIGNED    NOT NULL DEFAULT 0,
    is_active         TINYINT(1)      NOT NULL DEFAULT 1,
    created_by        BIGINT UNSIGNED NULL,
    created_at        DATETIME        NOT NULL,
    updated_at        DATETIME        NOT NULL,
    UNIQUE KEY uq_promo_codes_code (code),
    INDEX idx_promo_codes_hotel (hotel_id),
    CONSTRAINT fk_promo_codes_hotel FOREIGN KEY (hotel_id) REFERENCES hotels (id) ON DELETE CASCADE,
    CONSTRAINT chk_promo_percent CHECK (discount_type <> 'percent' OR discount_value BETWEEN 1 AND 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE promo_redemptions (
    id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    promo_code_id BIGINT UNSIGNED NOT NULL,
    booking_id    BIGINT UNSIGNED NOT NULL,
    user_id       BIGINT UNSIGNED NOT NULL,
    amount        INT UNSIGNED    NOT NULL,
    created_at    DATETIME        NOT NULL,
    released_at   DATETIME        NULL,
    UNIQUE KEY uq_promo_redemptions_booking (booking_id),
    INDEX idx_promo_redemptions_user (promo_code_id, user_id),
    CONSTRAINT fk_promo_redemptions_code FOREIGN KEY (promo_code_id) REFERENCES promo_codes (id) ON DELETE CASCADE,
    CONSTRAINT fk_promo_redemptions_booking FOREIGN KEY (booking_id) REFERENCES bookings (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE loyalty_accounts (
    user_id         BIGINT UNSIGNED PRIMARY KEY,
    balance         INT UNSIGNED NOT NULL DEFAULT 0,
    lifetime_earned INT UNSIGNED NOT NULL DEFAULT 0,
    updated_at      DATETIME     NOT NULL,
    CONSTRAINT fk_loyalty_accounts_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One row per movement; (booking_id, type) is unique so a retried event never pays twice.
CREATE TABLE loyalty_transactions (
    id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    BIGINT UNSIGNED NOT NULL,
    booking_id BIGINT UNSIGNED NULL,
    type       ENUM('earn', 'redeem', 'refund', 'reverse') NOT NULL,
    points     INT             NOT NULL,
    created_at DATETIME        NOT NULL,
    UNIQUE KEY uq_loyalty_booking_type (booking_id, type),
    INDEX idx_loyalty_user (user_id, id),
    CONSTRAINT fk_loyalty_transactions_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Only a guest who completed the stay can review it, once per booking.
CREATE TABLE reviews (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id  BIGINT UNSIGNED NOT NULL,
    hotel_id    BIGINT UNSIGNED NOT NULL,
    user_id     BIGINT UNSIGNED NOT NULL,
    rating      TINYINT UNSIGNED NOT NULL,
    cleanliness TINYINT UNSIGNED NOT NULL,
    service     TINYINT UNSIGNED NOT NULL,
    location    TINYINT UNSIGNED NOT NULL,
    value       TINYINT UNSIGNED NOT NULL,
    title       VARCHAR(120)    NOT NULL,
    body        VARCHAR(2000)   NOT NULL,
    reply       VARCHAR(1000)   NULL,
    replied_at  DATETIME        NULL,
    is_hidden   TINYINT(1)      NOT NULL DEFAULT 0,
    created_at  DATETIME        NOT NULL,
    updated_at  DATETIME        NOT NULL,
    UNIQUE KEY uq_reviews_booking (booking_id),
    INDEX idx_reviews_hotel (hotel_id, is_hidden, id),
    CONSTRAINT fk_reviews_booking FOREIGN KEY (booking_id) REFERENCES bookings (id) ON DELETE CASCADE,
    CONSTRAINT fk_reviews_hotel FOREIGN KEY (hotel_id) REFERENCES hotels (id) ON DELETE CASCADE,
    CONSTRAINT chk_reviews_rating CHECK (rating BETWEEN 1 AND 5 AND cleanliness BETWEEN 1 AND 5 AND service BETWEEN 1 AND 5
        AND location BETWEEN 1 AND 5 AND value BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tax invoices and credit notes. Numbers are sequential per hotel without gaps (invoice_sequences row lock).
CREATE TABLE invoice_sequences (
    hotel_id    BIGINT UNSIGNED PRIMARY KEY,
    last_number INT UNSIGNED NOT NULL DEFAULT 0,
    CONSTRAINT fk_invoice_sequences_hotel FOREIGN KEY (hotel_id) REFERENCES hotels (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE invoices (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    hotel_id    BIGINT UNSIGNED NOT NULL,
    booking_id  BIGINT UNSIGNED NOT NULL,
    type        ENUM('invoice', 'credit_note') NOT NULL,
    number      VARCHAR(30)     NOT NULL,
    related_id  BIGINT UNSIGNED NULL,
    seller_name VARCHAR(150)    NOT NULL,
    seller_vat  CHAR(15)        NULL,
    seller_address VARCHAR(255) NOT NULL,
    buyer_name  VARCHAR(150)    NOT NULL,
    buyer_vat   CHAR(15)        NULL,
    line_items  JSON            NOT NULL,
    subtotal    INT UNSIGNED    NOT NULL,
    vat         INT UNSIGNED    NOT NULL,
    total       INT UNSIGNED    NOT NULL,
    currency    CHAR(3)         NOT NULL,
    issued_at   DATETIME        NOT NULL,
    UNIQUE KEY uq_invoices_number (hotel_id, number),
    UNIQUE KEY uq_invoices_booking_type (booking_id, type),
    INDEX idx_invoices_hotel (hotel_id, id),
    CONSTRAINT fk_invoices_hotel FOREIGN KEY (hotel_id) REFERENCES hotels (id),
    CONSTRAINT fk_invoices_booking FOREIGN KEY (booking_id) REFERENCES bookings (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
