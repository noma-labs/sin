<?php

declare(strict_types=1);

namespace App\Archive\Docx;

/**
 * Collects the pieces of one paragraph in reading order, merging adjacent text with the same marks.
 *
 * @phpstan-import-type Mark from TranscriptDocument
 * @phpstan-import-type Piece from TranscriptDocument
 */
final class InlinePieces
{
    /** @var list<Piece> */
    private array $pieces = [];

    /**
     * @param  list<Mark>  $marks
     */
    public function text(string $text, array $marks = []): void
    {
        if ($text === '') {
            return;
        }

        $marks = array_values(array_intersect(TranscriptDocument::MARKS, $marks));
        $last = array_key_last($this->pieces);

        if ($last !== null && $this->pieces[$last]['type'] === 'text' && $this->pieces[$last]['marks'] === $marks) {
            $this->pieces[$last]['text'] .= $text;

            return;
        }

        $this->pieces[] = ['type' => 'text', 'text' => $text, 'marks' => $marks];
    }

    public function lineBreak(): void
    {
        $this->pieces[] = ['type' => 'break'];
    }

    public function note(int $number): void
    {
        $this->pieces[] = ['type' => 'note', 'number' => $number];
    }

    public function index(string $entry): void
    {
        $this->pieces[] = ['type' => 'index', 'entry' => $entry];
    }

    public function append(self $other): void
    {
        foreach ($other->pieces as $piece) {
            if ($piece['type'] === 'text') {
                $this->text($piece['text'], $piece['marks']);
            } else {
                $this->pieces[] = $piece;
            }
        }
    }

    /**
     * The pieces without the whitespace and line breaks at the start and at the end of the paragraph.
     *
     * @return list<Piece>
     */
    public function all(): array
    {
        $pieces = $this->pieces;

        while ($pieces !== [] && $this->isBlank($pieces[0])) {
            array_shift($pieces);
        }

        while ($pieces !== [] && $this->isBlank($pieces[count($pieces) - 1])) {
            array_pop($pieces);
        }

        if ($pieces === []) {
            return [];
        }

        $first = 0;
        $last = count($pieces) - 1;

        if ($pieces[$first]['type'] === 'text') {
            $pieces[$first]['text'] = mb_ltrim($pieces[$first]['text']);
        }

        if ($pieces[$last]['type'] === 'text') {
            $pieces[$last]['text'] = mb_rtrim($pieces[$last]['text']);
        }

        return $pieces;
    }

    public function plainText(): string
    {
        return TranscriptDocument::plainText($this->pieces);
    }

    /**
     * @param  Piece  $piece
     */
    private function isBlank(array $piece): bool
    {
        return $piece['type'] === 'break' || ($piece['type'] === 'text' && mb_trim($piece['text']) === '');
    }
}
