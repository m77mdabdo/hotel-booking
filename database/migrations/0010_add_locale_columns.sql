-- Bilingual platform (English / Arabic).
-- users.locale: language for emails and the default UI language after sign-in.
-- notifications.params: values for the translatable title/body, so each reader sees their language.
ALTER TABLE users ADD COLUMN locale CHAR(2) NOT NULL DEFAULT 'en' AFTER role;
ALTER TABLE notifications ADD COLUMN params JSON NULL AFTER body;
