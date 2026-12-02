@php
    use App\Enums\PaymentStatus;
    use Carbon\Carbon;

    $isPdf = (bool) ($isPdf ?? false);
    $bill = $payment->bill;
    $rental = $bill?->rental;
    $tenant = $rental?->user;
    $property = $rental?->property;

    $invoiceNumber = 'INV-' . $payment->id;
    $invoiceDate = $payment->created_at
        ? Carbon::parse($payment->created_at)->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y')
        : '-';
    $transactionRef = $payment->id;

    $tenantName = $tenant?->name ?? 'Penyewa';
    $tenantContact = $tenant?->phone_number ?: ($tenant?->email ?? '-');
    $propertyName = $property?->name ?? 'Unit Griya Kinasih';

    $periodStart = $bill?->period_start
        ? Carbon::parse($bill->period_start)->locale('id')->translatedFormat('d M Y')
        : '-';
    $periodEnd = $bill?->period_end
        ? Carbon::parse($bill->period_end)->locale('id')->translatedFormat('d M Y')
        : '-';
    $periodText = ($periodStart !== '-' || $periodEnd !== '-') ? ($periodStart . ' - ' . $periodEnd) : '-';

    $amountValue = (float) ($payment->amount ?? $bill?->amount ?? 0);
    $amountFormatted = 'Rp' . number_format($amountValue, 0, ',', '.');

    $rawMethod = strtolower((string) ($payment->payment_type ?? ''));
    $methodLabels = [
        'bank_transfer' => 'Transfer Bank',
        'qris' => 'QRIS',
        'gopay' => 'GoPay',
        'shopeepay' => 'ShopeePay',
        'credit_card' => 'Kartu Kredit',
        'cstore' => 'Minimarket',
        'echannel' => 'Mandiri Bill',
        'permata' => 'Permata VA',
        'bca_va' => 'BCA Virtual Account',
        'bni_va' => 'BNI Virtual Account',
        'bri_va' => 'BRI Virtual Account',
        'local_simulation' => 'Simulasi Lokal',
        'cash' => 'Tunai',
    ];
    $paymentMethod = $rawMethod !== ''
        ? ($methodLabels[$rawMethod] ?? ucwords(str_replace('_', ' ', $rawMethod)))
        : '-';

    $statusEnum = $payment->status instanceof PaymentStatus
        ? $payment->status
        : PaymentStatus::tryFrom((string) $payment->status);

    $statusMeta = match ($statusEnum) {
        PaymentStatus::SUCCESS => [
            'label' => 'Berhasil',
            'class' => 'status-success',
            'note' => 'Pembayaran tercatat berhasil. Terima kasih atas pembayaran Anda.',
        ],
        PaymentStatus::PENDING => [
            'label' => 'Pending',
            'class' => 'status-pending',
            'note' => 'Transaksi masih pending. Nominal di atas belum dinyatakan lunas.',
        ],
        PaymentStatus::FAILED => [
            'label' => 'Gagal',
            'class' => 'status-failed',
            'note' => 'Transaksi gagal. Nominal di atas bukan bukti pembayaran berhasil.',
        ],
        PaymentStatus::EXPIRED => [
            'label' => 'Kedaluwarsa',
            'class' => 'status-failed',
            'note' => 'Transaksi kedaluwarsa. Nominal di atas bukan bukti pembayaran berhasil.',
        ],
        PaymentStatus::CANCELLED => [
            'label' => 'Batal',
            'class' => 'status-failed',
            'note' => 'Transaksi dibatalkan. Nominal di atas bukan bukti pembayaran berhasil.',
        ],
        default => [
            'label' => ucfirst((string) ($payment->status?->value ?? $payment->status ?? 'Pending')),
            'class' => 'status-pending',
            'note' => 'Status pembayaran mengikuti catatan transaksi terbaru.',
        ],
    };

    $paidTimestamp = $payment->settlement_time ?? $payment->transaction_time;
    $paymentDateText = ($statusEnum === PaymentStatus::SUCCESS && $paidTimestamp)
        ? Carbon::parse($paidTimestamp)->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H.i') . ' WIB'
        : 'Belum dibayar';

    $backUrl = $backUrl ?? route('detail-pembayaran', ['id' => $payment->id]);
    $backLabel = $backLabel ?? 'Kembali ke Detail Pembayaran';
    $pdfUrl = request()->fullUrlWithQuery(['format' => 'pdf']);

    $logoPath = public_path('assets/logo-invoice.jpg');
    $logoSrc = ($isPdf && is_file($logoPath))
        ? 'data:image/jpeg;base64,' . base64_encode(file_get_contents($logoPath))
        : asset('assets/logo-invoice.jpg');

    $poppinsRegular = str_replace('\\', '/', public_path('fonts/poppins/Poppins-Regular.ttf'));
    $poppinsSemiBold = str_replace('\\', '/', public_path('fonts/poppins/Poppins-SemiBold.ttf'));
    $poppinsBold = str_replace('\\', '/', public_path('fonts/poppins/Poppins-Bold.ttf'));
    $hasLocalPoppins = $isPdf && is_file($poppinsRegular) && is_file($poppinsSemiBold) && is_file($poppinsBold);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice {{ $invoiceNumber }} - Griya Kinasih</title>
    @unless($isPdf)
        <link rel="icon" href="{{ asset('favicon.ico') }}?v=2" sizes="any">
        <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/favicon-32x32.png') }}?v=2">
        <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('assets/apple-touch-icon.png') }}?v=2">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    @endunless
    <style>
        @if($hasLocalPoppins)
        @font-face {
            font-family: 'Poppins';
            font-style: normal;
            font-weight: 400;
            src: url('{{ $poppinsRegular }}') format('truetype');
        }
        @font-face {
            font-family: 'Poppins';
            font-style: normal;
            font-weight: 600;
            src: url('{{ $poppinsSemiBold }}') format('truetype');
        }
        @font-face {
            font-family: 'Poppins';
            font-style: normal;
            font-weight: 700;
            src: url('{{ $poppinsBold }}') format('truetype');
        }
        @endif

        @page {
            size: A4 portrait;
            margin: {{ $isPdf ? '12.7mm' : '0' }};
        }

        *, *::before, *::after {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            color: #222222;
            font-size: 12px;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
        @if($isPdf)
            background-color: #ffffff;
            font-family: {{ $hasLocalPoppins ? "'Poppins', 'DejaVu Sans', sans-serif" : "'DejaVu Sans', Helvetica, Arial, sans-serif" }};
        @else
            background-color: #fafafa;
            font-family: 'Poppins', -apple-system, BlinkMacSystemFont, 'Segoe UI', Arial, sans-serif;
        @endif
        }

        .preview-wrapper {
            max-width: 1356px;
            margin: 0 auto;
            padding: 32px 42px 64px;
        }

        .preview-header {
            margin-bottom: 24px;
        }

        .toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 24px;
        }

        .toolbar-actions {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            padding: 10px 18px;
            border-radius: 8px;
            font-family: inherit;
            font-size: 13px;
            font-weight: 600;
            line-height: 1.25;
            text-decoration: none;
            cursor: pointer;
            transition: background-color 0.15s ease, border-color 0.15s ease, transform 0.1s ease;
        }

        .btn:focus-visible {
            outline: 2px solid #074337;
            outline-offset: 2px;
        }

        .btn:active {
            transform: translateY(1px);
        }

        .btn-primary {
            background-color: #1f653e;
            border: 1px solid #1f653e;
            color: #ffffff;
        }

        .btn-primary:hover {
            background-color: #185031;
            border-color: #185031;
        }

        .btn-secondary {
            background-color: #ffffff;
            border: 1px solid #dfdfdf;
            color: #4d4d4d;
        }

        .btn-secondary:hover {
            background-color: #f4f4f4;
            border-color: #cccccc;
            color: #222222;
        }

        .preview-title {
            margin: 0 0 6px 0;
            font-size: 26px;
            font-weight: 700;
            line-height: 1.25;
            color: #222222;
        }

        .preview-subtitle {
            margin: 0;
            font-size: 12px;
            font-weight: 400;
            color: #4d4d4d;
        }

        .invoice-sheet {
            width: {{ $isPdf ? '100%' : '794px' }};
            max-width: 100%;
            min-height: {{ $isPdf ? 'auto' : '1123px' }};
            margin: 0 auto;
            padding: {{ $isPdf ? '0' : '48px' }};
            background-color: #ffffff;
            box-shadow: {{ $isPdf ? 'none' : '0 4px 18px rgba(0, 0, 0, 0.08)' }};
        }

        .doc-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .identity-block {
            border-bottom: 2px solid #074337;
            padding-bottom: 22px;
            margin-bottom: 28px;
        }

        .logo-cell {
            width: {{ $isPdf ? '12%' : '80px' }};
            vertical-align: middle;
        }

        .logo-img {
            display: block;
            width: 64px;
            height: 64px;
            object-fit: contain;
            border-radius: 6px;
        }

        .brand-cell {
            width: {{ $isPdf ? '88%' : 'auto' }};
            vertical-align: middle;
        }

        .brand-name {
            margin: 0 0 2px 0;
            font-size: 23px;
            font-weight: 700;
            line-height: 1.2;
            color: #074337;
        }

        .brand-doc-title {
            margin: 0;
            font-size: 17px;
            font-weight: 600;
            line-height: 1.25;
            letter-spacing: 0.4px;
            color: #074337;
        }

        .section-block {
            margin-bottom: 28px;
        }

        .kv-label {
            width: {{ $isPdf ? '28%' : '185px' }};
            padding: 0 12px 12px 0;
            vertical-align: top;
            font-size: 12px;
            font-weight: 400;
            color: #4d4d4d;
        }

        .kv-value {
            width: {{ $isPdf ? '72%' : 'auto' }};
            padding: 0 0 12px 0;
            vertical-align: top;
            font-size: 13px;
            font-weight: 600;
            color: #222222;
            word-break: break-word;
        }

        .kv-row-last .kv-label,
        .kv-row-last .kv-value {
            padding-bottom: 0;
        }

        .party-col-left {
            width: 48%;
            padding-right: 12px;
            vertical-align: top;
        }

        .party-col-right {
            width: 48%;
            padding-left: 12px;
            vertical-align: top;
        }

        .eyebrow {
            margin: 0 0 8px 0;
            font-size: 10px;
            font-weight: 600;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            color: #4d4d4d;
        }

        .party-name {
            margin: 0 0 4px 0;
            font-size: 16px;
            font-weight: 600;
            line-height: 1.3;
            color: #222222;
            word-break: break-word;
        }

        .unit-name {
            margin: 0 0 8px 0;
            font-size: 14px;
            font-weight: 600;
            line-height: 1.35;
            color: #222222;
            word-break: break-word;
        }

        .party-meta {
            margin: 0;
            font-size: 12px;
            font-weight: 400;
            color: #4d4d4d;
            word-break: break-word;
        }

        .period-label {
            margin: 0 0 2px 0;
            font-size: 11px;
            font-weight: 400;
            color: #4d4d4d;
        }

        .section-heading {
            margin: 0 0 12px 0;
            font-size: 15px;
            font-weight: 600;
            line-height: 1.3;
            color: #222222;
        }

        .line-items-header th {
            padding: 10px 14px;
            background-color: #f3fbf6;
            font-size: 11px;
            font-weight: 600;
            color: #074337;
            text-align: left;
        }

        .line-items-header th.col-desc {
            width: 74%;
        }

        .line-items-header th.col-amount {
            width: {{ $isPdf ? '26%' : '170px' }};
            text-align: right;
        }

        .line-items-row td {
            padding: 14px;
            border-bottom: 1px solid #ededed;
            vertical-align: top;
            font-size: 12px;
            font-weight: 400;
            color: #222222;
            word-break: break-word;
        }

        .line-items-row td.col-amount {
            font-size: 13px;
            font-weight: 600;
            text-align: right;
            white-space: nowrap;
        }

        .total-banner {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
            background-color: #f3fbf6;
        }

        .total-banner td {
            padding: 14px 16px;
            vertical-align: middle;
        }

        .total-label {
            font-size: 14px;
            font-weight: 600;
            color: #074337;
        }

        .total-amount {
            font-size: 20px;
            font-weight: 700;
            color: #074337;
            text-align: right;
            white-space: nowrap;
        }

        .status-success {
            color: #074337;
        }

        .status-pending,
        .status-failed {
            color: #222222;
        }

        .notes-block {
            margin-top: 32px;
            padding-top: 18px;
            border-top: 1px solid #ededed;
        }

        .note-primary {
            margin: 0 0 12px 0;
            font-size: 11px;
            font-weight: 400;
            color: #4d4d4d;
        }

        .note-secondary {
            margin: 0;
            font-size: 10px;
            font-weight: 400;
            color: #4d4d4d;
        }

        @media (prefers-reduced-motion: reduce) {
            .btn {
                transition: none;
            }
            .btn:active {
                transform: none;
            }
        }

        @media screen and (max-width: 860px) {
            .preview-wrapper {
                padding: 20px 16px 40px;
            }

            .invoice-sheet {
                width: 100%;
                min-height: auto;
                padding: 24px 18px;
            }
        }

        @media screen and (max-width: 600px) {
            .toolbar {
                flex-direction: column;
                align-items: stretch;
                gap: 10px;
                margin-bottom: 18px;
            }

            .toolbar-actions {
                flex-direction: column;
                width: 100%;
                gap: 10px;
            }

            .toolbar .btn {
                width: 100%;
            }

            .preview-title {
                font-size: 22px;
            }

            .brand-name {
                font-size: 19px;
            }

            .brand-doc-title {
                font-size: 14px;
            }

            .parties-table,
            .parties-table tbody,
            .parties-table tr,
            .parties-table td {
                display: block;
                width: 100%;
            }

            .party-col-left {
                padding-right: 0;
            }

            .party-col-right {
                padding-left: 0;
                margin-top: 18px;
            }

            .kv-table,
            .kv-table tbody,
            .kv-table tr,
            .kv-table td {
                display: block;
                width: 100%;
            }

            .kv-label {
                width: 100%;
                padding: 0 0 2px 0;
            }

            .kv-value {
                padding: 0 0 12px 0;
            }

            .total-label {
                font-size: 13px;
            }

            .total-amount {
                font-size: 17px;
            }
        }

        @media print {
            body {
                background-color: #ffffff;
            }

            .no-print {
                display: none !important;
            }

            .preview-wrapper {
                max-width: none;
                padding: 0;
                margin: 0;
            }

            .invoice-sheet {
                width: 100%;
                max-width: none;
                min-height: auto;
                padding: 48px;
                margin: 0;
                box-shadow: none;
            }
        }
    </style>
