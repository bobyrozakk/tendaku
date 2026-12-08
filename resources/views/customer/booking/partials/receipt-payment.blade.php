
<div class="receipt-section">
    <div class="receipt-section-title">RINCIAN PEMBAYARAN</div>

    <div class="receipt-row">
        <span>Subtotal Sewa</span>
        <span>Rp {{ number_format($subtotal ?? 0, 0, ',', '.') }}</span>
    </div>

    <div class="receipt-row">
        <span>Biaya Pengantaran</span>
        <span>Rp {{ number_format($deliveryFee ?? 0, 0, ',', '.') }}</span>
    </div>

    @if (($discount ?? 0) > 0)
        <div class="receipt-row">
            <span>Diskon</span>
            <span>- Rp {{ number_format($discount, 0, ',', '.') }}</span>
        </div>
    @endif

    <div class="receipt-row">
        <span>Total Denda</span>
        <span>Rp {{ number_format($totalFine ?? 0, 0, ',', '.') }}</span>
    </div>

<<<<<<< Updated upstream
=======
    <div class="receipt-row">
        <span>Total Denda</span>
        <span>Rp {{ number_format($totalFine ?? 0, 0, ',', '.') }}</span>
    </div>
    @if (($lateFee ?? 0) > 0)
        <div class="receipt-row text-xs">
            <span>&nbsp;&nbsp;• Denda Keterlambatan</span>
            <span>Rp {{ number_format($lateFee, 0, ',', '.') }}</span>
        </div>
    @endif
    @if (($damageFee ?? 0) > 0)
        <div class="receipt-row text-xs">
            <span>&nbsp;&nbsp;• Denda Kerusakan</span>
            <span>Rp {{ number_format($damageFee, 0, ',', '.') }}</span>
        </div>
    @endif
    @if (($lostFee ?? 0) > 0)
        <div class="receipt-row text-xs">
            <span>&nbsp;&nbsp;• Denda Barang Hilang</span>
            <span>Rp {{ number_format($lostFee, 0, ',', '.') }}</span>
        </div>
    @endif

>>>>>>> Stashed changes
    <div class="receipt-divider"></div>

    <div class="receipt-row receipt-grand-total">
        <strong>TOTAL TRANSAKSI</strong>
        <strong>Rp {{ number_format($grandTotal ?? 0, 0, ',', '.') }}</strong>
    </div>

    <div class="receipt-row">
        <span>Metode Pembayaran</span>
        <span>{{ $paymentMethod ?? 'Belum tersedia' }}</span>
    </div>

    @if (! empty($paidPayment?->paid_at))
        <div class="receipt-row">
            <span>Waktu Pembayaran</span>
            <span>{{ $paidPayment->paid_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</span>
        </div>
    @endif

    @if (! empty($paidPayment?->payment_proof_url))
        <div class="receipt-row">
            <span>Bukti Pembayaran</span>
            <a href="{{ $paidPayment->payment_proof_url }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-[44px] sm:min-h-0 items-center">Lihat bukti</a>
        </div>
    @endif

    <div class="receipt-row">
        <span>Sudah Dibayar</span>
        <span>Rp {{ number_format($amountPaid ?? 0, 0, ',', '.') }}</span>
    </div>

    <div class="receipt-row">
        <span>Sisa Tagihan</span>
        <strong>Rp {{ number_format($balance ?? 0, 0, ',', '.') }}</strong>
    </div>
</div>
