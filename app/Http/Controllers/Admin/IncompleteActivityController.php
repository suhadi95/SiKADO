<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ActivityStatus;
use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IncompleteActivityController extends Controller
{
    public function index(Request $request): View
    {
        $sort = $request->input('sort');

        $quarter = filter_var($request->input('quarter'), FILTER_VALIDATE_INT);

        $filters = [
            'name' => $request->string('name')->trim()->toString() ?: null,
            'user_id' => $request->input('user_id') ?: null,
            'quarter' => ($quarter !== false && $quarter >= 1 && $quarter <= 4) ? $quarter : null,
            'month' => $request->input('month') ?: null,
            'year' => $request->input('year') ?: null,
            'status' => $request->input('status') ?: null,
            'sort' => $sort === 'date_asc' ? 'date_asc' : 'date_desc',
        ];

        $incompleteStatuses = [
            ActivityStatus::NeedsEvidence,
            ActivityStatus::MissingBasic,
            ActivityStatus::DriveFolderIssue,
        ];

        $query = Activity::query()
            ->with(['category', 'files', 'user'])
            ->incomplete();

        if ($filters['status']) {
            $query->filter(['status' => $filters['status']]);
        }

        $activities = $query
            ->filter([
                'name' => $filters['name'],
                'user_id' => $filters['user_id'],
                'quarter' => $filters['quarter'],
                'month' => $filters['month'],
                'year' => $filters['year'],
            ])
            ->sortedByDate($filters['sort'])
            ->paginate(15)
            ->withQueryString();

        $summary = [
            'total' => Activity::query()->incomplete()->count(),
            'needs_evidence' => Activity::query()->incomplete()
                ->filter(['status' => ActivityStatus::NeedsEvidence->value])
                ->count(),
            'missing_basic' => Activity::query()->incomplete()
                ->filter(['status' => ActivityStatus::MissingBasic->value])
                ->count(),
            'drive_issue' => Activity::query()->incomplete()
                ->filter(['status' => ActivityStatus::DriveFolderIssue->value])
                ->count(),
        ];

        return view('admin.incomplete.index', [
            'activities' => $activities,
            'summary' => $summary,
            'dosenList' => User::query()->where('role', 'dosen')->orderBy('name')->get(['id', 'name', 'email']),
            'statuses' => $incompleteStatuses,
            'filters' => $filters,
        ]);
    }
}
