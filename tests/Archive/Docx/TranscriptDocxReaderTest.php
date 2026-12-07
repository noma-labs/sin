<?php

declare(strict_types=1);

use App\Archive\Docx\DocxImportReport;
use App\Archive\Docx\MarkdownWriter;
use App\Archive\Docx\TranscriptDocument;
use App\Archive\Docx\TranscriptDocxReader;
use Illuminate\Support\Facades\Storage;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\MarkdownConverter;

/**
 * Builds a DOCX with the given body, footnotes and the styles of the yearly transcripts.
 */
function transcriptsDocx(string $body, string $footnotes = ''): string
{
    $namespaces = 'xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:mc="http://schemas.openxmlformats.org/markup-compatibility/2006"';
    $styles = <<<'XML'
        <w:style w:type="paragraph" w:styleId="Titolo2"><w:name w:val="heading 2"/></w:style>
        <w:style w:type="paragraph" w:styleId="Titolo3"><w:name w:val="heading 3"/></w:style>
        <w:style w:type="paragraph" w:styleId="Nomi"><w:name w:val="Nomi"/></w:style>
        <w:style w:type="paragraph" w:styleId="Sommario1"><w:name w:val="toc 1"/></w:style>
        <w:style w:type="character" w:styleId="Forte"><w:name w:val="Strong Emphasis"/><w:rPr><w:b/></w:rPr></w:style>
        <w:style w:type="character" w:styleId="Rimando"><w:name w:val="footnote reference"/><w:rPr><w:vertAlign w:val="superscript"/></w:rPr></w:style>
        XML;

    $path = tempnam(sys_get_temp_dir(), 'docx').'.docx';
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $zip->addFromString('word/document.xml', "<?xml version=\"1.0\" encoding=\"UTF-8\"?><w:document {$namespaces}><w:body>{$body}</w:body></w:document>");
    $zip->addFromString('word/styles.xml', "<?xml version=\"1.0\" encoding=\"UTF-8\"?><w:styles {$namespaces}>{$styles}</w:styles>");
    $zip->addFromString('word/footnotes.xml', "<?xml version=\"1.0\" encoding=\"UTF-8\"?><w:footnotes {$namespaces}><w:footnote w:type=\"separator\" w:id=\"-1\"><w:p><w:r><w:separator/></w:r></w:p></w:footnote>{$footnotes}</w:footnotes>");
    $zip->close();

    return $path;
}

function heading(string $text): string
{
    return "<w:p><w:pPr><w:pStyle w:val=\"Titolo2\"/></w:pPr><w:r><w:t>{$text}</w:t></w:r></w:p>";
}

