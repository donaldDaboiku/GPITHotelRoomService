<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Guest;

use App\Http\Controllers\Controller;
use App\Services\StayService;
use App\Support\GuestSessionCookie;
use App\Support\GuestView;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GuestSessionController extends Controller
{
    public function __construct(private readonly StayService $stays) {}

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'hotel_code' => ['required', 'string', 'max:40', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'room_code' => ['required', 'string', 'regex:/^[A-Za-z0-9]{16,64}$/'],
        ]);

        $resolved = $this->stays->resolveRoom($data['hotel_code'], $data['room_code']);

        return response()->json([
            'data' => [
                ...GuestView::place($resolved['hotel'], $resolved['room']),
                'requires_activation' => true,
            ],
        ]);
    }

    public function activate(Request $request): JsonResponse
    {
        $data = $request->validate([
            'hotel_code' => ['required', 'string', 'max:40', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'room_code' => ['required', 'string', 'regex:/^[A-Za-z0-9]{16,64}$/'],
            'activation_code' => ['required', 'string', 'max:32'],
        ]);

        $result = $this->stays->activate($data['hotel_code'], $data['room_code'], $data['activation_code']);
        $response = response()->json([
            'data' => [
                'token' => $result['token'],
                'expires_at' => $result['expires_at'],
                ...$result['place'],
            ],
        ], 201);

        return GuestSessionCookie::attach(
            $response,
            $request,
            $result['token'],
            new \DateTimeImmutable($result['expires_at']),
        );
    }

    public function show(Request $request): JsonResponse
    {
        return response()->json([
            'data' => GuestView::place($request->attributes->get('guestHotel'), $request->attributes->get('guestRoom')),
        ]);
    }
}
