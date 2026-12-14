<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KategoriController extends Controller
{
    /** Mengambil kategori beserta jumlah produk, lalu membentuk format respons API. */
    public function index(): JsonResponse
    {
        $kategori = Kategori::withCount('produk')
            ->orderBy('nama')
            ->get()
            ->map(fn (Kategori $item) => [
                'id' => $item->id,
                'name' => $item->nama,
                'product_count' => $item->produk_count,
            ]);

        return response()->json($kategori);
    }

    /** Mengambil detail kategori beserta daftar produk yang dimilikinya. */
    public function show(Kategori $kategori): JsonResponse
    {
        $kategori->load(['produk' => fn ($query) => $query->orderBy('nama')]);

        return response()->json([
            'id' => $kategori->id,
            'name' => $kategori->nama,
            'product_count' => $kategori->produk->count(),
            'products' => $kategori->produk->map(fn ($produk) => [
                'id' => $produk->id,
                'name' => $produk->nama,
                'price' => $produk->harga,
                'stock' => $produk->stok,
                'emoji' => $produk->emoji,
            ])->values(),
        ]);
    }

    /** Memvalidasi nama unik dan menyimpan kategori baru. */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:40', 'unique:kategoris,nama'],
        ]);

        $kategori = Kategori::create($data);

        return response()->json([
            'id' => $kategori->id,
            'name' => $kategori->nama,
            'product_count' => 0,
        ], 201);
    }

    /** Memperbarui nama kategori tanpa menganggap nama miliknya sendiri sebagai duplikat. */
    public function update(Request $request, Kategori $kategori): JsonResponse
    {
        $data = $request->validate([
            'nama' => [
                'required',
                'string',
                'max:40',
                Rule::unique('kategoris', 'nama')->ignore($kategori->id),
            ],
        ]);

        $kategori->update($data);

        return response()->json([
            'id' => $kategori->id,
            'name' => $kategori->nama,
            'product_count' => $kategori->produk()->count(),
        ]);
    }

    /** Menolak penghapusan jika kategori masih dipakai produk. */
    public function destroy(Kategori $kategori): JsonResponse
    {
        if ($kategori->produk()->exists()) {
            return response()->json([
                'message' => 'Kategori masih digunakan oleh produk.',
            ], 422);
        }

        $kategori->delete();

        return response()->json(['message' => 'Kategori berhasil dihapus.']);
    }
}
