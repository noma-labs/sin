<?php

declare(strict_types=1);

namespace App\Archive\Docx;

/**
 * What the reader found in a DOCX, and the checks that nothing was lost.
 *
 * The source counts (text, note references, XE fields) are taken from the XML independently of the
 * conversion, so a piece dropped by the conversion shows up as a difference.
 *
 * @phpstan-import-type Piece from TranscriptDocument
 */
final class DocxImportReport
{
    public int $transcripts = 0;

    public int $paragraphs = 0;

    public int $subheadings = 0;

    public int $references = 0;

    public int $notes = 0;

    public int $indexEntries = 0;

    public int $lineBreaks = 0;

    public int $sourceNoteReferences = 0;

    public int $sourceIndexFields = 0;

    /** @var array<string, int> */
    public array $marks = [];

    /** @var list<array{where: string, expected: string, actual: string}> */
    public array $textDifferences = [];

    /** @var list<string> the text before the first transcript heading */
    public array $textBeforeFirstHeading = [];

    /** @var list<string> */
    public array $headingsWithoutCode = [];

    /** @var array<string, int> */
    public array $codes = [];

    /** @var array<string, array{count: int, where: list<string>, text: list<string>}> */
    public array $skipped = [];

    /** @var array<string, array{count: int, where: list<string>, text: list<string>}> the colours other than red, with where they are and some of their text */
    public array $otherColors = [];

    /** @var list<string> the transcripts followed by an empty Titolo2, which is ignored */
    public array $emptyHeadings = [];

    /** @var list<string> */
    public array $warnings = [];

    /**
     * Whitespace is not information: tabs, line breaks and repeated spaces compare as one space.
     */
    public static function normalize(string $text): string
    {
        return mb_trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    public function compareText(string $where, string $expected, string $actual): void
    {
        $expected = self::normalize($expected);
        $actual = self::normalize($actual);

        if ($expected !== $actual) {
            $this->textDifferences[] = ['where' => $where, 'expected' => $expected, 'actual' => $actual];
        }
    }

    public function skip(string $element, string $where, string $text = ''): void
    {
        $this->skipped[$element] ??= ['count' => 0, 'where' => [], 'text' => []];
        $this->skipped[$element]['count']++;

        if (! in_array($where, $this->skipped[$element]['where'], true)) {
            $this->skipped[$element]['where'][] = $where;
        }

        $text = self::normalize($text);

        if ($text !== '') {
            $this->skipped[$element]['text'][] = $text;
        }
    }

    public function otherColor(string $color, string $where, string $text): void
    {
        $this->otherColors[$color] ??= ['count' => 0, 'where' => [], 'text' => []];
        $this->otherColors[$color]['count']++;

        if (! in_array($where, $this->otherColors[$color]['where'], true)) {
            $this->otherColors[$color]['where'][] = $where;
        }

        $text = self::normalize($text);

        if ($text !== '' && count($this->otherColors[$color]['text']) < 3) {
            $this->otherColors[$color]['text'][] = $text;
        }
    }

    public function code(string $code): void
    {
        $this->codes[$code] = ($this->codes[$code] ?? 0) + 1;
    }

    /**
     * @param  list<Piece>  $pieces
     */
    public function countPieces(array $pieces): void
    {
        foreach ($pieces as $piece) {
            if ($piece['type'] === 'text') {
                foreach ($piece['marks'] as $mark) {
                    $this->marks[$mark] = ($this->marks[$mark] ?? 0) + 1;
                }
            } elseif ($piece['type'] === 'break') {
                $this->lineBreaks++;
            } elseif ($piece['type'] === 'index') {
                $this->indexEntries++;
            }
        }
    }

    /**
     * @return array<string, int>
     */
    public function duplicateCodes(): array
    {
        return array_filter($this->codes, fn (int $count): bool => $count > 1);
    }

    public function isTextIdentical(): bool
    {
        return $this->textDifferences === [];
    }

    public function areNotesComplete(): bool
    {
        return $this->notes === $this->sourceNoteReferences;
    }

    public function areIndexEntriesComplete(): bool
    {
        return $this->indexEntries === $this->sourceIndexFields;
    }

    public function isFaithful(): bool
    {
        return $this->isTextIdentical() && $this->areNotesComplete() && $this->areIndexEntriesComplete();
    }
}
