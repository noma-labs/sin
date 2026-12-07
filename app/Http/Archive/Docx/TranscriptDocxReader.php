<?php

declare(strict_types=1);

namespace App\Archive\Docx;

use App\Http\Archive\TranscriptCode;
use DOMAttr;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Generator;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use XMLReader;
use ZipArchive;

/**
 * Reads a yearly DOCX of transcripts straight from its XML, one paragraph at a time, so the memory stays
 * flat whatever the size of the file.
 *
 * A "heading 2" paragraph (Titolo2) starts a transcript, "heading 3" (Titolo3) is a subheading and the
 * "Nomi" style holds the references. The paragraph styles, tabs, alignment and fonts are not kept.
 *
 * @phpstan-import-type Mark from TranscriptDocument
 * @phpstan-import-type Piece from TranscriptDocument
 * @phpstan-import-type Block from TranscriptDocument
 * @phpstan-import-type Note from TranscriptDocument
 *
 * @phpstan-type RunProperties array{bold: ?bool, italic: ?bool, underline: ?bool, vertAlign: ?string, color: ?string}
 * @phpstan-type Field array{instr: string, result: bool}
 */
final class TranscriptDocxReader
{
    private const W = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    private const MC = 'http://schemas.openxmlformats.org/markup-compatibility/2006';

    private const BEFORE_FIRST_HEADING = '(prima del primo Titolo2)';

    private const TABLE_OF_CONTENTS = 'Sommario automatico di Word (righe non lette)';

    /** The reds of the transcriber's notes: FF0000 and, in some years, a slightly darker EE0000. */
    private const REDS = ['FF0000', 'EE0000'];

    /** Elements that carry no text and no information we keep. */
    private const IGNORED = [
        'pPr', 'rPr', 'bookmarkStart', 'bookmarkEnd', 'proofErr', 'commentRangeStart', 'commentRangeEnd',
        'permStart', 'permEnd', 'sdtPr', 'sdtEndPr', 'lastRenderedPageBreak', 'footnoteRef', 'endnoteRef',
        'separator', 'continuationSeparator', 'annotationRef', 'commentReference', 'softHyphen', 'del',
        'moveFrom', 'delText', 'moveFromRangeStart', 'moveFromRangeEnd', 'moveToRangeStart', 'moveToRangeEnd',
        'smartTagPr', 'customXmlPr',
    ];

    /** Containers whose children are read as part of the paragraph. */
    private const CONTAINERS = ['hyperlink', 'smartTag', 'ins', 'moveTo', 'sdt', 'sdtContent', 'customXml'];

    private DocxImportReport $report;

    /** @var array<string, array{name: string, basedOn: ?string, properties: RunProperties}> */
    private array $styles = [];

    /** @var array{footnote: array<string, DOMElement>, endnote: array<string, DOMElement>} */
    private array $noteElements = ['footnote' => [], 'endnote' => []];

    /** @var list<Field> */
    private array $fields = [];

    private string $where = self::BEFORE_FIRST_HEADING;

    /** @var array{heading: string, code: ?string, title: ?string, references: list<string>, blocks: list<Block>, notes: list<Note>, headingNotes: list<int>}|null */
    private ?array $transcript = null;

    private bool $isReadingHeading = false;

    /** @var list<array{kind: 'footnote'|'endnote', element: ?DOMElement}> the notes of the Titolo2 being read, for the transcript it starts */
    private array $headingNotes = [];

    /**
     * @return Generator<int, TranscriptDocument>
     */
    public function read(string $path, DocxImportReport $report): Generator
    {
        $this->report = $report;
        $this->transcript = null;
        $this->fields = [];
        $this->headingNotes = [];
        $this->where = self::BEFORE_FIRST_HEADING;
        $this->loadParts($path);

        $reader = new XMLReader;

        if (! $reader->open('zip://'.$path.'#word/document.xml', null, LIBXML_PARSEHUGE | LIBXML_NONET)) {
            throw new RuntimeException("Cannot open word/document.xml in {$path}.");
        }

        $hasNode = $reader->read();

        while ($hasNode) {
            if ($reader->nodeType !== XMLReader::ELEMENT || $reader->namespaceURI !== self::W) {
                $hasNode = $reader->read();

                continue;
            }

            if ($reader->localName === 'tbl') {
                $this->report->skip('Tabella (il testo delle celle è letto come paragrafi)', $this->where);
            }

            if ($reader->localName !== 'p') {
                $hasNode = $reader->read();

                continue;
            }

            $document = new DOMDocument;
            $paragraph = $reader->expand($document);

            if (! $paragraph instanceof DOMElement) {
                throw new RuntimeException("Cannot read a paragraph of {$path}.");
            }

            $document->appendChild($paragraph);
            $finished = $this->paragraph($paragraph);

            if ($finished !== null) {
                yield $finished;
            }

            $hasNode = $reader->next();
        }

        $reader->close();

        if ($this->transcript !== null) {
            yield $this->finishTranscript();
        }
    }

