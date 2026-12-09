<?php

declare(strict_types=1);

namespace App\Photo\Controllers;

use App\Photo\Models\PhotoIssue;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use stdClass;

final class PhotosIssuesBulkUpdateController
{
    public function index(Request $request): View
    {
        $type = $request->query('type');
        $type = is_string($type) && array_key_exists($type, PhotosIssuesController::ISSUE_LABELS) ? $type : null;

        $allOpenIssuesQuery = DB::connection('db_foto')
            ->table('photos_issues')
            ->leftJoin('photos', 'photos.id', '=', 'photos_issues.photo_id')
            ->leftJoin('dbf_all', 'dbf_all.id', '=', 'photos.dbf_id')
            ->whereNull('photos_issues.resolved_at')
            ->whereNotNull('dbf_all.datnum');

        $countsByType = (clone $allOpenIssuesQuery)
            ->selectRaw('photos_issues.issue_type, COUNT(DISTINCT dbf_all.datnum) as total')
            ->groupBy('photos_issues.issue_type')
            ->pluck('total', 'issue_type')
            ->map(fn (mixed $total): int => is_numeric($total) ? (int) $total : 0)
            ->all();

        $openIssuesQuery = (clone $allOpenIssuesQuery)
            ->when($type !== null, fn ($query) => $query->where('photos_issues.issue_type', $type));

        $photosWithIssuesCount = (clone $openIssuesQuery)
            ->distinct()
            ->count('photos_issues.photo_id');

        $stripesWithIssuesCount = (clone $openIssuesQuery)
            ->distinct()
            ->count('dbf_all.datnum');

        $datnumGroups = (clone $openIssuesQuery)
            ->selectRaw('
                photos_issues.issue_type,
                dbf_all.datnum,
                MIN(dbf_all.id) as dbf_id,
                MIN(dbf_all.anum) as anum,
                MIN(dbf_all.descrizione) as dbf_descrizione,
                MIN(dbf_all.localita) as localita,
                MIN(dbf_all.argomento) as argomento,
                MIN(dbf_all.data) as strip_date,
                COUNT(photos_issues.id) as issue_count
            ')
            ->groupBy('photos_issues.issue_type', 'dbf_all.datnum')
            ->orderBy('dbf_all.datnum', 'asc')
            ->orderBy('photos_issues.issue_type', 'asc')
            ->paginate(1)
            ->withQueryString();

        /** @var stdClass|null $currentGroup */
        $currentGroup = $datnumGroups->first();

        $issues = $currentGroup
            ? DB::connection('db_foto')
                ->table('photos_issues')
                ->selectRaw('
                    photos_issues.id,
                    photos_issues.issue_type,
                    photos_issues.photo_persona_name,
                    photos_issues.note,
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
                    dbf_all.data as strip_date,
                    dbf_all.descrizione as dbf_descrizione
                ')
                ->leftJoin('photos', 'photos.id', '=', 'photos_issues.photo_id')
                ->leftJoin('db_nomadelfia.persone as p', 'p.id', '=', 'photos_issues.persona_id')
                ->leftJoin('dbf_all', 'dbf_all.id', '=', 'photos.dbf_id')
                ->whereNull('photos_issues.resolved_at')
                ->where('dbf_all.datnum', $currentGroup->datnum)
                ->where('photos_issues.issue_type', $currentGroup->issue_type)
                ->oldest('photos.taken_at')
                ->get()
            : collect();

        $issueLabels = PhotosIssuesController::ISSUE_LABELS;

        return view('photo.issues.bulk', compact(
            'datnumGroups',
            'issues',
            'photosWithIssuesCount',
            'stripesWithIssuesCount',
            'type',
            'countsByType',
            'issueLabels',
        ));
    }

    public function bulkUpdate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'taken_at' => ['required', 'date'],
            'issue_ids' => ['required', 'array', 'min:1'],
            'issue_ids.*' => ['required', 'integer'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        /** @var \Illuminate\Database\Eloquent\Collection<int, PhotoIssue> $issues */
        $issues = PhotoIssue::query()
            ->with('photo')
            ->whereIn('id', $validated['issue_ids'])
            ->get();

        $resolvedAt = now();
        $description = mb_trim((string) ($validated['description'] ?? ''));
        $descriptionNote = $description !== '' ? $description : null;

        foreach ($issues as $issue) {
            /** @var PhotoIssue $issue */
            $oldDate = $issue->photo->taken_at
                ? $issue->photo->taken_at->format('Y-m-d')
                : 'null';
            $newDate = $validated['taken_at'];

            $issue->photo->update(['taken_at' => $newDate]);

            $dateMeta = "old_taken_at={$oldDate}|new_taken_at={$newDate}";
            $existing = $issue->note;
            $issue->update([
                'note' => collect([$existing, $dateMeta, $descriptionNote])->filter()->implode('|'),
                'resolved_at' => $resolvedAt,
            ]);
        }

        $count = $issues->count();

        return back()->with('success', "Data aggiornata per {$count} foto con successo.");
    }
}