function twoTranscriptsDocx(): string
{
    $body = <<<'XML'
        <w:p><w:r><w:t>Indice dell'anno</w:t></w:r></w:p>
        <w:p><w:pPr><w:pStyle w:val="Titolo2"/></w:pPr><w:r><w:t>76010511 PRIMO</w:t></w:r><w:r><w:t xml:space="preserve"> DISCORSO</w:t></w:r></w:p>
        <w:p><w:pPr><w:pStyle w:val="Nomi"/></w:pPr><w:r><w:t>Es. spir. 2009 – N. 14</w:t></w:r></w:p>
        <w:p>
          <w:r><w:rPr><w:b/></w:rPr><w:t>Don Zeno:</w:t></w:r>
          <w:r><w:t xml:space="preserve"> Allora mi dice: “</w:t></w:r>
          <w:r><w:rPr><w:i/></w:rPr><w:t>ex abundantia cordis</w:t></w:r>
          <w:r><w:t>”</w:t></w:r>
          <w:r><w:rPr><w:rStyle w:val="Rimando"/></w:rPr><w:footnoteReference w:id="1"/></w:r>
          <w:r><w:t>.</w:t></w:r>
        </w:p>
        <w:p/>
        <w:p>
          <w:pPr><w:tabs><w:tab w:val="left" w:pos="720"/></w:tabs></w:pPr>
          <w:r><w:t xml:space="preserve">La </w:t></w:r>
          <w:r><w:rPr><w:rStyle w:val="Forte"/></w:rPr><w:t>Chiesa</w:t></w:r>
          <w:r><w:rPr><w:b/></w:rPr><w:fldChar w:fldCharType="begin"/></w:r>
          <w:r><w:rPr><w:b/></w:rPr><w:instrText xml:space="preserve"> XE "Chiesa:</w:instrText></w:r>
          <w:r><w:rPr><w:b/></w:rPr><w:instrText xml:space="preserve">crisi" </w:instrText></w:r>
          <w:r><w:rPr><w:b/></w:rPr><w:fldChar w:fldCharType="end"/></w:r>
          <w:r><w:rPr><w:b/></w:rPr><w:t xml:space="preserve"> oggi</w:t></w:r>
          <w:r><w:tab/><w:t>dopo il tab</w:t><w:br/><w:t xml:space="preserve">seconda riga </w:t></w:r>
          <w:r><w:rPr><w:color w:val="FF0000"/></w:rPr><w:t>16.37</w:t></w:r>
        </w:p>
        <w:p>
          <w:r><w:rPr><w:u w:val="single"/></w:rPr><w:t>sottolineato</w:t></w:r>
          <w:r><w:rPr><w:rStyle w:val="Forte"/><w:b w:val="0"/></w:rPr><w:t xml:space="preserve"> non grassetto </w:t></w:r>
          <w:r><w:t>H</w:t></w:r><w:r><w:rPr><w:vertAlign w:val="subscript"/></w:rPr><w:t>2</w:t></w:r>
          <w:r><w:t xml:space="preserve">O, 1</w:t></w:r><w:r><w:rPr><w:vertAlign w:val="superscript"/></w:rPr><w:t>a</w:t></w:r>
          <w:r><w:rPr><w:smallCaps/></w:rPr><w:t xml:space="preserve"> UNA:</w:t></w:r>
          <w:r><w:rPr><w:color w:val="0000FF"/></w:rPr><w:t xml:space="preserve"> blu</w:t></w:r>
        </w:p>
        <w:p>
          <w:r><w:rPr><w:color w:val="EE0000"/></w:rPr><w:t xml:space="preserve">(non si capisce) </w:t></w:r><w:r><w:t xml:space="preserve">Pagina </w:t></w:r>
          <w:r><w:fldChar w:fldCharType="begin"/></w:r><w:r><w:instrText>PAGE</w:instrText></w:r>
          <w:r><w:fldChar w:fldCharType="separate"/></w:r><w:r><w:t>7</w:t></w:r><w:r><w:fldChar w:fldCharType="end"/></w:r>
          <w:r><mc:AlternateContent><mc:Choice Requires="wps"><w:drawing><w:txbxContent><w:p><w:r><w:t>Schema – sintesi</w:t></w:r></w:p></w:txbxContent></w:drawing></mc:Choice><mc:Fallback><w:pict/></mc:Fallback></mc:AlternateContent></w:r>
        </w:p>
        <w:p><w:pPr><w:pStyle w:val="Titolo3"/></w:pPr><w:r><w:t>Un sottotitolo</w:t></w:r></w:p>
        <w:tbl><w:tr><w:tc><w:p><w:r><w:t>testo in tabella</w:t></w:r></w:p></w:tc></w:tr></w:tbl>
        <w:p><w:r><w:t># non titolo *stelle* _sotto_ [parentesi] {graffe} &lt;tag&gt; &amp;amp; \ fine</w:t></w:r></w:p>
        <w:p><w:pPr><w:pStyle w:val="Titolo2"/></w:pPr></w:p>
        <w:p><w:r><w:t>1976. anno</w:t></w:r></w:p>
        <w:p><w:pPr><w:pStyle w:val="Titolo2"/></w:pPr><w:r><w:t>76020200AIL MATRIMONIO</w:t></w:r><w:r><w:rPr><w:rStyle w:val="Rimando"/></w:rPr><w:footnoteReference w:id="3"/></w:r></w:p>
        <w:p><w:r><w:t>Il vescovo</w:t></w:r><w:r><w:rPr><w:rStyle w:val="Rimando"/></w:rPr><w:footnoteReference w:id="2"/></w:r><w:r><w:t xml:space="preserve"> di </w:t></w:r><w:smartTag w:element="place"><w:smartTagPr><w:attr w:name="ProductID" w:val="Carpi"/></w:smartTagPr><w:r><w:t>Carpi</w:t></w:r></w:smartTag><w:r><w:t>.</w:t></w:r></w:p>
        <w:p><w:r><w:t>Sommario</w:t></w:r></w:p>
        <w:p>
          <w:pPr><w:pStyle w:val="Sommario1"/></w:pPr>
          <w:r><w:fldChar w:fldCharType="begin"/></w:r><w:r><w:instrText xml:space="preserve"> TOC \o "1-3" \h </w:instrText></w:r><w:r><w:fldChar w:fldCharType="separate"/></w:r>
          <w:hyperlink w:anchor="_Toc1"><w:r><w:t>76010511 PRIMO DISCORSO</w:t></w:r><w:r><w:tab/><w:t>1</w:t></w:r></w:hyperlink>
        </w:p>
        <w:p><w:pPr><w:pStyle w:val="Sommario1"/></w:pPr><w:hyperlink w:anchor="_Toc2"><w:r><w:t>76020200AIL MATRIMONIO</w:t></w:r><w:r><w:tab/><w:t>2</w:t></w:r></w:hyperlink></w:p>
        <w:p><w:r><w:fldChar w:fldCharType="end"/></w:r></w:p>
        XML;

    $footnotes = <<<'XML'
        <w:footnote w:id="1"><w:p><w:r><w:footnoteRef/></w:r><w:r><w:t xml:space="preserve"> Mt 12, 34</w:t></w:r></w:p></w:footnote>
        <w:footnote w:id="2"><w:p><w:r><w:footnoteRef/></w:r><w:r><w:t xml:space="preserve"> Mons. </w:t></w:r><w:r><w:rPr><w:b/></w:rPr><w:t>Giovanni Pranzini</w:t></w:r><w:r><w:t>, vescovo di Carpi</w:t></w:r></w:p></w:footnote>
        <w:footnote w:id="3"><w:p><w:r><w:footnoteRef/></w:r><w:r><w:t xml:space="preserve"> Registrazione su nastro.</w:t></w:r></w:p></w:footnote>
        XML;

    return transcriptsDocx($body, $footnotes);
}

