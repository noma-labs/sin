-- Where the photo was taken, read by exif:import: the place written in Lightroom (the precise place is in the column location) and the GPS coordinates of the camera (NULL when the photo has none)
ALTER TABLE photos
    ADD COLUMN city varchar(255) DEFAULT NULL COMMENT 'XMP-photoshop:City' AFTER location,
    ADD COLUMN state varchar(255) DEFAULT NULL COMMENT 'XMP-photoshop:State' AFTER city,
    ADD COLUMN country varchar(255) DEFAULT NULL COMMENT 'XMP-photoshop:Country' AFTER state,
    ADD COLUMN latitude decimal(9, 7) DEFAULT NULL COMMENT 'GPS:GPSLatitude, in degrees, negative in the south' AFTER country,
    ADD COLUMN longitude decimal(10, 7) DEFAULT NULL COMMENT 'GPS:GPSLongitude, in degrees, negative in the west' AFTER latitude;
