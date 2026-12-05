-- A hotel is a tenant. Staff access is granted per hotel through hotel_staff.

CREATE TABLE hotels (
    id             BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    owner_id       BIGINT UNSIGNED NOT NULL,
    name           VARCHAR(150)    NOT NULL,
    slug           VARCHAR(170)    NOT NULL,
    city           VARCHAR(100)    NOT NULL,
    country        VARCHAR(100)    NOT NULL DEFAULT 'Saudi Arabia',
    address        VARCHAR(255)    NOT NULL,
    description    TEXT            NOT NULL,
    star_rating    TINYINT UNSIGNED NOT NULL DEFAULT 3,
    cover_image    VARCHAR(255)    NULL,
    phone          VARCHAR(30)     NULL,
    email          VARCHAR(190)    NULL,
    check_in_time  TIME            NOT NULL DEFAULT '15:00:00',
    check_out_time TIME            NOT NULL DEFAULT '12:00:00',
    currency       CHAR(3)         NOT NULL DEFAULT 'SAR',
    free_cancellation_hours SMALLINT UNSIGNED NOT NULL DEFAULT 24,
    status         ENUM('pending', 'active', 'suspended') NOT NULL DEFAULT 'pending',
    created_at     DATETIME        NOT NULL,
    updated_at     DATETIME        NOT NULL,
    UNIQUE KEY uq_hotels_slug (slug),
    INDEX idx_hotels_status_city (status, city, id),
    INDEX idx_hotels_owner (owner_id),
    CONSTRAINT fk_hotels_owner FOREIGN KEY (owner_id) REFERENCES users (id),
    CONSTRAINT chk_hotels_stars CHECK (star_rating BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE hotel_staff (
    hotel_id   BIGINT UNSIGNED NOT NULL,
    user_id    BIGINT UNSIGNED NOT NULL,
    role       ENUM('owner', 'manager', 'receptionist') NOT NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (hotel_id, user_id),
    INDEX idx_hotel_staff_user (user_id),
    CONSTRAINT fk_staff_hotel FOREIGN KEY (hotel_id) REFERENCES hotels (id) ON DELETE CASCADE,
    CONSTRAINT fk_staff_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE amenities (
    id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50)  NOT NULL,
    name VARCHAR(100) NOT NULL,
    UNIQUE KEY uq_amenities_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE room_types (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    hotel_id    BIGINT UNSIGNED NOT NULL,
    name        VARCHAR(120)    NOT NULL,
    description TEXT            NOT NULL,
    max_guests  TINYINT UNSIGNED NOT NULL,
    beds        VARCHAR(80)     NOT NULL,
    size_sqm    SMALLINT UNSIGNED NULL,
    view        VARCHAR(60)     NULL,
    base_price  INT UNSIGNED    NOT NULL COMMENT 'per night, minor units',
    image       VARCHAR(255)    NULL,
    is_active   TINYINT(1)      NOT NULL DEFAULT 1,
    created_at  DATETIME        NOT NULL,
    updated_at  DATETIME        NOT NULL,
    INDEX idx_room_types_hotel (hotel_id, is_active, base_price),
    CONSTRAINT fk_room_types_hotel FOREIGN KEY (hotel_id) REFERENCES hotels (id) ON DELETE CASCADE,
    CONSTRAINT chk_room_types_guests CHECK (max_guests BETWEEN 1 AND 20)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE room_type_amenity (
    room_type_id BIGINT UNSIGNED NOT NULL,
    amenity_id   INT UNSIGNED    NOT NULL,
    PRIMARY KEY (room_type_id, amenity_id),
    INDEX idx_rta_amenity (amenity_id),
    CONSTRAINT fk_rta_room_type FOREIGN KEY (room_type_id) REFERENCES room_types (id) ON DELETE CASCADE,
    CONSTRAINT fk_rta_amenity FOREIGN KEY (amenity_id) REFERENCES amenities (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE rooms (
    id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    hotel_id     BIGINT UNSIGNED NOT NULL,
    room_type_id BIGINT UNSIGNED NOT NULL,
    number       VARCHAR(20)     NOT NULL,
    floor        SMALLINT        NULL,
    status       ENUM('available', 'maintenance', 'inactive') NOT NULL DEFAULT 'available',
    created_at   DATETIME        NOT NULL,
    updated_at   DATETIME        NOT NULL,
    UNIQUE KEY uq_rooms_hotel_number (hotel_id, number),
    INDEX idx_rooms_type_status (room_type_id, status),
    CONSTRAINT fk_rooms_hotel FOREIGN KEY (hotel_id) REFERENCES hotels (id) ON DELETE CASCADE,
    CONSTRAINT fk_rooms_type FOREIGN KEY (room_type_id) REFERENCES room_types (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO amenities (code, name) VALUES
    ('wifi', 'Free Wi-Fi'),
    ('breakfast', 'Breakfast included'),
    ('parking', 'Free parking'),
    ('pool', 'Swimming pool'),
    ('gym', 'Fitness center'),
    ('ac', 'Air conditioning'),
    ('tv', 'Smart TV'),
    ('minibar', 'Minibar'),
    ('workspace', 'Work desk'),
    ('view', 'City view'),
    ('kitchen', 'Kitchenette'),
    ('spa', 'Spa access');
