<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreBukuRequest;
use App\Http\Requests\Api\UpdateBukuRequest;
use App\Http\Resources\BukuResource;
use App\Models\Buku;
use Illuminate\Http\JsonResponse;

class BukuController extends Controller
{
    /**
     * Display a listing of all books.
     */
    public function index(): JsonResponse
    {
        return response()->json([
            'status' => true,
            'message' => 'Data seluruh buku berhasil diambil',
            'data' => BukuResource::collection(Buku::latest('id')->get()),
        ]);
    }

    /**
     * Display a single book by ID.
     */
    public function show(int $id): JsonResponse
    {
        $buku = Buku::find($id);

        if (! $buku) {
            return response()->json([
                'status' => false,
                'message' => 'Data buku tidak ditemukan',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'message' => 'Detail buku berhasil ditemukan',
            'data' => new BukuResource($buku),
        ]);
    }

    /**
     * Store a newly created book.
     */
    public function store(StoreBukuRequest $request): JsonResponse
    {
        $buku = Buku::create($request->validated());

        return response()->json([
            'status' => true,
            'message' => 'Data buku berhasil ditambahkan',
            'data' => new BukuResource($buku),
        ], 201);
    }

    /**
     * Update an existing book by ID.
     */
    public function update(UpdateBukuRequest $request, int $id): JsonResponse
    {
        $buku = Buku::find($id);

        if (! $buku) {
            return response()->json([
                'status' => false,
                'message' => 'Data buku tidak ditemukan',
            ], 404);
        }

        $buku->update($request->validated());

        return response()->json([
            'status' => true,
            'message' => 'Data buku berhasil diubah',
            'data' => new BukuResource($buku),
        ]);
    }

    /**
     * Remove a book by ID.
     */
    public function destroy(int $id): JsonResponse
    {
        $buku = Buku::find($id);

        if (! $buku) {
            return response()->json([
                'status' => false,
                'message' => 'Data buku tidak ditemukan',
            ], 404);
        }

        $buku->delete();

        return response()->json([
            'status' => true,
            'message' => 'Data buku berhasil dihapus',
        ]);
    }
}
