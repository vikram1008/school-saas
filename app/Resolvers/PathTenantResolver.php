<?php

namespace App\Resolvers;

use Illuminate\Routing\Route;
use Stancl\Tenancy\Contracts\Tenant;
use Stancl\Tenancy\Database\Models\Domain;
use Stancl\Tenancy\Exceptions\TenantCouldNotBeIdentifiedByPathException;
use Stancl\Tenancy\Resolvers\PathTenantResolver as BasePathTenantResolver;

/**
 * Custom PathTenantResolver that resolves tenants by BOTH:
 *  1. Tenant ID (e.g. "wishcraft", "springfield-high")
 *  2. Subdomain / Domain prefix (e.g. "wishcraft", "springfield")
 *
 * This guarantees that even if a school's tenant ID differs from its subdomain,
 * both /school/{id} and /school/{subdomain} URLs will successfully resolve.
 */
class PathTenantResolver extends BasePathTenantResolver
{
    public function resolveWithoutCache(...$args): Tenant
    {
        /** @var Route $route */
        $route = $args[0];

        if ($id = $route->parameter(static::$tenantParameterName)) {
            $route->forgetParameter(static::$tenantParameterName);

            // 1. Find by tenant ID
            if ($tenant = tenancy()->find($id)) {
                return $tenant;
            }

            // 2. Find by domain or subdomain prefix
            $domainRecord = Domain::where('domain', $id)
                ->orWhere('domain', 'like', $id.'.%')
                ->first();

            if ($domainRecord && $domainRecord->tenant) {
                return $domainRecord->tenant;
            }
        }

        throw new TenantCouldNotBeIdentifiedByPathException($id);
    }
}
