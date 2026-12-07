<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Archive\Docx\DocxImportReport;
use App\Archive\Docx\MarkdownWriter;
use App\Archive\Docx\TranscriptDocxReader;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class TranscriptsCheckDocxCommand extends Command
{
    protected $signature = 'transcripts:check-docx
                                {file : DOCX filename from the transcripts_originals disk}
                                {--dump= : Folder where to write one Markdown file per transcript}';

    protected $description = 'Read a yearly DOCX of transcripts without writing to the database, and check that no text, note or index entry is lost';

    public function handle(TranscriptDocxReader $reader, MarkdownWriter $writer): int
    {
        $file = $this->argument('file');

        if (! is_string($file)) {
            $this->error('Missing file argument.');

            return self::FAILURE;
        }

        $path = Storage::disk('transcripts_originals')->path($file);

        if (! is_file($path)) {
            $this->error("File not found in transcripts_originals: {$path}");

            return self::FAILURE;
        }

        $dump = $this->dumpFolder();
        $report = new DocxImportReport;
        $started = microtime(true);
        $written = [];

        foreach ($reader->read($path, $report) as $document) {
            if ($dump === null) {
                continue;
            }

            $name = Str::slug($document->code ?? $document->heading) ?: 'senza-titolo';
            $written[$name] = ($written[$name] ?? 0) + 1;
            $suffix = $written[$name] > 1 ? '-'.$written[$name] : '';
            File::put("{$dump}/{$name}{$suffix}.md", $writer->write($document));
        }

        $this->printReport($file, $report, microtime(true) - $started, $dump);

        return $report->isFaithful() ? self::SUCCESS : self::FAILURE;
    }

    private function dumpFolder(): ?string
    {
        $dump = $this->option('dump');

        if (! is_string($dump) || $dump === '') {
            return null;
        }

        $folder = str_starts_with($dump, '/') ? $dump : base_path($dump);
        File::ensureDirectoryExists($folder);

        return $folder;
    }

    private function printReport(string $file, DocxImportReport $report, float $seconds, ?string $dump): void
    {
        $this->info($file);
        $this->table(['', ''], [
            ['Trascrizioni', $report->transcripts],
            ['Paragrafi', $report->paragraphs],
            ['Sottotitoli (Titolo3)', $report->subheadings],
            ['Riferimenti (Nomi)', $report->references],
            ['Note', "{$report->notes} / {$report->sourceNoteReferences} nel Word"],
            ['Voci d\'indice XE', "{$report->indexEntries} / {$report->sourceIndexFields} nel Word"],
            ['A capo (Shift+Enter)', $report->lineBreaks],
            ...array_map(fn (string $mark, int $count): array => ["Parti in {$mark}", $count], array_keys($report->marks), $report->marks),
        ]);

        $this->line($report->isTextIdentical()
            ? '<fg=green>✓ Testo identico al Word</>'
            : '<fg=red>✗ Testo diverso dal Word in '.count($report->textDifferences).' paragrafi</>');
        $this->line($report->areNotesComplete() ? '<fg=green>✓ Note complete</>' : '<fg=red>✗ Note mancanti</>');
        $this->line($report->areIndexEntriesComplete() ? '<fg=green>✓ Voci d\'indice complete</>' : '<fg=red>✗ Voci d\'indice mancanti</>');

        foreach (array_slice($report->textDifferences, 0, 10) as $difference) {
            $this->line("  <fg=red>{$difference['where']}</>");
            $this->line('    Word:      '.Str::limit($difference['expected'], 200));
            $this->line('    Letto:     '.Str::limit($difference['actual'], 200));
        }

        $this->warnings($report);

        $this->newLine();
        $this->line(sprintf('Tempo %.1f s, memoria massima %d MB', $seconds, (int) round(memory_get_peak_usage(true) / 1048576)));

        if ($dump !== null) {
            $this->line("Markdown scritto in {$dump}");
        }
    }

    private function warnings(DocxImportReport $report): void
    {
        if ($report->textBeforeFirstHeading !== []) {
            $this->warn('Testo prima del primo Titolo2 (non appartiene a nessuna trascrizione):');

            foreach ($report->textBeforeFirstHeading as $text) {
                $this->line('  '.Str::limit($text, 150));
            }
        }

        foreach ($report->emptyHeadings as $where) {
            $this->warn("Titolo2 vuoto, ignorato, dopo: {$where}");
        }

        foreach ($report->headingsWithoutCode as $heading) {
            $this->warn("Titolo senza un codice valido: {$heading}");
        }

        foreach ($report->duplicateCodes() as $code => $count) {
            $this->warn("Codice ripetuto {$count} volte: {$code}");
        }

        foreach ($report->skipped as $element => $skipped) {
            $text = $skipped['text'] !== [] ? ' — testo: '.Str::limit(implode(' | ', $skipped['text']), 150) : '';
            $this->warn("Non letto: {$element} ({$skipped['count']}) in ".Str::limit(implode(', ', $skipped['where']), 150).$text);
        }

        foreach ($report->otherColors as $color => $colored) {
            $text = $colored['text'] !== [] ? ' — testo: '.Str::limit(implode(' | ', $colored['text']), 150) : '';
            $this->warn("Colore ignorato #{$color}: {$colored['count']} parti in ".Str::limit(implode(', ', $colored['where']), 150).$text);
        }

        foreach (array_unique($report->warnings) as $warning) {
            $this->warn($warning);
        }
    }
}
