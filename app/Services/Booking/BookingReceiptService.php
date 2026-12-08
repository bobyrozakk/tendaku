<?php

namespace App\Services\Booking;

use App\Models\Rental;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class BookingReceiptService
{
    public function build(Rental $rental): array
    {
        $payments = $rental->payments;

        $paidPayments = $payments->where('status', 'paid');

        $paidPayment = $paidPayments
            ->sortByDesc('paid_at')
            ->first();

        $latestPayment = $payments
            ->sortByDesc('id')
            ->first();

        $activePayment = $paidPayment ?? $latestPayment;

        $isPaid = $paidPayments->isNotEmpty();

        $days = max(1, (int) $rental->rental_days);

        $vaBanks = config('payment.va_banks', []);

        $channel = strtolower((string) (
            $activePayment?->payment_channel
            ?? $activePayment?->channel
            ?? $activePayment?->method
            ?? ''
        ));

        $bank = strtolower((string) data_get(
            $activePayment?->va_details,
            'bank',
            ''
        ));

        $channelKey = str_replace(
            ['_va', 'va_', 'va'],
            '',
            $channel
        );

        $bankCode = isset($vaBanks[$bank])
            ? $bank
            : (isset($vaBanks[$channelKey]) ? $channelKey : null);

        $bankName = $bankCode ? $vaBanks[$bankCode] : null;

        $paymentMethod = $bankName
            ? "{$bankName} Virtual Account"
            : match ($channel) {
                'cash' => 'Tunai di Kasir Vendor',
                default => $activePayment
                    ? 'Pembayaran online'
                    : 'Belum tersedia',
            };

        $paidType = $paidPayment?->payment_type === 'dp' ? 'DP' : 'Lunas';
        $statusLabel = match (true) {
            $isPaid => "Sudah Dibayar ({$paidType})",
            $rental->status === 'cancelled' => 'Pesanan Dibatalkan',
            $rental->status === 'expired' => 'Kedaluwarsa',
            default => 'Menunggu Pembayaran',
        };

        $subtotal = (float) $rental->subtotal;
        $deliveryFee = (float) $rental->delivery_fee;
        $discount = (float) $rental->discount_amount;
        $lateFee = (float) $rental->total_late_fee;
        $damageFee = (float) $rental->details
            ->where('condition_after', 'damaged')
            ->sum('damage_fee');
        $lostFee = (float) $rental->details
            ->where('condition_after', 'lost')
            ->sum('damage_fee');

        if ($damageFee + $lostFee <= 0 && (float) $rental->total_damage_fee > 0) {
            $damageFee = (float) $rental->total_damage_fee;
        }

        $totalFine = $lateFee + (float) $rental->total_damage_fee;
        $actualReturnDate = $rental->actual_return_date ?? $rental->returned_at;
        $lateReturnDays = $rental->lateReturnDays();

        $adminFee = $rental->adminFee();

        $grandTotal = (float) (
            $rental->final_total ?: $rental->grand_total
        );

        $amountPaid = (float) $paidPayments->sum('amount');
        $balance = max(0, $grandTotal - $amountPaid);

        $items = $rental->details
            ->groupBy('master_item_id')
            ->map(function (Collection $group) use ($days) {
                $first = $group->first();
                $quantity = $group->count();
                $rate = (float) $first->daily_rate_snapshot;

                return [
                    'name' => $first->masterItem?->name
                        ?? 'Peralatan Camping',
                    'category' => $first->masterItem?->category?->name,
                    'quantity' => $quantity,
                    'daily_rate' => $rate,
                    'rental_days' => $days,
                    'subtotal' => $rate * $quantity * $days,
                ];
            })
            ->values();

        $customerName = $rental->isGuest()
            ? ($rental->guest_name ?? 'Penyewa Tamu')
            : ($rental->customer?->name ?? 'Pelanggan');

        $customerPhone = $rental->isGuest()
            ? ($rental->guest_phone ?? '-')
            : ($rental->customer?->phone ?? '-');

        return [
            'rental' => $rental,
            'vendor' => $rental->vendor,

            'customerName' => $customerName,
            'customerPhone' => $customerPhone,

            'pickup' => Carbon::parse($rental->pickup_date),
            'return' => Carbon::parse($rental->return_date),
            'days' => $days,
            'actualReturnDate' => $actualReturnDate ? Carbon::parse($actualReturnDate) : null,
            'lateReturnDays' => $lateReturnDays,
            'isLateReturn' => $lateReturnDays > 0,

            'paidPayment' => $paidPayment,
            'latestPayment' => $latestPayment,
            'activePayment' => $activePayment,
            'isPaid' => $isPaid,
            'statusLabel' => $statusLabel,
            'paymentMethod' => $paymentMethod,

            'subtotal' => $subtotal,
            'adminFee' => $adminFee,
            'deliveryFee' => $deliveryFee,
            'discount' => $discount,
            'lateFee' => $lateFee,
            'damageFee' => $damageFee,
            'lostFee' => $lostFee,
            'totalFine' => $totalFine,
            'grandTotal' => $grandTotal,
            'amountPaid' => $amountPaid,
            'balance' => $balance,

            'items' => $items,
            'currency' => fn ($value) => 'Rp '.number_format((float) $value, 0, ',', '.'),
        ];
    }
}
