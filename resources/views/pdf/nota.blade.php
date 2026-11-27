<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Nota Transaksi #{{ $order->order_no }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            color: #12261A;
            font-size: 11px;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }
        .container {
            width: 100%;
        }
        .section-box {
            border: 1px dashed #255238;
            padding: 15px;
            margin-bottom: 20px;
            background: #ffffff;
            border-radius: 6px;
        }
        .header-table {
            width: 100%;
            margin-bottom: 12px;
            border-bottom: 2px solid #255238;
            padding-bottom: 8px;
        }
        .brand-title {
            font-size: 16px;
            font-weight: bold;
            color: #12261A;
            text-transform: uppercase;
        }
        .brand-sub {
            font-size: 9px;
            color: #2F6B49;
        }
        .badge-type {
            display: inline-block;
            background: #E3EFE7;
            color: #12261A;
            padding: 3px 8px;
            border-radius: 4px;
            font-weight: bold;
            font-size: 9px;
            border: 1px solid #C2DDCD;
        }
        .info-table {
            width: 100%;
            margin-bottom: 12px;
            font-size: 10px;
        }
        .info-table td {
            padding: 2px 0;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .items-table th {
            background: #E3EFE7;
            color: #12261A;
            text-align: left;
            padding: 6px 8px;
            font-size: 10px;
            border: 1px solid #C2DDCD;
        }
        .items-table td {
            padding: 6px 8px;
            border: 1px solid #C2DDCD;
            font-size: 10px;
        }
        .total-row td {
            font-weight: bold;
            background: #F7F4EA;
        }
        .signature-table {
            width: 100%;
            margin-top: 20px;
            text-align: center;
        }
        .signature-table td {
            width: 50%;
            vertical-align: bottom;
            font-size: 10px;
        }
        .sign-line {
            width: 140px;
            border-bottom: 1px solid #12261A;
            margin: 40px auto 4px auto;
        }
        .cut-line {
            text-align: center;
            border-top: 1px dashed #62A67F;
            margin: 15px 0 20px 0;
            padding-top: 4px;
            font-size: 9px;
            color: #62A67F;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
    </style>
</head>
<body>
<div class="container">

    <!-- BAGIAN 1: ARSIP TOKO -->
    <div class="section-box">
        <table class="header-table">
            <tr>
                <td style="width: 70%;">
                    <div class="brand-title">ADZRA CAMPING EQUIPMENT</div>
                    <div class="brand-sub">Persewaan & Penjualan Alat Camping Outdoor Malang | Telp/WA: {{ \App\Models\Setting::get('whatsapp_number') }}</div>
                    <div style="font-size: 9px; color: #555; margin-top: 2px;">{{ \App\Models\Setting::get('store_address') }}</div>
                </td>
                <td style="width: 30%; text-align: right;">
                    <div class="badge-type">BAGIAN 1: ARSIP TOKO</div>
                    <div style="font-size: 12px; font-weight: bold; margin-top: 4px; color: #255238;">#{{ $order->order_no }}</div>
                </td>
            </tr>
        </table>

        <table class="info-table">
            <tr>
                <td style="width: 18%;"><strong>Nama Pelanggan</strong></td>
                <td style="width: 32%;">: {{ $order->user->name }}</td>
                <td style="width: 18%;"><strong>Tanggal Order</strong></td>
                <td style="width: 32%;">: {{ $order->created_at->format('d/m/Y H:i') }}</td>
            </tr>
            <tr>
                <td><strong>No. HP / WA</strong></td>
                <td>: {{ $order->user->phone }}</td>
                <td><strong>Jenis Pesanan</strong></td>
                <td>: {{ $order->type === 'rental' ? 'Penyewaan Alat' : 'Pembelian Barang' }} ({{ strtoupper($order->source) }})</td>
            </tr>
            @if($order->type === 'rental')
            <tr>
                <td><strong>Periode Sewa</strong></td>
                <td>: {{ $order->start_date->format('d/m/Y') }} s/d {{ $order->end_date->format('d/m/Y') }} ({{ $order->duration_days }} hari)</td>
                <td><strong>Status KTP</strong></td>
                <td>: {{ $order->identityDocument?->status_label ?? 'Belum Diunggah' }}</td>
            </tr>
            @endif
        </table>

        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 50%;">Nama Barang / Paket</th>
                    <th style="width: 15%; text-align: center;">Qty</th>
                    <th style="width: 15%; text-align: right;">Tarif</th>
                    <th style="width: 20%; text-align: right;">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->orderItems as $item)
                    <tr>
                        <td>{{ $item->item_name }}</td>
                        <td style="text-align: center;">{{ $item->qty }}</td>
                        <td style="text-align: right;">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                        <td style="text-align: right;">Rp {{ number_format($item->subtotal * ($order->type === 'rental' ? $order->duration_days : 1), 0, ',', '.') }}</td>
                    </tr>
                @endforeach
                <tr class="total-row">
                    <td colspan="3" style="text-align: right;">Total Tagihan:</td>
                    <td style="text-align: right;">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                </tr>
                <tr class="total-row">
                    <td colspan="3" style="text-align: right;">Sudah Terbayar:</td>
                    <td style="text-align: right; color: #255238;">Rp {{ number_format($order->total_paid, 0, ',', '.') }}</td>
                </tr>
                <tr class="total-row">
                    <td colspan="3" style="text-align: right;">Sisa yang Harus Dilunasi:</td>
                    <td style="text-align: right; color: #900;">Rp {{ number_format($order->remaining_payment, 0, ',', '.') }}</td>
                </tr>
            </tbody>
        </table>

        <table class="signature-table">
            <tr>
                <td>
                    Admin Petugas Toko
                    <div class="sign-line"></div>
                    ( {{ auth()->user()->name ?? 'Petugas Toko' }} )
                </td>
                <td>
                    Pelanggan / Penyewa
                    <div class="sign-line"></div>
                    ( {{ $order->user->name }} )
                </td>
            </tr>
        </table>
    </div>

    <!-- GARIS GUNTING PEMBATAS ARSIP -->
    <div class="cut-line">
        ✂ - - - - - - - - - - - - - - - - - - - - - POTONG DI SINI (ARSIP PELANGGAN & TOKO) - - - - - - - - - - - - - - - - - - - - - ✂
    </div>

    <!-- BAGIAN 2: ARSIP PELANGGAN -->
    <div class="section-box">
        <table class="header-table">
            <tr>
                <td style="width: 70%;">
                    <div class="brand-title">ADZRA CAMPING EQUIPMENT</div>
                    <div class="brand-sub">Persewaan & Penjualan Alat Camping Outdoor Malang | Telp/WA: {{ \App\Models\Setting::get('whatsapp_number') }}</div>
                    <div style="font-size: 9px; color: #555; margin-top: 2px;">{{ \App\Models\Setting::get('store_address') }}</div>
                </td>
                <td style="width: 30%; text-align: right;">
                    <div class="badge-type">BAGIAN 2: ARSIP PELANGGAN</div>
                    <div style="font-size: 12px; font-weight: bold; margin-top: 4px; color: #255238;">#{{ $order->order_no }}</div>
                </td>
            </tr>
        </table>

        <table class="info-table">
            <tr>
                <td style="width: 18%;"><strong>Nama Pelanggan</strong></td>
                <td style="width: 32%;">: {{ $order->user->name }}</td>
                <td style="width: 18%;"><strong>Tanggal Order</strong></td>
                <td style="width: 32%;">: {{ $order->created_at->format('d/m/Y H:i') }}</td>
            </tr>
            <tr>
                <td><strong>No. HP / WA</strong></td>
                <td>: {{ $order->user->phone }}</td>
                <td><strong>Jenis Pesanan</strong></td>
                <td>: {{ $order->type === 'rental' ? 'Penyewaan Alat' : 'Pembelian Barang' }}</td>
            </tr>
            @if($order->type === 'rental')
            <tr>
                <td><strong>Periode Sewa</strong></td>
                <td>: {{ $order->start_date->format('d/m/Y') }} s/d {{ $order->end_date->format('d/m/Y') }} ({{ $order->duration_days }} hari)</td>
                <td><strong>Status Alat</strong></td>
                <td>: Sedang Disewa (Bawa nota ini saat kembali)</td>
            </tr>
            @endif
        </table>

        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 50%;">Nama Barang / Paket</th>
                    <th style="width: 15%; text-align: center;">Qty</th>
                    <th style="width: 15%; text-align: right;">Tarif</th>
                    <th style="width: 20%; text-align: right;">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->orderItems as $item)
                    <tr>
                        <td>{{ $item->item_name }}</td>
                        <td style="text-align: center;">{{ $item->qty }}</td>
                        <td style="text-align: right;">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                        <td style="text-align: right;">Rp {{ number_format($item->subtotal * ($order->type === 'rental' ? $order->duration_days : 1), 0, ',', '.') }}</td>
                    </tr>
                @endforeach
                <tr class="total-row">
                    <td colspan="3" style="text-align: right;">Total Tagihan:</td>
                    <td style="text-align: right;">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                </tr>
                <tr class="total-row">
                    <td colspan="3" style="text-align: right;">Sudah Terbayar:</td>
                    <td style="text-align: right; color: #255238;">Rp {{ number_format($order->total_paid, 0, ',', '.') }}</td>
                </tr>
                <tr class="total-row">
                    <td colspan="3" style="text-align: right;">Sisa Pelunasan:</td>
                    <td style="text-align: right; color: #900;">Rp {{ number_format($order->remaining_payment, 0, ',', '.') }}</td>
                </tr>
            </tbody>
        </table>

        <div style="font-size: 8px; color: #555; margin-bottom: 8px; line-height: 1.3;">
            * Harap menjaga peralatan dengan baik. Keterlambatan pengembalian dikenakan denda sesuai tarif harian. Kerusakan/kehilangan menjadi tanggung jawab penyewa. Data KTP akan dihapus otomatis setelah seluruh alat kembali.
        </div>

        <table class="signature-table">
            <tr>
                <td>
                    Admin Petugas Toko
                    <div class="sign-line"></div>
                    ( {{ auth()->user()->name ?? 'Petugas Toko' }} )
                </td>
                <td>
                    Pelanggan / Penyewa
                    <div class="sign-line"></div>
                    ( {{ $order->user->name }} )
                </td>
            </tr>
        </table>
    </div>

</div>
</body>
</html>
