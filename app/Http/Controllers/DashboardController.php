<?php

namespace App\Http\Controllers;

use App\Enums\ActivityFileType;
use App\Enums\ActivityStatus;
use App\Models\Activity;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $filters = $this->filters($request);

        $baseQuery = Activity::query()->forUser($user)->with(['category', 'files']);

        $total = (clone $baseQuery)->count();
        $needsEvidence = (clone $baseQuery)->needsEvidence()->count();
        $complete = (clone $baseQuery)->get()->filter(fn (Activity $a) => $a->status->isComplete())->count();

        $byCategory = Category::query()
            ->forUser($user)
            ->ordered()
            ->withCount(['activities' => fn ($q) => $q->where('user_id', $user->id)])
            ->get();

        $activities = Activity::query()
            ->forUser($user)
            ->with(['category', 'files'])
            ->needsEvidence()
            ->filter($filters)
            ->sortedByDate($filters['sort'] ?? 'date_desc')
            ->paginate(10)
            ->withQueryString();

        return view('dashboard', [
            'summary' => [
                'total' => $total,
                'needs_evidence' => $needsEvidence,
                'complete' => $complete,
                'by_category' => $byCategory,
                'category_with_activity' => $byCategory->where('is_active', true)->count(),
            ],
            'activities' => $activities,
            'categories' => Category::query()->forUser($user)->ordered()->get(),
            'statuses' => ActivityStatus::cases(),
            'filters' => $filters,
            'fileTypes' => ActivityFileType::cases(),
        ]);
    }

    protected function filters(Request $request): array
    {
        $sort = $request->input('sort');

        $dateFrom = $this->validDate($request->input('date_from'));
        $dateTo = $this->validDate($request->input('date_to'));

        if ($dateFrom && $dateTo && $dateFrom > $dateTo) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        return [
            'name' => $request->string('name')->trim()->toString() ?: null,
            'category_id' => $request->input('category_id') ?: null,
            'quarter' => $this->validQuarter($request->input('quarter')),
            'year' => $this->validYear($request->input('year')),
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'status' => $request->input('status') ?: null,
            'sort' => $sort === 'date_asc' ? 'date_asc' : 'date_desc',
        ];
    }

    protected function validQuarter(mixed $value): ?int
    {
        $quarter = filter_var($value, FILTER_VALIDATE_INT);

        return ($quarter !== false && $quarter >= 1 && $quarter <= 4) ? $quarter : null;
    }

    protected function validYear(mixed $value): ?int
    {
        $year = filter_var($value, FILTER_VALIDATE_INT);

        return ($year !== false && $year >= 2000 && $year <= 2100) ? $year : null;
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