    /**
     * Reads one paragraph; returns the previous transcript when this paragraph starts a new one.
     */
    private function paragraph(DOMElement $paragraph): ?TranscriptDocument
    {
        $style = $this->paragraphStyle($paragraph);
        $xpath = $this->xpath($paragraph);
        $this->report->sourceNoteReferences += $this->countSourceNoteReferences($xpath, $paragraph);
        $this->report->sourceIndexFields += $this->countSourceIndexFields($xpath, $paragraph);

        if ($style === 'toc heading' || preg_match('/^toc \d$/', $style) === 1) {
            $this->skipTableOfContentsLine();

            return null;
        }

        $pieces = new InlinePieces;
        $this->isReadingHeading = $style === 'heading 2';
        $this->headingNotes = [];
        $this->walk($paragraph, $pieces, $this->transcript !== null);
        $this->isReadingHeading = false;
        $this->report->compareText($this->where, $this->sourceText($xpath, $paragraph), $pieces->plainText());

        if ($style === 'heading 2' && DocxImportReport::normalize($pieces->plainText()) === '') {
            $this->report->emptyHeadings[] = $this->where;

            if ($this->headingNotes !== []) {
                $this->report->warnings[] = "{$this->where}: una nota in un Titolo2 vuoto, non letta.";
            }

            return null;
        }

        if ($style === 'heading 2') {
            $finished = $this->transcript !== null ? $this->finishTranscript() : null;
            $this->startTranscript(DocxImportReport::normalize($pieces->plainText()));

            $numbers = array_map(fn (array $note): int => $this->addNote($note['kind'], $note['element']), $this->headingNotes);

            if ($this->transcript !== null) {
                $this->transcript['headingNotes'] = $numbers;
            }

            return $finished;
        }

        $content = $pieces->all();

        if ($content === []) {
            return null;
        }

        if ($this->transcript === null) {
            $this->report->textBeforeFirstHeading[] = DocxImportReport::normalize($pieces->plainText());

            return null;
        }

        if ($style === 'nomi') {
            $this->transcript['references'][] = DocxImportReport::normalize(TranscriptDocument::plainText($content));
            $this->report->references++;

            return null;
        }

        $type = $style === 'heading 3' ? 'subheading' : 'paragraph';
        $this->transcript['blocks'][] = ['type' => $type, 'pieces' => $content];
        $this->report->countPieces($content);
        $type === 'subheading' ? $this->report->subheadings++ : $this->report->paragraphs++;

        return null;
    }

    /**
     * The table of contents Word builds from the headings ("toc 1", "toc 2"… styles) lists the codes and
     * the pages of the transcripts: it is not part of the one it follows. A "Sommario" or "Indice" line
     * just before it, written in a plain paragraph, is its title and is dropped with it.
     */
    private function skipTableOfContentsLine(): void
    {
        $blocks = $this->transcript['blocks'] ?? [];
        $last = $blocks === [] ? null : $blocks[array_key_last($blocks)];
        $isTitle = $last !== null
            && $last['type'] === 'paragraph'
            && in_array(mb_strtolower(DocxImportReport::normalize(TranscriptDocument::plainText($last['pieces']))), ['sommario', 'indice'], true);

        if ($isTitle && $this->transcript !== null) {
            array_pop($this->transcript['blocks']);
            $this->report->paragraphs--;
            $this->report->skip(self::TABLE_OF_CONTENTS, $this->where);
        }

        $this->report->skip(self::TABLE_OF_CONTENTS, $this->where);
    }

