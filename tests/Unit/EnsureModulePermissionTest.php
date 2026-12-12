<?php

namespace Tests\Unit;

use App\Http\Middleware\EnsureModulePermission;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class EnsureModulePermissionTest extends TestCase
{
    public function test_backup_manage_permission_also_allows_read_access(): void
    {
        $user = \Mockery::mock(User::class);
        $user->shouldReceive('isAdmin')->once()->andReturnFalse();
        $user->shouldReceive('hasModulePermission')
            ->with('control.database_backup.view')
            ->once()
            ->andReturnFalse();
        $user->shouldReceive('hasModulePermission')
            ->with('control.database_backup.manage')
            ->once()
            ->andReturnTrue();
        Auth::shouldReceive('user')->once()->andReturn($user);

        $response = app(EnsureModulePermission::class)->handle(
            Request::create('/control-panel/database-backup'),
            fn () => response()->noContent(),
            'control.database_backup.view'
        );

        $this->assertSame(204, $response->getStatusCode());
    }

    public function test_client_supplied_permissions_do_not_grant_backup_management(): void
    {
        $user = \Mockery::mock(User::class);
        $user->shouldReceive('isAdmin')->once()->andReturnFalse();
        $user->shouldReceive('hasModulePermission')
            ->with('control.database_backup.manage')
            ->once()
            ->andReturnFalse();
        Auth::shouldReceive('user')->once()->andReturn($user);

        $request = Request::create('/control-panel/database-backup', 'POST', [
            'module_permissions' => ['control.database_backup.manage'],
        ]);

        try {
            app(EnsureModulePermission::class)->handle(
                $request,
                fn () => response()->noContent(),
                'control.database_backup.manage'
            );
            $this->fail('A user without the server-side permission must be forbidden.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
    }
}
