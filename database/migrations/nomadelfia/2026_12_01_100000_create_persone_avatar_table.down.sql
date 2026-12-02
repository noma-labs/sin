-- Reverse the migrations

ALTER TABLE `persone`
    ADD COLUMN `avatar_path` varchar(255) NULL DEFAULT NULL,
    ADD COLUMN `avatar_aggiornato_il` datetime NULL DEFAULT NULL AFTER `avatar_path`;

UPDATE `persone`
INNER JOIN `persone_avatar` ON `persone_avatar`.`persona_id` = `persone`.`id`
SET `persone`.`avatar_path` = `persone_avatar`.`avatar_path`,
    `persone`.`avatar_aggiornato_il` = `persone_avatar`.`updated_at`;

DROP TABLE `persone_avatar`;