    private function startTranscript(string $heading): void
    {
        $this->where = $heading;
        $code = null;
        $title = null;

        try {
            $code = TranscriptCode::fromString(Str::before($heading, ' '))->toString();
            $title = mb_trim(Str::after($heading, ' '));
            $title = $title === '' || ! str_contains($heading, ' ') ? null : $title;
            $this->report->code($code);
        } catch (InvalidArgumentException) {
            $this->report->headingsWithoutCode[] = $heading;
        }

        $this->transcript = ['heading' => $heading, 'code' => $code, 'title' => $title, 'references' => [], 'blocks' => [], 'notes' => [], 'headingNotes' => []];
        $this->report->transcripts++;
    }

    private function finishTranscript(): TranscriptDocument
    {
        if ($this->transcript === null) {
            throw new RuntimeException('No transcript to finish.');
        }

        $transcript = $this->transcript;
        $this->transcript = null;

        return new TranscriptDocument(
            heading: $transcript['heading'],
            code: $transcript['code'],
            title: $transcript['title'],
            references: $transcript['references'],
            blocks: $transcript['blocks'],
            notes: $transcript['notes'],
            headingNotes: $transcript['headingNotes'],
        );
    }

    /**
     * Reads the children of a paragraph (or of a container inside it) in order.
     *
     * @param  bool  $keepsNotes  whether a note found here belongs to the current transcript
     */
    private function walk(DOMElement $parent, InlinePieces $pieces, bool $keepsNotes): void
    {
        foreach ($parent->childNodes as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }

            if ($child->namespaceURI === self::MC && $child->localName === 'AlternateContent') {
                $choice = $this->firstChild($child, 'Choice', self::MC);

                if ($choice !== null) {
                    $this->walk($choice, $pieces, $keepsNotes);
                }

                continue;
            }

            if ($child->namespaceURI !== self::W) {
                $this->report->skip("Elemento sconosciuto {$child->nodeName}", $this->where, $child->textContent);

                continue;
            }

            match (true) {
                $child->localName === 'r' => $this->run($child, $pieces, $keepsNotes),
                $child->localName === 'fldSimple' => $this->simpleField($child, $pieces, $keepsNotes),
                in_array($child->localName, self::CONTAINERS, true) => $this->walk($child, $pieces, $keepsNotes),
                in_array($child->localName, self::IGNORED, true) => null,
                default => $this->report->skip("Elemento sconosciuto w:{$child->localName}", $this->where, $child->textContent),
            };
        }
    }

    private function run(DOMElement $run, InlinePieces $pieces, bool $keepsNotes): void
    {
        $marks = $this->marks($run);

        foreach ($run->childNodes as $child) {
            if ($child instanceof DOMElement) {
                $this->runChild($child, $marks, $pieces, $keepsNotes);
            }
        }
    }

    /**
     * @param  list<Mark>  $marks
     */
    private function runChild(DOMElement $child, array $marks, InlinePieces $pieces, bool $keepsNotes): void
    {
        if ($child->namespaceURI === self::MC && $child->localName === 'AlternateContent') {
            $choice = $this->firstChild($child, 'Choice', self::MC);

            foreach ($choice->childNodes ?? [] as $alternative) {
                if ($alternative instanceof DOMElement) {
                    $this->runChild($alternative, $marks, $pieces, $keepsNotes);
                }
            }

            return;
        }

        if ($child->namespaceURI !== self::W) {
            $this->report->skip("Elemento sconosciuto {$child->nodeName}", $this->where, $child->textContent);

            return;
        }

        match ($child->localName) {
            't' => $pieces->text($child->textContent, $marks),
            'tab' => $pieces->text(' ', $marks),
            'noBreakHyphen' => $pieces->text('-', $marks),
            'cr' => $pieces->lineBreak(),
            'br' => in_array($child->getAttributeNS(self::W, 'type'), ['page', 'column'], true)
                ? $pieces->text(' ', $marks)
                : $pieces->lineBreak(),
            'footnoteReference' => $this->noteReference('footnote', $child, $pieces, $keepsNotes),
            'endnoteReference' => $this->noteReference('endnote', $child, $pieces, $keepsNotes),
            'fldChar' => $this->fieldCharacter($child, $pieces),
            'instrText' => $this->fieldInstruction($child->textContent),
            'drawing', 'pict', 'object' => $this->report->skip('Immagine o casella di testo', $this->where, $child->textContent),
            'sym' => $this->report->skip('Simbolo (w:sym)', $this->where, $child->getAttributeNS(self::W, 'char')),
            default => in_array($child->localName, self::IGNORED, true)
                ? null
                : $this->report->skip("Elemento sconosciuto w:{$child->localName}", $this->where, $child->textContent),
        };
    }

    private function fieldCharacter(DOMElement $fieldCharacter, InlinePieces $pieces): void
    {
        $type = $fieldCharacter->getAttributeNS(self::W, 'fldCharType');

        if ($type === 'begin') {
            $this->fields[] = ['instr' => '', 'result' => false];

            return;
        }

        $last = array_key_last($this->fields);

        if ($last === null) {
            return;
        }

        if ($type === 'separate') {
            $this->fields[$last]['result'] = true;

            return;
        }

        if ($type === 'end') {
            $field = array_pop($this->fields);
            $entry = $this->indexEntry($field['instr']);

            if ($entry !== null) {
                $pieces->index($entry);
            }
        }
    }

    private function fieldInstruction(string $instruction): void
    {
        $last = array_key_last($this->fields);

        if ($last !== null && ! $this->fields[$last]['result']) {
            $this->fields[$last]['instr'] .= $instruction;
        }
    }

    private function simpleField(DOMElement $field, InlinePieces $pieces, bool $keepsNotes): void
    {
        $this->walk($field, $pieces, $keepsNotes);
        $entry = $this->indexEntry($field->getAttributeNS(self::W, 'instr'));

        if ($entry !== null) {
            $pieces->index($entry);
        }
    }

    /**
     * The entry of an XE field, as Word writes it ("Chiesa:crisi" is the entry Chiesa, subentry crisi).
     */
    private function indexEntry(string $instruction): ?string
    {
        if (preg_match('/^\s*XE\s+(.*)$/su', $instruction, $matches) !== 1) {
            return null;
        }

        $argument = mb_trim($matches[1]);

        if (preg_match('/^["“”](.*?)["“”](?:\s|$)/su', $argument, $quoted) === 1) {
            return $quoted[1];
        }

        return $argument;
    }

    /**
     * @param  'footnote'|'endnote'  $kind
     */
    private function noteReference(string $kind, DOMElement $reference, InlinePieces $pieces, bool $keepsNotes): void
    {
        $id = $reference->getAttributeNS(self::W, 'id');
        $element = $this->noteElements[$kind][$id] ?? null;

        if ($element === null) {
            $this->report->warnings[] = "{$this->where}: la nota {$kind} {$id} non esiste nel file.";
        }

        if ($this->isReadingHeading) {
            $this->headingNotes[] = ['kind' => $kind, 'element' => $element];

            return;
        }

        if (! $keepsNotes || $this->transcript === null) {
            $this->report->warnings[] = "{$this->where}: una nota nel testo prima del primo Titolo2, che non appartiene a nessuna trascrizione.";

            return;
        }

        $pieces->note($this->addNote($kind, $element));
    }

    /**
     * Adds a note to the current transcript.
     *
     * @param  'footnote'|'endnote'  $kind
     * @return int the number of the note in the transcript
     */
    private function addNote(string $kind, ?DOMElement $element): int
    {
        if ($this->transcript === null) {
            throw new RuntimeException('No transcript for the note.');
        }

        $number = count($this->transcript['notes']) + 1;
        $this->transcript['notes'][] = ['number' => $number, 'kind' => $kind, 'pieces' => $element !== null ? $this->notePieces($element) : []];
        $this->report->notes++;

        return $number;
    }

    /**
     * The content of a note; its paragraphs are joined by line breaks.
     *
     * @return list<Piece>
     */
    private function notePieces(DOMElement $note): array
    {
        $fields = $this->fields;
        $this->fields = [];
        $pieces = new InlinePieces;
        $paragraphs = 0;

        foreach ($note->childNodes as $child) {
            if (! $child instanceof DOMElement || $child->namespaceURI !== self::W || $child->localName !== 'p') {
                continue;
            }

            if ($paragraphs > 0) {
                $pieces->lineBreak();
            }

            $paragraph = new InlinePieces;
            $this->walk($child, $paragraph, false);
            $this->report->compareText("{$this->where}, nota", $this->sourceText($this->xpath($child), $child), $paragraph->plainText());
            $pieces->append($paragraph);
            $paragraphs++;
        }

        $this->fields = $fields;

        return $pieces->all();
    }

    /**
     * @return list<Mark>
     */
    private function marks(DOMElement $run): array
    {
        $runProperties = $this->firstChild($run, 'rPr');
        $direct = $this->runProperties($runProperties);
        $style = $runProperties !== null ? $this->firstChild($runProperties, 'rStyle') : null;
        $fromStyle = $style !== null ? $this->styleProperties($style->getAttributeNS(self::W, 'val')) : $this->emptyProperties();

        $bold = $direct['bold'] ?? $fromStyle['bold'] ?? false;
        $italic = $direct['italic'] ?? $fromStyle['italic'] ?? false;
        $underline = $direct['underline'] ?? $fromStyle['underline'] ?? false;
        $vertAlign = $direct['vertAlign'] ?? $fromStyle['vertAlign'];
        $color = mb_strtoupper($direct['color'] ?? $fromStyle['color'] ?? 'auto');

        if (! in_array($color, ['AUTO', '000000', ...self::REDS], true)) {
            $this->report->otherColor($color, $this->where, $this->runText($run));
        }

        return array_values(array_filter([
            $bold ? 'bold' : null,
            $italic ? 'italic' : null,
            $underline ? 'underline' : null,
            $vertAlign === 'superscript' ? 'superscript' : null,
            $vertAlign === 'subscript' ? 'subscript' : null,
            in_array($color, self::REDS, true) ? 'red' : null,
        ]));
    }

    private function runText(DOMElement $run): string
    {
        $text = '';

        foreach ($run->childNodes as $child) {
            if ($child instanceof DOMElement && $child->namespaceURI === self::W && $child->localName === 't') {
                $text .= $child->textContent;
            }
        }

        return $text;
    }

    /**
     * @return RunProperties
     */
    private function runProperties(?DOMElement $runProperties): array
    {
        $properties = $this->emptyProperties();

        if ($runProperties === null) {
            return $properties;
        }

        foreach ($runProperties->childNodes as $child) {
            if (! $child instanceof DOMElement || $child->namespaceURI !== self::W) {
                continue;
            }

            $value = $child->hasAttributeNS(self::W, 'val') ? $child->getAttributeNS(self::W, 'val') : null;

            match ($child->localName) {
                'b' => $properties['bold'] = $this->isOn($value),
                'i' => $properties['italic'] = $this->isOn($value),
                'u' => $properties['underline'] = $value !== 'none',
                'vertAlign' => $properties['vertAlign'] = $value,
                'color' => $properties['color'] = $value,
                default => null,
            };
        }

        return $properties;
    }

    /**
     * The run properties of a character style, following its basedOn chain.
     *
     * @return RunProperties
     */
    private function styleProperties(string $styleId, int $depth = 0): array
    {
        $style = $this->styles[$styleId] ?? null;

        if ($style === null || $depth > 10) {
            return $this->emptyProperties();
        }

        $base = $style['basedOn'] !== null ? $this->styleProperties($style['basedOn'], $depth + 1) : $this->emptyProperties();

        return [
            'bold' => $style['properties']['bold'] ?? $base['bold'],
            'italic' => $style['properties']['italic'] ?? $base['italic'],
            'underline' => $style['properties']['underline'] ?? $base['underline'],
            'vertAlign' => $style['properties']['vertAlign'] ?? $base['vertAlign'],
            'color' => $style['properties']['color'] ?? $base['color'],
        ];
    }

    /**
     * @return RunProperties
     */
    private function emptyProperties(): array
    {
        return ['bold' => null, 'italic' => null, 'underline' => null, 'vertAlign' => null, 'color' => null];
    }

    private function isOn(?string $value): bool
    {
        return ! in_array($value, ['0', 'false', 'off'], true);
    }

    /**
     * The lowercase name of the paragraph style ("heading 2", "heading 3", "nomi", …); "normal" when none.
     */
    private function paragraphStyle(DOMElement $paragraph): string
    {
        $properties = $this->firstChild($paragraph, 'pPr');
        $style = $properties !== null ? $this->firstChild($properties, 'pStyle') : null;

        if ($style === null) {
            return 'normal';
        }

        $id = $style->getAttributeNS(self::W, 'val');

        return mb_strtolower($this->styles[$id]['name'] ?? $id);
    }

    /**
     * The visible text of a paragraph read straight from the XML, independently of the conversion.
     */
    private function sourceText(DOMXPath $xpath, DOMElement $paragraph): string
    {
        $outside = 'not(ancestor::w:txbxContent) and not(ancestor::mc:Fallback) and not(ancestor::w:pPr) and not(ancestor::w:rPr)';
        $nodes = $xpath->query(".//w:t[{$outside}] | .//w:tab[{$outside}] | .//w:br[{$outside}] | .//w:cr[{$outside}] | .//w:noBreakHyphen[{$outside}]", $paragraph);
        $text = '';

        foreach ($nodes === false ? [] : $nodes as $node) {
            if (! $node instanceof DOMElement) {
                continue;
            }

            $text .= match ($node->localName) {
                't' => $node->textContent,
                'noBreakHyphen' => '-',
                default => ' ',
            };
        }

        return $text;
    }

    private function countSourceNoteReferences(DOMXPath $xpath, DOMElement $paragraph): int
    {
        $count = $xpath->evaluate('count(.//w:footnoteReference[not(ancestor::mc:Fallback)] | .//w:endnoteReference[not(ancestor::mc:Fallback)])', $paragraph);

        return is_numeric($count) ? (int) $count : 0;
    }

    private function countSourceIndexFields(DOMXPath $xpath, DOMElement $paragraph): int
    {
        $instructions = '';
        $nodes = $xpath->query('.//w:instrText[not(ancestor::mc:Fallback)]', $paragraph);

        foreach ($nodes === false ? [] : $nodes as $node) {
            $instructions .= $node instanceof DOMElement ? $node->textContent : '';
        }

        $simple = $xpath->query('.//w:fldSimple/@w:instr', $paragraph);

        foreach ($simple === false ? [] : $simple as $node) {
            $instructions .= $node instanceof DOMAttr ? ' '.$node->value : '';
        }

        return (int) preg_match_all('/(?<![A-Za-z])XE\s/u', $instructions);
    }

    private function xpath(DOMElement $element): DOMXPath
    {
        if ($element->ownerDocument === null) {
            throw new RuntimeException('A paragraph without a document.');
        }

        $xpath = new DOMXPath($element->ownerDocument);
        $xpath->registerNamespace('w', self::W);
        $xpath->registerNamespace('mc', self::MC);

        return $xpath;
    }

    private function firstChild(DOMElement $parent, string $localName, string $namespace = self::W): ?DOMElement
    {
        foreach ($parent->childNodes as $child) {
            if ($child instanceof DOMElement && $child->namespaceURI === $namespace && $child->localName === $localName) {
                return $child;
            }
        }

        return null;
    }

    /**
     * Loads the small parts in full: the styles and the footnotes and endnotes.
     */
    private function loadParts(string $path): void
    {
        $zip = new ZipArchive;

        if ($zip->open($path) !== true) {
            throw new RuntimeException("Cannot open {$path} as a DOCX.");
        }

        $this->styles = $this->loadStyles($zip->getFromName('word/styles.xml'));
        $this->noteElements = [
            'footnote' => $this->loadNotes($zip->getFromName('word/footnotes.xml'), 'footnote'),
            'endnote' => $this->loadNotes($zip->getFromName('word/endnotes.xml'), 'endnote'),
        ];
        $zip->close();
    }

    /**
     * @return array<string, array{name: string, basedOn: ?string, properties: RunProperties}>
     */
    private function loadStyles(string|false $xml): array
    {
        $document = $this->parse($xml);

        if ($document === null) {
            return [];
        }

        $styles = [];

        foreach ($document->getElementsByTagNameNS(self::W, 'style') as $style) {
            $name = $this->firstChild($style, 'name');
            $basedOn = $this->firstChild($style, 'basedOn');
            $id = $style->getAttributeNS(self::W, 'styleId');
            $styles[$id] = [
                'name' => $name?->getAttributeNS(self::W, 'val') ?? $id,
                'basedOn' => $basedOn?->getAttributeNS(self::W, 'val'),
                'properties' => $this->runProperties($this->firstChild($style, 'rPr')),
            ];
        }

        return $styles;
    }

    /**
     * @return array<string, DOMElement>
     */
    private function loadNotes(string|false $xml, string $kind): array
    {
        $document = $this->parse($xml);

        if ($document === null) {
            return [];
        }

        $notes = [];

        foreach ($document->getElementsByTagNameNS(self::W, $kind) as $note) {
            $notes[$note->getAttributeNS(self::W, 'id')] = $note;
        }

        return $notes;
    }

    private function parse(string|false $xml): ?DOMDocument
    {
        if ($xml === false || $xml === '') {
            return null;
        }

        $document = new DOMDocument;

        return $document->loadXML($xml, LIBXML_PARSEHUGE | LIBXML_NONET) ? $document : null;
    }
}
