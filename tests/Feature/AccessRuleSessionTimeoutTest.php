<?php

namespace Tests\Feature;

use App\Models\ModulePermission;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AccessRuleSessionTimeoutTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('account')->nullable();
            $table->string('from_owner_id')->nullable();
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->boolean('is_customer_user')->default(false);
            $table->string('password');
            $table->string('status')->default('active');
            $table->unsignedBigInteger('department_id')->nullable();
            $table->unsignedBigInteger('position_id')->nullable();
            $table->boolean('is_admin')->default(false);
            $table->string('user_created')->nullable();
            $table->string('user_updated')->nullable();
        });

        Schema::create('module_permissions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('module_key');
            $table->timestamps();
        });
    }

    public function test_access_rules_can_assign_and_remove_session_timeout_exemptions(): void
    {
        $admin = $this->makeSessionUser(['is_admin' => true]);
        $selectedUser = $this->makeSessionUser();
        $previouslyExemptUser = $this->makeSessionUser();
        ModulePermission::query()->create([
            'user_id' => $previouslyExemptUser->id,
            'module_key' => str_replace('.', '_', User::SESSION_TIMEOUT_EXEMPT_PERMISSION),
        ]);

        $this->actingAs($admin)
            ->post(route('control.access-rules.session-timeout-exemptions'), [
                'user_ids' => [$selectedUser->id],
            ])
            ->assertRedirect(route('control.access-rules'));

        $this->assertDatabaseHas('module_permissions', [
            'user_id' => $selectedUser->id,
            'module_key' => User::SESSION_TIMEOUT_EXEMPT_PERMISSION,
        ]);
        $this->assertDatabaseMissing('module_permissions', [
            'user_id' => $previouslyExemptUser->id,
            'module_key' => str_replace('.', '_', User::SESSION_TIMEOUT_EXEMPT_PERMISSION),
        ]);
    }

    public function test_exempt_users_stay_authenticated_and_can_refresh_their_session(): void
    {
        $user = $this->makeSessionUser();
        ModulePermission::query()->create([
            'user_id' => $user->id,
            'module_key' => User::SESSION_TIMEOUT_EXEMPT_PERMISSION,
        ]);
        $this->actingAs($user);

        $this->get(route('session-timeout'))
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->postJson(route('session.heartbeat'))
            ->assertOk()
            ->assertExactJson(['exempt' => true]);
    }

    public function test_heartbeat_reports_when_user_no_longer_has_an_exemption(): void
    {
        $this->actingAs($this->makeSessionUser())
            ->postJson(route('session.heartbeat'))
            ->assertOk()
            ->assertExactJson(['exempt' => false]);
    }

    private function makeSessionUser(array $attributes = []): User
    {
        return User::withoutEvents(fn (): User => User::factory()->create($attributes));
    }
}
