<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\TenantAuthorization;
use App\Models\ActivityLog;
use App\Models\TenantUser;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    use TenantAuthorization;

    public function index(Request $request)
    {
        $user = $this->tenantUser();
        if (! $user->isSchoolAdmin()) {
            abort(403, 'Unauthorized access to audit logs.');
        }

        $query = ActivityLog::with(['user'])->latest('created_at');

        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        if ($request->filled('search')) {
            $search = '%'.$request->search.'%';
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', $search)
                    ->orWhere('action', 'like', $search)
                    ->orWhere('ip_address', 'like', $search);
            });
        }

        $logs = $query->paginate(25)->withQueryString();

        $actions = ActivityLog::select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');

        $users = TenantUser::whereIn('id', ActivityLog::select('user_id')->whereNotNull('user_id')->distinct())
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'role']);

        return view('tenant.activity-logs.index', [
            'logs' => $logs,
            'actions' => $actions,
            'users' => $users,
            'selectedAction' => $request->action,
            'selectedUser' => $request->user_id,
            'fromDate' => $request->from_date,
            'toDate' => $request->to_date,
            'search' => $request->search,
        ]);
    }
}
