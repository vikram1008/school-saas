<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\TenantAuthorization;
use App\Models\Notice;
use App\Models\TenantUser;
use App\Notifications\NoticePublished;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class NoticeController extends Controller
{
    use TenantAuthorization;

    public function index()
    {
        $user = $this->tenantUser();
        if ($user->isStaff() && ! $user->hasPermission('can_view_notices') && ! $user->hasPermission('can_post_notices')) {
            abort(403, "You don't have permission to view notices.");
        }

        $canPost = $user->hasPermission('can_post_notices');

        $noticesQuery = Notice::with('publishedBy');
        if (! $canPost) {
            $noticesQuery->where('is_published', true)
                ->whereIn('visible_to', ['all', 'staff'])
                ->where(function ($query): void {
                    $query->whereNull('expires_at')
                        ->orWhereDate('expires_at', '>=', now()->toDateString());
                });
        }

        $notices = $noticesQuery
            ->latest()
            ->paginate(15);

        return view('tenant.notices.index', compact('notices', 'canPost'));
    }

    public function store(Request $request)
    {
        $this->tenantUser()->authorizePermission('can_post_notices');

        $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'visible_to' => ['required', 'in:all,parents,staff,students'],
        ]);

        $notice = Notice::create([
            'title' => $request->title,
            'title_hi' => $request->title_hi,
            'content' => $request->content,
            'content_hi' => $request->content_hi,
            'visible_to' => $request->visible_to,
            'published_by' => Auth::guard('tenant')->id(),
            'published_at' => $request->boolean('is_published') ? now() : null,
            'expires_at' => $request->expires_at,
            'is_published' => $request->boolean('is_published'),
        ]);

        ActivityLogger::log(
            action: 'notice_created',
            description: "Notice created: {$notice->title} (Visible to: {$notice->visible_to})",
            subject: $notice,
            properties: [
                'notice_id' => $notice->id,
                'title' => $notice->title,
                'visible_to' => $notice->visible_to,
                'is_published' => $notice->is_published,
            ]
        );

        if ($notice->is_published) {
            $this->notifyAudience($notice);
        }

        return redirect()
            ->route('tenant.notices.index')
            ->with('success', 'Notice created successfully.');
    }

    public function update(Request $request, Notice $notice)
    {
        $this->tenantUser()->authorizePermission('can_post_notices');

        $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'visible_to' => ['required', 'in:all,parents,staff,students'],
        ]);

        $wasUnpublished = ! $notice->is_published;

        $notice->update([
            'title' => $request->title,
            'title_hi' => $request->title_hi,
            'content' => $request->content,
            'content_hi' => $request->content_hi,
            'visible_to' => $request->visible_to,
            'expires_at' => $request->expires_at,
            'is_published' => $request->boolean('is_published'),
            'published_at' => $request->boolean('is_published') && ! $notice->published_at
                ? now() : $notice->published_at,
        ]);

        ActivityLogger::log(
            action: 'notice_updated',
            description: "Notice updated: {$notice->title}",
            subject: $notice,
            properties: [
                'notice_id' => $notice->id,
                'title' => $notice->title,
                'visible_to' => $notice->visible_to,
                'is_published' => $notice->is_published,
            ]
        );

        if ($notice->is_published && $wasUnpublished) {
            $this->notifyAudience($notice);
        }

        return redirect()
            ->route('tenant.notices.index')
            ->with('success', 'Notice updated.');
    }

    public function destroy(Notice $notice)
    {
        $this->tenantUser()->authorizePermission('can_post_notices');

        ActivityLogger::log(
            action: 'notice_deleted',
            description: "Notice deleted: {$notice->title}",
            subject: $notice,
            properties: ['title' => $notice->title]
        );

        $notice->delete();

        return redirect()
            ->route('tenant.notices.index')
            ->with('success', 'Notice deleted.');
    }

    protected function notifyAudience(Notice $notice): void
    {
        try {
            $roles = match ($notice->visible_to) {
                'students' => ['student'],
                'parents' => ['parent'],
                'staff' => TenantUser::STAFF_ROLES,
                default => array_merge(['student', 'parent'], TenantUser::STAFF_ROLES),
            };

            $users = TenantUser::whereIn('role', $roles)
                ->where('is_active', true)
                ->where('id', '!=', Auth::guard('tenant')->id())
                ->get();

            if ($users->isNotEmpty()) {
                Notification::send($users, new NoticePublished($notice));
            }
        } catch (\Throwable $e) {
            Log::warning('Notice notification delivery failed: '.$e->getMessage());
        }
    }
}
