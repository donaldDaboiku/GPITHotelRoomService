<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\DemoRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Scenario;
use Tests\TestCase;

class DemoRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_hotel_can_submit_a_demo_request(): void
    {
        $this->postJson('/api/v1/demo-requests', [
            'intent' => 'demo',
            'name' => 'Ada Okonkwo',
            'hotel_name' => 'Harbour Hotel',
            'email' => 'Ada@Harbour.test',
            'phone' => '+234 800 000 0000',
            'city' => 'Lagos',
            'message' => 'We would like a walkthrough.',
        ])->assertCreated()->assertJsonPath('data.status', 'received');

        $this->assertDatabaseHas('demo_requests', [
            'email' => 'ada@harbour.test',
            'hotel_name' => 'Harbour Hotel',
            'intent' => 'demo',
        ]);
    }

    public function test_invalid_demo_requests_are_rejected(): void
    {
        $this->postJson('/api/v1/demo-requests', [
            'intent' => 'demo',
            'name' => '',
            'hotel_name' => 'Harbour Hotel',
            'email' => 'not-an-email',
        ])->assertUnprocessable();

        $this->assertSame(0, DemoRequest::query()->count());
    }

    public function test_honeypot_submissions_are_ignored(): void
    {
        $this->postJson('/api/v1/demo-requests', [
            'intent' => 'contact',
            'name' => 'Bot',
            'hotel_name' => 'Spam Hotel',
            'email' => 'bot@spam.test',
            'company_website' => 'https://spam.test',
        ])->assertCreated();

        $this->assertSame(0, DemoRequest::query()->count());
    }

    public function test_only_platform_admins_can_list_demo_requests(): void
    {
        DemoRequest::query()->create([
            'intent' => 'demo',
            'name' => 'Ada Okonkwo',
            'hotel_name' => 'Harbour Hotel',
            'email' => 'ada@harbour.test',
        ]);

        $this->getJson('/api/v1/platform/demo-requests')->assertUnauthorized();

        $world = Scenario::make('demo-list');
        $this->withToken($world->admin->createToken('t')->plainTextToken)
            ->getJson('/api/v1/platform/demo-requests')
            ->assertForbidden();

        $platform = User::query()->create([
            'name' => 'Platform',
            'email' => 'platform@demo.test',
            'password' => Scenario::PASSWORD,
            'role' => UserRole::PlatformAdmin,
            'status' => UserStatus::Active,
        ]);

        $this->withToken($platform->createToken('p')->plainTextToken)
            ->getJson('/api/v1/platform/demo-requests')
            ->assertOk()
            ->assertJsonPath('data.0.hotel_name', 'Harbour Hotel');
    }
}
