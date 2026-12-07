<?php

declare(strict_types=1);

namespace App\Archive\Docx;

/**
 * One transcript of a yearly DOCX, read faithfully: its text with the formatting that carries meaning,
 * its footnotes and the index entries (XE fields) in the place they were marked.
 *
 * @phpstan-type Mark 'bold'|'italic'|'underline'|'superscript'|'subscript'|'red'
 * @phpstan-type Piece array{type: 'text', text: string, marks: list<Mark>}|array{type: 'break'}|array{type: 'note', number: int}|array{type: 'index', entry: string}
 * @phpstan-type Block array{type: 'paragraph'|'subheading', pieces: list<Piece>}
 * @phpstan-type Note array{number: int, kind: 'footnote'|'endnote', pieces: list<Piece>}
 */
final readonly class TranscriptDocument
{
    /** @var list<Mark> */
    public const MARKS = ['bold', 'italic', 'underline', 'superscript', 'subscript', 'red'];

    /**
     * @param  list<string>  $references  the lines in the "Nomi" style: where the text was used or published
     * @param  list<Block>  $blocks
     * @param  list<Note>  $notes  numbered from 1 in each transcript
     * @param  list<int>  $headingNotes  the numbers of the notes marked in the heading (Titolo2)
     */
    public function __construct(
        public string $heading,
        public ?string $code,
        public ?string $title,
        public array $references,
        public array $blocks,
        public array $notes,
        public array $headingNotes = [],
    ) {}

    /**
     * The visible text of the pieces, with a space for each line break.
     *
     * @param  list<Piece>  $pieces
     */
    public static function plainText(array $pieces): string
    {
        $text = '';

        foreach ($pieces as $piece) {
            if ($piece['type'] === 'text') {
                $text .= $piece['text'];
            } elseif ($piece['type'] === 'break') {
                $text .= ' ';
            }
        }

        return $text;
    }
}
