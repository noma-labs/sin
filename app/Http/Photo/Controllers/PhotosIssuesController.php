<?php

declare(strict_types=1);

namespace App\Photo\Controllers;

use App\Photo\Models\PhotoIssue;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use stdClass;

final class PhotosIssuesController
{
    /** @var array<string, string> */
    public const ISSUE_LABELS = [
        'not_yet_born' => 'Persona non ancora nata',
        'already_deceased' => 'Persona già deceduta',
        'year_mismatch_description' => 'Anno non corrispondente alla descrizione',
        'year_like_number_in_description' => "Numero simile all'anno nella descrizione",
        StripeIssuesController::ISSUE_TYPE => 'Data da controllare con la striscia',
    ];

    public function index(Request $request): View
    {
        $status = $request->query('status', 'open');
        $type = $request->query('type');
        $type = is_string($type) && array_key_exists($type, self::ISSUE_LABELS) ? $type : null;

        $countsByType = DB::connection('db_foto')
            ->table('photos_issues')
            ->when(
                $status === 'resolved',
                fn ($query) => $query->whereNotNull('resolved_at'),
                fn ($query) => $query->whereNull('resolved_at'),
            )
            ->selectRaw('issue_type, COUNT(*) as total')
            ->groupBy('issue_type')
            ->pluck('total', 'issue_type')
            ->map(fn (mixed $total): int => is_numeric($total) ? (int) $total : 0)
            ->all();

        $query = DB::connection('db_foto')
            ->table('photos_issues')
            ->selectRaw('
                photos_issues.id,
                photos_issues.issue_type,
                photos_issues.photo_persona_name,
                photos_issues.note,
                photos_issues.resolved_at,
                photos.id as photo_id,
                photos.file_name,
                photos.source_file,
                photos.taken_at,
                photos.description,
                photos.location,
                photos.dbf_id,
                p.id as persona_id,
                p.nome,
                p.cognome,
                p.data_nascita,
                p.data_decesso,
                dbf_all.datnum,
                dbf_all.anum,
                dbf_all.descrizione as description
            ')
            ->leftJoin('photos', 'photos.id', '=', 'photos_issues.photo_id')
            ->leftJoin('db_nomadelfia.persone as p', 'p.id', '=', 'photos_issues.persona_id')
            ->leftJoin('dbf_all', 'dbf_all.id', '=', 'photos.dbf_id')
            ->when($type !== null, fn ($query) => $query->where('photos_issues.issue_type', $type));

        if ($status === 'resolved') {
            $issues = $query->whereNotNull('photos_issues.resolved_at')
                ->latest('photos_issues.resolved_at')
                ->paginate(1)
                ->withQueryString();
        } else {
            $issues = $query->whereNull('photos_issues.resolved_at')
                ->orderBy('dbf_all.datnum', 'asc')
                ->paginate(1)
                ->withQueryString();
        }

        $issues->through(fn (mixed $issue): object => $this->withParsedNote($issue));

        $issueLabels = self::ISSUE_LABELS;

        return view('photo.issues.index', compact('issues', 'status', 'type', 'countsByType', 'issueLabels'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'taken_at' => ['nullable', 'date'],
        ]);

        $issue = PhotoIssue::query()->with('photo')->findOrFail($id);

        if ($validated['taken_at'] ?? null) {
            $oldDate = $issue->photo->taken_at
                ? $issue->photo->taken_at->format('Y-m-d')
                : 'null';
            $newDate = $validated['taken_at'];

            $issue->photo->update(['taken_at' => $newDate]);

            $dateMeta = "old_taken_at={$oldDate}|new_taken_at={$newDate}";
            $existing = $issue->note;
            $issue->update([
                'note' => $existing ? "{$existing}|{$dateMeta}" : $dateMeta,
            ]);
        }

        return back()->with('success', 'Data foto aggiornata con successo.');
    }

    public function resolve(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $issue = PhotoIssue::query()->findOrFail($id);

        $existing = $issue->note;
        $userNote = $validated['note'] ?: null;
        $note = collect([$existing, $userNote])->filter()->implode('|');

        $issue->update([
            'resolved_at' => now(),
            'note' => $note ?: null,
        ]);

        return back()->with('success', 'Problema risolto con successo.');
    }

    public function unresolve(int $id): RedirectResponse
    {
        $issue = PhotoIssue::query()->findOrFail($id);

        $issue->update([
            'resolved_at' => null,
        ]);

        return to_route('photos.issues.index')->with('success', 'Problema riaperto con successo.');
    }

    private function withParsedNote(mixed $issue): stdClass
    {
        /** @var stdClass $issue */
        $issue = (object) $issue;
        $note = $issue->note ?? null;
        $parts = $note ? explode('|', (string) $note) : [];
        $dateChanges = [];
        $plainNotes = [];
        $pendingOld = null;

        foreach ($parts as $part) {
            if (str_starts_with($part, 'old_taken_at=')) {
                $pendingOld = mb_substr($part, mb_strlen('old_taken_at='));
            } elseif (str_starts_with($part, 'new_taken_at=') && $pendingOld !== null) {
                $dateChanges[] = ['from' => $pendingOld, 'to' => mb_substr($part, mb_strlen('new_taken_at='))];
                $pendingOld = null;
            } elseif (mb_trim($part) !== '') {
                $plainNotes[] = $part;
            }
        }

        $issue->date_changes = $dateChanges;
        $issue->plain_notes = $plainNotes;

        return $issue;
    }
}
