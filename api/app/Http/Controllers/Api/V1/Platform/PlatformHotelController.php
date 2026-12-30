<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Platform;

use App\Enums\HotelStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\DemoRequest;
use App\Models\Hotel;
use App\Models\HotelRequest;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\HotelProvisioner;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class PlatformHotelController extends Controller
{
    // MySQL TIMESTAMP columns end in January 2038.
    private const RENEWAL_RULES = ['nullable', 'date_format:Y-m-d', 'after:2000-01-01', 'before:2038-01-01'];

    public function __construct(private readonly HotelProvisioner $provisioner) {}

    public function index(): JsonResponse
    {
        $hotels = $this->hotels()->orderBy('name')->get();

        return response()->json([
            'data' => $hotels->map(fn (Hotel $hotel) => $this->summary($hotel))->values(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'public_code' => ['required', 'string', 'max:40', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'contact_email' => ['nullable', 'email', 'max:160'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:240'],
            'timezone' => ['required', 'timezone'],
            'currency' => ['required', 'string', 'size:3', 'alpha:ascii'],
            'plan' => ['nullable', 'string', 'max:40'],
            'renews_on' => self::RENEWAL_RULES,
            'admin_name' => ['required', 'string', 'max:120'],
            'admin_email' => ['required', 'email', 'max:160', 'unique:users,email'],
            'admin_password' => ['required', 'string', 'max:72', Password::min(10)],
        ]);

        $hotel = DB::transaction(function () use ($data, $request) {
            $hotel = $this->provisioner->create($data, $request->user(), $request->ip());
            if (! empty($data['renews_on'])) {
                $hotel->subscription->update(['ends_at' => $data['renews_on']]);
            }
            $this->createAdmin($hotel, $data['admin_name'], $data['admin_email'], $data['admin_password']);

            return $hotel;
        });

        return $this->respond($hotel, 201);
    }

    public function update(Request $request, int $hotel): JsonResponse
    {
        $model = Hotel::query()->with('subscription')->findOrFail($hotel);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'contact_email' => ['nullable', 'email', 'max:160'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:240'],
            'plan' => ['required', 'string', 'max:40'],
            'renews_on' => self::RENEWAL_RULES,
        ]);

        DB::transaction(function () use ($model, $data, $request) {
            $model->update([
                'name' => $data['name'],
                'contact_email' => isset($data['contact_email']) ? strtolower($data['contact_email']) : null,
                'contact_phone' => $data['contact_phone'] ?? null,
                'address' => $data['address'] ?? null,
            ]);
            $model->subscription()->updateOrCreate([], [
                'plan' => $data['plan'],
                'ends_at' => $data['renews_on'] ?? null,
                'status' => $model->subscription?->status ?? ($model->status === HotelStatus::Active ? 'active' : 'suspended'),
                'starts_at' => $model->subscription?->starts_at ?? now(),
            ]);
            AuditLogger::record($request->user(), 'platform.hotel_updated', $model, ['plan' => $data['plan'], 'renews_on' => $data['renews_on'] ?? null], $request->ip(), $model->id);
        });

        return $this->respond($model);
    }

    public function status(Request $request, int $hotel): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(HotelStatus::class)],
        ]);
        $model = Hotel::query()->findOrFail($hotel);
        $model->status = HotelStatus::from($data['status']);
        $model->save();
        if ($model->subscription !== null) {
            $model->subscription->status = $model->status === HotelStatus::Active ? 'active' : 'suspended';
            $model->subscription->save();
        }
        if ($model->status !== HotelStatus::Active) {
            User::query()->where('hotel_id', $model->id)->each(fn (User $user) => $user->tokens()->delete());
        }
        AuditLogger::record($request->user(), 'hotel.status', $model, ['status' => $model->status->value], $request->ip(), $model->id);

        return $this->respond($model);
    }

    public function storeAdmin(Request $request, int $hotel): JsonResponse
    {
        $model = Hotel::query()->findOrFail($hotel);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160', 'unique:users,email'],
            'password' => ['required', 'string', 'max:72', Password::min(10)],
        ]);
        $admin = $this->createAdmin($model, $data['name'], $data['email'], $data['password']);
        AuditLogger::record($request->user(), 'platform.hotel_admin_created', $admin, ['email' => $admin->email], $request->ip(), $model->id);

        return $this->respond($model, 201);
    }

    public function adminPassword(Request $request, int $hotel, int $user): JsonResponse
    {
        $admin = $this->hotelAdmin($hotel, $user);
        $data = $request->validate(['password' => ['required', 'string', 'max:72', Password::min(10)]]);
        $admin->forceFill(['password' => $data['password']])->save();
        $admin->tokens()->delete();
        AuditLogger::record($request->user(), 'platform.hotel_admin_password_reset', $admin, ['email' => $admin->email], $request->ip(), $hotel);

        return $this->respond($admin->hotel);
    }

    public function adminStatus(Request $request, int $hotel, int $user): JsonResponse
    {
        $admin = $this->hotelAdmin($hotel, $user);
        $data = $request->validate(['status' => ['required', Rule::enum(UserStatus::class)]]);
        $admin->update(['status' => $data['status']]);
        if ($admin->status !== UserStatus::Active) {
            $admin->tokens()->delete();
        }
        AuditLogger::record($request->user(), 'platform.hotel_admin_status', $admin, ['email' => $admin->email, 'status' => $admin->status->value], $request->ip(), $hotel);

        return $this->respond($admin->hotel);
    }

    public function health(): JsonResponse
    {
        return response()->json([
            'data' => [
                'hotels' => Hotel::query()->count(),
                'active_hotels' => Hotel::query()->where('status', HotelStatus::Active->value)->count(),
                'suspended_hotels' => Hotel::query()->where('status', HotelStatus::Suspended->value)->count(),
                'requests_today' => HotelRequest::query()->where('created_at', '>=', now()->startOfDay())->count(),
                'open_demo_requests' => DemoRequest::query()->whereNull('handled_at')->count(),
                'database' => 'ok',
            ],
        ]);
    }

    public function activity(): JsonResponse
    {
        // Only platform actions: hotel staff audit rows can carry guest details.
        $rows = AuditLog::query()
            ->with('user:id,name')
            ->where(fn (Builder $query) => $query
                ->whereHas('user', fn (Builder $user) => $user->where('role', UserRole::PlatformAdmin->value))
                ->orWhere('action', 'like', 'platform.%'))
            ->latest('id')
            ->limit(100)
            ->get();
        $hotels = Hotel::query()->whereIn('id', $rows->pluck('hotel_id')->filter()->unique())->pluck('name', 'id');

        return response()->json([
            'data' => $rows->map(fn (AuditLog $row) => [
                'id' => $row->id,
                'action' => $row->action,
                'by' => $row->user?->name,
                'hotel' => $hotels[$row->hotel_id] ?? null,
                'detail' => implode(' · ', array_filter($row->metadata ?? [], 'is_string')) ?: null,
                'created_at' => $row->created_at?->toIso8601String(),
            ])->values(),
        ]);
    }

    public function password(Request $request): JsonResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'max:72', 'confirmed', 'different:current_password', Password::min(12)],
        ]);
        $user = $request->user();
        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages(['current_password' => 'The current password is incorrect.']);
        }
        $user->forceFill(['password' => $data['password']])->save();
        $user->tokens()->whereKeyNot($user->currentAccessToken()->getKey())->delete();
        AuditLogger::record($user, 'platform.password_changed', $user, [], $request->ip());

        return response()->json(['data' => ['changed' => true]]);
    }

    private function hotels(): Builder
    {
        return Hotel::query()
            ->with(['subscription', 'users' => fn ($query) => $query->where('role', UserRole::HotelAdmin->value)->orderBy('name')])
            ->withCount(['users', 'rooms', 'requests as recent_requests_count' => fn ($query) => $query->where('created_at', '>=', now()->subDays(30))])
            ->withMax('users', 'last_login_at');
    }

    private function respond(Hotel $hotel, int $status = 200): JsonResponse
    {
        return response()->json(['data' => $this->summary($this->hotels()->findOrFail($hotel->id))], $status);
    }

    private function createAdmin(Hotel $hotel, string $name, string $email, string $password): User
    {
        return User::query()->create([
            'name' => $name,
            'email' => strtolower($email),
            'password' => $password,
            'hotel_id' => $hotel->id,
            'role' => UserRole::HotelAdmin,
            'status' => UserStatus::Active,
        ]);
    }

    private function hotelAdmin(int $hotel, int $user): User
    {
        return User::query()->where('hotel_id', $hotel)->where('role', UserRole::HotelAdmin->value)->findOrFail($user);
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(Hotel $hotel): array
    {
        return [
            'id' => $hotel->id,
            'name' => $hotel->name,
            'public_code' => $hotel->public_code,
            'status' => $hotel->status->value,
            'contact_email' => $hotel->contact_email,
            'contact_phone' => $hotel->contact_phone,
            'address' => $hotel->address,
            'currency' => $hotel->currency,
            'timezone' => $hotel->timezone,
            'plan' => $hotel->subscription?->plan,
            'subscription_status' => $hotel->subscription?->status,
            'renews_on' => $hotel->subscription?->ends_at?->toDateString(),
            'staff_count' => (int) $hotel->users_count,
            'room_count' => (int) $hotel->rooms_count,
            'recent_request_count' => (int) $hotel->recent_requests_count,
            'last_login_at' => $hotel->users_max_last_login_at ? Carbon::parse($hotel->users_max_last_login_at)->toIso8601String() : null,
            'admins' => $hotel->users->map(fn (User $admin) => [
                'id' => $admin->id,
                'name' => $admin->name,
                'email' => $admin->email,
                'status' => $admin->status->value,
                'last_login_at' => $admin->last_login_at?->toIso8601String(),
            ])->values(),
            'created_at' => $hotel->created_at?->toIso8601String(),
        ];
    }
}
