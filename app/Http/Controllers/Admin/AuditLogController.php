<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\CaseInsensitive;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', AuditLog::class);

        $actionFilter = trim((string) $request->query('action', ''));
        $userFilter = $request->query('user_id');
        $search = trim((string) $request->query('q', ''));

        $logs = AuditLog::query()
            ->with('user')
            ->when($actionFilter !== '', fn ($query) => $query->where('action', $actionFilter))
            ->when(! empty($userFilter), fn ($query) => $query->where('user_id', $userFilter))
            ->when($search !== '', function ($query) use ($search): void {
                $operator = CaseInsensitive::operator();
                $like = CaseInsensitive::contains($search);
                $query->where('action', $operator, $like);
            })
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString();

        $actions = AuditLog::query()
            ->distinct()
            ->orderBy('action')
            ->pluck('action');

        $users = User::query()
            ->whereIn('id', AuditLog::query()->whereNotNull('user_id')->distinct()->pluck('user_id'))
            ->orderBy('name')
            ->get(['id', 'name', 'role']);

        $totalLogs = AuditLog::query()->count();
        $todayLogs = AuditLog::query()->whereDate('created_at', today())->count();

        return view('admin.audit-logs.index', [
            'logs' => $logs,
            'actions' => $actions,
            'users' => $users,
            'selectedAction' => $actionFilter,
            'selectedUser' => $userFilter,
            'search' => $search,
            'totalLogs' => $totalLogs,
            'todayLogs' => $todayLogs,
        ]);
    }
}
