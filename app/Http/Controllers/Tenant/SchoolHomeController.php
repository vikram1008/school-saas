<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\ContactEnquiry;
use App\Models\Notice;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Notifications\NewContactEnquiry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class SchoolHomeController extends Controller
{
    /**
     * Display the public school homepage.
     */
    public function index()
    {
        /** @var Tenant $tenant */
        $tenant = tenant();

        if ($tenant && ! $tenant->hasModule('public_website')) {
            return redirect()->route('tenant.login');
        }

        // Pull school meta from tenants table custom columns
        $schoolName = $tenant->school_name ?? $tenant->school_name_hi ?? config('app.name');
        $established = $tenant->established_year ?? null;
        $board = $tenant->board_affiliation ?? 'CBSE';
        $address = $tenant->address ?? null;
        $phone = $tenant->phone ?? null;
        $email = $tenant->email ?? null;
        $principalName = $tenant->principal_name ?? null;
        $principalPhone = $tenant->phone ?? null;

        // Live counts & latest public notices from tenant DB
        $notices = collect();
        try {
            $totalStudents = TenantUser::where('role', 'student')->count();
            $totalStaff = TenantUser::where('role', '!=', 'student')->count();
            $notices = Notice::query()
                ->where('is_published', true)
                ->where(function ($q) {
                    $q->whereNull('expires_at')
                        ->orWhere('expires_at', '>', now());
                })
                ->whereIn('visible_to', ['all', 'parents'])
                ->latest('published_at')
                ->latest('id')
                ->limit(5)
                ->get();
        } catch (\Throwable $e) {
            Log::error('SchoolHome: count query failed — '.$e->getMessage());
            $totalStudents = null;
            $totalStaff = null;
        }

        // Years of excellence
        $yearsOfExcellence = $established
            ? (now()->year - (int) $established)
            : null;

        return view('tenant.home.index', compact(
            'schoolName',
            'established',
            'board',
            'address',
            'phone',
            'email',
            'principalName',
            'principalPhone',
            'totalStudents',
            'totalStaff',
            'yearsOfExcellence',
            'notices',
        ));
    }

    /**
     * Handle the public contact form submission.
     */
    public function contact(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:150'],
            'subject' => ['required', 'string', 'max:100'],
            'message' => ['required', 'string', 'max:1000'],
        ]);

        $enquiry = ContactEnquiry::create($validated);

        try {
            $admins = TenantUser::where('role', 'school_admin')
                ->where('is_active', true)
                ->get();

            if ($admins->isNotEmpty()) {
                Notification::send($admins, new NewContactEnquiry($enquiry));
            }
        } catch (\Throwable $e) {
            Log::warning('SchoolHome: failed to notify admins of contact enquiry — '.$e->getMessage());
        }

        return redirect()
            ->route('tenant.home')
            ->with('success', 'Thank you! Your message has been sent. We will get back to you shortly.');
    }
}
