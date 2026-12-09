<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\TenantAuthorization;
use App\Models\ActivityLog;
use App\Models\TenantUser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    use TenantAuthorization;

    /**
     * Display the audit trail and activity logs view or serve DataTables JSON.
     */
    public function index(Request $request): View|JsonResponse
    {
        $user = $this->tenantUser();
        if (! $user->isSchoolAdmin()) {
            abort(403, 'Unauthorized access to audit logs.');
        }

        if ($request->ajax() || $request->has('draw')) {
            return $this->dataTableResponse($request);
        }

        $query = ActivityLog::with(['user'])->latest('created_at')->orderByDesc('id');
        $this->applyFilters($query, $request);

        $logs = $query->paginate(25)->withQueryString();

        $actions = ActivityLog::select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');

        $users = TenantUser::whereIn('id', ActivityLog::select('user_id')->whereNotNull('user_id')->distinct())
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'role']);

        $filterSearch = is_string($request->input('search')) ? $request->input('search') : null;

        return view('tenant.activity-logs.index', [
            'logs' => $logs,
            'actions' => $actions,
            'users' => $users,
            'selectedAction' => $request->input('action'),
            'selectedUser' => $request->input('user_id'),
            'fromDate' => $request->input('from_date'),
            'toDate' => $request->input('to_date'),
            'search' => $filterSearch,
        ]);
    }

    /**
     * Build a server-side DataTables JSON response for activity logs.
     */
    private function dataTableResponse(Request $request): JsonResponse
    {
        $recordsTotal = ActivityLog::count();

        $query = ActivityLog::with(['user']);
        $this->applyFilters($query, $request);

        $dtSearch = $request->input('search.value');
        if (is_string($dtSearch) && trim($dtSearch) !== '') {
            $this->applySearchTerm($query, trim($dtSearch));
        }

        $recordsFiltered = (clone $query)->count();

        $this->applyOrdering($query, $request);

        $start = max(0, $request->integer('start', 0));
        $requestedLength = $request->integer('length', 10);
        $length = $requestedLength === -1 ? 100 : min(max($requestedLength, 1), 100);

        $logs = $query->offset($start)->limit($length)->get();

        $data = $logs->map(fn (ActivityLog $log): array => [
            'id' => $log->id,
            'user_name' => $log->user?->name,
            'user_role' => $log->user?->role ? ucwords(str_replace('_', ' ', $log->user->role)) : null,
            'action' => $log->action,
            'action_label' => ucwords(str_replace('_', ' ', $log->action)),
            'action_color' => $this->resolveActionColor($log->action),
            'description' => $log->description,
            'ip_address' => $log->ip_address,
            'user_agent' => $log->user_agent,
            'created_at_formatted' => $log->created_at?->format('d M Y, h:i A'),
            'created_at_human' => $log->created_at?->diffForHumans(),
            'properties' => $log->properties,
        ])->values();

        return response()->json([
            'draw' => $request->integer('draw', 1),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ]);
    }

    /**
     * Apply the filter card constraints to the query.
     */
    private function applyFilters(Builder $query, Request $request): void
    {
        if ($request->filled('action')) {
            $query->where('action', $request->input('action'));
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->input('user_id'));
        }

        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->input('from_date'));
        }

        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->input('to_date'));
        }

        $filterSearch = $request->input('filter_search');
        if (! is_string($filterSearch) || trim($filterSearch) === '') {
            $rawSearch = $request->input('search');
            $filterSearch = is_string($rawSearch) ? $rawSearch : null;
        }

        if (is_string($filterSearch) && trim($filterSearch) !== '') {
            $this->applySearchTerm($query, trim($filterSearch));
        }
    }

    /**
     * Filter activity logs by search text across log fields and actor name.
     */
    private function applySearchTerm(Builder $query, string $term): void
    {
        $like = '%'.$term.'%';
        $query->where(function (Builder $q) use ($like): void {
            $q->where('description', 'like', $like)
                ->orWhere('action', 'like', $like)
                ->orWhere('ip_address', 'like', $like)
                ->orWhereHas('user', function (Builder $userQuery) use ($like): void {
                    $userQuery->where('name', 'like', $like);
                });
        });
    }

    /**
     * Apply DataTables column sorting, defaulting to newest entries first.
     */
    private function applyOrdering(Builder $query, Request $request): void
    {
        $orderColIndex = $request->input('order.0.column');
        $orderDir = strtolower((string) $request->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        if ($orderColIndex === null) {
            $query->orderByDesc('activity_logs.created_at')->orderByDesc('activity_logs.id');

            return;
        }

        match ((int) $orderColIndex) {
            1 => $query->orderBy(
                TenantUser::select('name')
                    ->whereColumn('users.id', 'activity_logs.user_id')
                    ->limit(1),
                $orderDir
            ),
            2 => $query->orderBy('activity_logs.action', $orderDir),
            3 => $query->orderBy('activity_logs.description', $orderDir),
            4 => $query->orderBy('activity_logs.ip_address', $orderDir),
            5 => $query->orderBy('activity_logs.created_at', $orderDir),
            default => $query->orderByDesc('activity_logs.created_at'),
        };

        $query->orderBy('activity_logs.id', (int) $orderColIndex === 5 ? $orderDir : 'desc');
    }

    /**
     * Map an activity action key to a Bootstrap label badge color.
     */
    private function resolveActionColor(string $action): string
    {
        return match ($action) {
            'fee_collected' => 'success',
            'tc_issued' => 'warning',
            'tc_cancelled' => 'danger',
            'student_promoted' => 'primary',
            'exam_published' => 'success',
            'exam_unpublished' => 'secondary',
            default => 'info',
        };
    }
}
