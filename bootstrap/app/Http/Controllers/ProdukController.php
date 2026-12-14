<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\Produk;
use App\Support\SimpleXlsxExporter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class ProdukController extends Controller
{
    /** Mengambil katalog beserta kategori dan menyamakan bentuk data untuk klien. */
    public function index(): JsonResponse
    {
        $produk = Produk::with('kategori')
            ->orderBy('nama')
            ->get()
            ->map(fn (Produk $item) => $this->format($item));

        return response()->json($produk);
    }

    /** Memfilter stok dan menyusun lembar Excel beserta ringkasan stok. */
    public function export(Request $request, SimpleXlsxExporter $exporter): Response
    {
        $kategoriId = $request->integer('kategori_id') ?: null;
        $kategoriNama = trim((string) $request->query('kategori', ''));
        $search = trim((string) $request->query('search', ''));

        $query = Produk::with('kategori')->orderBy('nama');
        $filterKategoriLabel = 'Semua Kategori';

        if ($kategoriId !== null) {
            $query->where('kategori_id', $kategoriId);
            $filterKategoriLabel = Kategori::find($kategoriId)?->nama ?? "Kategori #{$kategoriId}";
        } elseif ($kategoriNama !== '' && mb_strtolower($kategoriNama) !== 'semua') {
            $query->whereHas('kategori', function ($builder) use ($kategoriNama) {
                $builder->whereRaw('LOWER(nama) = ?', [mb_strtolower($kategoriNama)]);
            });
            $filterKategoriLabel = $kategoriNama;
        }

        if ($search !== '') {
            $term = '%'.mb_strtolower($search).'%';
            $query->where(function ($builder) use ($term) {
                $builder->whereRaw('LOWER(nama) LIKE ?', [$term])
                    ->orWhereHas('kategori', fn ($kategori) => $kategori->whereRaw('LOWER(nama) LIKE ?', [$term]));
            });
        }

        $produk = $query->get();

        $totalStok = 0;
        $totalNilai = 0;
        $rows = [];

        foreach ($produk->values() as $index => $item) {
            $nilaiStok = $item->harga * $item->stok;
            $totalStok += $item->stok;
            $totalNilai += $nilaiStok;

            $statusStok = match (true) {
                $item->stok === 0 => 'Habis',
                $item->stok <= 5 => 'Menipis',
                default => 'Aman',
            };

            $rows[] = [
                $index + 1,
                $item->nama,
                $item->kategori?->nama ?? '-',
                (int) $item->harga,
                (int) $item->stok,
                $statusStok,
                (int) $nilaiStok,
            ];
        }

        $subtitleParts = [
            'Kategori: '.$filterKategoriLabel,
            'Diekspor: '.now()->format('d/m/Y H:i'),
        ];
        if ($search !== '') {
            $subtitleParts[] = 'Pencarian: "'.$search.'"';
        }

        $binary = $exporter->generate(
            'Stok '.$filterKategoriLabel,
            ['No', 'Nama Produk', 'Kategori', 'Harga (Rp)', 'Stok', 'Status Stok', 'Nilai Stok (Rp)'],
            $rows,
            [
                'title' => 'Laporan Data Stok Produk — KasFlow',
                'subtitle' => implode('  •  ', $subtitleParts),
                'columnWidths' => [6, 30, 18, 16, 12, 14, 20],
                'numberColumns' => [3, 4, 6],
                'summaryRow' => ['Total', $produk->count().' produk', '', '', $totalStok, '', $totalNilai],
            ]
        );

        $slugSuffix = $filterKategoriLabel === 'Semua Kategori'
            ? ''
            : '-'.Str::slug($filterKategoriLabel);
        $filename = 'stok-produk'.$slugSuffix.'-'.now()->format('Y-m-d').'.xlsx';

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Content-Length' => (string) strlen($binary),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    /** Memvalidasi dan menyimpan produk baru, lalu mengembalikan kategori terkait. */
    public function store(Request $request): JsonResponse
    {
        $data = $this->validateProduct($request);
        $produk = Produk::create($data)->load('kategori');

        return response()->json($this->format($produk), 201);
    }

    /** Memperbarui data produk setelah melewati validasi yang sama dengan proses tambah. */
    public function update(Request $request, Produk $produk): JsonResponse
    {
        $produk->update($this->validateProduct($request));

        return response()->json($this->format($produk->load('kategori')));
    }

    /** Menghapus produk dan mengirimkan konfirmasi melalui API. */
    public function destroy(Produk $produk): JsonResponse
    {
        $produk->delete();

        return response()->json(['message' => 'Produk berhasil dihapus.']);
    }

    /** Memusatkan aturan validasi agar tambah dan ubah produk tetap konsisten. */
    private function validateProduct(Request $request): array
    {
        return $request->validate([
            'kategori_id' => ['required', 'integer', 'exists:kategoris,id'],
            'nama' => ['required', 'string', 'max:70'],
            'harga' => ['required', 'integer', 'min:1'],
            'stok' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'emoji' => ['required', 'string', 'max:16'],
        ]);
    }

    /** Mengubah nama kolom model menjadi nama properti API yang dipakai antarmuka. */
    private function format(Produk $produk): array
    {
        return [
            'id' => $produk->id,
            'name' => $produk->nama,
            'category' => $produk->kategori->nama,
            'categoryId' => $produk->kategori_id,
            'price' => $produk->harga,
            'stock' => $produk->stok,
            'emoji' => $produk->emoji,
        ];
    }
}
