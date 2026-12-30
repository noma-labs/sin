<?php

declare(strict_types=1);

namespace App\Photo\Models;

use Carbon\Carbon;
use Exception;
use Throwable;

final class ExifData
{
    /**
     * The tags that exif:extract asks exiftool for: the ones fromArray() reads.
     *
     * @var array<int, string>
     */
    public const EXTRACTED_TAGS = [
        'System:FileName',
        'System:Directory',
        'System:FileSize',
        'File:MIMEType',
        'File:ImageWidth',
        'File:ImageHeight',
        'File:ImageDataHash',
        'XMP-dc:Subject',
        'XMP-dc:Description',
        'XMP-mwg-rs:RegionInfo',
        'XMP-xmp:CreateDate',
        'ExifIFD:DateTimeOriginal',
        'IFD0:Make',
        'IFD0:Model',
        'ExifIFD:LensModel',
        'ExifIFD:FocalLength',
        'ExifIFD:FNumber',
        'ExifIFD:ExposureTime',
        'ExifIFD:ISO',
    ];

    /**
     * The tags with the date the photo was taken, the first one with a date wins: with -G1
     * (exif:extract) and without (older JSON).
     *
     * @var array<int, string>
     */
    private const TAKEN_AT_TAGS = [
        'XMP-xmp:CreateDate',
        'CreateDate',
        'ExifIFD:DateTimeOriginal',
        'DateTimeOriginal',
    ];

    /**
     * The date and time an exif date starts with, before the fractions of a second and the
     * time zone that Lightroom and the phones add (2023:04:16 16:05:12.761+03:00).
     */
    private const EXIF_DATE_TIME = '/^(\d{4}):(\d{2}):(\d{2}) (\d{2}):(\d{2}):(\d{2})/';

    /** The longest text the varchar columns of the camera and the lens hold. */
    private const MAX_TEXT_LENGTH = 255;

    /** The longest description the text column holds (65535 bytes), with 4 bytes for each character. */
    private const MAX_DESCRIPTION_LENGTH = 16383;

    /** The description that some cameras (the DJI drones) write in every photo. */
    private const CAMERA_DESCRIPTION = 'default';

    public string $sha = '';

    public string $sourceFile = '';

    public ?string $mimeType = null;

    public string $fileName = '';

    public int $fileSize = 0;

    public string $directory = '';

    public string $folderTitle = '';

    public int $imageHeight = 0;

    public int $imageWidth = 0;

    public ?Carbon $takenAt = null;

    /** @var string[] */
    public array $subjects = [];

    /** The caption written in Lightroom. */
    public ?string $description = null;

    public ?string $regionInfo = null;

    /** @var list<string> the names of the faces in the regions: the persone of the photo */
    public array $nomiDeiVolti = [];

    public ?string $cameraMake = null;

    public ?string $cameraModel = null;

    public ?string $lensModel = null;

    /** In mm. */
    public ?float $focalLength = null;

    public ?float $fNumber = null;

    /** In seconds. */
    public ?float $exposureTime = null;

    public ?int $iso = null;

