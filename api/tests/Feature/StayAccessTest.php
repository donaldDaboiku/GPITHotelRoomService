<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\HotelStatus;
use App\Enums\UserStatus;
use App\Models\GuestAccessToken;
use App\Models\HotelRequest;
use App\Models\HotelStay;
use App\Models\Payment;
use App\Models\Room;
use App\Models\StayGuestAccessCode;
use App\Services\QrCodeService;
use App\Services\StayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Support\GuestAccess;
use Tests\Support\Scenario;
use Tests\TestCase;

class StayAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_scanning_a_valid_qr_does_not_create_a_guest_session(): void
    {
        $world = Scenario::make('scan-only');
        $this->postJson('/api/v1/guest/sessions', [
            'hotel_code' => $world->hotel->public_code,
            'room_code' => $world->roomCode,
        ])->assertOk()->assertJsonPath('data.requires_activation', true)->assertJsonMissingPath('data.token');

        $this->assertSame(0, GuestAccessToken::query()->count());
        $this->getJson('/api/v1/guest/menu')->assertUnauthorized();
    }

    public function test_invalid_revoked_inactive_and_suspended_rooms_are_rejected(): void
    {
        $world = Scenario::make('scan-block');
        $this->postJson('/api/v1/guest/sessions', [
            'hotel_code' => $world->hotel->public_code,
            'room_code' => 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb',
        ])->assertNotFound()->assertJsonPath('code', 'qr_invalid');

        $world->room->forceFill(['is_active' => false])->save();
        $this->postJson('/api/v1/guest/sessions', [
            'hotel_code' => $world->hotel->public_code,
            'room_code' => $world->roomCode,
        ])->assertNotFound()->assertJsonPath('code', 'qr_revoked');

        $world->room->forceFill(['is_active' => true])->save();
        $world->hotel->forceFill(['status' => HotelStatus::Suspended])->save();
        $this->postJson('/api/v1/guest/sessions', [
            'hotel_code' => $world->hotel->public_code,
            'room_code' => $world->roomCode,
        ])->assertNotFound()->assertJsonPath('code', 'qr_invalid');
    }

    public function test_activation_requires_a_checked_in_stay_and_a_valid_code(): void
    {
        $world = Scenario::make('activate');
        $this->postJson('/api/v1/guest/activate', [
            'hotel_code' => $world->hotel->public_code,
            'room_code' => $world->roomCode,
            'activation_code' => 'ABCD-EFGH-JKLM',
        ])->assertStatus(422)->assertJsonPath('code', 'activation_invalid');

        $created = $this->withToken($world->reception->createToken('t')->plainTextToken)
            ->postJson('/api/v1/staff/stays', [
                'room_id' => $world->room->id,
                'expected_checkout_at' => now()->addDay()->toIso8601String(),
                'occupants' => [['guest_name' => 'Ada']],
            ])->assertCreated();
        $code = $created->json('data.codes.0.activation_code');
        $this->assertNotEmpty($code);
        $this->assertDatabaseMissing('stay_guest_access_codes', ['code_hash' => $code]);

        $this->postJson('/api/v1/guest/activate', [
            'hotel_code' => $world->hotel->public_code,
            'room_code' => $world->roomCode,
            'activation_code' => 'ZZZZ-ZZZZ-ZZZZ',
        ])->assertStatus(422);

        StayGuestAccessCode::query()->update(['expires_at' => now()->subMinute()]);
        $this->postJson('/api/v1/guest/activate', [
            'hotel_code' => $world->hotel->public_code,
            'room_code' => $world->roomCode,
            'activation_code' => $code,
        ])->assertStatus(422);

        StayGuestAccessCode::query()->update(['expires_at' => now()->addDay()]);
        $token = $this->postJson('/api/v1/guest/activate', [
            'hotel_code' => $world->hotel->public_code,
            'room_code' => $world->roomCode,
            'activation_code' => $code,
        ])->assertCreated()->json('data.token');

        $this->postJson('/api/v1/guest/activate', [
            'hotel_code' => $world->hotel->public_code,
            'room_code' => $world->roomCode,
            'activation_code' => $code,
        ])->assertStatus(422);

        $this->withHeader('X-Guest-Token', $token)->getJson('/api/v1/guest/context')->assertOk();
        $this->assertNotNull(GuestAccessToken::query()->first()?->stay_id);
        $this->assertNotNull(GuestAccessToken::query()->first()?->occupant_id);
    }

    public function test_a_code_cannot_open_another_room_or_hotel(): void
    {
        $aurora = Scenario::make('code-aurora');
        $harbour = Scenario::make('code-harbour');
        $otherRoom = Room::query()->create([
            'hotel_id' => $aurora->hotel->id,
            'number' => '102',
            'is_active' => true,
        ]);
        $otherCode = app(QrCodeService::class)->issue($otherRoom, $aurora->admin)->public_code;

        $created = $this->withToken($aurora->reception->createToken('t')->plainTextToken)
            ->postJson('/api/v1/staff/stays', [
                'room_id' => $aurora->room->id,
                'expected_checkout_at' => now()->addDay()->toIso8601String(),
                'occupants' => [['guest_name' => 'Ada']],
            ])->assertCreated();
        $code = $created->json('data.codes.0.activation_code');

        $this->postJson('/api/v1/guest/activate', [
            'hotel_code' => $aurora->hotel->public_code,
            'room_code' => $otherCode,
            'activation_code' => $code,
        ])->assertStatus(422);

        $this->postJson('/api/v1/guest/activate', [
            'hotel_code' => $harbour->hotel->public_code,
            'room_code' => $harbour->roomCode,
            'activation_code' => $code,
        ])->assertStatus(422);
    }

    public function test_checkout_revokes_sessions_and_blocks_old_access(): void
    {
        $world = Scenario::make('checkout');
        $token = GuestAccess::token($this, $world);
        $this->withHeader('X-Guest-Token', $token)->postJson('/api/v1/guest/requests', [
            'type' => 'service',
            'service_id' => $world->towels->id,
            'quantity' => 1,
        ])->assertCreated();
        $reference = HotelRequest::query()->firstOrFail()->reference;
        $stay = HotelStay::query()->firstOrFail();

        $this->withToken($world->reception->createToken('t')->plainTextToken)
            ->postJson('/api/v1/staff/stays/'.$stay->id.'/checkout')
            ->assertOk();

        $this->withHeader('X-Guest-Token', $token)
            ->getJson('/api/v1/guest/context')
            ->assertUnauthorized();
        $this->withHeader('X-Guest-Token', $token)
            ->postJson('/api/v1/guest/requests', [
                'type' => 'service',
                'service_id' => $world->towels->id,
                'quantity' => 1,
            ])->assertUnauthorized();
        $this->assertDatabaseHas('requests', ['reference' => $reference]);
        $this->assertSame(0, GuestAccessToken::query()->whereNull('revoked_at')->count());
        $this->assertSame(0, StayGuestAccessCode::query()->whereNull('used_at')->whereNull('revoked_at')->count());
    }

    public function test_guest_privacy_staff_scope_and_cross_hotel_access(): void
    {
        $aurora = Scenario::make('priv-aurora');
        $harbour = Scenario::make('priv-harbour');
        $first = GuestAccess::token($this, $aurora);
        $reference = $this->withHeader('X-Guest-Token', $first)->postJson('/api/v1/guest/requests', [
            'type' => 'service',
            'service_id' => $aurora->towels->id,
            'quantity' => 1,
        ])->assertCreated()->json('data.reference');

        $second = GuestAccess::token($this, $aurora);
        $this->withHeader('X-Guest-Token', $second)->getJson('/api/v1/guest/requests/'.$reference)->assertNotFound();
        $this->withHeader('X-Guest-Token', $first)->getJson('/api/v1/guest/requests/'.$reference)->assertOk();

        $requestId = HotelRequest::query()->firstOrFail()->id;
        $this->withToken($aurora->housekeeping->createToken('t')->plainTextToken)
            ->getJson('/api/v1/staff/requests/'.$requestId)
            ->assertOk();
        $this->withToken($aurora->kitchen->createToken('t')->plainTextToken)
            ->getJson('/api/v1/staff/requests/'.$requestId)
            ->assertNotFound();
        $this->withToken($harbour->reception->createToken('t')->plainTextToken)
            ->getJson('/api/v1/staff/stays')
            ->assertOk()
            ->assertJsonCount(0, 'data.stays');
        $this->withToken($harbour->admin->createToken('t')->plainTextToken)
            ->getJson('/api/v1/staff/requests/'.$requestId)
            ->assertNotFound();
        $this->withToken($aurora->housekeeping->createToken('t')->plainTextToken)
            ->getJson('/api/v1/staff/stays')
            ->assertForbidden();
    }

    public function test_suspended_users_cannot_use_protected_endpoints(): void
    {
        $world = Scenario::make('stay-suspend');
        $token = $world->reception->createToken('t')->plainTextToken;
        $world->reception->forceFill(['status' => UserStatus::Suspended])->save();
        $this->withToken($token)->getJson('/api/v1/staff/stays')->assertForbidden();
    }

    public function test_payments_are_recorded_in_the_ledger(): void
    {
        $world = Scenario::make('ledger');
        $guest = GuestAccess::token($this, $world);
        $this->withHeader('X-Guest-Token', $guest)->postJson('/api/v1/guest/orders', [
            'payment_method' => 'pay_reception',
            'items' => [['menu_item_id' => $world->jollof->id, 'quantity' => 1]],
        ])->assertCreated();
        $order = HotelRequest::query()->firstOrFail();
        $this->assertSame('unpaid', $order->payment_status->value);

        $admin = $world->admin->createToken('t')->plainTextToken;
        $this->withToken($admin)->postJson('/api/v1/staff/requests/'.$order->id.'/payment', [
            'payment_status' => 'paid',
            'method' => 'cash',
        ])->assertUnprocessable();

        $this->withToken($admin)->postJson('/api/v1/staff/requests/'.$order->id.'/payment', [
            'method' => 'cash',
            'amount_minor' => 50000,
            'reference' => 'RCPT-1',
        ])->assertOk()->assertJsonPath('data.payment_status', 'unpaid');
        $this->assertSame(1, Payment::query()->count());

        $this->withToken($admin)->postJson('/api/v1/staff/requests/'.$order->id.'/payment', [
            'method' => 'pos',
        ])->assertOk()->assertJsonPath('data.payment_status', 'paid');

        $this->withToken($admin)->postJson('/api/v1/staff/requests/'.$order->id.'/refund', [
            'amount_minor' => 1000,
        ])->assertOk();
        $this->assertDatabaseHas('refunds', ['request_id' => $order->id, 'amount_minor' => 1000]);
    }

    public function test_invalid_uploads_are_rejected_and_qr_reissue_ends_stay_sessions(): void
    {
        $world = Scenario::make('stay-qr');
        $token = GuestAccess::token($this, $world);
        $this->withHeaders(['X-Guest-Token' => $token, 'Accept' => 'application/json'])
            ->post('/api/v1/guest/requests', [
                'type' => 'maintenance',
                'service_id' => $world->airConditioning->id,
                'photo' => UploadedFile::fake()->create('shell.php', 10, 'application/x-php'),
            ])->assertUnprocessable();

        $this->withToken($world->admin->createToken('t')->plainTextToken)
            ->postJson('/api/v1/admin/rooms/'.$world->room->id.'/qr-code', ['action' => 'reissue'])
            ->assertOk();
        $this->withHeader('X-Guest-Token', $token)->getJson('/api/v1/guest/context')->assertUnauthorized();
    }

    public function test_activation_code_hash_uses_the_application_key(): void
    {
        $world = Scenario::make('hash');
        $created = $this->withToken($world->reception->createToken('t')->plainTextToken)
            ->postJson('/api/v1/staff/stays', [
                'room_id' => $world->room->id,
                'expected_checkout_at' => now()->addDay()->toIso8601String(),
                'occupants' => [['guest_name' => 'Ada']],
            ])->assertCreated();
        $plain = str_replace('-', '', $created->json('data.codes.0.activation_code'));
        $this->assertSame(
            app(StayService::class)->hash($plain),
            StayGuestAccessCode::query()->firstOrFail()->code_hash,
        );
    }
}
