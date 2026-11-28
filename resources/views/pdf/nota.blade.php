<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Nota #{{ $number }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 8mm 10mm;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            color: #12261A;
            font-size: 10px;
            line-height: 1.3;
            margin: 0;
            padding: 0;
        }
        .container {
            width: 100%;
        }
        .section-box {
            border: 1px dashed #255238;
            padding: 10px 12px;
            margin-bottom: 6px;
            page-break-inside: avoid;
            background: #ffffff;
            border-radius: 6px;
        }
        .header-table {
            width: 100%;
            margin-bottom: 6px;
            border-bottom: 2px solid #255238;
            padding-bottom: 4px;
        }
        .brand-title {
            font-size: 14px;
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
            margin-bottom: 4px;
            font-size: 10px;
        }
        .info-table td {
            padding: 2px 0;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
        }
        .items-table th {
            background: #E3EFE7;
            color: #12261A;
            text-align: left;
            padding: 3px 6px;
            font-size: 9px;
            border: 1px solid #C2DDCD;
        }
        .items-table td {
            padding: 2px 6px;
            border: 1px solid #C2DDCD;
            font-size: 9px;
        }
        .total-row td {
            font-weight: bold;
            background: #F7F4EA;
        }
        .signature-table {
            width: 100%;
            margin-top: 4px;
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
            margin: 18px auto 2px auto;
        }
        .order-heading {
            font-size: 10px;
            font-weight: bold;
            margin: 4px 0 2px 0;
            color: #255238;
        }
        .cut-line {
            text-align: center;
            border-top: 1px dashed #62A67F;
            margin: 6px 0 8px 0;
            padding-top: 2px;
            font-size: 9px;
            color: #62A67F;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
    </style>
</head>
<body>
<div class="container">
    {{-- Ada barang sewa: 2 bagian yang digunting (arsip toko & pelanggan). Hanya pembelian: 1 bagian. --}}
    @foreach ($copies as $i => $copy)
        @if ($i > 0)
            <div class="cut-line">- - - - - - - - - - - - - - - - - - - - POTONG DI SINI - - - - - - - - - - - - - - - - - - - -</div>
        @endif

        @include('pdf.partials.nota-box', ['copy' => $copy, 'forCustomer' => $copy !== 'Arsip toko'])
    @endforeach
</div>
</body>
</html>
