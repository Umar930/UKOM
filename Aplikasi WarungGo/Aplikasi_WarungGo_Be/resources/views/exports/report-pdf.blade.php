<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Keuangan WarungGo</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 12px;
            line-height: 1.5;
            color: #333;
            background: #fff;
            padding: 20px;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 2px solid #10b981;
        }
        .header h1 {
            font-size: 24px;
            color: #10b981;
            margin-bottom: 5px;
        }
        .header p {
            color: #666;
            font-size: 11px;
        }
        .section {
            margin-bottom: 25px;
        }
        .section-title {
            font-size: 14px;
            font-weight: bold;
            color: #10b981;
            margin-bottom: 10px;
            padding-bottom: 5px;
            border-bottom: 1px solid #e5e7eb;
        }
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-bottom: 20px;
        }
        .summary-card {
            background: #f9fafb;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            border: 1px solid #e5e7eb;
        }
        .summary-card .label {
            font-size: 10px;
            color: #6b7280;
            text-transform: uppercase;
            margin-bottom: 5px;
        }
        .summary-card .value {
            font-size: 16px;
            font-weight: bold;
            color: #1f2937;
        }
        .summary-card .value.positive {
            color: #10b981;
        }
        .summary-card .value.negative {
            color: #ef4444;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        th, td {
            padding: 8px 12px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        th {
            background: #f3f4f6;
            font-weight: 600;
            font-size: 11px;
            color: #374151;
            text-transform: uppercase;
        }
        td {
            font-size: 11px;
        }
        tr:hover {
            background: #f9fafb;
        }
        .text-right {
            text-align: right;
        }
        .footer {
            margin-top: 30px;
            padding-top: 15px;
            border-top: 1px solid #e5e7eb;
            text-align: center;
            font-size: 10px;
            color: #9ca3af;
        }
        .print-btn {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 10px 20px;
            background: #10b981;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
        }
        .print-btn:hover {
            background: #059669;
        }
        @media print {
            .print-btn {
                display: none;
            }
            body {
                padding: 0;
            }
        }
    </style>
</head>
<body>
    <button class="print-btn" onclick="window.print()">🖨️ Print / Save as PDF</button>
    
    <div class="header">
        <h1>📊 Laporan Keuangan WarungGo</h1>
        <p>Periode: {{ $start->format('d M Y') }} - {{ $end->format('d M Y') }}</p>
        <p>Digenerate: {{ now()->format('d M Y H:i') }}</p>
    </div>

    <div class="section">
        <div class="section-title">📈 Ringkasan Keuangan</div>
        <div class="summary-grid">
            <div class="summary-card">
                <div class="label">Total Penjualan</div>
                <div class="value positive">Rp {{ number_format($totalSales, 0, ',', '.') }}</div>
            </div>
            <div class="summary-card">
                <div class="label">Total Transaksi</div>
                <div class="value">{{ number_format($totalTransactions) }}</div>
            </div>
            <div class="summary-card">
                <div class="label">HPP (Harga Pokok)</div>
                <div class="value">Rp {{ number_format($costOfGoods, 0, ',', '.') }}</div>
            </div>
            <div class="summary-card">
                <div class="label">Laba Kotor</div>
                <div class="value {{ $grossProfit >= 0 ? 'positive' : 'negative' }}">Rp {{ number_format($grossProfit, 0, ',', '.') }}</div>
            </div>
            <div class="summary-card">
                <div class="label">Total Pengeluaran</div>
                <div class="value negative">Rp {{ number_format($totalExpenses, 0, ',', '.') }}</div>
            </div>
            <div class="summary-card">
                <div class="label">Laba Bersih</div>
                <div class="value {{ $netProfit >= 0 ? 'positive' : 'negative' }}">Rp {{ number_format($netProfit, 0, ',', '.') }}</div>
            </div>
        </div>
    </div>

    <div class="section">
        <div class="section-title">📅 Penjualan Per Hari</div>
        @if($salesData->count() > 0)
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th class="text-right">Jumlah Transaksi</th>
                    <th class="text-right">Total Penjualan</th>
                </tr>
            </thead>
            <tbody>
                @foreach($salesData as $sale)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($sale->date)->format('d M Y') }}</td>
                    <td class="text-right">{{ $sale->count }}</td>
                    <td class="text-right">Rp {{ number_format($sale->total, 0, ',', '.') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @else
        <p style="color: #9ca3af; text-align: center; padding: 20px;">Tidak ada data penjualan pada periode ini</p>
        @endif
    </div>

    <div class="section">
        <div class="section-title">💸 Pengeluaran Per Hari</div>
        @if($expenseData->count() > 0)
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th class="text-right">Total Pengeluaran</th>
                </tr>
            </thead>
            <tbody>
                @foreach($expenseData as $expense)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($expense->date)->format('d M Y') }}</td>
                    <td class="text-right">Rp {{ number_format($expense->total, 0, ',', '.') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @else
        <p style="color: #9ca3af; text-align: center; padding: 20px;">Tidak ada data pengeluaran pada periode ini</p>
        @endif
    </div>

    <div class="section">
        <div class="section-title">🏆 Produk Terlaris</div>
        @if($bestProducts->count() > 0)
        <table>
            <thead>
                <tr>
                    <th>Produk</th>
                    <th>Kategori</th>
                    <th class="text-right">Terjual</th>
                    <th class="text-right">Pendapatan</th>
                </tr>
            </thead>
            <tbody>
                @foreach($bestProducts as $product)
                <tr>
                    <td>{{ $product->name }}</td>
                    <td>{{ $product->category }}</td>
                    <td class="text-right">{{ $product->total_sold }}</td>
                    <td class="text-right">Rp {{ number_format($product->total_revenue, 0, ',', '.') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @else
        <p style="color: #9ca3af; text-align: center; padding: 20px;">Tidak ada data produk terlaris pada periode ini</p>
        @endif
    </div>

    <div class="footer">
        <p>© {{ date('Y') }} WarungGo - Sistem Manajemen Toko</p>
        <p>Laporan ini dihasilkan secara otomatis oleh sistem</p>
    </div>
</body>
</html>
