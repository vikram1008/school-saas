<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\ContactEnquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ContactEnquiryController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $search = trim((string) $request->query('q', ''));

        $query = ContactEnquiry::with('handler')->latest('id');

        if ($status && array_key_exists($status, ContactEnquiry::statusLabels())) {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('subject', 'like', "%{$search}%");
            });
        }

        $enquiries = $query->paginate(15)->withQueryString();

        $counts = [
            'all' => ContactEnquiry::count(),
            'new' => ContactEnquiry::where('status', 'new')->count(),
            'in_progress' => ContactEnquiry::where('status', 'in_progress')->count(),
            'resolved' => ContactEnquiry::where('status', 'resolved')->count(),
        ];

        return view('tenant.enquiries.index', compact('enquiries', 'counts', 'status', 'search'));
    }

    public function update(Request $request, ContactEnquiry $enquiry): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:new,in_progress,resolved'],
            'admin_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $enquiry->update([
            'status' => $validated['status'],
            'admin_notes' => $validated['admin_notes'] ?? $enquiry->admin_notes,
            'handled_by' => Auth::guard('tenant')->id(),
            'handled_at' => now(),
        ]);

        return back()->with('success', 'Enquiry updated.');
    }

    public function destroy(ContactEnquiry $enquiry): RedirectResponse
    {
        $enquiry->delete();

        return back()->with('success', 'Enquiry deleted.');
    }
}
