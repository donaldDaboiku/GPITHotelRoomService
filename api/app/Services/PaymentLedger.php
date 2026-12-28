<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Enums\RequestStatus;
use App\Models\HotelRequest;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class PaymentLedger
{
    public function record(User $actor, HotelRequest $request, int $amountMinor, string $method, ?string $reference, ?string $ip = null): HotelRequest
    {
        if (in_array($request->status, [RequestStatus::Cancelled, RequestStatus::Rejected], true)) {
            abort(422, 'A cancelled or rejected request cannot be marked as paid.');
        }
        if ($amountMinor < 1) {
            throw ValidationException::withMessages(['amount_minor' => 'Enter the amount received.']);
        }

        return DB::transaction(function () use ($actor, $request, $amountMinor, $method, $reference, $ip) {
            $locked = HotelRequest::query()->whereKey($request->id)->lockForUpdate()->firstOrFail();
            $outstanding = $this->outstanding($locked);
            if ($amountMinor > $outstanding) {
                throw ValidationException::withMessages(['amount_minor' => 'The amount is more than the outstanding balance.']);
            }

            Payment::query()->create([
                'hotel_id' => $locked->hotel_id,
                'request_id' => $locked->id,
                'amount_minor' => $amountMinor,
                'currency' => $locked->currency,
                'method' => $method,
                'reference' => $reference,
                'status' => 'recorded',
                'recorded_by' => $actor->id,
            ]);
            $this->refreshStatus($locked);
            $locked->refresh();
            AuditLogger::record($actor, 'request.payment', $locked, [
                'amount_minor' => $amountMinor,
                'method' => $method,
                'payment_status' => $locked->payment_status->value,
            ], $ip, $locked->hotel_id);

            return $locked;
        });
    }

    public function refund(User $actor, HotelRequest $request, int $amountMinor, ?string $reference, ?string $ip = null): HotelRequest
    {
        if ($amountMinor < 1) {
            throw ValidationException::withMessages(['amount_minor' => 'Enter the refund amount.']);
        }

        return DB::transaction(function () use ($actor, $request, $amountMinor, $reference, $ip) {
            $locked = HotelRequest::query()->whereKey($request->id)->lockForUpdate()->firstOrFail();
            $paid = $this->paid($locked);
            if ($amountMinor > $paid) {
                throw ValidationException::withMessages(['amount_minor' => 'The refund is more than the recorded payments.']);
            }

            Refund::query()->create([
                'hotel_id' => $locked->hotel_id,
                'request_id' => $locked->id,
                'amount_minor' => $amountMinor,
                'currency' => $locked->currency,
                'reference' => $reference,
                'recorded_by' => $actor->id,
            ]);
            $this->refreshStatus($locked);
            $locked->refresh();
            AuditLogger::record($actor, 'request.refund', $locked, [
                'amount_minor' => $amountMinor,
                'payment_status' => $locked->payment_status->value,
            ], $ip, $locked->hotel_id);

            return $locked;
        });
    }

    public function outstanding(HotelRequest $request): int
    {
        return max(0, (int) $request->total_minor - $this->paid($request));
    }

    public function paid(HotelRequest $request): int
    {
        $received = (int) Payment::query()->where('request_id', $request->id)->where('status', 'recorded')->sum('amount_minor');
        $refunded = (int) Refund::query()->where('request_id', $request->id)->sum('amount_minor');

        return max(0, $received - $refunded);
    }

    private function refreshStatus(HotelRequest $request): void
    {
        $paid = $this->paid($request);
        $refunded = (int) Refund::query()->where('request_id', $request->id)->sum('amount_minor');
        $status = PaymentStatus::Unpaid;
        if ($paid >= (int) $request->total_minor && (int) $request->total_minor > 0) {
            $status = PaymentStatus::Paid;
        } elseif ($refunded > 0 && $paid === 0) {
            $status = PaymentStatus::Refunded;
        }
        $request->forceFill(['payment_status' => $status])->save();
    }
}
