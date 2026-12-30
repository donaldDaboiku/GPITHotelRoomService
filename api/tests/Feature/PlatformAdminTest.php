<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\DemoRequest;
use App\Models\Hotel;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\PendingCommand;
use Tests\Support\Scenario;
use Tests\TestCase;

class PlatformAdminTest extends TestCase
{
    use RefreshDatabase;

    private const NEW_PASSWORD = 'Another-local-pass-1';

    public function test_command_creates_and_resets_a_platform_admin(): void
    {
        $this->command('Owner@Platform.test', Scenario::PASSWORD, 'mismatch')->assertFailed();
        $this->assertSame(0, User::query()->count());

        $this->command('Owner@Platform.test', Scenario::PASSWORD)->assertSuccessful();
        $user = User::query()->where('email', 'owner@platform.test')->firstOrFail();
        $this->assertSame(UserRole::PlatformAdmin, $user->role);
        $this->assertNull($user->hotel_id);

        $user->createToken('old');
        $this->command('owner@platform.test', self::NEW_PASSWORD, reset: true)->assertSuccessful();
        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $user->refresh()->password));
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_command_refuses_a_hotel_account(): void
    {
        $world = Scenario::make();
        $this->artisan('platform:admin', ['email' => $world->admin->email])->assertFailed();
        $this->assertSame(UserRole::HotelAdmin, $world->admin->refresh()->role);
    }

    public function test_hotel_registration_and_subscription_update(): void
    {
        $this->asPlatform();
        $id = $this->postJson('/api/v1/platform/hotels', [
            'name' => 'Harbour Hotel',
            'public_code' => 'harbour',
            'timezone' => 'Africa/Lagos',
            'currency' => 'ngn',
            'plan' => 'trial',
            'renews_on' => '2027-01-31',
            'admin_name' => 'Ada',
            'admin_email' => 'ada@harbour.test',
            'admin_password' => Scenario::PASSWORD,
        ])->assertCreated()
            ->assertJsonPath('data.currency', 'NGN')
            ->assertJsonPath('data.renews_on', '2027-01-31')
            ->assertJsonPath('data.admins.0.email', 'ada@harbour.test')
            ->json('data.id');

        $this->patchJson("/api/v1/platform/hotels/{$id}", ['name' => 'Harbour Suites', 'plan' => 'annual', 'renews_on' => '2040-01-01'])
            ->assertUnprocessable();
        $this->patchJson("/api/v1/platform/hotels/{$id}", ['name' => 'Harbour Suites', 'plan' => 'annual', 'renews_on' => null, 'contact_email' => 'Desk@Harbour.test'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Harbour Suites')
            ->assertJsonPath('data.plan', 'annual')
            ->assertJsonPath('data.renews_on', null)
            ->assertJsonPath('data.contact_email', 'desk@harbour.test');

        $this->patchJson("/api/v1/platform/hotels/{$id}/status", ['status' => 'suspended'])
            ->assertOk()->assertJsonPath('data.subscription_status', 'suspended');
        $this->getJson('/api/v1/platform/health')->assertJsonPath('data.suspended_hotels', 1);
    }

    public function test_hotel_admin_accounts_can_be_managed(): void
    {
        $world = Scenario::make('one');
        $other = Scenario::make('two');
        $base = "/api/v1/platform/hotels/{$world->hotel->id}/admins";
        $world->tokenFor($world->admin);
        $this->asPlatform();

        $this->postJson("{$base}/{$other->admin->id}/password", ['password' => self::NEW_PASSWORD])->assertNotFound();
        $this->postJson("{$base}/{$world->reception->id}/password", ['password' => self::NEW_PASSWORD])->assertNotFound();
        $this->postJson("{$base}/{$world->admin->id}/password", ['password' => 'short'])->assertUnprocessable();
        $this->postJson("{$base}/{$world->admin->id}/password", ['password' => self::NEW_PASSWORD])->assertOk();
        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $world->admin->refresh()->password));
        $this->assertSame(0, $world->admin->tokens()->count());

        $this->postJson($base, ['name' => 'Second', 'email' => 'second@one.test', 'password' => self::NEW_PASSWORD])
            ->assertCreated()->assertJsonCount(2, 'data.admins')->assertJsonPath('data.staff_count', 6);

        $world->tokenFor($world->admin);
        $this->patchJson("{$base}/{$world->admin->id}/status", ['status' => 'suspended'])
            ->assertOk()->assertJsonPath('data.admins.0.status', 'suspended');
        $this->assertSame(0, $world->admin->tokens()->count());
    }

    public function test_demo_requests_can_be_handled_and_activity_hides_hotel_rows(): void
    {
        $world = Scenario::make();
        AuditLogger::record($world->admin, 'stay.checked_in', null, ['guest' => 'Private Guest']);
        $lead = DemoRequest::query()->create(['intent' => 'demo', 'name' => 'Ada', 'hotel_name' => 'Harbour', 'email' => 'ada@harbour.test']);

        $this->withToken($world->tokenFor($world->admin))
            ->patchJson("/api/v1/platform/demo-requests/{$lead->id}", ['handled' => true])->assertForbidden();

        $this->asPlatform();
        $this->getJson('/api/v1/platform/health')->assertJsonPath('data.open_demo_requests', 1);
        $this->patchJson("/api/v1/platform/demo-requests/{$lead->id}", ['handled' => true])->assertOk();
        $this->getJson('/api/v1/platform/health')->assertJsonPath('data.open_demo_requests', 0);
        $this->patchJson("/api/v1/platform/demo-requests/{$lead->id}", ['handled' => false])
            ->assertOk()->assertJsonPath('data.handled_at', null);

        $this->getJson('/api/v1/platform/activity')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.action', 'demo_request.reopened')
            ->assertJsonPath('data.0.detail', 'Harbour');
    }

    public function test_platform_admin_can_change_own_password(): void
    {
        $user = $this->asPlatform();
        $user->createToken('other');
        $body = ['current_password' => 'wrong', 'password' => self::NEW_PASSWORD, 'password_confirmation' => self::NEW_PASSWORD];

        $this->postJson('/api/v1/platform/password', $body)->assertUnprocessable();
        $this->postJson('/api/v1/platform/password', ['current_password' => Scenario::PASSWORD] + $body)->assertOk();
        $this->assertSame(1, $user->tokens()->count());
        $this->getJson('/api/v1/platform/hotels')->assertOk();

        $user->update(['status' => UserStatus::Suspended]);
        $this->getJson('/api/v1/platform/hotels')->assertForbidden();
    }

    public function test_demo_seeding_is_refused_in_production(): void
    {
        config(['hotel.seed_password' => Scenario::PASSWORD]);
        $this->app['env'] = 'production';
        $this->artisan('db:seed', ['--force' => true])->run();
        $this->assertSame(0, Hotel::query()->count());
    }

    private function command(string $email, string $password, ?string $confirmation = null, bool $reset = false): PendingCommand
    {
        $command = $this->artisan('platform:admin', ['email' => $email, '--name' => 'Owner']);
        if ($reset) {
            $command->expectsConfirmation("{$email} is already a platform administrator. Reset the password?", 'yes');
        }

        return $command
            ->expectsQuestion('Password (at least 12 characters)', $password)
            ->expectsQuestion('Confirm password', $confirmation ?? $password);
    }

    private function asPlatform(): User
    {
        $user = User::query()->create([
            'name' => 'Platform',
            'email' => 'platform@test.test',
            'password' => Scenario::PASSWORD,
            'role' => UserRole::PlatformAdmin,
            'status' => UserStatus::Active,
        ]);
        $this->withToken($user->createToken('p')->plainTextToken);

        return $user;
    }
}
