<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Invoice Pembayaran - {{ $payment->id }}</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: Arial, Helvetica, sans-serif;
        }
        body {
            background-color: #f8fafc;
            color: #1e293b;
            padding: 30px 15px;
            font-size: 13px;
            line-height: 1.5;
        }
        .invoice-box {
            max-width: 800px;
            margin: auto;
            background: #ffffff;
            padding: 35px;
            border-radius: 8px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            border: 1px solid #e2e8f0;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #2563eb;
            padding-bottom: 18px;
            margin-bottom: 24px;
        }
        .company-title {
            font-size: 22px;
            font-weight: 800;
            color: #1e3a8a;
            letter-spacing: 0.5px;
        }
        .company-subtitle {
            font-size: 12px;
            color: #64748b;
        }
        .invoice-title {
            text-align: right;
        }
        .invoice-title h2 {
            font-size: 20px;
            color: #0f172a;
            font-weight: 800;
            margin-bottom: 4px;
        }
        .invoice-title span {
            font-size: 12px;
            color: #64748b;
            font-family: monospace;
        }
        .status-badge {
            display: inline-block;
            margin-top: 6px;
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
        }
        .status-success {
            background-color: #dcfce7;
            color: #15803d;
            border: 1px solid #bbf7d0;
        }
        .status-pending {
            background-color: #fef9c3;
            color: #a16207;
            border: 1px solid #fde047;
        }
        .status-failed {
            background-color: #fee2e2;
            color: #b91c1c;
            border: 1px solid #fca5a5;
        }
        .details-grid {
            display: flex;
            justify-content: space-between;
            margin-bottom: 28px;
            gap: 20px;
        }
        .details-col {
            flex: 1;
        }
        .details-col h4 {
            font-size: 12px;
            text-transform: uppercase;
            color: #64748b;
            font-weight: 700;
            margin-bottom: 8px;
            letter-spacing: 0.5px;
        }
        .details-col p {
            font-size: 13px;
            margin-bottom: 4px;
            color: #1e293b;
        }
        .table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 28px;
        }
        .table th {
            background-color: #f1f5f9;
            color: #334155;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            text-align: left;
            padding: 10px 12px;
            border-bottom: 1px solid #cbd5e1;
        }
        .table td {
            padding: 12px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 13px;
        }
        .text-right {
            text-align: right;
        }
        .total-section {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 30px;
        }
        .total-box {
            width: 280px;
        }
        .total-row {
            display: flex;
            justify-content: space-between;
            padding: 6px 0;
            font-size: 13px;
        }
        .total-row.grand-total {
            border-top: 2px solid #0f172a;
            padding-top: 10px;
            font-size: 16px;
            font-weight: 800;
            color: #0f172a;
        }
        .footer {
            border-top: 1px solid #e2e8f0;
            padding-top: 18px;
            text-align: center;
            font-size: 12px;
            color: #64748b;
        }
        .no-print {
            max-width: 800px;
            margin: 0 auto 16px auto;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }
        .btn {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: none;
        }
        .btn-print {
            background: #2563eb;
            color: white;
        }
        .btn-download {
            background: #0f172a;
            color: white;
        }
        @media print {
            body {
                background: white;
                padding: 0;
            }
            .invoice-box {
                box-shadow: none;
                border: none;
                padding: 0;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>

<div class="no-print">
    <button class="btn btn-print" onclick="window.print()">🖨️ Cetak Invoice (A4)</button>
    <a class="btn btn-download" href="?format=pdf">📥 Unduh File PDF</a>
</div>

<div class="invoice-box">
    <div class="header">
        <div>
            <div class="company-title">GRIYA KINASIH</div>
            <div class="company-subtitle">Hunian Kos Eksklusif & Sewa Ruko Strategis</div>
            <div class="company-subtitle">Yogyakarta, Indonesia</div>
        </div>
        <div class="invoice-title">
            <h2>BUKTI PEMBAYARAN</h2>
            <span>#{{ $payment->id }}</span>
            <br>
            @php
                $statusVal = $payment->status instanceof \BackedEnum ? $payment->status->value : $payment->status;
                $statusClass = in_array(strtolower((string) $statusVal), ['berhasil', 'sukses', 'success'], true)
                    ? 'status-success'
                    : (in_array(strtolower((string) $statusVal), ['menunggu', 'pending'], true) ? 'status-pending' : 'status-failed');
            @endphp
            <span class="status-badge {{ $statusClass }}">
                {{ strtoupper($statusVal) }}
            </span>
        </div>
    </div>

    <div class="details-grid">
        <div class="details-col">
            <h4>Diterbitkan Untuk:</h4>
            <p><strong>{{ $payment->bill?->rental?->user?->name ?? 'Penyewa' }}</strong></p>
            <p>{{ $payment->bill?->rental?->user?->email ?? '-' }}</p>
            <p>{{ $payment->bill?->rental?->user?->phone_number ?? '-' }}</p>
        </div>
        <div class="details-col">
            <h4>Informasi Properti:</h4>
            @php
                $propType = $payment->bill?->rental?->property?->type;
                $propTypeStr = $propType instanceof \BackedEnum ? $propType->value : ($propType ?? 'KOS');
            @endphp
            <p><strong>{{ $payment->bill?->rental?->property?->name ?? 'Properti Griya Kinasih' }}</strong></p>
            <p>Tipe: {{ strtoupper((string) $propTypeStr) }}</p>
            <p>{{ $payment->bill?->rental?->property?->address ?? '-' }}</p>
        </div>
        <div class="details-col text-right">
            <h4>Waktu Transaksi:</h4>
            <p><strong>Tanggal:</strong> {{ $payment->created_at->translatedFormat('d F Y') }}</p>
            <p><strong>Jam:</strong> {{ $payment->created_at->format('H:i') }} WIB</p>
            <p><strong>Metode:</strong> {{ strtoupper($payment->payment_type ?? 'Midtrans Payment') }}</p>
        </div>
    </div>

    <table class="table">
        <thead>
            <tr>
                <th>Deskripsi Tagihan</th>
                <th>Periode Sewa</th>
                <th class="text-right">Jumlah</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <strong>Sewa Properti {{ $payment->bill?->rental?->property?->name ?? '' }}</strong>
                    <br>
                    <small style="color: #64748b;">Tagihan ID: {{ $payment->bill_id }} | Sewaan ID: {{ $payment->bill?->rental_id ?? '-' }}</small>
                </td>
                <td>
                    {{ $payment->bill?->period_start?->translatedFormat('d M Y') ?? '-' }} s/d {{ $payment->bill?->period_end?->translatedFormat('d M Y') ?? '-' }}
                </td>
                <td class="text-right">
                    Rp {{ number_format($payment->amount, 0, ',', '.') }}
                </td>
            </tr>
        </tbody>
    </table>

    <div class="total-section">
        <div class="total-box">
            <div class="total-row">
                <span>Subtotal:</span>
                <span>Rp {{ number_format($payment->amount, 0, ',', '.') }}</span>
            </div>
            <div class="total-row">
                <span>Biaya Layanan:</span>
                <span>Rp 0</span>
            </div>
            <div class="total-row grand-total">
                <span>Total Dibayar:</span>
                <span>Rp {{ number_format($payment->amount, 0, ',', '.') }}</span>
            </div>
        </div>
    </div>

    <div class="footer">
        <p>Terima kasih telah melakukan pembayaran tepat waktu di Griya Kinasih.</p>
        <p style="margin-top: 4px; font-size: 11px;">Invoice ini sah dan diterbitkan secara otomatis oleh sistem payment gateway terintegrasi.</p>
    </div>
</div>

</body>
</html>
