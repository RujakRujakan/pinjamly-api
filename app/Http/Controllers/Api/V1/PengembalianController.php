<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pengembalian\StorePengembalianRequest;
use App\Http\Resources\PengembalianResource;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Services\ActivityLogService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PengembalianController extends Controller
{
    private const DENDA_PER_HARI = 5000;

    public function __construct(private readonly ActivityLogService $activityLogService) {}

    public function index(): AnonymousResourceCollection
    {
        $pengembalians = Pengembalian::query()
            ->with(['peminjaman.peminjam', 'peminjaman.alat', 'petugas'])
            ->latest()
            ->paginate(15);

        return PengembalianResource::collection($pengembalians);
    }

    public function store(StorePengembalianRequest $request): JsonResponse
    {
        $peminjaman = Peminjaman::with('alat')->findOrFail($request->peminjaman_id);

        if (! $peminjaman->isDipinjam()) {
            return response()->json(['message' => 'Peminjaman belum berstatus dipinjam.'], 422);
        }

        if (Pengembalian::where('peminjaman_id', $peminjaman->id)->exists()) {
            return response()->json(['message' => 'Pengembalian untuk peminjaman ini sudah ada.'], 422);
        }

        $tanggalKembali = Carbon::parse($request->tanggal_kembali);
        $tanggalRencana = $peminjaman->tanggal_kembali_rencana;
        $hariTerlambat = max(0, $tanggalRencana->diffInDays($tanggalKembali, false));
        $denda = $hariTerlambat * self::DENDA_PER_HARI;

        $pengembalian = Pengembalian::create([
            'peminjaman_id' => $peminjaman->id,
            'petugas_id' => $request->user()->id,
            'tanggal_kembali' => $request->tanggal_kembali,
            'kondisi_alat' => $request->kondisi_alat,
            'denda' => $denda,
            'keterangan' => $request->keterangan,
        ]);

        $peminjaman->update([
            'status' => 'dikembalikan',
            'tanggal_kembali_aktual' => $request->tanggal_kembali,
        ]);

        $peminjaman->alat->increment('stok_tersedia', $peminjaman->jumlah);

        $this->activityLogService->log($request->user(), 'create_pengembalian', "Pengembalian untuk {$peminjaman->kode_peminjaman} diproses", $pengembalian, $request);

        $pengembalian->load(['peminjaman.peminjam', 'peminjaman.alat', 'petugas']);

        return response()->json([
            'message' => 'Pengembalian berhasil diproses.',
            'data' => new PengembalianResource($pengembalian),
        ], 201);
    }

    public function show(Pengembalian $pengembalian): JsonResponse
    {
        $pengembalian->load(['peminjaman.peminjam', 'peminjaman.alat', 'petugas']);

        return response()->json(['data' => new PengembalianResource($pengembalian)]);
    }

    public function update(Request $request, Pengembalian $pengembalian): JsonResponse
    {
        $request->validate([
            'kondisi_alat' => ['sometimes', 'string', 'in:baik,rusak'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        $pengembalian->update($request->only('kondisi_alat', 'keterangan'));

        $this->activityLogService->log($request->user(), 'update_pengembalian', "Pengembalian ID {$pengembalian->id} diperbarui", $pengembalian, $request);

        return response()->json([
            'message' => 'Pengembalian berhasil diperbarui.',
            'data' => new PengembalianResource($pengembalian),
        ]);
    }

    public function destroy(Request $request, Pengembalian $pengembalian): JsonResponse
    {
        $this->activityLogService->log($request->user(), 'delete_pengembalian', "Pengembalian ID {$pengembalian->id} dihapus", $pengembalian, $request);
        $pengembalian->delete();

        return response()->json(['message' => 'Pengembalian berhasil dihapus.']);
    }
}
