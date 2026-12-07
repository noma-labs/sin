<?php

declare(strict_types=1);

namespace App\Archive\Docx;

use JsonException;

/**
 * Writes a transcript as Markdown (CommonMark with footnotes), with a few fixed conventions:
 *
 * - bold `**…**`, italics `*…*`, subheading `## …`, footnote `[^n]`, line break `\` at the end of the line
 * - underline, superscript, subscript: `<u>…</u>`, `<sup>…</sup>`, `<sub>…</sub>`
 * - red text (the transcriber's notes, the minutes on the tape): `{…}`
 * - index entry (XE field): `{XE "Chiesa:crisi"}`
 * - heading, code, title and references in the front matter; the notes marked in the heading in
 *   `heading_notes`, as their text cannot be linked from the front matter
 *
 * The characters of the text that mean something in Markdown are escaped, so the text stays literal.
 * Where `*` cannot open or close (punctuation next to a letter) bold and italics fall back to
 * `<strong>`/`<em>`.
 *
 * @phpstan-import-type Mark from TranscriptDocument
 * @phpstan-import-type Piece from TranscriptDocument
 */
final class MarkdownWriter
{
    private const WRAPPERS = [
        'bold' => ['**', '**'],
        'italic' => ['*', '*'],
        'underline' => ['<u>', '</u>'],
        'superscript' => ['<sup>', '</sup>'],
        'subscript' => ['<sub>', '</sub>'],
        'red' => ['{', '}'],
    ];

    private const FALLBACKS = [
        'bold' => ['<strong>', '</strong>'],
        'italic' => ['<em>', '</em>'],
    ];

    public function write(TranscriptDocument $document): string
    {
        $frontMatter = [
            '---',
            'heading: '.$this->yamlString($document->heading),
            'code: '.($document->code !== null ? $this->yamlString($document->code) : 'null'),
            'title: '.($document->title !== null ? $this->yamlString($document->title) : 'null'),
        ];

        if ($document->references === []) {
            $frontMatter[] = 'references: []';
        } else {
            $frontMatter[] = 'references:';

            foreach ($document->references as $reference) {
                $frontMatter[] = '  - '.$this->yamlString($reference);
            }
        }

        if ($document->headingNotes !== []) {
            $frontMatter[] = 'heading_notes: ['.implode(', ', $document->headingNotes).']';
        }

        $frontMatter[] = '---';
        $sections = [implode("\n", $frontMatter)];

        foreach ($document->blocks as $block) {
            $sections[] = $block['type'] === 'subheading'
                ? $this->subheading($block['pieces'])
                : $this->paragraph($block['pieces']);
        }

        foreach ($document->notes as $note) {
            $sections[] = "[^{$note['number']}]: ".$this->paragraph($note['pieces'], continuationIndent: '    ');
        }

        return implode("\n\n", $sections)."\n";
    }

    /**
     * @param  list<Piece>  $pieces
     */
    public function paragraph(array $pieces, string $continuationIndent = ''): string
    {
        $lines = explode("\n", $this->render($pieces, 0));
        $lines = array_map(fn (string $line): string => $this->escapeLineStart(mb_ltrim($line)), $lines);

        return implode("\n".$continuationIndent, $lines);
    }

    public function escape(string $text): string
    {
        return (string) preg_replace('/([\\\\`*_\[\]<>{}&])/u', '\\\\$1', $text);
    }

    /**
     * @param  list<Piece>  $pieces
     */
    private function subheading(array $pieces): string
    {
        $line = [];

        foreach ($pieces as $piece) {
            $line[] = $piece['type'] === 'break' ? ['type' => 'text', 'text' => ' ', 'marks' => []] : $piece;
        }

        $text = mb_trim($this->render($line, 0));

        return '## '.(str_ends_with($text, '#') ? mb_substr($text, 0, -1).'\\#' : $text);
    }

    /**
     * Renders the pieces mark by mark: consecutive pieces sharing the outer mark are wrapped together,
     * so nested formatting gives `**Don *Zeno***` and not runs of delimiters.
     *
     * @param  list<Piece>  $pieces
     */
    private function render(array $pieces, int $level): string
    {
        if ($level >= count(TranscriptDocument::MARKS)) {
            return implode('', array_map($this->atom(...), $pieces));
        }

        $mark = TranscriptDocument::MARKS[$level];
        $groups = $this->groupBy($pieces, $mark);
        $output = '';

        foreach ($groups as $index => [$hasMark, $group]) {
            $inner = $this->render($group, $level + 1);

            if (! $hasMark) {
                $output .= $inner;

                continue;
            }

            $before = $output === '' ? '' : mb_substr($output, -1);
            $next = $groups[$index + 1][1][0] ?? null;
            $after = $next !== null ? $this->firstCharacter($next) : '';
            $output .= $this->wrap($inner, $mark, $before, $after);
        }

        return $output;
    }

