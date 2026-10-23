<?php

use App\Http\Middleware\PathTenantRouteResolver;
use App\Models\Tenant;
use App\Resolvers\PathTenantResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\URL;
use Stancl\Tenancy\Exceptions\TenantCouldNotBeIdentifiedByPathException;

uses(RefreshDatabase::class);

test('PathTenantResolver resolves tenant by tenant ID', function () {
    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'springfield',
        'school_name' => 'Springfield High',
        'email' => 'springfield@school.test',
        'is_active' => true,
    ]));

    $resolver = app(PathTenantResolver::class);

    $route = new Route('GET', '/school/{tenant}', function () {});
    $route->bind(Request::create('/school/springfield'));
    $route->setParameter('tenant', 'springfield');

    $resolved = $resolver->resolve($route);

    expect($resolved->id)->toBe('springfield');
});

test('PathTenantResolver resolves tenant by subdomain prefix when ID differs', function () {
    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'delhi-public-school',
        'school_name' => 'Delhi Public School',
        'email' => 'dps@school.test',
        'is_active' => true,
    ]));
    $tenant->domains()->create(['domain' => 'dps.school-saas.test']);

    $resolver = app(PathTenantResolver::class);

    $route = new Route('GET', '/school/{tenant}', function () {});
    $route->bind(Request::create('/school/dps'));
    $route->setParameter('tenant', 'dps');

    $resolved = $resolver->resolve($route);

    expect($resolved->id)->toBe('delhi-public-school');
});

test('PathTenantResolver throws TenantCouldNotBeIdentifiedByPathException for unknown tenant', function () {
    $resolver = app(PathTenantResolver::class);

    $route = new Route('GET', '/school/{tenant}', function () {});
    $route->bind(Request::create('/school/non-existent'));
    $route->setParameter('tenant', 'non-existent');

    expect(fn () => $resolver->resolve($route))
        ->toThrow(TenantCouldNotBeIdentifiedByPathException::class);
});

test('PathTenantRouteResolver middleware remaps named tenant routes to path routes', function () {
    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'wishcraft',
        'school_name' => 'WishCraft School',
        'email' => 'wish@school.test',
        'is_active' => true,
    ]));

    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);

    $middleware = new PathTenantRouteResolver;
    $request = Request::create('http://school-saas.test/school/wishcraft/login', 'GET');

    $middleware->handle($request, function ($req) {
        return response('ok');
    });

    // Verify route('tenant.login.submit') resolves to the path-based URL
    expect(route('tenant.login.submit'))->toBe('http://school-saas.test/school/wishcraft/login');
});
