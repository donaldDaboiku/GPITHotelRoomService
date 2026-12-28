<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\HotelStatus;
use App\Enums\OccupantStatus;
use App\Enums\QrTokenStatus;
use App\Enums\StayStatus;
use App\Models\GuestAccessToken;
use App\Models\Hotel;
use App\Models\HotelStay;
use App\Models\Room;
use App\Models\RoomQrToken;
use App\Models\StayGuestAccessCode;
use App\Models\StayOccupant;
use App\Models\User;
use App\Support\GuestView;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class StayService
{
    /**
     * @param  array{room_id: int, expected_checkout_at: string, occupants: list<array{guest_name: string, contact_phone?: string|null, occupant_type?: string}>}  $input
     * @return array{stay: HotelStay, codes: list<array{occupant_id: int, guest_name: string, activation_code: string}>}
     */
    public function checkIn(User $actor, array $input, ?string $ip = null): array
    {
        return DB::transaction(function () use ($actor, $input, $ip) {
            $room = Room::query()
                ->where('hotel_id', $actor->hotel_id)
                ->whereKey($input['room_id'])
                ->lockForUpdate()
                ->first();
            abort_if($room === null, 404);
            abort_unless($room->is_active, 422, 'This room is not active.');

            $hotel = $actor->hotel()->with('settings')->firstOrFail();
            $open = HotelStay::query()
                ->where('room_id', $room->id)
                ->where('status', StayStatus::Active->value)
                ->lockForUpdate()
                ->exists();
            if ($open && ! $hotel->settings->allow_overlapping_stays) {
                throw ValidationException::withMessages([
                    'room_id' => 'This room already has an active stay.',
                ]);
            }

            $stay = HotelStay::query()->create([
                'hotel_id' => $hotel->id,
                'room_id' => $room->id,
                'stay_reference' => $this->reference('ST-'),
                'status' => StayStatus::Active,
                'checked_in_at' => now(),
                'expected_checkout_at' => $input['expected_checkout_at'],
                'checked_in_by' => $actor->id,
            ]);

            $codes = [];
            foreach (array_values($input['occupants']) as $index => $occupant) {
                $row = $this->addOccupantRow($stay, $occupant, $index === 0 ? 'primary' : 'additional');
                $row->setRelation('stay', $stay);
                $codes[] = $this->issueCode($actor, $row);
            }

            AuditLogger::record($actor, 'stay.checked_in', $stay, ['room_id' => $room->id], $ip, $hotel->id);

            return ['stay' => $stay->load(['room', 'occupants']), 'codes' => $codes];
        });
    }

    /**
     * @param  array{guest_name: string, contact_phone?: string|null}  $input
     * @return array{occupant_id: int, guest_name: string, activation_code: string}
     */
    public function addOccupant(User $actor, HotelStay $stay, array $input, ?string $ip = null): array
    {
        abort_unless((int) $stay->hotel_id === (int) $actor->hotel_id, 404);
        abort_unless($stay->isOpen(), 422, 'This stay is no longer active.');

        return DB::transaction(function () use ($actor, $stay, $input, $ip) {
            $occupant = $this->addOccupantRow($stay, $input, 'additional');
            $occupant->setRelation('stay', $stay);
            $code = $this->issueCode($actor, $occupant);
            AuditLogger::record($actor, 'stay.occupant_added', $occupant, ['stay_id' => $stay->id], $ip, $stay->hotel_id);

            return $code;
        });
    }

    /**
     * @return array{occupant_id: int, guest_name: string, activation_code: string}
     */
    public function reissue(User $actor, StayOccupant $occupant, ?string $ip = null): array
    {
        abort_unless((int) $occupant->hotel_id === (int) $actor->hotel_id, 404);
        abort_unless($occupant->status === OccupantStatus::Active && $occupant->stay->isOpen(), 422, 'This occupant cannot receive a new code.');

        return DB::transaction(function () use ($actor, $occupant, $ip) {
            $this->revokeOccupantCodes($occupant);
            $this->revokeOccupantSessions($occupant);
            $occupant->loadMissing('stay');
            $code = $this->issueCode($actor, $occupant);
            AuditLogger::record($actor, 'stay.code_reissued', $occupant, [], $ip, $occupant->hotel_id);

            return $code;
        });
    }

    public function revokeCode(User $actor, StayGuestAccessCode $code, ?string $ip = null): void
    {
        abort_unless((int) $code->hotel_id === (int) $actor->hotel_id, 404);
        $code->forceFill(['revoked_at' => now()])->save();
        AuditLogger::record($actor, 'stay.code_revoked', $code, [], $ip, $code->hotel_id);
    }

    public function extend(User $actor, HotelStay $stay, string $expectedCheckoutAt, ?string $ip = null): HotelStay
    {
        abort_unless((int) $stay->hotel_id === (int) $actor->hotel_id, 404);
        abort_unless($stay->status === StayStatus::Active, 422, 'This stay is no longer active.');
        $stay->forceFill(['expected_checkout_at' => $expectedCheckoutAt])->save();
        AuditLogger::record($actor, 'stay.extended', $stay, ['expected_checkout_at' => $expectedCheckoutAt], $ip, $stay->hotel_id);

        return $stay->refresh();
    }

    public function checkoutStay(User $actor, HotelStay $stay, ?string $ip = null): HotelStay
    {
        abort_unless((int) $stay->hotel_id === (int) $actor->hotel_id, 404);

        return DB::transaction(function () use ($actor, $stay, $ip) {
            $locked = HotelStay::query()->whereKey($stay->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== StayStatus::Active) {
                return $locked;
            }
            foreach ($locked->occupants as $occupant) {
                $this->closeOccupant($occupant);
            }
            $locked->forceFill([
                'status' => StayStatus::CheckedOut,
                'checked_out_at' => now(),
                'checked_out_by' => $actor->id,
            ])->save();
            AuditLogger::record($actor, 'stay.checked_out', $locked, [], $ip, $locked->hotel_id);
            NotificationDispatcher::stayCheckedOut($locked);

            return $locked->refresh()->load(['room', 'occupants']);
        });
    }

    public function checkoutOccupant(User $actor, StayOccupant $occupant, ?string $ip = null): StayOccupant
    {
        abort_unless((int) $occupant->hotel_id === (int) $actor->hotel_id, 404);

        return DB::transaction(function () use ($actor, $occupant, $ip) {
            $this->closeOccupant($occupant);
            AuditLogger::record($actor, 'stay.occupant_checked_out', $occupant, [], $ip, $occupant->hotel_id);
            $remaining = StayOccupant::query()
                ->where('stay_id', $occupant->stay_id)
                ->where('status', OccupantStatus::Active->value)
                ->exists();
            if (! $remaining) {
                $this->checkoutStay($actor, $occupant->stay, $ip);
            }

            return $occupant->refresh();
        });
    }

    /**
     * @return array{hotel: Hotel, room: \App\Models\Room, qr: RoomQrToken}
     */
    public function resolveRoom(string $hotelCode, string $roomCode): array
    {
        $hotel = Hotel::query()->where('public_code', strtolower($hotelCode))->first();
        if ($hotel === null || $hotel->status !== HotelStatus::Active) {
            abort(response()->json(['message' => 'Room link not found.', 'code' => 'qr_invalid'], 404));
        }

        $qr = RoomQrToken::query()
            ->with('room')
            ->where('hotel_id', $hotel->id)
            ->where('public_code', strtolower($roomCode))
            ->first();
        if ($qr === null) {
            abort(response()->json(['message' => 'Room link not found.', 'code' => 'qr_invalid'], 404));
        }
        if ($qr->status !== QrTokenStatus::Active || ! $qr->room->is_active) {
            abort(response()->json(['message' => 'This room link is no longer active.', 'code' => 'qr_revoked'], 404));
        }

        return ['hotel' => $hotel, 'room' => $qr->room, 'qr' => $qr];
    }

    /**
     * @return array{token: string, expires_at: string, place: array<string, mixed>}
     */
    public function activate(string $hotelCode, string $roomCode, string $activationCode): array
    {
        $resolved = $this->resolveRoom($hotelCode, $roomCode);
        $normalized = strtoupper(preg_replace('/[^A-Z0-9]/', '', $activationCode) ?? '');
        if (strlen($normalized) < 10) {
            abort(response()->json(['message' => 'This activation code is not valid.', 'code' => 'activation_invalid'], 422));
        }

        return DB::transaction(function () use ($resolved, $normalized) {
            $code = StayGuestAccessCode::query()
                ->where('code_hash', $this->hash($normalized))
                ->lockForUpdate()
                ->first();
            if ($code === null) {
                abort(response()->json(['message' => 'This activation code is not valid.', 'code' => 'activation_invalid'], 422));
            }

            $code->increment('attempts');
            $code->refresh();
            if ($code->attempts > 8) {
                $code->forceFill(['revoked_at' => now()])->save();
            }

            $stay = $code->stay()->lockForUpdate()->first();
            $occupant = $code->occupant;
            $valid = $code->revoked_at === null
                && $code->used_at === null
                && $code->expires_at->isFuture()
                && $stay !== null
                && $stay->isOpen()
                && (int) $stay->hotel_id === (int) $resolved['hotel']->id
                && (int) $stay->room_id === (int) $resolved['room']->id
                && $occupant !== null
                && $occupant->status === OccupantStatus::Active
                && (int) $occupant->stay_id === (int) $stay->id;

            if (! $valid) {
                abort(response()->json(['message' => 'This activation code is not valid.', 'code' => 'activation_invalid'], 422));
            }

            $code->forceFill(['used_at' => now()])->save();
            $plain = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
            $expires = now()->addDays(max(1, (int) config('hotel.guest_session_days')));
            if ($stay->expected_checkout_at->lt($expires)) {
                $expires = $stay->expected_checkout_at;
            }

            GuestAccessToken::query()->create([
                'hotel_id' => $stay->hotel_id,
                'room_id' => $stay->room_id,
                'stay_id' => $stay->id,
                'occupant_id' => $occupant->id,
                'token_hash' => hash('sha256', $plain),
                'expires_at' => $expires,
            ]);

            return [
                'token' => $plain,
                'expires_at' => $expires->toIso8601String(),
                'place' => GuestView::place($resolved['hotel'], $resolved['room']),
            ];
        });
    }

    public function hash(string $code): string
    {
        return hash_hmac('sha256', $code, (string) config('app.key'));
    }

    /**
     * @param  array{guest_name: string, contact_phone?: string|null}  $input
     */
    private function addOccupantRow(HotelStay $stay, array $input, string $type): StayOccupant
    {
        return StayOccupant::query()->create([
            'hotel_id' => $stay->hotel_id,
            'stay_id' => $stay->id,
            'guest_reference' => $this->reference('GS-'),
            'guest_name' => $input['guest_name'],
            'contact_phone' => $input['contact_phone'] ?? null,
            'occupant_type' => $type,
            'status' => OccupantStatus::Active,
        ]);
    }

    /**
     * @return array{occupant_id: int, guest_name: string, activation_code: string}
     */
    private function issueCode(User $actor, StayOccupant $occupant): array
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $plain = '';
        for ($i = 0; $i < 12; $i++) {
            $plain .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        $expires = $occupant->stay->expected_checkout_at;
        StayGuestAccessCode::query()->create([
            'hotel_id' => $occupant->hotel_id,
            'stay_id' => $occupant->stay_id,
            'occupant_id' => $occupant->id,
            'code_hash' => $this->hash($plain),
            'expires_at' => $expires,
            'created_by' => $actor->id,
        ]);

        return [
            'occupant_id' => $occupant->id,
            'guest_name' => $occupant->guest_name,
            'activation_code' => substr($plain, 0, 4).'-'.substr($plain, 4, 4).'-'.substr($plain, 8, 4),
        ];
    }

    private function closeOccupant(StayOccupant $occupant): void
    {
        if ($occupant->status === OccupantStatus::CheckedOut) {
            return;
        }
        $occupant->forceFill([
            'status' => OccupantStatus::CheckedOut,
            'checked_out_at' => now(),
        ])->save();
        $this->revokeOccupantCodes($occupant);
        $this->revokeOccupantSessions($occupant);
    }

    private function revokeOccupantCodes(StayOccupant $occupant): void
    {
        StayGuestAccessCode::query()
            ->where('occupant_id', $occupant->id)
            ->whereNull('revoked_at')
            ->whereNull('used_at')
            ->update(['revoked_at' => now()]);
    }

    private function revokeOccupantSessions(StayOccupant $occupant): void
    {
        GuestAccessToken::query()
            ->where('occupant_id', $occupant->id)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);
    }

    private function reference(string $prefix): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $code = $prefix;
        for ($i = 0; $i < 8; $i++) {
            $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return $code;
    }
}