    /**
     * Splits the pieces into runs with and without the mark. A note, an index entry or a line break
     * between two pieces with the mark stays inside it: `**Chiesa{XE "Chiesa"} oggi**`.
     *
     * @param  list<Piece>  $pieces
     * @return list<array{0: bool, 1: list<Piece>}>
     */
    private function groupBy(array $pieces, string $mark): array
    {
        $groups = [];

        foreach ($pieces as $position => $piece) {
            $hasMark = $piece['type'] === 'text'
                ? in_array($mark, $piece['marks'], true)
                : $this->isBetweenMarked($pieces, $position, $mark);
            $last = array_key_last($groups);

            if ($last !== null && $groups[$last][0] === $hasMark) {
                $groups[$last][1][] = $piece;
            } else {
                $groups[] = [$hasMark, [$piece]];
            }
        }

        return $groups;
    }

    /**
     * @param  list<Piece>  $pieces
     */
    private function isBetweenMarked(array $pieces, int $position, string $mark): bool
    {
        foreach ([-1, 1] as $direction) {
            $neighbour = null;

            for ($index = $position + $direction; isset($pieces[$index]); $index += $direction) {
                if ($pieces[$index]['type'] === 'text') {
                    $neighbour = $pieces[$index];

                    break;
                }
            }

            if ($neighbour === null || ! in_array($mark, $neighbour['marks'], true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * The first character a piece puts in the Markdown, to decide whether a closing `*` can close.
     *
     * @param  Piece  $piece
     */
    private function firstCharacter(array $piece): string
    {
        return match ($piece['type']) {
            'text' => mb_substr($piece['text'], 0, 1),
            'break' => "\n",
            'note' => '[',
            'index' => '{',
        };
    }

    private function wrap(string $inner, string $mark, string $before, string $after): string
    {
        if (preg_match('/^(\s*)(.*?)(\s*)$/su', $inner, $parts) !== 1 || $parts[2] === '') {
            return $inner;
        }

        [, $leading, $core, $trailing] = $parts;
        $before = $leading !== '' ? ' ' : $before;
        $after = $trailing !== '' ? ' ' : $after;
        [$open, $close] = self::WRAPPERS[$mark];

        if (isset(self::FALLBACKS[$mark]) && ! $this->canUseDelimiter($core, $before, $after)) {
            [$open, $close] = self::FALLBACKS[$mark];
        }

        return $leading.$open.$core.$close.$trailing;
    }

    /**
     * CommonMark: `*` opens only if it is not followed by punctuation preceded by a letter or digit,
     * and closes only if it is not preceded by punctuation followed by a letter or digit.
     */
    private function canUseDelimiter(string $core, string $before, string $after): bool
    {
        $first = mb_substr($core, 0, 1);
        $last = mb_substr($core, -1);
        $opens = ! ($this->isPunctuation($first) && $this->isAlphanumeric($before));
        $closes = ! ($this->isPunctuation($last) && $this->isAlphanumeric($after));

        return $opens && $closes;
    }

    private function isPunctuation(string $character): bool
    {
        return $character !== '' && preg_match('/^[\p{P}\p{S}]$/u', $character) === 1;
    }

    private function isAlphanumeric(string $character): bool
    {
        return $character !== '' && preg_match('/^[\p{L}\p{N}]$/u', $character) === 1;
    }

    /**
     * @param  Piece  $piece
     */
    private function atom(array $piece): string
    {
        return match ($piece['type']) {
            'text' => $this->escape($piece['text']),
            'break' => "\\\n",
            'note' => "[^{$piece['number']}]",
            'index' => '{XE "'.str_replace('"', '\\"', $this->escape($piece['entry'])).'"}',
        };
    }

    /**
     * A line that starts like a heading, a quote, a list or a thematic break is escaped.
     */
    private function escapeLineStart(string $line): string
    {
        if (preg_match('/^[#>+=-]/u', $line) === 1) {
            return '\\'.$line;
        }

        return (string) preg_replace('/^(\d+)([.)])/u', '$1\\\\$2', $line);
    }

    private function yamlString(string $value): string
    {
        try {
            return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return '""';
        }
    }
}
