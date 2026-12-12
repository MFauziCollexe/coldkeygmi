<?php

namespace Tests\Unit;

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;
use Tests\TestCase;

class DatabaseBackupPermissionRoutesTest extends TestCase
{
    public function test_database_backup_read_routes_require_view_permission(): void
    {
        foreach (['control.database-backup', 'control.database-backup.download'] as $routeName) {
            $this->assertSame(
                'control.database_backup.view',
                $this->modulePermissionFor($routeName)
            );
        }
    }

    public function test_database_backup_mutation_routes_require_manage_permission(): void
    {
        foreach ([
            'control.database-backup.store',
            'control.database-backup.path',
            'control.database-backup.start',
            'control.database-backup.stop',
            'control.database-backup.destroy',
        ] as $routeName) {
            $this->assertSame(
                'control.database_backup.manage',
                $this->modulePermissionFor($routeName)
            );
        }
    }

    private function modulePermissionFor(string $routeName): string
    {
        $route = RouteFacade::getRoutes()->getByName($routeName);
        $this->assertInstanceOf(Route::class, $route, "Route {$routeName} should exist.");

        $middleware = collect($route->gatherMiddleware())
            ->first(fn (string $name): bool => str_contains($name, 'EnsureModulePermission'));

        $this->assertIsString($middleware, "Route {$routeName} should use EnsureModulePermission.");
        $this->assertStringContainsString(':', $middleware);

        return trim((string) explode(':', $middleware, 2)[1]);
    }
}
