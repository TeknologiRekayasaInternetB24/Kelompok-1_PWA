{{--
    Satu bagian nota. $orders = semua order dalam transaksi (sewa dulu), $copy = label bagian
    (null kalau nota hanya satu bagian), $forCustomer = bagian yang dibawa pelanggan.
--}}
@php
    $first = $orders->first();
    $hasRental = $orders->contains('type', 'rental');
    $rupiah = fn ($v) => 'Rp '.number_format((float) $v, 0, ',', '.');
    $total = $orders->sum(fn ($o) => (float) $o->total);
    $paid = $orders->sum(fn ($o) => $o->total_paid);
    $remaining = $orders->sum(fn ($o) => $o->remaining_payment);
    // Pembuat transaksi (walk-in), atau staf yang sedang mencetak. Jangan pakai nama
    // pelanggan yang sedang login.
    $staff = $first->creator?->name
        ?? (auth()->user()?->can('akses panel') ? auth()->user()->name : 'Petugas Toko');
@endphp

<div class="section-box">
    <table class="header-table">
        <tr>
            <td style="width: 65%;">
                <img src="{{ public_path('images/brand/logo-nota.png') }}" alt="" style="height: 44px; float: left; margin-right: 8px;">
                <div class="brand-title">ADZRA CAMPING EQUIPMENT</div>
                <div class="brand-sub">Persewaan & Penjualan Alat Camping Outdoor | Telp/WA: {{ \App\Models\Setting::get('whatsapp_number') }}</div>
                <div style="font-size: 9px; color: #555; margin-top: 2px;">{{ \App\Models\Setting::get('store_address') }}</div>
            </td>
            <td style="width: 35%; text-align: right;">
                <div class="badge-type">{{ $copy ?? ($hasRental ? 'Nota sewa' : 'Nota pembelian') }}</div>
                <div style="font-size: 12px; font-weight: bold; margin-top: 4px; color: {{ $c[700] }};">#{{ $number }}</div>
                @if ($orders->count() > 1)
                    <div style="font-size: 8px; color: #555;">
                        @foreach ($orders as $o){{ $o->type === 'rental' ? 'Sewa' : 'Beli' }} {{ $o->order_no }}@if (! $loop->last)<br>@endif @endforeach
                    </div>
                @endif
            </td>
        </tr>
    </table>

    <table class="info-table">
        <tr>
            <td style="width: 18%;"><strong>Nama Pelanggan</strong></td>
            <td style="width: 32%;">: {{ $first->user->name }}</td>
            <td style="width: 18%;"><strong>Tanggal</strong></td>
            <td style="width: 32%;">: {{ $first->created_at->format('d/m/Y H:i') }}</td>
        </tr>
        <tr>
            <td><strong>No. HP / WA</strong></td>
            <td>: {{ $first->user->phone ?? '-' }}</td>
            <td><strong>Sumber</strong></td>
            <td>: {{ \App\Models\Order::SOURCES[$first->source] ?? $first->source }}</td>
        </tr>
    </table>

    @foreach ($orders as $order)
        @php $days = $order->type === 'rental' ? $order->duration_days : 1; @endphp

        @if ($orders->count() > 1 || $order->type === 'rental')
            <div class="order-heading">
                @if ($order->type === 'rental')
                    Sewa: {{ $order->start_date->format('d/m/Y') }} s/d {{ $order->end_date->format('d/m/Y') }} ({{ $days }} hari)
                    @unless ($forCustomer) &nbsp;|&nbsp; KTP: {{ $order->identityDocument?->status_label ?? 'Belum diunggah' }} @endunless
                @else
                    Pembelian
                @endif
            </div>
        @endif

        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 50%;">Nama Barang / Paket</th>
                    <th style="width: 15%; text-align: center;">Qty</th>
                    <th style="width: 15%; text-align: right;">{{ $order->type === 'rental' ? 'Tarif/hari' : 'Harga' }}</th>
                    <th style="width: 20%; text-align: right;">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->orderItems as $item)
                    <tr>
                        <td>{{ $item->item_name }}</td>
                        <td style="text-align: center;">{{ $item->qty }}</td>
                        <td style="text-align: right;">{{ $rupiah($item->unit_price) }}</td>
                        <td style="text-align: right;">{{ $rupiah($item->subtotal * $days) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endforeach

    <table class="items-table">
        <tbody>
            <tr class="total-row">
                <td style="width: 80%; text-align: right;">Total Tagihan:</td>
                <td style="width: 20%; text-align: right;">{{ $rupiah($total) }}</td>
            </tr>
            <tr class="total-row">
                <td style="text-align: right;">Sudah Terbayar:</td>
                <td style="text-align: right; color: {{ $c[700] }};">{{ $rupiah($paid) }}</td>
            </tr>
            @if ($remaining > 0)
                <tr class="total-row">
                    <td style="text-align: right;">Sisa yang Harus Dilunasi:</td>
                    <td style="text-align: right; color: #900;">{{ $rupiah($remaining) }}</td>
                </tr>
            @endif
        </tbody>
    </table>

    @if ($hasRental && $forCustomer)
        <div style="font-size: 8px; color: #555; margin-bottom: 8px; line-height: 1.3;">
            * Bawa nota ini saat mengembalikan alat. Keterlambatan pengembalian dikenakan denda sesuai tarif harian. Kerusakan/kehilangan menjadi tanggung jawab penyewa. Data KTP dihapus otomatis setelah seluruh alat kembali.
        </div>
    @endif

    <table class="signature-table">
        <tr>
            <td>
                Petugas Toko
                <div class="sign-line"></div>
                ( {{ $staff }} )
            </td>
            <td>
                {{ $hasRental ? 'Pelanggan / Penyewa' : 'Pelanggan' }}
                <div class="sign-line"></div>
                ( {{ $first->user->name }} )
            </td>
        </tr>
    </table>
</div>
