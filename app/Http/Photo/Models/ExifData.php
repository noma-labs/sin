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
        'XMP-mwg-rs:RegionInfo',
        'XMP-xmp:CreateDate',
        'ExifIFD:DateTimeOriginal',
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

    public ?string $regionInfo = null;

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
     *     "XMP-xmp:CreateDate"?: string,
     *     "DateTimeOriginal"?: string,
     *     "ExifIFD:DateTimeOriginal"?: string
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

        if (isset($info['XMP-mwg-rs:RegionInfo'])) {
            try {
                $exif->regionInfo = json_encode($info['XMP-mwg-rs:RegionInfo']);
            } catch (Throwable) {
                // ignore
            }
        }

        foreach (self::TAKEN_AT_TAGS as $tag) {
            $exif->takenAt = self::parseDateTime($info[$tag] ?? null);
            if ($exif->takenAt instanceof Carbon) {
                break;
            }
        }

        return $exif;
    }

    public function getSubjects(): string
    {
        return implode(',', $this->subjects);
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
            'region_info' => $this->regionInfo,
            'file_size' => $this->fileSize,
            'file_name' => $this->fileName,
            'mime_type' => $this->mimeType,
            'image_height' => $this->imageHeight,
            'image_width' => $this->imageWidth,
            'taken_at' => $this->takenAt,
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
}
