<?php

namespace App\Http\Controllers;

use App\Enums\ActivityFileType;
use App\Enums\ActivityStatus;
use App\Models\Activity;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class HistoryController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $sort = $request->input('sort');

        $filters = [
            'name' => $request->string('name')->trim()->toString() ?: null,
            'category_id' => $request->input('category_id') ?: null,
            'date_from' => $this->validDate($request->input('date_from')),
            'date_to' => $this->validDate($request->input('date_to')),
            'status' => $request->input('status') ?: null,
            'sort' => $sort === 'date_asc' ? 'date_asc' : 'date_desc',
        ];

        if ($filters['date_from'] && $filters['date_to'] && $filters['date_from'] > $filters['date_to']) {
            [$filters['date_from'], $filters['date_to']] = [$filters['date_to'], $filters['date_from']];
        }

        $filteredBase = Activity::query()
            ->forUser($user)
            ->filter($filters);

        $byCategory = Category::query()
            ->forUser($user)
            ->ordered()
            ->withCount([
                'activities as activities_count' => function ($query) use ($user, $filters) {
                    $query->where('user_id', $user->id)->filter($filters);
                },
            ])
            ->get();

        $completeStatuses = [
            ActivityStatus::Complete->value,
            ActivityStatus::NoEvidenceRequired->value,
        ];

        $complete = 0;
        foreach ($completeStatuses as $status) {
            $complete += (clone $filteredBase)->filter(['status' => $status])->count();
        }

        $summary = [
            'total' => (clone $filteredBase)->count(),
            'needs_evidence' => (clone $filteredBase)->needsEvidence()->count(),
            'complete' => $complete,
            'by_category' => $byCategory,
            'category_with_activity' => $byCategory->where('activities_count', '>', 0)->count(),
        ];

        $activities = Activity::query()
            ->forUser($user)
            ->with(['category', 'files'])
            ->withCount('files')
            ->filter($filters)
            ->sortedByDate($filters['sort'])
            ->paginate(10)
            ->withQueryString();

        return view('history', [
            'activities' => $activities,
            'summary' => $summary,
            'periodLabel' => $this->periodLabel($filters),
            'categories' => Category::query()->forUser($user)->ordered()->get(),
            'statuses' => ActivityStatus::cases(),
            'filters' => $filters,
            'fileTypes' => ActivityFileType::cases(),
        ]);
    }

    protected function periodLabel(array $filters): ?string
    {
        $from = $filters['date_from'] ?? null;
        $to = $filters['date_to'] ?? null;

        if ($from && $to) {
            if ($from === $to) {
                return Carbon::parse($from)->translatedFormat('d M Y');
            }

            return Carbon::parse($from)->translatedFormat('d M Y')
                .' – '
                .Carbon::parse($to)->translatedFormat('d M Y');
        }

        if ($from) {
            return 'Dari '.Carbon::parse($from)->translatedFormat('d M Y');
        }

        if ($to) {
            return 'Sampai '.Carbon::parse($to)->translatedFormat('d M Y');
        }

        return null;
    }

    protected function validDate(mixed $value): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return Carbon::parse($value)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
