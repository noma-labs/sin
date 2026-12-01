-- Run the migrations

-- The avatar of a persona (a square photo of the face on the media_previews disk), one per persona: the photo of the
-- archive it was cut from (db_foto.photos, empty for an uploaded photo or the import of the deceased), the square cut
-- from it ({"x","y","w","h"} normalized to the photo rotated by its EXIF orientation, empty when the whole photo was cut
-- in its largest square), when that photo was taken (empty when unknown) and, in updated_at, when the avatar was saved the last time (empty for the avatars
-- saved before that was recorded).
CREATE TABLE `persone_avatar` (
    `id` int(10) NOT NULL PRIMARY KEY AUTO_INCREMENT,
    `persona_id` int(10) NOT NULL,
    `avatar_path` varchar(255) NOT NULL,
    `photo_id` bigint(20) unsigned NULL DEFAULT NULL,
    `riquadro` json NULL DEFAULT NULL,
    `scattata_il` datetime NULL DEFAULT NULL,
    `created_at` timestamp NULL DEFAULT NULL,
    `updated_at` timestamp NULL DEFAULT NULL,
    UNIQUE KEY `persone_avatar_persona_id_unique` (`persona_id`),
    CONSTRAINT `persone_avatar_persona_id_fk` FOREIGN KEY (`persona_id`) REFERENCES `persone` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

INSERT INTO `persone_avatar` (`persona_id`, `avatar_path`, `created_at`, `updated_at`)
SELECT `id`, `avatar_path`, `avatar_aggiornato_il`, `avatar_aggiornato_il`
FROM `persone`
WHERE `avatar_path` IS NOT NULL;

ALTER TABLE `persone`
    DROP COLUMN `avatar_aggiornato_il`,
    DROP COLUMN `avatar_path`;
