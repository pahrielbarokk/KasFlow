<?php

namespace App\Http\Controllers;

use App\Models\Produk;
use App\Models\Transaksi;
use App\Support\SimpleXlsxExporter;
use Carbon\Carbon;
use DateTimeZone;
use Dompdf\Dompdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TransaksiController extends Controller
{
    /** Mengambil transaksi 90 hari terakhir bersama detail itemnya. */
    public function index(): JsonResponse
    {
        $transaksi = Transaksi::with(['detail', 'kasir'])
            ->where('created_at', '>=', now()->subDays(89)->startOfDay())
            ->latest()
            ->get()
            ->map(fn (Transaksi $item) => $this->format($item));

        return response()->json($transaksi);
    }

    /** Menyusun laporan Excel transaksi dan rekap produk untuk satu tanggal dan zona waktu. */
    public function export(Request $request, SimpleXlsxExporter $exporter): Response
    {
        $validated = $request->validate([
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'tz' => ['nullable', 'string', 'timezone'],
        ]);

        $timezone = $validated['tz'] ?? config('app.timezone', 'UTC');
        $targetDate = $validated['tanggal'] ?? Carbon::now(new DateTimeZone($timezone))->toDateString();

        // Batas tanggal lokal dikonversi ke UTC agar sesuai dengan waktu penyimpanan database.
        $startUtc = Carbon::createFromFormat('Y-m-d', $targetDate, $timezone)->startOfDay()->utc();
        $endUtc = Carbon::createFromFormat('Y-m-d', $targetDate, $timezone)->endOfDay()->utc();

        $transaksi = Transaksi::with(['detail', 'kasir'])
            ->whereBetween('created_at', [$startUtc, $endUtc])
            ->orderBy('created_at')
            ->get();

        $transactionRows = [];
        $productSummary = [];
        $totalItem = 0;
        $totalOmzet = 0;
        $totalDibayar = 0;
        $totalKembalian = 0;

        // Rekap kuantitas dan omzet setiap produk sembari menyiapkan baris per transaksi.
        foreach ($transaksi->values() as $index => $item) {
            $itemQty = 0;
            $itemDescriptions = [];

            foreach ($item->detail as $detail) {
                $qty = (int) $detail->jumlah;
                $price = (int) $detail->harga;
                $itemQty += $qty;
                $itemDescriptions[] = $detail->nama_produk.' x'.$qty;

                $key = $detail->nama_produk.'|'.$price;
                if (! isset($productSummary[$key])) {
                    $productSummary[$key] = [
                        'name' => $detail->nama_produk,
                        'price' => $price,
                        'quantity' => 0,
                        'subtotal' => 0,
                    ];
                }
                $productSummary[$key]['quantity'] += $qty;
                $productSummary[$key]['subtotal'] += $price * $qty;
            }

            $totalItem += $itemQty;
            $totalOmzet += (int) $item->total;
            $totalDibayar += (int) $item->dibayar;
            $totalKembalian += (int) $item->kembalian;

            $transactionRows[] = [
                $index + 1,
                $item->nomor,
                $item->created_at->copy()->setTimezone($timezone)->format('H:i:s'),
                implode(', ', $itemDescriptions),
                $itemQty,
                (int) $item->total,
                (int) $item->dibayar,
                (int) $item->kembalian,
            ];
        }

        // Urutkan produk berdasarkan jumlah terjual sebelum dibuat menjadi lembar kedua.
        usort($productSummary, fn (array $a, array $b) => $b['quantity'] <=> $a['quantity']);
        $productRows = [];
        foreach (array_values($productSummary) as $index => $summary) {
            $productRows[] = [
                $index + 1,
                $summary['name'],
                $summary['price'],
                $summary['quantity'],
                $summary['subtotal'],
            ];
        }

        $formattedDate = Carbon::createFromFormat('Y-m-d', $targetDate, $timezone)->format('d/m/Y');
        $exportedAt = Carbon::now(new DateTimeZone($timezone))->format('d/m/Y H:i');
        $userName = $request->user()?->name ?? 'Kasir';

        $binary = $exporter->generateSheets([
            [
                'name' => 'Penjualan Harian',
                'headings' => ['No', 'ID Transaksi', 'Waktu', 'Rincian Item', 'Jumlah Item', 'Total (Rp)', 'Dibayar (Rp)', 'Kembalian (Rp)'],
                'rows' => $transactionRows,
                'options' => [
                    'title' => 'Laporan Penjualan Harian — KasFlow',
                    'subtitle' => "Tanggal: {$formattedDate}  •  Petugas: {$userName}  •  Diekspor: {$exportedAt}",
                    'columnWidths' => [6, 16, 12, 42, 14, 16, 16, 16],
                    'numberColumns' => [4, 5, 6, 7],
                    'summaryRow' => ['Total', $transaksi->count().' transaksi', '', '', $totalItem, $totalOmzet, $totalDibayar, $totalKembalian],
                ],
            ],
            [
                'name' => 'Rekap Produk',
                'headings' => ['No', 'Nama Produk', 'Harga Satuan (Rp)', 'Jumlah Terjual', 'Total Penjualan (Rp)'],
                'rows' => $productRows,
                'options' => [
                    'title' => 'Rekap Produk Terjual Harian — KasFlow',
                    'subtitle' => "Tanggal: {$formattedDate}  •  Diekspor: {$exportedAt}",
                    'columnWidths' => [6, 34, 18, 16, 20],
                    'numberColumns' => [2, 3, 4],
                    'summaryRow' => ['Total', count($productRows).' produk', '', $totalItem, $totalOmzet],
                ],
            ],
        ]);

        $filename = 'penjualan-harian-'.$targetDate.'.xlsx';

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Content-Length' => (string) strlen($binary),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    /** Membuat laporan PDF penjualan harian dalam zona waktu yang diminta. */
    public function exportPdf(Request $request): Response
    {
        $validated = $request->validate([
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'tz' => ['nullable', 'string', 'timezone'],
        ]);

        $timezone = $validated['tz'] ?? config('app.timezone', 'UTC');
        $targetDate = $validated['tanggal'] ?? Carbon::now(new DateTimeZone($timezone))->toDateString();
        $startUtc = Carbon::createFromFormat('Y-m-d', $targetDate, $timezone)->startOfDay()->utc();
        $endUtc = Carbon::createFromFormat('Y-m-d', $targetDate, $timezone)->endOfDay()->utc();

        $transaksi = Transaksi::with('detail')
            ->whereBetween('created_at', [$startUtc, $endUtc])
            ->orderBy('created_at')
            ->get();

        $totalItem = 0;
        $totalOmzet = 0;
        // Agregat dihitung saat membentuk baris agar ringkasan PDF sejalan dengan tabelnya.
        $rows = $transaksi->map(function (Transaksi $item) use ($timezone, &$totalItem, &$totalOmzet) {
            $jumlahItem = (int) $item->detail->sum('jumlah');
            $totalItem += $jumlahItem;
            $totalOmzet += (int) $item->total;

            return [
                'nomor' => $item->nomor,
                'waktu' => $item->created_at->copy()->setTimezone($timezone)->format('H:i:s'),
                'items' => $item->detail
                    ->map(fn ($detail) => $detail->nama_produk.' x'.$detail->jumlah)
                    ->implode(', '),
                'jumlah_item' => $jumlahItem,
                'total' => (int) $item->total,
                'dibayar' => (int) $item->dibayar,
                'kembalian' => (int) $item->kembalian,
            ];
        });

        $formattedDate = Carbon::createFromFormat('Y-m-d', $targetDate, $timezone)->format('d/m/Y');
        $dompdf = new Dompdf;
        $dompdf->loadHtml(view('exports.penjualan-pdf', [
            'tanggal' => $formattedDate,
            'petugas' => $request->user()?->name ?? 'Kasir',
            'rows' => $rows,
            'jumlahTransaksi' => $transaksi->count(),
            'totalItem' => $totalItem,
            'totalOmzet' => $totalOmzet,
        ])->render(), 'UTF-8');
        $dompdf->setPaper('a4', 'landscape');
        $dompdf->render();
        $binary = $dompdf->output();
        $filename = 'penjualan-harian-'.$targetDate.'.pdf';

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Content-Length' => (string) strlen($binary),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    /** Memeriksa pembayaran dan stok, lalu menyimpan transaksi serta detail secara atomik. */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'dibayar' => ['required', 'integer', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.produk_id' => ['required', 'integer', 'distinct', 'exists:produks,id'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
        ]);

        // Kunci baris produk untuk mencegah dua checkout memakai stok yang sama secara bersamaan.
        $transaksi = DB::transaction(function () use ($data, $request) {
            $jumlahProduk = collect($data['items'])->keyBy('produk_id');
            $produk = Produk::whereIn('id', $jumlahProduk->keys())
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $total = 0;
            // Stok dikurangi oleh trigger MySQL/SQLite; driver lain menguranginya langsung di sini.
            foreach ($data['items'] as $item) {
                $barang = $produk->get($item['produk_id']);

                //validasi stok, jika stok berubah saat checkout, batalkan transaksi.
                if (! $barang || $barang->stok < $item['jumlah']) {
                    throw ValidationException::withMessages([
                        'items' => 'Stok produk berubah. Periksa kembali keranjang.',
                    ]);
                }

                $total += $barang->harga * $item['jumlah'];
            }

            //validasi pembayaran
            if ($data['dibayar'] < $total) {
                throw ValidationException::withMessages([
                    'dibayar' => 'Jumlah pembayaran kurang dari total transaksi.',
                ]);
            }

            // Simpan transaksi dan detailnya.
            $transaksi = Transaksi::create([
                'nomor' => $this->nomorTransaksi(),
                'kasir_id' => $request->user()->id,
                'total' => $total,
                'dibayar' => $data['dibayar'],
                'kembalian' => $data['dibayar'] - $total,
            ]);

            //mencari pakai apa
            foreach ($data['items'] as $item) {
                $barang = $produk->get($item['produk_id']);
                if (! in_array(DB::getDriverName(), ['mysql', 'sqlite'], true)) {
                    $barang->decrement('stok', $item['jumlah']);
                }

                // Simpan detail transaksi dengan nama produk dan harga saat itu agar tidak berubah meski produk diubah kemudian.
                $transaksi->detail()->create([
                    'produk_id' => $barang->id,
                    'nama_produk' => $barang->nama,
                    'emoji' => $barang->emoji,
                    'harga' => $barang->harga,
                    'jumlah' => $item['jumlah'],
                ]);
            }

            return $transaksi->load(['detail', 'kasir']);
        }, 3);

        return response()->json($this->format($transaksi), 201);
    }

    /** Membuat nomor transaksi acak dan memeriksa benturan sebelum dipakai. */
    private function nomorTransaksi(): string
    {
        do {
            $nomor = 'TRX-'.Str::upper(Str::random(8));
        } while (Transaksi::where('nomor', $nomor)->exists());

        return $nomor;
    }

    /** Mengubah model transaksi beserta itemnya menjadi struktur respons API. */
    private function format(Transaksi $transaksi): array
    {
        return [
            'id' => $transaksi->nomor,
            'createdAt' => $transaksi->created_at->toISOString(),
            'cashierName' => $transaksi->kasir?->name ?? 'Kasir',
            'total' => $transaksi->total,
            'paid' => $transaksi->dibayar,
            'change' => $transaksi->kembalian,
            'items' => $transaksi->detail->map(fn ($item) => [
                'id' => $item->produk_id,
                'name' => $item->nama_produk,
                'price' => $item->harga,
                'quantity' => $item->jumlah,
                'emoji' => $item->emoji,
            ])->all(),
        ];
    }
}
