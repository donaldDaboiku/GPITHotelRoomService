<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Models\HotelStay;
use Illuminate\Foundation\Testing\TestCase;

final class GuestAccess
{
    public static function token(TestCase $test, Scenario $world, ?string $roomCode = null, ?int $roomId = null): string
    {
        $staff = $world->reception->createToken('guest-setup')->plainTextToken;
        $roomId ??= $world->room->id;
        $roomCode ??= $world->roomCode;
        $stay = HotelStay::query()
            ->where('room_id', $roomId)
            ->where('status', 'active')
            ->first();

        if ($stay === null) {
            $created = $test->withToken($staff)->postJson('/api/v1/staff/stays', [
                'room_id' => $roomId,
                'expected_checkout_at' => now()->addDay()->toIso8601String(),
                'occupants' => [['guest_name' => 'Test Guest']],
            ])->assertCreated();
            $code = $created->json('data.codes.0.activation_code');
        } else {
            $added = $test->withToken($staff)->postJson('/api/v1/staff/stays/'.$stay->id.'/occupants', [
                'guest_name' => 'Test Guest '.uniqid(),
            ])->assertCreated();
            $code = $added->json('data.activation_code');
        }

        return $test->postJson('/api/v1/guest/activate', [
            'hotel_code' => $world->hotel->public_code,
            'room_code' => $roomCode,
            'activation_code' => $code,
        ])->assertCreated()->json('data.token');
    }
}
