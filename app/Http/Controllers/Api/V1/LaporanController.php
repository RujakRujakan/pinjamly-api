<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PeminjamanResource;
use App\Http\Resources\PengembalianResource;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LaporanController extends Controller
{
    public function peminjaman(Request $request): JsonResponse
    {
        $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
            'status' => ['nullable', 'string', 'in:menunggu,disetujui,ditolak,dipinjam,dikembalikan'],
        ]);

        $peminjamans = Peminjaman::query()
            ->with(['peminjam', 'petugas', 'alat.kategori'])
            ->when($request->dari, fn ($q, $d) => $q->whereDate('tanggal_pinjam', '>=', $d))
            ->when($request->sampai, fn ($q, $s) => $q->whereDate('tanggal_pinjam', '<=', $s))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->latest()
            ->paginate(20);

        return response()->json([
            'data' => PeminjamanResource::collection($peminjamans),
            'summary' => [
                'total' => $peminjamans->total(),
            ],
        ]);
    }

    public function pengembalian(Request $request): JsonResponse
    {
        $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ]);

        $pengembalians = Pengembalian::query()
            ->with(['peminjaman.peminjam', 'peminjaman.alat', 'petugas'])
            ->when($request->dari, fn ($q, $d) => $q->whereDate('tanggal_kembali', '>=', $d))
            ->when($request->sampai, fn ($q, $s) => $q->whereDate('tanggal_kembali', '<=', $s))
            ->latest()
            ->paginate(20);

        return response()->json([
            'data' => PengembalianResource::collection($pengembalians),
            'summary' => [
                'total' => $pengembalians->total(),
                'total_denda' => Pengembalian::query()
                    ->when($request->dari, fn ($q, $d) => $q->whereDate('tanggal_kembali', '>=', $d))
                    ->when($request->sampai, fn ($q, $s) => $q->whereDate('tanggal_kembali', '<=', $s))
                    ->sum('denda'),
            ],
        ]);
    }

    public function denda(Request $request): JsonResponse
    {
        $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ]);

        $pengembalians = Pengembalian::query()
            ->with(['peminjaman.peminjam', 'peminjaman.alat', 'petugas'])
            ->where('denda', '>', 0)
            ->when($request->dari, fn ($q, $d) => $q->whereDate('tanggal_kembali', '>=', $d))
            ->when($request->sampai, fn ($q, $s) => $q->whereDate('tanggal_kembali', '<=', $s))
            ->latest()
            ->paginate(20);

        return response()->json([
            'data' => PengembalianResource::collection($pengembalians),
            'summary' => [
                'total_transaksi_denda' => $pengembalians->total(),
                'total_denda' => Pengembalian::query()
                    ->where('denda', '>', 0)
                    ->when($request->dari, fn ($q, $d) => $q->whereDate('tanggal_kembali', '>=', $d))
                    ->when($request->sampai, fn ($q, $s) => $q->whereDate('tanggal_kembali', '<=', $s))
                    ->sum('denda'),
            ],
        ]);
    }
}
