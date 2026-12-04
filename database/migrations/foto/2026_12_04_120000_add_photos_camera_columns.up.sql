-- The camera, the lens and the exposure of the photo, read by exif:import (NULL when the photo has no exif, e.g. a photo forwarded by a messaging app)
ALTER TABLE photos
    ADD COLUMN camera_make varchar(255) DEFAULT NULL COMMENT 'IFD0:Make' AFTER image_width,
    ADD COLUMN camera_model varchar(255) DEFAULT NULL COMMENT 'IFD0:Model' AFTER camera_make,
    ADD COLUMN lens_model varchar(255) DEFAULT NULL COMMENT 'ExifIFD:LensModel' AFTER camera_model,
    ADD COLUMN focal_length decimal(6, 2) DEFAULT NULL COMMENT 'ExifIFD:FocalLength, in mm' AFTER lens_model,
    ADD COLUMN f_number decimal(4, 2) DEFAULT NULL COMMENT 'ExifIFD:FNumber' AFTER focal_length,
    ADD COLUMN exposure_time double DEFAULT NULL COMMENT 'ExifIFD:ExposureTime, in seconds' AFTER f_number,
    ADD COLUMN iso int(10) unsigned DEFAULT NULL COMMENT 'ExifIFD:ISO' AFTER exposure_time;
