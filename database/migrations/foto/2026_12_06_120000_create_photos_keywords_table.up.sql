-- The keywords of each photo written in Lightroom (XMP-dc:Subject) that are not the name of one of its faces: its
-- argomenti (BATTESIMO, MATRIMONIO), as the argomento of a striscia (dbf_all.argomento). The persone are in
-- photos_people, and photos.subjects keeps all the keywords as they are in the file.
CREATE TABLE `photos_keywords` (
    `photo_id` bigint(20) UNSIGNED NOT NULL,
    `keyword` varchar(255) NOT NULL,
    `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`photo_id`, `keyword`),
    KEY `idx_photos_keywords_keyword` (`keyword`),
    CONSTRAINT `fk_photos_keywords_photo_id` FOREIGN KEY (`photo_id`) REFERENCES `photos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
