<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KategoriController extends Controller
{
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
