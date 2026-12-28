<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Staff;

use App\Enums\StayStatus;
use App\Http\Controllers\Controller;
use App\Models\HotelRequest;
use App\Models\HotelStay;
use App\Models\Room;
use App\Models\StayGuestAccessCode;
use App\Models\StayOccupant;
use App\Services\StayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StaffStayController extends Controller
{
    public function __construct(private readonly StayService $stays) {}

    public function index(Request $request): JsonResponse
    {
        $hotelId = $request->user()->hotel_id;
        $rooms = Room::query()->where('hotel_id', $hotelId)->orderBy('number')->get(['id', 'number', 'floor', 'room_type', 'is_active']);
        $active = HotelStay::query()
            ->with(['room', 'occupants'])
            ->where('hotel_id', $hotelId)
            ->where('status', StayStatus::Active->value)
            ->orderBy('expected_checkout_at')
            ->get();

        return response()->json([
            'data' => [
                'rooms' => $rooms,
                'stays' => $active->map(fn (HotelStay $stay) => $this->present($stay))->values(),
            ],
        ]);
    }

    public function history(Request $request): JsonResponse
    {
        $rows = HotelStay::query()
            ->with(['room', 'occupants'])
            ->where('hotel_id', $request->user()->hotel_id)
            ->where('status', '!=', StayStatus::Active->value)
            ->latest('checked_out_at')
            ->limit(50)
            ->get();

        return response()->json(['data' => $rows->map(fn (HotelStay $stay) => $this->present($stay))->values()]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'room_id' => ['required', 'integer'],
            'expected_checkout_at' => ['required', 'date', 'after:now'],
            'occupants' => ['required', 'array', 'min:1', 'max:8'],
            'occupants.*.guest_name' => ['required', 'string', 'max:120'],
            'occupants.*.contact_phone' => ['nullable', 'string', 'max:40'],
        ]);
        $result = $this->stays->checkIn($request->user(), $data, $request->ip());

        return response()->json([
            'data' => [
                'stay' => $this->present($result['stay']),
                'codes' => $result['codes'],
            ],
        ], 201);
    }

    public function show(Request $request, int $stay): JsonResponse
    {
        return response()->json(['data' => $this->present($this->stay($request, $stay)->load(['room', 'occupants']))]);
    }

    public function addOccupant(Request $request, int $stay): JsonResponse
    {
        $data = $request->validate([
            'guest_name' => ['required', 'string', 'max:120'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
        ]);
        $code = $this->stays->addOccupant($request->user(), $this->stay($request, $stay), $data, $request->ip());

        return response()->json(['data' => $code], 201);
    }

    public function extend(Request $request, int $stay): JsonResponse
    {
        $data = $request->validate(['expected_checkout_at' => ['required', 'date', 'after:now']]);
        $updated = $this->stays->extend($request->user(), $this->stay($request, $stay), $data['expected_checkout_at'], $request->ip());

        return response()->json(['data' => $this->present($updated->load(['room', 'occupants']))]);
    }

    public function checkout(Request $request, int $stay): JsonResponse
    {
        $updated = $this->stays->checkoutStay($request->user(), $this->stay($request, $stay), $request->ip());

        return response()->json(['data' => $this->present($updated)]);
    }

    public function checkoutOccupant(Request $request, int $occupant): JsonResponse
    {
        $row = StayOccupant::query()->where('hotel_id', $request->user()->hotel_id)->whereKey($occupant)->first();
        abort_if($row === null, 404);
        $this->stays->checkoutOccupant($request->user(), $row, $request->ip());

        return response()->json(['data' => ['checked_out' => true]]);
    }

    public function reissue(Request $request, int $occupant): JsonResponse
    {
        $row = StayOccupant::query()->with('stay')->where('hotel_id', $request->user()->hotel_id)->whereKey($occupant)->first();
        abort_if($row === null, 404);

        return response()->json(['data' => $this->stays->reissue($request->user(), $row, $request->ip())]);
    }

    public function revokeCode(Request $request, int $code): JsonResponse
    {
        $row = StayGuestAccessCode::query()->where('hotel_id', $request->user()->hotel_id)->whereKey($code)->first();
        abort_if($row === null, 404);
        $this->stays->revokeCode($request->user(), $row, $request->ip());

        return response()->json(['data' => ['revoked' => true]]);
    }

    private function stay(Request $request, int $id): HotelStay
    {
        $stay = HotelStay::query()->where('hotel_id', $request->user()->hotel_id)->whereKey($id)->first();
        abort_if($stay === null, 404);

        return $stay;
    }

    /**
     * @return array<string, mixed>
     */
    private function present(HotelStay $stay): array
    {
        return [
            'id' => $stay->id,
            'stay_reference' => $stay->stay_reference,
            'status' => $stay->status->value,
            'checked_in_at' => $stay->checked_in_at?->toIso8601String(),
            'expected_checkout_at' => $stay->expected_checkout_at?->toIso8601String(),
            'checked_out_at' => $stay->checked_out_at?->toIso8601String(),
            'room' => $stay->room === null ? null : [
                'id' => $stay->room->id,
                'number' => $stay->room->number,
            ],
            'occupants' => $stay->occupants->map(fn (StayOccupant $occupant) => [
                'id' => $occupant->id,
                'guest_name' => $occupant->guest_name,
                'guest_reference' => $occupant->guest_reference,
                'occupant_type' => $occupant->occupant_type,
                'status' => $occupant->status->value,
            ])->values(),
            'open_requests' => HotelRequest::query()
                ->where('stay_id', $stay->id)
                ->whereNotIn('status', ['completed', 'delivered', 'cancelled', 'rejected'])
                ->count(),
        ];
    }
}
