<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\RequestStatus;
use App\Enums\RequestType;
use App\Models\GuestFeedback;
use App\Models\Hotel;
use App\Models\HotelRequest;
use App\Models\HotelStay;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\RequestItem;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class ReportQuery
{
    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    public function range(Hotel $hotel, ?string $from, ?string $to): array
    {
        $start = $from
            ? Carbon::parse($from, $hotel->timezone)->startOfDay()
            : now($hotel->timezone)->startOfMonth();
        $end = $to
            ? Carbon::parse($to, $hotel->timezone)->endOfDay()
            : now($hotel->timezone)->endOfDay();

        return [$start->utc(), $end->utc()];
    }

    /**
     * @return array<string, mixed>
     */
    public function summary(Hotel $hotel, ?string $from, ?string $to): array
    {
        [$start, $end] = $this->range($hotel, $from, $to);
        $base = HotelRequest::query()
            ->where('requests.hotel_id', $hotel->id)
            ->whereBetween('requests.submitted_at', [$start, $end]);

        $orders = (clone $base)->where('type', RequestType::Order->value);
        $openOrders = (clone $orders)->whereNotIn('status', [
            RequestStatus::Cancelled->value,
            RequestStatus::Rejected->value,
        ]);

        $orderValue = (int) (clone $openOrders)->sum('total_minor');
        $orderIds = (clone $openOrders)->pluck('id');
        $received = $this->ledgerReceived($orderIds);
        $refunds = (int) Refund::query()->whereIn('request_id', (clone $orders)->pluck('id'))->sum('amount_minor');
        $unpaid = max(0, $orderValue - $received);

        $serviceFees = (clone $base)
            ->where('type', RequestType::Service->value)
            ->whereNotIn('status', [RequestStatus::Cancelled->value, RequestStatus::Rejected->value]);
        $serviceValue = (int) (clone $serviceFees)->sum('total_minor');
        $serviceReceived = $this->ledgerReceived((clone $serviceFees)->pluck('id'));

        $total = (clone $base)->count();
        $considered = (clone $base)->whereNotIn('status', [RequestStatus::Cancelled->value])->count();
        $overdue = (clone $base)
            ->whereNotIn('status', [RequestStatus::Cancelled->value])
            ->whereNotNull('due_at')
            ->where(function (Builder $query) {
                $query->where(function (Builder $open) {
                    $open->whereNull('completed_at')->where('due_at', '<', now());
                })->orWhereColumn('completed_at', '>', 'due_at');
            })
            ->count();

        $ack = (clone $base)->whereNotNull('acknowledged_at')->selectRaw(
            'avg(timestampdiff(second, submitted_at, acknowledged_at)) as seconds',
        )->value('seconds');
        $done = (clone $base)->whereNotNull('completed_at')->selectRaw(
            'avg(timestampdiff(second, submitted_at, completed_at)) as seconds',
        )->value('seconds');

        $volume = (clone $base)
            ->select('type', DB::raw('count(*) as total'))
            ->groupBy('type')
            ->pluck('total', 'type');

        $top = $this->topItems($hotel->id, $start, $end, true);
        $menu = $this->topItems($hotel->id, $start, $end, false);

        $byDepartment = (clone $base)
            ->leftJoin('departments', 'departments.id', '=', 'requests.department_id')
            ->select('departments.name', DB::raw('count(*) as total'))
            ->groupBy('departments.name')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => ['name' => $row->name ?: 'Unassigned', 'total' => (int) $row->total])
            ->values();
        $byRoom = (clone $base)
            ->join('rooms', 'rooms.id', '=', 'requests.room_id')
            ->select('rooms.number', DB::raw('count(*) as total'))
            ->groupBy('rooms.number')
            ->orderByDesc('total')
            ->limit(10)
            ->get()
            ->map(fn ($row) => ['room' => $row->number, 'total' => (int) $row->total])
            ->values();
        $stays = HotelStay::query()
            ->where('hotel_id', $hotel->id)
            ->whereBetween('checked_in_at', [$start, $end])
            ->count();

        $ratings = GuestFeedback::query()
            ->where('hotel_id', $hotel->id)
            ->whereBetween('created_at', [$start, $end]);
        $averageRating = (clone $ratings)->avg('rating');
        $ratingCount = (clone $ratings)->count();

        return [
            'from' => $start->toIso8601String(),
            'to' => $end->toIso8601String(),
            'request_volume' => [
                'service' => (int) ($volume[RequestType::Service->value] ?? 0),
                'order' => (int) ($volume[RequestType::Order->value] ?? 0),
                'maintenance' => (int) ($volume[RequestType::Maintenance->value] ?? 0),
                'total' => $total,
            ],
            'average_acknowledgement_seconds' => $ack === null ? null : (int) round((float) $ack),
            'average_completion_seconds' => $done === null ? null : (int) round((float) $done),
            'overdue_rate' => $considered === 0 ? 0 : round($overdue / $considered, 4),
            'overdue_count' => $overdue,
            'most_requested_services' => $top,
            'popular_menu_items' => $menu,
            'requests_by_department' => $byDepartment,
            'requests_by_room' => $byRoom,
            'stays_checked_in' => $stays,
            'cancelled_requests' => (clone $base)->where('status', RequestStatus::Cancelled->value)->count(),
            'food_order_value_minor' => $orderValue,
            'food_payments_received_minor' => $received,
            'food_refunds_minor' => $refunds,
            'food_unpaid_minor' => $unpaid,
            'service_fee_value_minor' => $serviceValue,
            'service_fees_received_minor' => $serviceReceived,
            'guest_satisfaction' => [
                'average_rating' => $averageRating === null ? null : round((float) $averageRating, 2),
                'responses' => $ratingCount,
            ],
            'currency' => $hotel->currency,
            'note' => 'Recorded service revenue comes from payment ledger rows in this application. It is not hotel-wide accounting. Unpaid order value is not collected revenue.',
        ];
    }

    /**
     * @param  \Illuminate\Support\Collection<int, int|string>  $requestIds
     */
    private function ledgerReceived($requestIds): int
    {
        if ($requestIds->isEmpty()) {
            return 0;
        }
        $paid = (int) Payment::query()->whereIn('request_id', $requestIds)->where('status', 'recorded')->sum('amount_minor');
        $refunded = (int) Refund::query()->whereIn('request_id', $requestIds)->sum('amount_minor');

        return max(0, $paid - $refunded);
    }

    /**
     * @return \Illuminate\Support\Collection<int, array{name: string, times: int}>
     */
    private function topItems(int $hotelId, Carbon $start, Carbon $end, bool $services)
    {
        $query = RequestItem::query()
            ->select('name', DB::raw('sum(quantity) as times'))
            ->where('hotel_id', $hotelId)
            ->whereHas('request', function (Builder $query) use ($start, $end) {
                $query->whereBetween('submitted_at', [$start, $end]);
            })
            ->groupBy('name')
            ->orderByDesc('times')
            ->limit(5);
        if ($services) {
            $query->whereNotNull('service_id');
        } else {
            $query->whereNotNull('menu_item_id');
        }

        return $query->get()->map(fn ($row) => ['name' => $row->name, 'times' => (int) $row->times])->values();
    }
}
