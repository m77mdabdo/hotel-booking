-- Photo gallery (ordered list of image URLs or upload paths) and "what stands out" highlights per hotel.
-- highlights: list of {icon, title, title_ar, text, text_ar}
ALTER TABLE hotels
    ADD COLUMN gallery    JSON NULL AFTER cover_image,
    ADD COLUMN highlights JSON NULL AFTER gallery;