    /**
     * @param array{
     *     "SourceFile"?: string,
     *     "FileName"?: string,
     *     "Directory"?: string,
     *     "FileSize"?: int,
     *     "FileType"?: string,
     *     "FileTypeExtension"?: string,
     *     "MIMEType"?: string,
     *     "CreateDate"?: string,
     *     "ImageWidth"?: int,
     *     "ImageHeight"?: int,
     *     "ImageDataHash"?: string,
     *     "Subject"?: array<int, string>,
     *     "Description"?: string,
     *     "System:FileName"?: string,
     *     "System:Directory"?: string,
     *     "System:FileSize"?: int,
     *     "File:FileType"?: string,
     *     "File:FileTypeExtension"?: string,
     *     "File:MIMEType"?: string,
     *     "File:ImageWidth"?: int,
     *     "File:ImageHeight"?: int,
     *     "File:ImageDataHash"?: string,
     *     "XMP-dc:Subject"?: array<int, string>,
     *     "XMP-dc:Description"?: string,
     *     "XMP-mwg-rs:RegionInfo"?: array{AppliedToDimensions?: array<string, int|string>, RegionList?: array<int, array<string, mixed>>},
     *     "XMP-xmp:CreateDate"?: string,
     *     "DateTimeOriginal"?: string,
     *     "ExifIFD:DateTimeOriginal"?: string,
     *     "Make"?: string,
     *     "Model"?: string,
     *     "LensModel"?: string,
     *     "FocalLength"?: float|int,
     *     "FNumber"?: float|int,
     *     "ExposureTime"?: float|int,
     *     "ISO"?: int,
     *     "IFD0:Make"?: string,
     *     "IFD0:Model"?: string,
     *     "ExifIFD:LensModel"?: string,
     *     "ExifIFD:FocalLength"?: float|int,
     *     "ExifIFD:FNumber"?: float|int,
     *     "ExifIFD:ExposureTime"?: float|int,
     *     "ExifIFD:ISO"?: int
     * } $info
     */
    public static function fromArray(array $info): self
    {
        $exif = new self;

        if (! isset($info['SourceFile'])) {
            throw new Exception("'SourceFile' not found in the exif data");
        }
        $exif->sourceFile = $info['SourceFile'];

        // GROUP-based name (using G1 option)
        if (isset($info['System:FileName'])) {
            $exif->fileName = $info['System:FileName'];
        } elseif (isset($info['FileName'])) {
            $exif->fileName = $info['FileName'];
        }

        if (isset($info['System:Directory'])) {
            $exif->directory = $info['System:Directory'];
        } elseif (isset($info['Directory'])) {
            $exif->directory = $info['Directory'];
        }

        if (isset($info['System:FileSize'])) {
            $exif->fileSize = $info['System:FileSize'];
        } elseif (isset($info['FileSize'])) {
            $exif->fileSize = $info['FileSize'];
        }

        if (isset($info['File:MIMEType'])) {
            $exif->mimeType = $info['File:MIMEType'];
        } elseif (isset($info['MIMEType'])) {
            $exif->mimeType = $info['MIMEType'];
        }

        if (isset($info['File:ImageWidth'])) {
            $exif->imageWidth = $info['File:ImageWidth'];
        } elseif (isset($info['ImageWidth'])) {
            $exif->imageWidth = $info['ImageWidth'];
        }

        if (isset($info['File:ImageHeight'])) {
            $exif->imageHeight = $info['File:ImageHeight'];
        } elseif (isset($info['ImageHeight'])) {
            $exif->imageHeight = $info['ImageHeight'];
        }

        if (isset($info['File:ImageDataHash'])) {
            $exif->sha = $info['File:ImageDataHash'];
        } elseif (isset($info['ImageDataHash'])) {
            $exif->sha = $info['ImageDataHash'];
        }

        if (isset($info['XMP-dc:Subject'])) {
            $exif->subjects = $info['XMP-dc:Subject'];
        } elseif (isset($info['Subject'])) {
            $exif->subjects = $info['Subject'];
        }

        $description = self::text($info, 'XMP-dc:Description', 'Description', self::MAX_DESCRIPTION_LENGTH);
        $exif->description = $description === self::CAMERA_DESCRIPTION ? null : $description;

        if (isset($info['XMP-mwg-rs:RegionInfo'])) {
            try {
                $exif->regionInfo = json_encode($info['XMP-mwg-rs:RegionInfo']);
            } catch (Throwable) {
                // ignore
            }
            $exif->nomiDeiVolti = RegionInfo::fromArray($info['XMP-mwg-rs:RegionInfo'])->nomiDeiVolti();
        }

        foreach (self::TAKEN_AT_TAGS as $tag) {
            $exif->takenAt = self::parseDateTime($info[$tag] ?? null);
            if ($exif->takenAt instanceof Carbon) {
                break;
            }
        }

        $exif->cameraMake = self::text($info, 'IFD0:Make', 'Make');
        $exif->cameraModel = self::text($info, 'IFD0:Model', 'Model');
        $exif->lensModel = self::text($info, 'ExifIFD:LensModel', 'LensModel');
        $exif->focalLength = self::number($info, 'ExifIFD:FocalLength', 'FocalLength', 9999.99);
        $exif->fNumber = self::number($info, 'ExifIFD:FNumber', 'FNumber', 99.99);
        $exif->exposureTime = self::number($info, 'ExifIFD:ExposureTime', 'ExposureTime', PHP_FLOAT_MAX);
        $iso = self::number($info, 'ExifIFD:ISO', 'ISO', 4294967295);
        $exif->iso = $iso === null ? null : (int) $iso;

        return $exif;
    }

