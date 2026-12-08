{{--
    Rincian bayar sekarang vs bayar di toko. Variabel: $order (payments sudah dimuat).
    Dipakai di detail pesanan, cek pesanan, dan dashboard pelanggan.
--}}
@php
    $rp = fn ($v) => 'Rp '.number_format($v, 0, ',', '.');
    $state = $order->payment_state;
    $isDp = (float) $order->dp_amount > 0;
    $tone = [
        'menunggu' => 'bg-amber-100 text-amber-900 border-amber-300 dark:bg-amber-950/60 dark:text-amber-200 dark:border-amber-800',
        'dp' => 'bg-sky-100 text-sky-900 border-sky-300 dark:bg-sky-950/60 dark:text-sky-200 dark:border-sky-800',
        'lunas' => 'bg-emerald-100 text-emerald-900 border-emerald-300 dark:bg-emerald-950/60 dark:text-emerald-200 dark:border-emerald-800',
        'batal' => 'bg-[var(--surface-muted)] text-[var(--text-muted)] border-[var(--border)]',
    ][$state['key']];
@endphp
<div class="space-y-1.5 text-xs">
    <div class="flex items-center justify-between">
        <span class="text-[var(--text-muted)]">Total pesanan</span>
        <span class="font-bold text-[var(--text)]">{{ $rp($order->total) }}</span>
    </div>
    @if ($state['key'] !== 'batal')
        <div class="flex items-center justify-between">
            <span class="text-[var(--text-muted)]">{{ $isDp ? 'Dibayar di muka (DP 50%)' : 'Dibayar di muka (lunas)' }}</span>
            <span class="font-bold text-[var(--text)]">{{ $rp($order->upfront_amount) }}</span>
        </div>
        <div class="flex items-center justify-between pt-1.5 border-t border-[var(--border)]">
            <span class="font-bold text-[var(--text)]">Dibayar di toko saat pengambilan</span>
            <span class="text-sm font-black {{ $order->due_at_store > 0 ? 'text-[var(--primary)]' : 'text-emerald-600' }}">
                {{ $order->due_at_store > 0 ? $rp($order->due_at_store) : 'Rp 0 (tidak ada)' }}
            </span>
        </div>
    @endif
    <div class="pt-1">
        <span class="inline-flex items-center gap-1 py-0.5 px-2.5 rounded-full border text-xs font-bold {{ $tone }}">
            {{ $state['label'] }}
        </span>
    </div>
</div>
