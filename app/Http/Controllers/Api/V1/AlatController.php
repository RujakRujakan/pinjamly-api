<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Alat\StoreAlatRequest;
use App\Http\Requests\Alat\UpdateAlatRequest;
use App\Http\Resources\AlatResource;
use App\Models\Alat;
use App\Services\ActivityLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AlatController extends Controller
{
    public function __construct(private readonly ActivityLogService $activityLogService) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $alats = Alat::query()
            ->with('kategori')
            ->when($request->kategori_id, fn ($q, $id) => $q->where('kategori_id', $id))
            ->when($request->kondisi, fn ($q, $k) => $q->where('kondisi', $k))
            ->when($request->tersedia, fn ($q) => $q->where('stok_tersedia', '>', 0)->where('kondisi', 'baik'))
            ->latest()
            ->paginate(15);

        return AlatResource::collection($alats);
    }

    public function store(StoreAlatRequest $request): JsonResponse
    {
        $data = $request->validated();

        if ($request->hasFile('foto')) {
            $data['foto'] = $request->file('foto')->store('alats', 'public');
        }

        $data['stok_tersedia'] = $data['stok'];

        $alat = Alat::create($data);
        $alat->load('kategori');

        $this->activityLogService->log($request->user(), 'create_alat', "Alat {$alat->nama_alat} dibuat", $alat, $request);

        return response()->json([
            'message' => 'Alat berhasil dibuat.',
            'data' => new AlatResource($alat),
        ], 201);
    }

    public function show(Alat $alat): JsonResponse
    {
        $alat->load('kategori');

        return response()->json(['data' => new AlatResource($alat)]);
    }

    public function update(UpdateAlatRequest $request, Alat $alat): JsonResponse
    {
        $data = $request->validated();

        if ($request->hasFile('foto')) {
            $data['foto'] = $request->file('foto')->store('alats', 'public');
        }

        $alat->update($data);
        $alat->load('kategori');

        $this->activityLogService->log($request->user(), 'update_alat', "Alat {$alat->nama_alat} diperbarui", $alat, $request);

        return response()->json([
            'message' => 'Alat berhasil diperbarui.',
            'data' => new AlatResource($alat),
        ]);
    }

    public function destroy(Request $request, Alat $alat): JsonResponse
    {
        if ($alat->peminjamans()->whereIn('status', ['menunggu', 'disetujui', 'dipinjam'])->exists()) {
            return response()->json([
                'message' => 'Alat tidak dapat dihapus karena sedang dalam proses peminjaman.',
            ], 422);
        }

        $this->activityLogService->log($request->user(), 'delete_alat', "Alat {$alat->nama_alat} dihapus", $alat, $request);
        $alat->delete();

        return response()->json(['message' => 'Alat berhasil dihapus.']);
    }
}