/**
 * @return array{0: list<TranscriptDocument>, 1: DocxImportReport}
 */
function readTranscripts(string $path): array
{
    $report = new DocxImportReport;
    $documents = iterator_to_array((new TranscriptDocxReader)->read($path, $report), false);

    return [$documents, $report];
}

it('writes each transcript of a docx as markdown, keeping formatting, notes and index entries', function (): void {
    [$documents] = readTranscripts(twoTranscriptsDocx());
    $writer = new MarkdownWriter;

    expect($documents)->toHaveCount(2)
        ->and($writer->write($documents[0]))->toBe(<<<'MD'
            ---
            heading: "76010511 PRIMO DISCORSO"
            code: "76010511"
            title: "PRIMO DISCORSO"
            references:
              - "Es. spir. 2009 – N. 14"
            ---

            **Don Zeno:** Allora mi dice: “*ex abundantia cordis*”[^1].

            La **Chiesa{XE "Chiesa:crisi"} oggi** dopo il tab\
            seconda riga {16.37}

            <u>sottolineato</u> non grassetto H<sub>2</sub>O, 1<sup>a</sup> UNA: blu

            {(non si capisce)} Pagina 7

            ## Un sottotitolo

            testo in tabella

            \# non titolo \*stelle\* \_sotto\_ \[parentesi\] \{graffe\} \<tag\> \&amp; \\ fine

            1976\. anno

            [^1]: Mt 12, 34

            MD)
        ->and($writer->write($documents[1]))->toBe(<<<'MD'
            ---
            heading: "76020200AIL MATRIMONIO"
            code: null
            title: null
            references: []
            heading_notes: [1]
            ---

            Il vescovo[^2] di Carpi.

            [^1]: Registrazione su nastro.

            [^2]: Mons. **Giovanni Pranzini**, vescovo di Carpi

            MD);
});

it('checks that no text, note or index entry is lost and reports what it did not read', function (): void {
    [$documents, $report] = readTranscripts(twoTranscriptsDocx());

    expect($report->isFaithful())->toBeTrue()
        ->and($report->transcripts)->toBe(2)
        ->and($report->notes)->toBe(3)
        ->and($report->sourceNoteReferences)->toBe(3)
        ->and($report->indexEntries)->toBe(1)
        ->and($report->sourceIndexFields)->toBe(1)
        ->and($report->references)->toBe(1)
        ->and($report->subheadings)->toBe(1)
        ->and($report->lineBreaks)->toBe(1)
        ->and($report->textBeforeFirstHeading)->toBe(["Indice dell'anno"])
        ->and($report->headingsWithoutCode)->toBe(['76020200AIL MATRIMONIO'])
        ->and($report->emptyHeadings)->toBe(['76010511 PRIMO DISCORSO'])
        ->and($report->otherColors)->toBe(['0000FF' => ['count' => 1, 'where' => ['76010511 PRIMO DISCORSO'], 'text' => ['blu']]])
        ->and($report->skipped)->toBe([
            'Immagine o casella di testo' => ['count' => 1, 'where' => ['76010511 PRIMO DISCORSO'], 'text' => ['Schema – sintesi']],
            'Tabella (il testo delle celle è letto come paragrafi)' => ['count' => 1, 'where' => ['76010511 PRIMO DISCORSO'], 'text' => []],
            'Sommario automatico di Word (righe non lette)' => ['count' => 3, 'where' => ['76020200AIL MATRIMONIO'], 'text' => []],
        ])
        ->and($documents[1]->headingNotes)->toBe([1])
        ->and($report->warnings)->toBe([]);
});

