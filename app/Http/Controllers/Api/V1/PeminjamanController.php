<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Peminjaman\StorePeminjamanRequest;
use App\Http\Requests\Peminjaman\UpdatePeminjamanRequest;
use App\Http\Resources\PeminjamanResource;
use App\Models\Alat;
use App\Models\Peminjaman;
use App\Services\ActivityLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Str;

class PeminjamanController extends Controller
{
    public function __construct(private readonly ActivityLogService $activityLogService) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();

        $query = Peminjaman::query()
            ->with(['peminjam', 'petugas', 'alat.kategori'])
            ->when($user->isPeminjam(), fn ($q) => $q->where('peminjam_id', $user->id))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->latest();

        return PeminjamanResource::collection($query->paginate(15));
    }

    public function store(StorePeminjamanRequest $request): JsonResponse
    {
        $alat = Alat::findOrFail($request->alat_id);

        if (! $alat->isTersedia()) {
            return response()->json(['message' => 'Alat tidak tersedia untuk dipinjam.'], 422);
        }

        if ($alat->stok_tersedia < $request->jumlah) {
            return response()->json(['message' => "Stok tersedia hanya {$alat->stok_tersedia} unit."], 422);
        }

        $kode = 'PJM-'.now()->format('Ymd').'-'.strtoupper(Str::random(4));

        $peminjaman = Peminjaman::create([
            ...$request->validated(),
            'kode_peminjaman' => $kode,
            'peminjam_id' => $request->user()->id,
            'status' => 'menunggu',
        ]);

        $peminjaman->load(['peminjam', 'alat.kategori']);

        $this->activityLogService->log($request->user(), 'create_peminjaman', "Peminjaman {$peminjaman->kode_peminjaman} diajukan", $peminjaman, $request);

        return response()->json([
            'message' => 'Pengajuan peminjaman berhasil.',
            'data' => new PeminjamanResource($peminjaman),
        ], 201);
    }

    public function show(Request $request, Peminjaman $peminjaman): JsonResponse
    {
        $user = $request->user();

        if ($user->isPeminjam() && $peminjaman->peminjam_id !== $user->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $peminjaman->load(['peminjam', 'petugas', 'alat.kategori', 'pengembalian.petugas']);

        return response()->json(['data' => new PeminjamanResource($peminjaman)]);
    }

    public function update(UpdatePeminjamanRequest $request, Peminjaman $peminjaman): JsonResponse
    {
        $peminjaman->update($request->validated());
        $peminjaman->load(['peminjam', 'petugas', 'alat.kategori']);

        $this->activityLogService->log($request->user(), 'update_peminjaman', "Peminjaman {$peminjaman->kode_peminjaman} diperbarui", $peminjaman, $request);

        return response()->json([
            'message' => 'Peminjaman berhasil diperbarui.',
            'data' => new PeminjamanResource($peminjaman),
        ]);
    }

    public function destroy(Request $request, Peminjaman $peminjaman): JsonResponse
    {
        $this->activityLogService->log($request->user(), 'delete_peminjaman', "Peminjaman {$peminjaman->kode_peminjaman} dihapus", $peminjaman, $request);
        $peminjaman->delete();

        return response()->json(['message' => 'Peminjaman berhasil dihapus.']);
    }

    public function approve(Request $request, Peminjaman $peminjaman): JsonResponse
    {
        if (! $peminjaman->isMenunggu()) {
            return response()->json(['message' => 'Hanya peminjaman dengan status menunggu yang dapat disetujui.'], 422);
        }

        $alat = $peminjaman->alat;

        if ($alat->stok_tersedia < $peminjaman->jumlah) {
            return response()->json(['message' => "Stok tidak mencukupi. Tersedia: {$alat->stok_tersedia} unit."], 422);
        }

        $peminjaman->update([
            'status' => 'dipinjam',
            'petugas_id' => $request->user()->id,
            'catatan_petugas' => $request->input('catatan_petugas'),
        ]);

        $alat->decrement('stok_tersedia', $peminjaman->jumlah);

        $this->activityLogService->log($request->user(), 'approve_peminjaman', "Peminjaman {$peminjaman->kode_peminjaman} disetujui", $peminjaman, $request);

        $peminjaman->load(['peminjam', 'petugas', 'alat.kategori']);

        return response()->json([
            'message' => 'Peminjaman berhasil disetujui.',
            'data' => new PeminjamanResource($peminjaman),
        ]);
    }

    public function reject(Request $request, Peminjaman $peminjaman): JsonResponse
    {
        if (! $peminjaman->isMenunggu()) {
            return response()->json(['message' => 'Hanya peminjaman dengan status menunggu yang dapat ditolak.'], 422);
        }

        $peminjaman->update([
            'status' => 'ditolak',
            'petugas_id' => $request->user()->id,
            'catatan_petugas' => $request->input('catatan_petugas'),
        ]);

        $this->activityLogService->log($request->user(), 'reject_peminjaman', "Peminjaman {$peminjaman->kode_peminjaman} ditolak", $peminjaman, $request);

        $peminjaman->load(['peminjam', 'petugas', 'alat.kategori']);

        return response()->json([
            'message' => 'Peminjaman berhasil ditolak.',
            'data' => new PeminjamanResource($peminjaman),
        ]);
    }
}
