-- Infrastructure tables used by the core (sessions for horizontal scaling, background jobs).

CREATE TABLE sessions (
    id            VARCHAR(128) NOT NULL PRIMARY KEY,
    payload       MEDIUMTEXT   NOT NULL,
    last_activity INT UNSIGNED NOT NULL,
    INDEX idx_sessions_last_activity (last_activity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE jobs (
    id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    queue        VARCHAR(64)      NOT NULL,
    payload      MEDIUMTEXT       NOT NULL,
    attempts     TINYINT UNSIGNED NOT NULL DEFAULT 0,
    reservation  CHAR(16)         NULL,
    reserved_at  DATETIME         NULL,
    available_at DATETIME         NOT NULL,
    failed_at    DATETIME         NULL,
    last_error   TEXT             NULL,
    created_at   DATETIME         NOT NULL,
    INDEX idx_jobs_claim (queue, failed_at, available_at),
    UNIQUE KEY uq_jobs_reservation (reservation)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
