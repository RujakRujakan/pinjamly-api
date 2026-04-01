<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Kategori\StoreKategoriRequest;
use App\Http\Requests\Kategori\UpdateKategoriRequest;
use App\Http\Resources\KategoriResource;
use App\Models\Kategori;
use App\Services\ActivityLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class KategoriController extends Controller
{
    public function __construct(private readonly ActivityLogService $activityLogService) {}

    public function index(): AnonymousResourceCollection
    {
        $kategoris = Kategori::query()->withCount('alats')->latest()->paginate(15);

        return KategoriResource::collection($kategoris);
    }

    public function store(StoreKategoriRequest $request): JsonResponse
    {
        $kategori = Kategori::create($request->validated());

        $this->activityLogService->log($request->user(), 'create_kategori', "Kategori {$kategori->nama_kategori} dibuat", $kategori, $request);

        return response()->json([
            'message' => 'Kategori berhasil dibuat.',
            'data' => new KategoriResource($kategori),
        ], 201);
    }

    public function show(Kategori $kategori): JsonResponse
    {
        $kategori->loadCount('alats');

        return response()->json(['data' => new KategoriResource($kategori)]);
    }

    public function update(UpdateKategoriRequest $request, Kategori $kategori): JsonResponse
    {
        $kategori->update($request->validated());

        $this->activityLogService->log($request->user(), 'update_kategori', "Kategori {$kategori->nama_kategori} diperbarui", $kategori, $request);

        return response()->json([
            'message' => 'Kategori berhasil diperbarui.',
            'data' => new KategoriResource($kategori),
        ]);
    }

    public function destroy(Request $request, Kategori $kategori): JsonResponse
    {
        if ($kategori->alats()->exists()) {
            return response()->json([
                'message' => 'Kategori tidak dapat dihapus karena masih memiliki alat.',
            ], 422);
        }

        $this->activityLogService->log($request->user(), 'delete_kategori', "Kategori {$kategori->nama_kategori} dihapus", $kategori, $request);
        $kategori->delete();

        return response()->json(['message' => 'Kategori berhasil dihapus.']);
    }
}
