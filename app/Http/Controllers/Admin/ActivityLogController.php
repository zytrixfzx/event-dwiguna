<?php

namespace App\Http\Controllers\Admin;

use App\Models\ActivityLog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $action = trim((string) $request->query('action', ''));

        return view('admin.activity-logs.index', [
            'logs' => ActivityLog::query()
                ->with('user')
                ->when($action !== '', fn ($builder) => $builder->where('action', 'like', '%'.$action.'%'))
                ->latest()
                ->paginate(25)
                ->withQueryString(),
            'actions' => ActivityLog::query()->distinct()->orderBy('action')->pluck('action'),
            'filters' => ['action' => $action],
        ]);
    }
}
