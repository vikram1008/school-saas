<?php

namespace App\Http\Controllers\Tenant\Concerns;

use App\Models\TenantUser;
use Illuminate\Support\Facades\Auth;

/**
 * Provides common tenant-user authentication helpers.
 *
 * Eliminates the duplicated `tenantUser()` and `requireAdmin()`
 * methods that were copy-pasted across every tenant controller.
 */
trait TenantAuthorization
{
    /** Resolve the authenticated tenant user. */
    protected function tenantUser(): TenantUser
    {
        return Auth::guard('tenant')->user();
    }

    /** Abort 403 if the current user is not a school admin. */
    protected function requireAdmin(): void
    {
        if (! $this->tenantUser()->isSchoolAdmin()) {
            abort(403, 'Only school admins can perform this action.');
        }
    }
}