it('fails the check when the word has text in a place the reader does not read', function (): void {
    $body = heading('76010511').'<w:p><w:r><w:t xml:space="preserve">Testo letto </w:t></w:r><w:customElement><w:r><w:t>testo perso</w:t></w:r></w:customElement></w:p>';

    [, $report] = readTranscripts(transcriptsDocx($body));

    expect($report->isTextIdentical())->toBeFalse()
        ->and($report->isFaithful())->toBeFalse()
        ->and($report->textDifferences[0])->toBe(['where' => '76010511', 'expected' => 'Testo letto testo perso', 'actual' => 'Testo letto'])
        ->and(array_keys($report->skipped))->toBe(['Elemento sconosciuto w:customElement']);
});

it('escapes the text so a markdown parser gives it back unchanged', function (string $text, array $marks): void {
    $environment = new Environment(['html_input' => 'allow']);
    $environment->addExtension(new CommonMarkCoreExtension);
    $markdown = (new MarkdownWriter)->paragraph([
        ['type' => 'text', 'text' => 'prima', 'marks' => []],
        ['type' => 'text', 'text' => $text, 'marks' => $marks],
        ['type' => 'text', 'text' => 'dopo', 'marks' => []],
    ]);

    $html = (string) (new MarkdownConverter($environment))->convert($markdown);

    expect(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'))->toBe("prima{$text}dopo\n");
})->with([
    'emphasis characters' => [' *stelle* e _sotto_ ', []],
    'link and footnote syntax' => [' [testo](url) e [^1] ', []],
    'braces of the conventions' => [' {16.37} e {XE "a"} ', []],
    'html and entities' => [' <b>tag</b> &amp; &copy; ', []],
    'backslash and code' => [' \\ e `codice` ', []],
    'bold ending on punctuation before a letter' => ['’unum', ['bold']],
    'italic starting on punctuation after a letter' => ['. "Neque"', ['italic']],
    'bold and italic together' => [' Zeno ', ['bold', 'italic']],
]);

it('escapes the start of a line that markdown would read as a heading, list, quote or break', function (string $text): void {
    $environment = new Environment;
    $environment->addExtension(new CommonMarkCoreExtension);
    $markdown = (new MarkdownWriter)->paragraph([['type' => 'text', 'text' => $text, 'marks' => []]]);

    $html = (string) (new MarkdownConverter($environment))->convert($markdown);

    expect($html)->toBe('<p>'.htmlspecialchars($text, ENT_NOQUOTES)."</p>\n");
})->with(['# titolo', '- lista', '+ lista', '> citazione', '1976. anno', '3) punto', '---', '===']);

it('prints the check of a docx and writes one markdown file per transcript', function (): void {
    Storage::fake('transcripts_originals');
    Storage::disk('transcripts_originals')->put('1976registrazioni.docx', (string) file_get_contents(twoTranscriptsDocx()));
    $dump = sys_get_temp_dir().'/transcripts-check-'.uniqid();

    $this->artisan('transcripts:check-docx', ['file' => '1976registrazioni.docx', '--dump' => $dump])
        ->expectsOutputToContain('✓ Testo identico al Word')
        ->expectsOutputToContain('✓ Note complete')
        ->expectsOutputToContain('Titolo senza un codice valido: 76020200AIL MATRIMONIO')
        ->expectsOutputToContain('Colore ignorato #0000FF: 1 parti in 76010511 PRIMO DISCORSO — testo: blu')
        ->expectsOutputToContain('Titolo2 vuoto, ignorato, dopo: 76010511 PRIMO DISCORSO')
        ->assertSuccessful();

    expect(glob("{$dump}/*.md"))->toHaveCount(2)
        ->and((string) file_get_contents("{$dump}/76010511.md"))->toContain('**Don Zeno:**')
        ->and((string) file_get_contents("{$dump}/76020200ail-matrimonio.md"))->toContain('Il vescovo[^2] di Carpi.');
});

it('fails the check command when text is lost', function (): void {
    Storage::fake('transcripts_originals');
    $body = heading('76010511').'<w:p><w:customElement><w:r><w:t>testo perso</w:t></w:r></w:customElement></w:p>';
    Storage::disk('transcripts_originals')->put('perso.docx', (string) file_get_contents(transcriptsDocx($body)));

    $this->artisan('transcripts:check-docx', ['file' => 'perso.docx'])
        ->expectsOutputToContain('✗ Testo diverso dal Word in 1 paragrafi')
        ->assertFailed();
});