</head>
<body>
@if(!$isPdf)
<div class="preview-wrapper">
    <header class="preview-header no-print">
        <nav class="toolbar" aria-label="Navigasi pratinjau invoice">
            <a href="{{ $backUrl }}" class="btn btn-secondary">{{ $backLabel }}</a>
            <div class="toolbar-actions">
                <button type="button" class="btn btn-primary" onclick="window.print()">Cetak Invoice</button>
                <a href="{{ $pdfUrl }}" class="btn btn-secondary">Unduh PDF</a>
            </div>
        </nav>
        <h1 class="preview-title">Invoice Pembayaran</h1>
        <p class="preview-subtitle">{{ $transactionRef }} &bull; {{ $tenantName }} &bull; A4 (210 &times; 297 mm)</p>
    </header>
    <main>
@else
<main>
@endif
        <article class="invoice-sheet" aria-label="Dokumen Invoice Pembayaran">
            <div class="identity-block">
                <table class="doc-table" role="presentation">
                    <tr>
                        <td class="logo-cell">
                            <img src="{{ $logoSrc }}" alt="Logo Griya Kinasih" width="64" height="64" class="logo-img">
                        </td>
                        <td class="brand-cell">
                            <p class="brand-name">Griya Kinasih</p>
                            <p class="brand-doc-title">INVOICE PEMBAYARAN</p>
                        </td>
                    </tr>
                </table>
            </div>

            <div class="section-block">
                <table class="doc-table kv-table" role="presentation">
                    <tr>
                        <td class="kv-label">Nomor invoice</td>
                        <td class="kv-value">{{ $invoiceNumber }}</td>
                    </tr>
                    <tr>
                        <td class="kv-label">Tanggal invoice</td>
                        <td class="kv-value">{{ $invoiceDate }}</td>
                    </tr>
                    <tr class="kv-row-last">
                        <td class="kv-label">Referensi transaksi</td>
                        <td class="kv-value">{{ $transactionRef }}</td>
                    </tr>
                </table>
            </div>

            <div class="section-block">
                <table class="doc-table parties-table" role="presentation">
                    <tr>
                        <td class="party-col-left">
                            <p class="eyebrow">INFORMASI PENYEWA</p>
                            <p class="party-name">{{ $tenantName }}</p>
                            <p class="party-meta">{{ $tenantContact }}</p>
                        </td>
                        <td class="party-col-right">
                            <p class="eyebrow">PROPERTI / UNIT</p>
                            <p class="unit-name">{{ $propertyName }}</p>
                            <p class="period-label">Periode penyewaan</p>
                            <p class="party-meta">{{ $periodText }}</p>
                        </td>
                    </tr>
                </table>
            </div>

            <div class="section-block">
                <h2 class="section-heading">Rincian biaya sewa</h2>
                <table class="doc-table">
                    <thead>
                        <tr class="line-items-header">
                            <th class="col-desc">Keterangan</th>
                            <th class="col-amount">Jumlah</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="line-items-row">
                            <td>Biaya sewa - {{ $propertyName }}</td>
                            <td class="col-amount">{{ $amountFormatted }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="section-block">
                <table class="total-banner" role="presentation">
                    <tr>
                        <td class="total-label">Total pembayaran</td>
                        <td class="total-amount">{{ $amountFormatted }}</td>
                    </tr>
                </table>

                <table class="doc-table kv-table" role="presentation">
                    <tr>
                        <td class="kv-label">Metode pembayaran</td>
                        <td class="kv-value">{{ $paymentMethod }}</td>
                    </tr>
                    <tr>
                        <td class="kv-label">Tanggal pembayaran</td>
                        <td class="kv-value">{{ $paymentDateText }}</td>
                    </tr>
                    <tr class="kv-row-last">
                        <td class="kv-label">Status pembayaran</td>
                        <td class="kv-value {{ $statusMeta['class'] }}">{{ $statusMeta['label'] }}</td>
                    </tr>
                </table>
            </div>

            <div class="notes-block">
                <p class="note-primary">{{ $statusMeta['note'] }}</p>
                <p class="note-secondary">Dokumen merujuk transaksi {{ $transactionRef }}. Tidak ada biaya tambahan di luar data transaksi.</p>
            </div>
        </article>
@if(!$isPdf)
    </main>
</div>
@else
</main>
@endif
</body>
</html>
