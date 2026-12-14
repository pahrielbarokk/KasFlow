<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Penjualan {{ $tanggal }} — KasFlow</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #20283a; font-size: 10px; }
        h1 { margin: 0 0 6px; font-size: 20px; }
        .meta { margin-bottom: 18px; color: #64748b; }
        .summary { margin-bottom: 16px; }
        .summary td { padding: 8px 12px; background: #f1f5f9; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 7px; border: 1px solid #cbd5e1; text-align: left; }
        th { background: #edf3ff; }
        .number { text-align: right; white-space: nowrap; }
        tfoot td { font-weight: bold; background: #f8fafc; }
        .empty { padding: 18px; text-align: center; color: #64748b; }
    </style>
</head>
<body>
    {{-- Ringkasan angka utama membantu membaca hasil penjualan tanpa menghitung tabel. --}}
    <h1>Laporan Penjualan Harian</h1>
    <div class="meta">KasFlow · Tanggal: {{ $tanggal }} · Petugas: {{ $petugas }}</div>

    <table class="summary">
        <tr>
            <td><strong>{{ $jumlahTransaksi }}</strong><br>Transaksi</td>
            <td><strong>{{ number_format($totalItem, 0, ',', '.') }}</strong><br>Item terjual</td>
            <td><strong>Rp {{ number_format($totalOmzet, 0, ',', '.') }}</strong><br>Total penjualan</td>
        </tr>
    </table>

    {{-- Baris transaksi dan nilai total disediakan controller untuk tanggal terpilih. --}}
    <table>
        <thead>
            <tr>
                <th>No.</th>
                <th>ID Transaksi</th>
                <th>Waktu</th>
                <th>Rincian Item</th>
                <th class="number">Jumlah Item</th>
                <th class="number">Total (Rp)</th>
                <th class="number">Dibayar (Rp)</th>
                <th class="number">Kembalian (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $index => $row)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $row['nomor'] }}</td>
                    <td>{{ $row['waktu'] }}</td>
                    <td>{{ $row['items'] }}</td>
                    <td class="number">{{ number_format($row['jumlah_item'], 0, ',', '.') }}</td>
                    <td class="number">{{ number_format($row['total'], 0, ',', '.') }}</td>
                    <td class="number">{{ number_format($row['dibayar'], 0, ',', '.') }}</td>
                    <td class="number">{{ number_format($row['kembalian'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td class="empty" colspan="8">Tidak ada transaksi pada tanggal ini.</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="4">Total</td>
                <td class="number">{{ number_format($totalItem, 0, ',', '.') }}</td>
                <td class="number">{{ number_format($totalOmzet, 0, ',', '.') }}</td>
                <td colspan="2"></td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