    /**
     * The keywords that are not one of the names of the faces, each once, ignoring the case: the rule of keywords(),
     * also for the photos already in the database (photos.subjects and the names in photos.region_info).
     *
     * @param  array<int, string>  $subjects
     * @param  array<int, string>  $nomiDeiVolti
     * @return list<string>
     */
    public static function keywordsSenzaNomiDeiVolti(array $subjects, array $nomiDeiVolti): array
    {
        $esclusi = array_map(mb_strtolower(...), $nomiDeiVolti);
        $keywords = [];
        foreach ($subjects as $subject) {
            $keyword = mb_trim((string) $subject);
            if ($keyword !== '' && mb_strlen($keyword) <= self::MAX_TEXT_LENGTH && ! in_array(mb_strtolower($keyword), $esclusi, true)) {
                $esclusi[] = mb_strtolower($keyword);
                $keywords[] = $keyword;
            }
        }

        return $keywords;
    }

    public function getSubjects(): string
    {
        return implode(',', $this->subjects);
    }

    /**
     * The keywords that are not the name of a face, each once: the argomenti of the photo (BATTESIMO, MATRIMONIO).
     * Lightroom writes among the keywords also the names of the faces, that are the persone of the photo.
     *
     * @return list<string>
     */
    public function keywords(): array
    {
        return self::keywordsSenzaNomiDeiVolti($this->subjects, $this->nomiDeiVolti);
    }

    /**
     * @return array<string, mixed>
     */
    public function toModelAttrs(?string $prefixPathToRemove): array
    {
        $sourceFile = $this->sourceFile;
        $directory = $this->directory;

        if ($prefixPathToRemove !== null) {
            if (str_starts_with($sourceFile, $prefixPathToRemove)) {
                $sourceFile = mb_substr($sourceFile, mb_strlen($prefixPathToRemove));
            } else {
                throw new Exception("Prefix '$prefixPathToRemove' not found in source_file: $sourceFile");
            }
            if (! empty($directory)) {
                if (str_starts_with($directory, $prefixPathToRemove)) {
                    $directory = mb_substr($directory, mb_strlen($prefixPathToRemove));
                } else {
                    throw new Exception("Prefix '$prefixPathToRemove' not found in directory: $directory");
                }
            }
        }

        return [
            'sha' => $this->sha,
            'source_file' => $sourceFile,
            'directory' => $directory,
            'subjects' => implode(',', $this->subjects),
            'description' => $this->description,
            'region_info' => $this->regionInfo,
            'file_size' => $this->fileSize,
            'file_name' => $this->fileName,
            'mime_type' => $this->mimeType,
            'image_height' => $this->imageHeight,
            'image_width' => $this->imageWidth,
            'taken_at' => $this->takenAt,
            'camera_make' => $this->cameraMake,
            'camera_model' => $this->cameraModel,
            'lens_model' => $this->lensModel,
            'focal_length' => $this->focalLength,
            'f_number' => $this->fNumber,
            'exposure_time' => $this->exposureTime,
            'iso' => $this->iso,
        ];
    }

    /**
     * The date and time the camera showed, without the fractions of a second and the time
     * zone; null when the value is not a valid exif date (empty, 0000:00:00 00:00:00).
     */
    private static function parseDateTime(mixed $value): ?Carbon
    {
        if (! is_string($value) || preg_match(self::EXIF_DATE_TIME, $value, $parts) !== 1) {
            return null;
        }

        [, $year, $month, $day, $hour, $minute, $second] = array_map(intval(...), $parts);
        if (! checkdate($month, $day, $year) || $hour > 23 || $minute > 59 || $second > 59) {
            return null;
        }

        return \Illuminate\Support\Facades\Date::create($year, $month, $day, $hour, $minute, $second);
    }

    /**
     * The text of the tag with -G1 or without; null when it is empty or longer than the column.
     *
     * @param  array<string, mixed>  $info
     */
    private static function text(array $info, string $groupTag, string $tag, int $maxLength = self::MAX_TEXT_LENGTH): ?string
    {
        $value = $info[$groupTag] ?? $info[$tag] ?? null;
        if (! is_string($value) && ! is_int($value) && ! is_float($value)) {
            return null;
        }

        $text = mb_trim((string) $value);

        return $text === '' || mb_strlen($text) > $maxLength ? null : $text;
    }

    /**
     * The number of the tag with -G1 or without; null when it is missing, not positive or
     * larger than the column holds (one wrong value would fail the insert of the whole batch).
     *
     * @param  array<string, mixed>  $info
     */
    private static function number(array $info, string $groupTag, string $tag, float $max): ?float
    {
        $value = $info[$groupTag] ?? $info[$tag] ?? null;
        if (! is_numeric($value)) {
            return null;
        }

        $number = (float) $value;

        return $number > 0 && $number <= $max ? $number : null;
    }
}
