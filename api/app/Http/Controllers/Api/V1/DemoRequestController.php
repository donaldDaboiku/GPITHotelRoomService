<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\DemoRequest;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DemoRequestController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        if (filled($request->input('company_website'))) {
            return response()->json([
                'data' => ['status' => 'received'],
                'message' => 'Your request has been recorded.',
            ], 201);
        }

        $data = $request->validate([
            'intent' => ['required', 'string', Rule::in(['demo', 'contact'])],
            'name' => ['required', 'string', 'max:120'],
            'hotel_name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email', 'max:160'],
            'phone' => ['nullable', 'string', 'max:40'],
            'city' => ['nullable', 'string', 'max:120'],
            'message' => ['nullable', 'string', 'max:2000'],
            'company_website' => ['nullable', 'string', 'max:200'],
        ]);

        DemoRequest::query()->create([
            'intent' => $data['intent'],
            'name' => $data['name'],
            'hotel_name' => $data['hotel_name'],
            'email' => strtolower($data['email']),
            'phone' => $data['phone'] ?? null,
            'city' => $data['city'] ?? null,
            'message' => $data['message'] ?? null,
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'data' => ['status' => 'received'],
            'message' => 'Your request has been recorded. GPIT will follow up using the email you provided.',
        ], 201);
    }

    public function index(): JsonResponse
    {
        // ponytail: open requests first, capped at 200 rows; add pagination if leads outgrow it.
        $rows = DemoRequest::query()->orderByRaw('handled_at is not null')->latest('id')->limit(200)->get();

        return response()->json([
            'data' => $rows->map(fn (DemoRequest $row) => $this->payload($row))->values(),
        ]);
    }

    public function update(Request $request, int $demoRequest): JsonResponse
    {
        $data = $request->validate(['handled' => ['required', 'boolean']]);
        $row = DemoRequest::query()->findOrFail($demoRequest);
        $handled = (bool) $data['handled'];
        $row->update(['handled_at' => $handled ? ($row->handled_at ?? now()) : null]);
        AuditLogger::record($request->user(), $handled ? 'demo_request.handled' : 'demo_request.reopened', $row, ['hotel_name' => $row->hotel_name], $request->ip());

        return response()->json(['data' => $this->payload($row)]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(DemoRequest $row): array
    {
        return [
            'id' => $row->id,
            'intent' => $row->intent,
            'name' => $row->name,
            'hotel_name' => $row->hotel_name,
            'email' => $row->email,
            'phone' => $row->phone,
            'city' => $row->city,
            'message' => $row->message,
            'handled_at' => $row->handled_at?->toIso8601String(),
            'created_at' => $row->created_at?->toIso8601String(),
        ];
    }
}
