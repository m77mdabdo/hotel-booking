-- Destinations (cities and regions) for the map and destination pages; hotel location and
-- an extended 1–7 star scale ("6-star" and "7-star" are market categories above the official 5).

CREATE TABLE destinations (
    id             BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug           VARCHAR(80)   NOT NULL,
    name           VARCHAR(80)   NOT NULL,
    region         VARCHAR(80)   NOT NULL,
    latitude       DECIMAL(9, 6) NOT NULL,
    longitude      DECIMAL(9, 6) NOT NULL,
    image          VARCHAR(255)  NULL,
    tagline        VARCHAR(160)  NOT NULL,
    tagline_ar     VARCHAR(160)  NULL,
    description    TEXT          NOT NULL,
    description_ar TEXT          NULL,
    highlights     JSON          NULL,
    sort           SMALLINT      NOT NULL DEFAULT 0,
    UNIQUE KEY uq_destinations_slug (slug),
    UNIQUE KEY uq_destinations_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE hotels DROP CONSTRAINT chk_hotels_stars;

ALTER TABLE hotels
    ADD COLUMN name_ar        VARCHAR(150)  NULL AFTER name,
    ADD COLUMN description_ar TEXT          NULL AFTER description,
    ADD COLUMN district       VARCHAR(100)  NULL AFTER city,
    ADD COLUMN latitude       DECIMAL(9, 6) NULL AFTER district,
    ADD COLUMN longitude      DECIMAL(9, 6) NULL AFTER latitude,
    ADD CONSTRAINT chk_hotels_stars CHECK (star_rating BETWEEN 1 AND 7),
    ADD INDEX idx_hotels_city_status_stars (city, status, star_rating);

ALTER TABLE room_types ADD COLUMN name_ar VARCHAR(100) NULL AFTER name;
