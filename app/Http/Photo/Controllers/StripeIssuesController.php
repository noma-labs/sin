<?php

declare(strict_types=1);

namespace App\Photo\Controllers;

use App\Photo\Models\DbfAll;
use App\Photo\Models\PhotoIssue;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class StripeIssuesController
{
    public const ISSUE_TYPE = 'stripe_date_check';

    /**
     * Adds every photo of the striscia to the issues, to check its date with the others of the striscia in the bulk
     * update, which keeps the old and the new date of each photo and resolves its issue; the photos that already have
     * an open issue of this type are not added twice. Opens the striscia in the bulk update.
     */
    public function store(DbfAll $stripe): RedirectResponse
    {
        /** @var Collection<int, int> $photoIds */
        $photoIds = $stripe->photos()
            ->whereNotExists(fn (Builder $query) => $query
                ->from('photos_issues')
                ->whereColumn('photos_issues.photo_id', 'photos.id')
                ->where('photos_issues.issue_type', self::ISSUE_TYPE)
                ->whereNull('photos_issues.resolved_at'))
            ->pluck('id');

        $now = now();
        PhotoIssue::query()->insert($photoIds->map(fn (int $photoId): array => [
            'photo_id' => $photoId,
            'persona_id' => null,
            'issue_type' => self::ISSUE_TYPE,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all());

        // the bulk update shows a striscia for page, in the order of their numbers
        $stripesBefore = DB::connection('db_foto')
            ->table('photos_issues')
            ->join('photos', 'photos.id', '=', 'photos_issues.photo_id')
            ->join('dbf_all', 'dbf_all.id', '=', 'photos.dbf_id')
            ->whereNull('photos_issues.resolved_at')
            ->where('photos_issues.issue_type', self::ISSUE_TYPE)
            ->where('dbf_all.datnum', '<', $stripe->datnum)
            ->distinct()
            ->count('dbf_all.datnum');

        return to_route('photos.issues.bulk.index', ['type' => self::ISSUE_TYPE, 'page' => $stripesBefore + 1])
            ->with('success', "{$photoIds->count()} foto della striscia aggiunte ai problemi: scegli quelle da aggiornare.");
    }
}
